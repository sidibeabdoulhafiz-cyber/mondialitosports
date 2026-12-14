<?php

namespace App\Filament\Resources\Equipes;

use App\Enums\StatutEquipe;
use App\Filament\Resources\Equipes\Pages\CreateEquipe;
use App\Filament\Resources\Equipes\Pages\EditEquipe;
use App\Filament\Resources\Equipes\Pages\ListEquipes;
use App\Filament\Resources\Equipes\Pages\ViewEquipe;
use App\Filament\Resources\Equipes\RelationManagers\JoueursRelationManager;
use App\Filament\Support\ChampImage;
use App\Filament\Support\ChampVille;
use App\Filament\Support\ColonnesDates;
use App\Filament\Support\FiltrePeriode;
use App\Filament\Support\FiltreTournoi;
use App\Models\Entraineur;
use App\Models\Equipe;
use App\Models\Tournoi;
use App\Services\Carrieres;
use App\Support\Avatar;
use App\Support\TournoiCourant;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use UnitEnum;

class EquipeResource extends Resource
{
    protected static ?string $model = Equipe::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Compétition';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'équipe';

    protected static ?string $pluralModelLabel = 'équipes';

    protected static ?string $recordTitleAttribute = 'nom';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Équipe')->columns(2)->schema([
                TextInput::make('nom')->required()->maxLength(120)->columnSpanFull(),
                Select::make('tournoi_id')->label('Tournoi')->relationship('tournoi', 'nom')->required()->preload()->searchable()
                    ->default(fn () => TournoiCourant::id())->live(),
                ChampVille::make()->required(),
                Select::make('president_id')->label('Président (compte)')->relationship('userPresident', 'name')->searchable()->preload()
                    ->helperText('Le compte qui gère l’équipe sur le site (facultatif).'),
                Select::make('club_id')->label('Club (historique)')->relationship('club', 'nom')->searchable()->preload()
                    ->helperText('Relie cette inscription aux participations précédentes de la même équipe. Rempli automatiquement (même président, même nom).'),
                Select::make('entraineur_id')->label('Entraîneur')->relationship('entraineur', 'nom')
                    ->getOptionLabelFromRecordUsing(fn (Entraineur $e) => $e->nomComplet())->searchable(['nom', 'prenom'])->preload()
                    ->createOptionForm([TextInput::make('prenom')->label('Prénom')->maxLength(60), TextInput::make('nom')->label('Nom')->required()->maxLength(60)])
                    ->createOptionUsing(fn (array $data) => Entraineur::create(['prenom' => (string) ($data['prenom'] ?? ''), 'nom' => $data['nom'],
                        'cle' => Carrieres::cle($data['nom'], $data['prenom'] ?? ''), 'ajoute_par' => auth()->id(),
                        'slug' => Str::slug(($data['prenom'] ?? '').' '.$data['nom']).'-'.Str::lower(Str::random(4))])->id),
                Select::make('poule_id')->label('Poule')->relationship('poule', 'nom', fn (Builder $query, $get) => $query->where('tournoi_id', $get('tournoi_id')))
                    // Poule complète selon le règlement (équipes par poule) : impossible d'y ajouter une équipe
                    ->disableOptionWhen(fn ($value, $get, ?Equipe $record) => (int) $value !== (int) $record?->poule_id
                        && ($max = (int) Tournoi::find($get('tournoi_id'))?->max_equipe_poule) > 0
                        && Equipe::where('poule_id', (int) $value)->count() >= $max)
                    ->helperText('Les poules complètes (selon le nombre d’équipes par poule du tournoi) ne peuvent pas recevoir d’équipe.')
                    ->helperText('Se règle aussi depuis « Poules et tirage ».'),
                Select::make('statut')->options(StatutEquipe::class)->default(StatutEquipe::Approuve->value)->required()->native(false),
                TextInput::make('tete_de_serie')->label('Tête de série (élimination directe)')->numeric()->integer()->minValue(1)->maxValue(64)
                    ->helperText('1 = meilleure équipe. Les têtes de série les mieux classées sont exemptées du premier tour s’il manque des équipes ; les autres équipes sont tirées au sort.')
                    ->visible(fn ($get) => (bool) Tournoi::find($get('tournoi_id'))?->estElimination()),
                ChampImage::carre('logo', 'logos/equipes'),
            ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(['sm' => 2, 'lg' => 4])->schema([
                ImageEntry::make('logo')->label('')->disk('public')->circular()->imageSize(72)->defaultImageUrl(fn (Equipe $record) => Avatar::url($record->nom)),
                TextEntry::make('tournoi.nom')->label('Tournoi'),
                TextEntry::make('statut')->badge(),
                TextEntry::make('created_at')->label('Inscrite le')->dateTime('d/m/Y à H:i'),
                TextEntry::make('updated_at')->label('Dernière modification')->dateTime('d/m/Y à H:i'),
                TextEntry::make('poule.nom')->label('Poule')->placeholder('Pas encore placée'),
                TextEntry::make('userPresident.name')->label('Président')->placeholder('-'),
                TextEntry::make('userPresident.email')->label('Contact')->placeholder('-')->copyable(),
                TextEntry::make('ville.nom')->label('Ville'),
                TextEntry::make('paiement')->label('Paiement de l’inscription')->state(fn (Equipe $e) => $e->paiements()->latest('id')->first()?->statut?->label() ?? 'Aucun'),
            ]),
        ]);
    }

    /** Colonnes communes (liste des équipes et onglet Équipes d'un tournoi). */
    public static function colonnes(bool $avecTournoi = true): array
    {
        return array_values(array_filter([
            ImageColumn::make('logo')->label('')->disk('public')->circular()->imageSize(36)
                ->defaultImageUrl(fn (Equipe $e) => Avatar::url($e->nom))->extraImgAttributes(['loading' => 'lazy']),
            TextColumn::make('nom')->searchable()->sortable()->weight('semibold')
                ->description(fn (Equipe $e) => trim(($e->userPresident?->name ?? 'Sans président').' · '.($e->ville?->nom ?? '-'))),
            $avecTournoi ? TextColumn::make('tournoi.nom')->label('Tournoi')->toggleable() : null,
            TextColumn::make('poule.nom')->label('Poule')->placeholder('-'),
            TextColumn::make('joueurs_count')->label('Joueurs')->counts('joueurs'),
            TextColumn::make('paiement')->label('Paiement')->badge()
                ->state(fn (Equipe $e) => $e->paiements->sortByDesc('id')->first()?->statut)->placeholder('-'),
            TextColumn::make('statut')->badge()->sortable(),
            TextColumn::make('deverrouillage_demande_at')->label('Demande exceptionnelle')->badge()->color('warning')
                ->formatStateUsing(fn ($state) => 'Le '.$state?->format('d/m'))->description(fn (Equipe $e) => $e->deverrouillage_motif)
                ->placeholder('-')->wrap()->toggleable(),
            ...ColonnesDates::make('Inscrite le'),
        ]));
    }

    /** Actions de décision sur une inscription (Inscrire / Refuser / Remettre en attente). */
    public static function actionsDecision(): array
    {
        $paiementNonValide = fn (Equipe $e) => ($p = $e->paiements->sortByDesc('id')->first()) && $p->statut->value !== 'valide';

        return [
            Action::make('inscrire')->label('Inscrire')->icon(Heroicon::OutlinedCheckBadge)->color('success')->button()
                ->visible(fn (Equipe $e) => $e->statut !== StatutEquipe::Approuve)
                ->requiresConfirmation(fn (Equipe $e) => $paiementNonValide($e))
                ->modalHeading('Inscrire cette équipe ?')->modalDescription('Le paiement de l’inscription n’est pas validé. Inscrire quand même (paiement en espèces, exonération…) ?')
                ->action(function (Equipe $e) {
                    $e->update(['statut' => StatutEquipe::Approuve]);
                    Notification::make()->success()->title($e->nom.' est inscrite.')->send();
                }),
            Action::make('accorderModif')->label('Accorder la modification')->icon(Heroicon::OutlinedLockOpen)->color('warning')->button()
                ->visible(fn (Equipe $e) => $e->deverrouillage_demande_at !== null)
                ->modalHeading(fn (Equipe $e) => 'Demande de '.$e->nom)
                ->modalDescription(fn (Equipe $e) => 'Tournoi fermé. Le président demande : « '.$e->deverrouillage_motif.' »')
                ->schema([
                    Select::make('jours')->label('Durée de l’autorisation')->options([1 => '24 heures', 3 => '3 jours', 7 => '7 jours'])->default(3)->required()->native(false),
                ])
                ->extraModalFooterActions(fn (Action $action) => [
                    $action->makeModalSubmitAction('refuserModif', ['refus' => true])->label('Refuser')->color('danger'),
                ])
                ->action(function (Equipe $e, array $data, array $arguments) {
                    $s = app(\App\Services\EffectifService::class);
                    if ($arguments['refus'] ?? false) {
                        $s->refuserDeverrouillage($e, 'Demande refusée par l’équipe de modération.');
                        Notification::make()->warning()->title('Demande de '.$e->nom.' refusée.')->send();

                        return;
                    }
                    $s->accorderDeverrouillage($e, (int) $data['jours']);
                    Notification::make()->success()->title($e->nom.' peut modifier ses joueurs jusqu’au '.$e->deverrouille_jusqu_au->translatedFormat('j F').'.')->send();
                }),
            ActionGroup::make([
                Action::make('ouvrirModif')->label('Autoriser des modifications')->icon(Heroicon::OutlinedLockOpen)
                    ->visible(fn (Equipe $e) => $e->tournoiFerme() && ! $e->deverrouillage_demande_at && ! $e->estDeverrouillee())
                    ->modalDescription('Le tournoi est fermé : le président ne peut plus modifier ses joueurs ni ses licences. Autorisez-le pour une durée limitée.')
                    ->schema([
                        Select::make('jours')->label('Durée')->options([1 => '24 heures', 3 => '3 jours', 7 => '7 jours'])->default(1)->required()->native(false),
                    ])
                    ->action(fn (Equipe $e, array $data) => app(\App\Services\EffectifService::class)->accorderDeverrouillage($e, (int) $data['jours'])),
                Action::make('fermerModif')->label('Retirer l’autorisation')->icon(Heroicon::OutlinedLockClosed)
                    ->visible(fn (Equipe $e) => $e->estDeverrouillee())->requiresConfirmation()
                    ->action(fn (Equipe $e) => $e->forceFill(['deverrouille_jusqu_au' => null])->save()),
                Action::make('refuser')->label('Refuser l’inscription')->icon(Heroicon::OutlinedXCircle)->color('danger')
                    ->visible(fn (Equipe $e) => $e->statut !== StatutEquipe::Rejete)->requiresConfirmation()
                    ->action(function (Equipe $e) {
                        $e->update(['statut' => StatutEquipe::Rejete]);
                        Notification::make()->warning()->title($e->nom.' est refusée.')->send();
                    }),
                Action::make('disqualifier')->label('Disqualifier')->icon(Heroicon::OutlinedNoSymbol)->color('danger')
                    ->visible(fn (Equipe $e) => $e->statut === StatutEquipe::Approuve)->requiresConfirmation()
                    ->modalDescription('L’équipe ne joue plus et son effectif est figé. Ses joueurs peuvent alors être recrutés par une autre équipe (« mercenaires »), selon les règles du tournoi.')
                    ->action(function (Equipe $e) {
                        $e->update(['statut' => StatutEquipe::Disqualifiee]);
                        Notification::make()->warning()->title($e->nom.' est disqualifiée.')->send();
                    }),
                Action::make('attente')->label('Remettre à valider')->icon(Heroicon::OutlinedClock)
                    ->visible(fn (Equipe $e) => $e->statut !== StatutEquipe::EnAttente)
                    ->action(fn (Equipe $e) => $e->update(['statut' => StatutEquipe::EnAttente])),
                Action::make('telechargerLogo')->label('Télécharger le logo')->icon(Heroicon::OutlinedArrowDownTray)
                    ->visible(fn (Equipe $e) => $e->logo && Storage::disk('public')->exists($e->logo))
                    ->action(fn (Equipe $e) => Storage::disk('public')->download($e->logo, static::nomFichierLogo($e))),
                ViewAction::make()->label('Fiche et joueurs')->url(fn (Equipe $e) => static::getUrl('view', ['record' => $e])),
                EditAction::make()->label('Modifier')->url(fn (Equipe $e) => static::getUrl('edit', ['record' => $e])),
                DeleteAction::make()->label('Supprimer')
                    ->visible(fn (Equipe $e) => ! $e->fixturesDomicile()->exists() && ! $e->fixturesExterieur()->exists())
                    ->modalDescription('L’équipe et ses joueurs seront supprimés. Une équipe qui a déjà joué ne peut pas l’être.'),
            ]),
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['tournoi', 'ville', 'userPresident', 'poule', 'paiements']))
            ->defaultSort(fn (Builder $query) => $query->orderByRaw("case statut when 'en_attente' then 0 when 'approuve' then 1 else 2 end")->orderBy('nom'))
            ->columns(static::colonnes())
            ->filters([
                FiltreTournoi::make(),
                SelectFilter::make('statut')->options(StatutEquipe::class),
                \Filament\Tables\Filters\Filter::make('demandes')->label('Demandes exceptionnelles')->query(fn (Builder $q) => $q->whereNotNull('deverrouillage_demande_at')),
                FiltrePeriode::make('created_at', 'Inscription'),
            ])
            ->recordUrl(fn (Equipe $e) => static::getUrl('view', ['record' => $e]))
            ->recordActions(static::actionsDecision())
            ->toolbarActions([
                BulkAction::make('logosLot')->label('Télécharger les logos')->icon(Heroicon::OutlinedArrowDownTray)
                    ->action(fn (Collection $records) => static::telechargerLogos($records))->deselectRecordsAfterCompletion(),
                BulkAction::make('inscrireLot')->label('Inscrire la sélection')->icon(Heroicon::OutlinedCheckBadge)->requiresConfirmation()
                    ->action(fn (Collection $records) => $records->each->update(['statut' => StatutEquipe::Approuve]))->deselectRecordsAfterCompletion(),
            ])
            ->emptyStateHeading('Aucune équipe')
            ->emptyStateDescription('Les équipes s’inscrivent en ligne quand le tournoi a ses inscriptions ouvertes, ou vous pouvez les inscrire ici.');
    }

    public static function nomFichierLogo(Equipe $e): string
    {
        return 'logo-'.Str::slug($e->nom).'.'.strtolower(pathinfo($e->logo, PATHINFO_EXTENSION) ?: 'png');
    }

    /** Logos des équipes cochées, réunis dans un fichier .zip (ou le logo seul s'il n'y en a qu'un). */
    public static function telechargerLogos(Collection $equipes)
    {
        $disque = Storage::disk('public');
        $avecLogo = $equipes->filter(fn (Equipe $e) => $e->logo && $disque->exists($e->logo));
        if ($avecLogo->isEmpty()) {
            Notification::make()->warning()->title('Aucune des équipes cochées n’a de logo.')->send();

            return null;
        }
        if ($avecLogo->count() === 1) {
            $e = $avecLogo->first();

            return $disque->download($e->logo, static::nomFichierLogo($e));
        }
        if (! class_exists(\ZipArchive::class)) {
            Notification::make()->danger()->title('L’extension PHP « zip » est désactivée : téléchargez les logos un par un.')->send();

            return null;
        }
        $chemin = tempnam(sys_get_temp_dir(), 'logos').'.zip';
        $zip = new \ZipArchive;
        $zip->open($chemin, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        $noms = [];
        foreach ($avecLogo as $e) {
            $nom = static::nomFichierLogo($e);
            $noms[$nom] = ($noms[$nom] ?? 0) + 1;
            $zip->addFile($disque->path($e->logo), $noms[$nom] > 1 ? pathinfo($nom, PATHINFO_FILENAME).'-'.$noms[$nom].'.'.pathinfo($nom, PATHINFO_EXTENSION) : $nom);
        }
        $zip->close();

        return response()->download($chemin, 'logos-equipes-'.now()->format('Y-m-d').'.zip')->deleteFileAfterSend();
    }

    public static function getRelations(): array
    {
        return [JoueursRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEquipes::route('/'),
            'create' => CreateEquipe::route('/create'),
            'view' => ViewEquipe::route('/{record}'),
            'edit' => EditEquipe::route('/{record}/edit'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        $n = Equipe::where('statut', 'en_attente')->count() + Equipe::whereNotNull('deverrouillage_demande_at')->count();

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Inscriptions à valider et demandes exceptionnelles des présidents';
    }
}
