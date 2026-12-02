<?php

namespace App\Filament\Resources\Joueurs;

use App\Filament\Resources\Joueurs\Pages\CreateJoueur;
use App\Filament\Resources\Joueurs\Pages\EditJoueur;
use App\Filament\Resources\Joueurs\Pages\ListJoueurs;
use App\Filament\Resources\Joueurs\Pages\ViewJoueur;
use App\Filament\Support\ChampImage;
use App\Filament\Support\ColonnesDates;
use App\Filament\Support\FiltreTournoi;
use App\Models\Joueur;
use App\Services\EffectifService;
use App\Support\Avatar;
use App\Support\TournoiCourant;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class JoueurResource extends Resource
{
    protected static ?string $model = Joueur::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUser;

    protected static string|UnitEnum|null $navigationGroup = 'Compétition';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'joueur';

    protected static ?string $pluralModelLabel = 'joueurs';

    /** Pastille du menu : demandes de retrait envoyées par les présidents. */
    public static function getNavigationBadge(): ?string
    {
        $n = Joueur::whereNotNull('retrait_demande_at')->count();

        return $n > 0 ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Demandes de retrait de joueurs à traiter';
    }

    public static function getRecordTitle(?Model $record): string
    {
        return $record ? trim($record->prenom.' '.$record->nom) : 'Joueur';
    }

    public static function form(Schema $schema, bool $avecEquipe = true): Schema
    {
        return $schema->components([
            Section::make('Identité')->columns(2)->schema(array_values(array_filter([
                TextInput::make('prenom')->label('Prénom')->required()->maxLength(80),
                TextInput::make('nom')->required()->maxLength(80),
                $avecEquipe ? Select::make('equipe_id')->label('Équipe')
                    // Toutes les équipes, celles du tournoi en cours de gestion d'abord ; le tournoi est indiqué pour lever les doublons de noms
                    ->relationship('equipe', 'nom', fn (Builder $query) => $query->with('tournoi:id,nom')
                        ->when(TournoiCourant::id(), fn ($q, $id) => $q->orderByRaw('tournoi_id = ? desc', [$id]))->orderBy('nom'))
                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->nom.($record->tournoi ? ' · '.$record->tournoi->nom : ''))
                    ->default(fn () => request()->integer('equipe') ?: null)
                    ->required()->searchable(['nom'])->preload() : null,
                Select::make('poste_id')->label('Poste')->relationship('poste', 'nom')->preload(),
                TextInput::make('dorsard')->label('Numéro de maillot')->numeric()->minValue(0)->maxValue(99),
                DatePicker::make('date_naissance')->label('Date de naissance')->native(false)->displayFormat('d/m/Y')->maxDate(now()),
                TextInput::make('taille')->label('Taille')->numeric()->suffix('cm'),
                TextInput::make('poids')->label('Poids')->numeric()->suffix('kg'),
                Toggle::make('est_actif')->label('Joueur actif')->default(true)->helperText('Un joueur inactif n’apparaît plus dans l’effectif public.'),
                ChampImage::carre('photo', 'joueurs'),
            ]))),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(['sm' => 2, 'lg' => 4])->schema([
                ImageEntry::make('photo')->label('')->disk('public')->circular()->imageSize(88)
                    ->defaultImageUrl(fn (Joueur $record) => Avatar::url($record->prenom.' '.$record->nom)),
                TextEntry::make('equipe.nom')->label('Équipe'),
                TextEntry::make('equipe.tournoi.nom')->label('Tournoi'),
                TextEntry::make('poste.nom')->label('Poste')->placeholder('-'),
                TextEntry::make('dorsard')->label('Maillot')->prefix('n° ')->placeholder('-'),
                TextEntry::make('date_naissance')->label('Né le')->date('d/m/Y')->placeholder('-'),
                TextEntry::make('est_actif')->label('Statut')->badge()->formatStateUsing(fn ($state) => $state ? 'Actif' : 'Inactif')->color(fn ($state) => $state ? 'success' : 'gray'),
            ]),
            Section::make('Statistiques')->columns(['sm' => 2, 'lg' => 4])->schema([
                TextEntry::make('buts')->label('Buts')->state(fn (Joueur $j) => $j->buts()->where('type', '!=', 'csc')->count()),
                TextEntry::make('jaunes')->label('Cartons jaunes')->state(fn (Joueur $j) => $j->cartons()->where('type', 'jaune')->count()),
                TextEntry::make('rouges')->label('Cartons rouges')->state(fn (Joueur $j) => $j->cartons()->whereIn('type', ['rouge', 'jaune_rouge'])->count()),
                TextEntry::make('licence')->label('Licence')->state(fn (Joueur $j) => $j->licences()->latest('id')->first()?->numero_licence ?? 'Aucune')
                    ->url(fn (Joueur $j) => ($l = $j->licences()->latest('id')->first()) ? route('licences.show', $l->numero_licence) : null, shouldOpenInNewTab: true),
            ]),
        ]);
    }

    public static function colonnes(bool $avecEquipe = true): array
    {
        return array_values(array_filter([
            ImageColumn::make('photo')->label('')->disk('public')->circular()->imageSize(36)
                ->defaultImageUrl(fn (Joueur $j) => Avatar::url($j->prenom.' '.$j->nom)),
            TextColumn::make('dorsard')->label('N°')->sortable()->width('4rem'),
            TextColumn::make('nom')->label('Joueur')->formatStateUsing(fn (Joueur $j) => trim($j->prenom.' '.$j->nom))
                ->searchable(['nom', 'prenom'])->sortable()->weight('semibold'),
            $avecEquipe ? TextColumn::make('equipe.nom')->label('Équipe')->searchable()->sortable() : null,
            TextColumn::make('poste.nom')->label('Poste')->placeholder('-'),
            TextColumn::make('buts_count')->label('Buts')->counts(['buts' => fn ($q) => $q->where('type', '!=', 'csc')])->sortable(),
            TextColumn::make('est_actif')->label('Statut')->badge()->formatStateUsing(fn ($state) => $state ? 'Actif' : 'Inactif')->color(fn ($state) => $state ? 'success' : 'gray'),
            TextColumn::make('retrait_demande_at')->label('Retrait demandé')->badge()->color('warning')
                ->formatStateUsing(fn ($state) => 'Demandé le '.$state?->format('d/m'))->description(fn (Joueur $j) => $j->retrait_motif)->placeholder('-')->wrap(),
            ...ColonnesDates::make('Ajouté le', creeVisible: false),
        ]));
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['equipe', 'poste']))
            ->defaultSort('nom')
            ->columns(static::colonnes())
            ->filters([
                FiltreTournoi::make('tournoi', fn (Builder $query, array $data) => $query->when($data['value'] ?? null, fn ($q, $id) => $q->whereHas('equipe', fn ($e) => $e->where('tournoi_id', $id)))),
                SelectFilter::make('equipe_id')->label('Équipe')->relationship('equipe', 'nom')->searchable()->preload(),
                TernaryFilter::make('est_actif')->label('Actif'),
                Filter::make('retrait')->label('Retraits demandés')->query(fn (Builder $q) => $q->whereNotNull('retrait_demande_at')),
            ])
            ->recordUrl(fn (Joueur $j) => static::getUrl('view', ['record' => $j]))
            ->recordActions([...static::actionsRetrait(), EditAction::make()]);
    }

    /** Décision sur une demande de retrait envoyée par le président. */
    public static function actionsRetrait(): array
    {
        return [
            Action::make('accepterRetrait')->label('Accepter le retrait')->icon(Heroicon::OutlinedCheckCircle)->color('success')
                ->visible(fn (Joueur $j) => $j->retrait_demande_at !== null)->requiresConfirmation()
                ->modalDescription(fn (Joueur $j) => 'Motif du président : « '.$j->retrait_motif.' ». Un joueur qui a déjà marqué ou reçu un carton est désactivé (historique conservé, licence suspendue) ; sinon il est supprimé avec sa licence.')
                ->action(function (Joueur $j) {
                    $nom = trim($j->prenom.' '.$j->nom);
                    $r = app(EffectifService::class)->retirer($j);
                    Notification::make()->success()->title($nom.($r === 'supprime' ? ' est retiré de l’effectif.' : ' est désactivé (historique conservé).'))->send();
                }),
            Action::make('refuserRetrait')->label('Refuser')->icon(Heroicon::OutlinedXCircle)->color('danger')
                ->visible(fn (Joueur $j) => $j->retrait_demande_at !== null)
                ->schema([Textarea::make('reponse')->label('Réponse au président (facultatif)')->rows(2)->maxLength(250)])
                ->action(function (Joueur $j, array $data) {
                    app(EffectifService::class)->refuserRetrait($j, $data['reponse'] ?? null);
                    Notification::make()->success()->title('Demande refusée : le joueur reste dans l’effectif.')->send();
                }),
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListJoueurs::route('/'),
            'create' => CreateJoueur::route('/create'),
            'view' => ViewJoueur::route('/{record}'),
            'edit' => EditJoueur::route('/{record}/edit'),
        ];
    }
}
