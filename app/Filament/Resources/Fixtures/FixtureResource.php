<?php

namespace App\Filament\Resources\Fixtures;

use App\Enums\StatutFixture;
use App\Filament\Resources\Fixtures\Pages\CreateFixture;
use App\Filament\Resources\Fixtures\Pages\EditFixture;
use App\Filament\Resources\Fixtures\Pages\FeuilleMatch;
use App\Filament\Resources\Fixtures\Pages\ListFixtures;
use App\Filament\Support\FiltreTournoi;
use App\Models\Equipe;
use App\Models\Fixture;
use App\Models\Phase;
use App\Models\Poule;
use App\Support\TournoiCourant;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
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

    public static function getRecordTitle(?\Illuminate\Database\Eloquent\Model $record): string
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
                DateTimePicker::make('date_planifie')->label('Date et heure')->native(false)->seconds(false)->displayFormat('d/m/Y H:i')->required(),
                TextInput::make('terrain')->label('Terrain')->maxLength(120)->placeholder('Ex. : Stade municipal de Toumodi'),
                Select::make('arbitre_id')->label('Arbitre')->relationship('arbitre', 'nom')->preload()->searchable(),
                Select::make('statut')->options(StatutFixture::class)->default(StatutFixture::Planifier->value)->required()->native(false),
            ]),
            Section::make('Image du match')->columnSpan(['lg' => 1])->schema([
                FileUpload::make('image')->label('Affiche ou photo')->image()->disk('public')->directory('matchs')
                    ->imageEditor()->automaticallyResizeImagesToWidth('1600')->maxSize(4096)
                    ->helperText('Affichée sur la fiche du match et en fond du tableau des scores sur le site.'),
            ]),
        ]);
    }

    public static function colonnes(bool $avecTournoi = false): array
    {
        return array_values(array_filter([
            ImageColumn::make('image')->label('')->disk('public')->imageHeight(36)->imageWidth(56)->toggleable(),
            TextColumn::make('date_planifie')->label('Quand')->sortable()
                ->formatStateUsing(fn ($state) => $state?->translatedFormat('D j M'))
                ->description(fn (Fixture $f) => ($f->date_planifie?->format('H\hi') ?? '').($f->num_match ? ' · n° '.$f->num_match : '')),
            TextColumn::make('rencontre')->label('Rencontre')->weight('semibold')
                ->state(function (Fixture $f) {
                    $score = $f->score_domicile !== null && in_array($f->statut?->value, ['encours', 'termine'], true)
                        ? '  '.$f->score_domicile.' – '.$f->score_exterieur.'  ' : '  contre  ';

                    return ($f->equipeDomicile?->nom ?? 'À définir').$score.($f->equipeExterieur?->nom ?? 'À définir');
                })
                ->description(fn (Fixture $f) => trim(($f->poule?->nom ?? $f->phase?->nom ?? '').($f->terrain ? ' · '.$f->terrain : ''), ' ·'))
                ->searchable(query: fn (Builder $q, string $s) => $q->where(fn ($q) => $q->whereHas('equipeDomicile', fn ($e) => $e->where('nom', 'like', "%$s%"))
                    ->orWhereHas('equipeExterieur', fn ($e) => $e->where('nom', 'like', "%$s%")))),
            $avecTournoi ? TextColumn::make('tournoi.nom')->label('Tournoi')->toggleable(isToggledHiddenByDefault: true) : null,
            TextColumn::make('statut')->badge(),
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
                EditAction::make()->label('Modifier (date, terrain, image…)'),
                Action::make('voirSite')->label('Voir sur le site')->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->visible(fn (Fixture $f) => $f->tournoi?->estPublic())
                    ->url(fn (Fixture $f) => route('tournois.match', [$f->tournoi, $f->id]), shouldOpenInNewTab: true),
                DeleteAction::make()->label('Supprimer'),
            ]),
        ];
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
