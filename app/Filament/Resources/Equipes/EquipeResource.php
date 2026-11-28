<?php

namespace App\Filament\Resources\Equipes;

use App\Enums\StatutEquipe;
use App\Filament\Resources\Equipes\Pages\CreateEquipe;
use App\Filament\Resources\Equipes\Pages\EditEquipe;
use App\Filament\Resources\Equipes\Pages\ListEquipes;
use App\Filament\Resources\Equipes\Pages\ViewEquipe;
use App\Filament\Resources\Equipes\RelationManagers\JoueursRelationManager;
use App\Filament\Support\FiltreTournoi;
use App\Models\Equipe;
use App\Support\TournoiCourant;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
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
                Select::make('ville_id')->label('Ville ou village')->relationship('ville', 'nom')->required()->preload()->searchable(),
                Select::make('president_id')->label('Président (compte)')->relationship('userPresident', 'name')->searchable()->preload()
                    ->helperText('Le compte qui gère l’équipe sur le site (facultatif).'),
                Select::make('poule_id')->label('Poule')->relationship('poule', 'nom', fn (Builder $q, $get) => $q->where('tournoi_id', $get('tournoi_id')))
                    ->helperText('Se règle aussi depuis « Poules et tirage ».'),
                Select::make('statut')->options(StatutEquipe::class)->default(StatutEquipe::Approuve->value)->required()->native(false),
                FileUpload::make('logo')->image()->avatar()->disk('public')->directory('logos/equipes')->maxSize(2048),
            ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(['sm' => 2, 'lg' => 4])->schema([
                ImageEntry::make('logo')->label('')->disk('public')->circular()->imageSize(72)->defaultImageUrl(fn (Equipe $record) => \App\Support\Avatar::url($record->nom)),
                TextEntry::make('tournoi.nom')->label('Tournoi'),
                TextEntry::make('statut')->badge(),
                TextEntry::make('poule.nom')->label('Poule')->placeholder('Pas encore placée'),
                TextEntry::make('userPresident.name')->label('Président')->placeholder('—'),
                TextEntry::make('userPresident.email')->label('Contact')->placeholder('—')->copyable(),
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
                ->defaultImageUrl(fn (Equipe $e) => \App\Support\Avatar::url($e->nom))->extraImgAttributes(['loading' => 'lazy']),
            TextColumn::make('nom')->searchable()->sortable()->weight('semibold')
                ->description(fn (Equipe $e) => trim(($e->userPresident?->name ?? 'Sans président').' · '.($e->ville?->nom ?? '—'))),
            $avecTournoi ? TextColumn::make('tournoi.nom')->label('Tournoi')->toggleable() : null,
            TextColumn::make('poule.nom')->label('Poule')->placeholder('—'),
            TextColumn::make('joueurs_count')->label('Joueurs')->counts('joueurs'),
            TextColumn::make('paiement')->label('Paiement')->badge()
                ->state(fn (Equipe $e) => $e->paiements->sortByDesc('id')->first()?->statut)->placeholder('—'),
            TextColumn::make('statut')->badge()->sortable(),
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
            ActionGroup::make([
                Action::make('refuser')->label('Refuser l’inscription')->icon(Heroicon::OutlinedXCircle)->color('danger')
                    ->visible(fn (Equipe $e) => $e->statut !== StatutEquipe::Rejete)->requiresConfirmation()
                    ->action(function (Equipe $e) {
                        $e->update(['statut' => StatutEquipe::Rejete]);
                        Notification::make()->warning()->title($e->nom.' est refusée.')->send();
                    }),
                Action::make('attente')->label('Remettre à valider')->icon(Heroicon::OutlinedClock)
                    ->visible(fn (Equipe $e) => $e->statut !== StatutEquipe::EnAttente)
                    ->action(fn (Equipe $e) => $e->update(['statut' => StatutEquipe::EnAttente])),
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
            ])
            ->recordUrl(fn (Equipe $e) => static::getUrl('view', ['record' => $e]))
            ->recordActions(static::actionsDecision())
            ->toolbarActions([
                BulkAction::make('inscrireLot')->label('Inscrire la sélection')->icon(Heroicon::OutlinedCheckBadge)->requiresConfirmation()
                    ->action(fn (Collection $records) => $records->each->update(['statut' => StatutEquipe::Approuve]))->deselectRecordsAfterCompletion(),
            ])
            ->emptyStateHeading('Aucune équipe')
            ->emptyStateDescription('Les équipes s’inscrivent en ligne quand le tournoi a ses inscriptions ouvertes, ou vous pouvez les inscrire ici.');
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
        $n = Equipe::where('statut', 'en_attente')->count();

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Inscriptions à valider';
    }
}
