<?php

namespace App\Filament\Resources\Fixtures;

use App\Enums\RoleUser;
use App\Enums\StatutFixture;
use App\Filament\Resources\Fixtures\Pages\CreateFixture;
use App\Filament\Resources\Fixtures\Pages\EditFixture;
use App\Filament\Resources\Fixtures\Pages\FeuilleMatch;
use App\Filament\Resources\Fixtures\Pages\ListFixtures;
use App\Filament\Support\ChampImage;
use App\Filament\Support\ColonnesDates;
use App\Filament\Support\FiltreTournoi;
use App\Models\Equipe;
use App\Models\Fixture;
use App\Models\Phase;
use App\Models\Poule;
use App\Models\User;
use App\Services\Competition\Notifications;
use App\Services\ForfaitService;
use App\Services\ProgrammationService;
use App\Support\TournoiCourant;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;
use UnitEnum;

class FixtureResource extends Resource
{
    protected static ?string $model = Fixture::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Compétition';

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'Matchs et résultats';

    protected static ?string $modelLabel = 'match';

    protected static ?string $pluralModelLabel = 'matchs';

    protected static ?string $slug = 'matchs';

    public static function getRecordTitle(?Model $record): string
    {
        return $record ? ($record->equipeDomicile?->nom ?? 'À définir').' – '.($record->equipeExterieur?->nom ?? 'À définir') : 'Match';
    }

    public static function form(Schema $schema): Schema
    {
        $equipes = fn (Get $get) => Equipe::where('tournoi_id', $get('tournoi_id'))
            ->when($get('poule_id'), fn ($q, $p) => $q->where('poule_id', $p))
            ->where('statut', 'approuve')->orderBy('nom')->pluck('nom', 'id');

        return $schema->columns(3)->components([
            Section::make('Rencontre')->columnSpan(['lg' => 2])->columns(2)->schema([
                Select::make('tournoi_id')->label('Tournoi')->relationship('tournoi', 'nom')->required()->preload()->searchable()
                    ->default(fn () => TournoiCourant::id())->live()
                    ->afterStateUpdated(fn (Set $set) => $set('phase_id', null)),
                Select::make('phase_id')->label('Phase')->required()->live()
                    ->options(fn (Get $get) => Phase::where('tournoi_id', $get('tournoi_id'))->orderBy('ordre')->pluck('nom', 'id'))
                    ->afterStateUpdated(fn (Set $set) => $set('poule_id', null)),
                Select::make('poule_id')->label('Poule')->live()
                    ->options(fn (Get $get) => Poule::where('phase_id', $get('phase_id'))->orderBy('nom')->pluck('nom', 'id'))
                    ->visible(fn (Get $get) => Poule::where('phase_id', $get('phase_id'))->exists()),
                TextInput::make('num_match')->label('N° du match')->maxLength(20),
                Select::make('equipe_domicile_id')->label('Équipe 1 (domicile)')->options($equipes)->searchable()->different('equipe_exterieur_id'),
                Select::make('equipe_exterieur_id')->label('Équipe 2 (extérieur)')->options($equipes)->searchable(),
                DateTimePicker::make('date_planifie')->label('Date et heure')->native(false)->seconds(false)->displayFormat('d/m/Y H:i')->live(onBlur: true)
                    ->helperText(fn (?Fixture $record) => $record?->date_planifie ? 'Changer la date d’un match déjà programmé affiche « Reporté » ou « Avancé » sur le site. Vide = nouvelle date à venir.' : 'Vide si la date n’est pas encore connue.'),
                TextInput::make('motif_report')->label('Motif du changement de date (facultatif)')->maxLength(255)
                    ->placeholder('Ex. : terrain impraticable après la pluie')
                    ->helperText(fn (?Fixture $record) => $record?->changementDate() ? 'Affiché sur le site : « '.$record->changementDate()['texte'].' ».' : 'Affiché sur le site à côté de la nouvelle date.')
                    ->visible(fn (Get $get, ?Fixture $record) => $record && ($record->date_initiale || ($record->date_planifie && (string) $get('date_planifie') !== $record->date_planifie->format('Y-m-d H:i:s')))),
                TextInput::make('terrain')->label('Terrain')->maxLength(120)->placeholder('Ex. : Stade municipal de Toumodi'),
                Select::make('arbitre_id')->label('Arbitre')->relationship('arbitre', 'nom')->preload()->searchable(),
                Select::make('gestionnaire_id')->label('Gestionnaire de match')
                    ->helperText('Il tiendra la feuille de ce match depuis son espace (buts, cartons, remplacements, incidents).')
                    ->options(fn () => User::where('role', RoleUser::Gestionnaire->value)->orderBy('name')->pluck('name', 'id'))
                    ->searchable()->nullable(),
                Select::make('statut')->options(StatutFixture::class)->default(StatutFixture::Planifier->value)->required()->native(false),
            ]),
            Section::make('Image du match')->columnSpan(['lg' => 1])->schema([
                ChampImage::paysage('image', 'matchs')->label('Affiche ou photo'),
            ]),
            Section::make('Visuel à partager')->columnSpan(['lg' => 1])
                ->description('Le site crée tout seul un visuel aux couleurs Mondialito (équipes, date, score). Ajoutez une photo pour le rendre plus fort.')
                ->schema([
                    ChampImage::paysage('photo_vedette', 'matchs')->label('Photo des adversaires ou d’un joueur phare (facultatif)')
                        ->helperText('Grande photo au centre de l’affiche à télécharger.'),
                    TextInput::make('legende_vedette')->label('Légende de la photo (facultatif)')->maxLength(42)
                        ->placeholder('Ex. : Koné Ibrahim, meilleur buteur'),
                    Text::make(fn (?Fixture $record) => $record
                        ? new HtmlString('<a class="font-semibold text-primary-600 underline" target="_blank" href="'.e(route('visuels.match', [$record->id, 'affiche', 'v' => now()->timestamp])).'">Voir l’affiche</a> · <a class="font-semibold text-primary-600 underline" target="_blank" href="'.e(route('visuels.match', [$record->id, 'lien', 'v' => now()->timestamp])).'">Voir la miniature des liens</a>')
                        : 'Le visuel sera disponible après l’enregistrement du match.'),
                ]),
        ]);
    }

    public static function colonnes(bool $avecTournoi = false): array
    {
        return array_values(array_filter([
            ImageColumn::make('image')->label('')->disk('public')->imageHeight(36)->imageWidth(56)->toggleable(),
            TextColumn::make('date_planifie')->label('Quand')->sortable()
                ->formatStateUsing(fn ($state) => $state?->translatedFormat('D j M'))
                ->placeholder('Sans date')
                ->description(fn (Fixture $f) => trim($f->date_planifie?->format('H\hi').($f->changementDate() ? ' · '.$f->changementDate()['titre'] : ''), ' ·')),
            TextColumn::make('rencontre')->label('Rencontre')->weight('semibold')
                ->state(function (Fixture $f) {
                    $score = $f->score_domicile !== null && in_array($f->statut?->value, ['encours', 'termine'], true)
                        ? '  '.$f->score_domicile.' – '.$f->score_exterieur.'  ' : '  contre  ';

                    return ($f->equipeDomicile?->nom ?? 'À définir').$score.($f->equipeExterieur?->nom ?? 'À définir');
                })
                ->description(fn (Fixture $f) => trim(($f->poule?->nom ?? $f->libelleTour()).($f->terrain ? ' · '.$f->terrain : '').($f->forfait ? ' · '.$f->texteForfait() : '').($f->texteTirsAuBut() ? ' · '.$f->texteTirsAuBut() : ''), ' ·'))
                ->searchable(query: fn (Builder $query, string $search) => $query->where(fn ($q) => $q->whereHas('equipeDomicile', fn ($e) => $e->where('nom', 'like', "%$search%"))
                    ->orWhereHas('equipeExterieur', fn ($e) => $e->where('nom', 'like', "%$search%")))),
            $avecTournoi ? TextColumn::make('tournoi.nom')->label('Tournoi')->toggleable(isToggledHiddenByDefault: true) : null,
            TextColumn::make('statut')->badge(),
            ToggleColumn::make('est_publie')->label('Sur le site')->tooltip('Décochez pour rendre le match privé (masqué du site).'),
            ...ColonnesDates::make('Créé le', creeVisible: false),
        ]));
    }

    public static function actions(): array
    {
        $statut = fn (string $nom, string $libelle, string $valeur, Heroicon $icone, ?string $confirmer = null) => Action::make($nom)
            ->label($libelle)->icon($icone)
            ->visible(fn (Fixture $f) => in_array($f->statut?->value, [
                'demarrer' => ['planifie', 'reporte'],
                'terminer' => ['planifie', 'encours'],
                'reporter' => ['planifie'],
                'annuler' => ['planifie', 'reporte', 'encours'],
            ][$nom], true))
            ->requiresConfirmation($confirmer !== null)->modalDescription($confirmer)
            ->action(function (Fixture $f) use ($valeur) {
                $f->update(['statut' => $valeur]);
                Notification::make()->success()->title('Match '.mb_strtolower(StatutFixture::from($valeur)->label()).'.')->send();
            });

        return [
            Action::make('feuille')->label(fn (Fixture $f) => $f->statut?->value === 'termine' ? 'Feuille' : 'Score')
                ->icon(Heroicon::OutlinedPencilSquare)->button()
                ->color(fn (Fixture $f) => $f->statut?->value === 'termine' ? 'gray' : 'primary')
                ->visible(fn (Fixture $f) => in_array($f->statut?->value, ['planifie', 'encours', 'termine'], true))
                ->url(fn (Fixture $f) => static::getUrl('feuille', ['record' => $f])),
            ActionGroup::make([
                $statut('demarrer', 'Démarrer le match', 'encours', Heroicon::OutlinedPlay),
                $statut('terminer', 'Terminer le match', 'termine', Heroicon::OutlinedFlag, 'Le score affiché devient le résultat final et compte au classement.'),
                $statut('reporter', 'Reporter', 'reporte', Heroicon::OutlinedClock),
                $statut('annuler', 'Annuler le match', 'annule', Heroicon::OutlinedXCircle, 'Le match ne comptera pas au classement.'),
                static::actionForfait(),
                static::actionAnnulerForfait(),
                EditAction::make()->label('Modifier (date, terrain, image…)'),
                Action::make('voirSite')->label('Voir sur le site')->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->visible(fn (Fixture $f) => $f->tournoi?->estPublic())
                    ->url(fn (Fixture $f) => route('tournois.match', [$f->tournoi, $f->id]), shouldOpenInNewTab: true),
                DeleteAction::make()->label('Supprimer'),
            ]),
        ];
    }

    /** Forfait d'une équipe ou des deux, avec vainqueur à désigner (facultatif, obligatoire si le match exige un vainqueur). */
    public static function actionForfait(?\Closure $match = null): Action
    {
        $m = fn (?Fixture $f = null) => $match ? $match() : $f;

        return Action::make('forfait')->label('Déclarer un forfait')->icon(Heroicon::OutlinedFlag)->color('danger')
            ->visible(fn (?Fixture $record = null) => ($f = $m($record)) && $f->equipe_domicile_id && $f->equipe_exterieur_id && ! $f->forfait
                && in_array($f->statut?->value, ['planifie', 'encours', 'reporte'], true))
            ->modalDescription(fn (?Fixture $record = null) => 'Selon le règlement, l’équipe forfait perd '.(($m($record))->tournoi?->score_forfait ?? 3).'-0. Le classement et le tableau sont mis à jour.')
            ->modalSubmitActionLabel('Enregistrer le forfait')
            ->schema(fn (?Fixture $record = null) => [
                Radio::make('qui')->label('Qui déclare forfait ?')->required()->live()->options([
                    'domicile' => ($m($record))->equipeDomicile?->nom ?? 'Équipe à domicile',
                    'exterieur' => ($m($record))->equipeExterieur?->nom ?? 'Équipe à l’extérieur',
                    'double' => 'Les deux équipes (double forfait)',
                ]),
                Select::make('vainqueur')->label('Vainqueur désigné par l’organisation')
                    ->visible(fn (Get $get) => $get('qui') === 'double')
                    ->required(fn () => ($m($record))->exigeVainqueur())
                    ->helperText(fn () => ($m($record))->exigeVainqueur() ? 'Obligatoire : ce match doit avoir un vainqueur.' : 'Facultatif : sans vainqueur, les deux équipes perdent (0 point).')
                    ->options(fn () => array_filter([($f = $m($record))->equipe_domicile_id => $f->equipeDomicile?->nom, $f->equipe_exterieur_id => $f->equipeExterieur?->nom])),
            ])
            ->action(function (array $data, ?Fixture $record = null) use ($m) {
                $f = $m($record);
                app(ForfaitService::class)->declarer($f, $data['qui'], ($data['vainqueur'] ?? null) ? (int) $data['vainqueur'] : null);
                Notification::make()->success()->title($f->fresh()->texteForfait().' enregistré.')->send();
            });
    }

    public static function actionAnnulerForfait(?\Closure $match = null): Action
    {
        $m = fn (?Fixture $f = null) => $match ? $match() : $f;

        return Action::make('annulerForfait')->label('Annuler le forfait')->icon(Heroicon::OutlinedArrowUturnLeft)->color('gray')
            ->visible(fn (?Fixture $record = null) => (bool) $m($record)?->forfait)->requiresConfirmation()
            ->modalDescription('Le match redevient « à venir », sans score.')
            ->action(function (?Fixture $record = null) use ($m) {
                app(ForfaitService::class)->annuler($m($record));
                Notification::make()->success()->title('Forfait annulé.')->send();
            });
    }

    /** Formulaire de la programmation en masse (période, jours de match, heures). */
    public static function champsProgrammation(): array
    {
        return [
            Grid::make(2)->schema([
                DatePicker::make('du')->label('Du')->required()->native(false)->displayFormat('d/m/Y')->default(now()->toDateString()),
                DatePicker::make('au')->label('Au')->required()->native(false)->displayFormat('d/m/Y')->default(now()->addWeeks(2)->toDateString()),
            ]),
            CheckboxList::make('jours')->label('Jours de match')->required()->columns(4)->gridDirection('row')->default([6, 7])
                ->options([1 => 'Lundi', 2 => 'Mardi', 3 => 'Mercredi', 4 => 'Jeudi', 5 => 'Vendredi', 6 => 'Samedi', 7 => 'Dimanche']),
            TagsInput::make('heures')->label('Heures des matchs')->required()->default(['15:00', '17:00'])->placeholder('Ajouter une heure (ex. 16:30)')
                ->helperText('Plusieurs heures = plusieurs matchs le même jour. Format 15:00.'),
            TextInput::make('terrain')->label('Terrain (facultatif)')->maxLength(120),
            Toggle::make('un_par_jour')->label('Une équipe ne joue pas deux fois le même jour')->default(true),
        ];
    }

    public static function programmer(Collection $matchs, array $data): void
    {
        $r = app(ProgrammationService::class)->programmer($matchs, $data['du'], $data['au'], $data['jours'], $data['heures'],
            $data['terrain'] ?? null, (bool) ($data['un_par_jour'] ?? true));
        $n = Notification::make()->title($r['programmes'].' match'.($r['programmes'] > 1 ? 's programmés' : ' programmé').'.');
        $r['restants'] ? $n->warning()->body($r['restants'].' match(s) sans créneau : allongez la période ou ajoutez des heures.')->send() : $n->success()->send();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['equipeDomicile', 'equipeExterieur', 'poule', 'phase', 'tournoi']))
            ->defaultSort(fn (Builder $query) => $query
                ->orderByRaw("case statut when 'encours' then 0 when 'planifie' then 1 when 'reporte' then 2 else 3 end")
                ->orderByRaw("case when statut in ('planifie','reporte','encours') then date_planifie end asc")
                ->orderByDesc('date_planifie'))
            ->columns(static::colonnes(true))
            ->filters([
                FiltreTournoi::make(),
                SelectFilter::make('phase_id')->label('Phase')->relationship('phase', 'nom', fn (Builder $query) => $query->when(TournoiCourant::id(), fn ($q, $id) => $q->where('tournoi_id', $id))),
                SelectFilter::make('poule_id')->label('Poule')->relationship('poule', 'nom', fn (Builder $query) => $query->when(TournoiCourant::id(), fn ($q, $id) => $q->where('tournoi_id', $id))),
            ])
            ->recordUrl(fn (Fixture $f) => static::getUrl('feuille', ['record' => $f]))
            ->recordActions(static::actions())
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('programmer')->label('Programmer (dates et heures)')->icon(Heroicon::OutlinedCalendarDays)
                        ->modalDescription('Les matchs cochés reçoivent une date et une heure, du premier au dernier jour, seulement les jours de match, aux heures indiquées.')
                        ->schema(static::champsProgrammation())->modalSubmitActionLabel('Programmer')
                        ->action(fn (Collection $records, array $data) => static::programmer($records, $data))->deselectRecordsAfterCompletion(),
                    BulkAction::make('prevenir')->label('Envoyer le programme aux présidents')->icon(Heroicon::OutlinedEnvelope)
                        ->requiresConfirmation()->modalDescription('Chaque président des équipes concernées reçoit par e-mail les matchs cochés de son équipe (adversaire, date, heure, terrain).')
                        ->action(function (Collection $records) {
                            $r = app(Notifications::class)->matchs($records->load(['equipeDomicile', 'equipeExterieur']), 'Programme de vos matchs');
                            Notification::make()->{$r['echecs'] ? 'warning' : 'success'}()->title($r['envoyes'].' e-mail(s) envoyé(s)'.($r['echecs'] ? ', '.$r['echecs'].' échec(s) (voir le journal des e-mails)' : '').'.')->send();
                        })->deselectRecordsAfterCompletion(),
                    BulkAction::make('publier')->label('Afficher sur le site')->icon(Heroicon::OutlinedEye)
                        ->action(function (Collection $records) {
                            Fixture::whereKey($records->modelKeys())->update(['est_publie' => true]);
                            Notification::make()->success()->title($records->count().' match(s) affiché(s) sur le site.')->send();
                        })->deselectRecordsAfterCompletion(),
                    BulkAction::make('masquer')->label('Rendre privés (masqués du site)')->icon(Heroicon::OutlinedEyeSlash)
                        ->action(function (Collection $records) {
                            Fixture::whereKey($records->modelKeys())->update(['est_publie' => false]);
                            Notification::make()->success()->title($records->count().' match(s) rendu(s) privé(s).')->send();
                        })->deselectRecordsAfterCompletion(),
                    DeleteBulkAction::make()->label('Supprimer')
                        ->modalDescription('Les matchs cochés sont supprimés avec leurs buts et cartons. Les classements sont recalculés.'),
                ]),
            ])
            ->poll('60s')
            ->emptyStateHeading('Aucun match dans cette liste')
            ->emptyStateDescription('Les matchs de poule se créent en une fois depuis « Poules et tirage » → « Générer les matchs ».');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFixtures::route('/'),
            'create' => CreateFixture::route('/create'),
            'edit' => EditFixture::route('/{record}/edit'),
            'feuille' => FeuilleMatch::route('/{record}/feuille'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        $n = Fixture::where('statut', 'encours')->count();

        return $n ? $n.' en direct' : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'success';
    }
}
