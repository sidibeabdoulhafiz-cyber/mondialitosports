<?php

namespace App\Filament\Resources\Votes;

use App\Filament\Resources\Votes\Pages\CreateVote;
use App\Filament\Resources\Votes\Pages\EditVote;
use App\Filament\Resources\Votes\Pages\ListVotes;
use App\Filament\Resources\Votes\RelationManagers\CandidatsRelationManager;
use App\Filament\Support\FiltreTournoi;
use App\Models\Tournoi;
use App\Models\Vote;
use App\Support\TournoiCourant;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use UnitEnum;

/** Votes du public (meilleur joueur, plus beau but…), gratuits ou payants. */
class VoteResource extends Resource
{
    protected static ?string $model = Vote::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHandThumbUp;

    protected static string|UnitEnum|null $navigationGroup = 'Ventes et licences';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'vote';

    protected static ?string $recordRouteKeyName = 'id';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Vote')->columns(2)->schema([
                TextInput::make('titre')->required()->maxLength(140)->placeholder('Ex. : Meilleur joueur du tournoi')->columnSpanFull(),
                Select::make('tournoi_id')->label('Tournoi')->placeholder('Aucun (vote du média)')
                    ->options(fn () => Tournoi::orderByDesc('date_debut')->pluck('nom', 'id'))
                    ->default(fn () => TournoiCourant::id())->native(false)
                    ->helperText('Le vote apparaît dans l’onglet Votes de ce tournoi.'),
                Textarea::make('description')->maxLength(1000)->rows(3)->columnSpanFull(),
            ]),
            Section::make('Règles')->columns(2)->schema([
                TextInput::make('prix_voix')->label('Prix d’une voix')->numeric()->required()->default(0)->minValue(0)->maxValue(100000)->suffix('F CFA')
                    ->helperText('0 = gratuit, une voix par compte.')
                    ->disabled(fn (?Vote $record) => $record?->participations()->exists())
                    ->dehydrated(fn (?Vote $record) => ! $record?->participations()->exists()),
                TextInput::make('max_voix_par_achat')->label('Voix max. par achat')->numeric()->required()->default(50)->minValue(1)->maxValue(1000),
                DateTimePicker::make('debut_at')->label('Ouverture')->seconds(false)->native(false)->displayFormat('d/m/Y H:i'),
                DateTimePicker::make('fin_at')->label('Clôture')->seconds(false)->native(false)->displayFormat('d/m/Y H:i')->after('debut_at'),
                Toggle::make('resultats_publics')->label('Afficher les résultats au public')->default(true),
            ]),
        ]);
    }

    public static function nouveauSlug(string $titre): string
    {
        $base = Str::slug($titre) ?: 'vote';
        $slug = $base;
        for ($i = 2; Vote::where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }

    public static function actionPublier(): Action
    {
        return Action::make('publier')
            ->label(fn (Vote $v) => $v->est_publie ? 'Retirer du site' : 'Publier')
            ->icon(fn (Vote $v) => $v->est_publie ? Heroicon::OutlinedEyeSlash : Heroicon::OutlinedGlobeAlt)
            ->color(fn (Vote $v) => $v->est_publie ? 'gray' : 'success')
            ->action(function (Vote $v) {
                if (! $v->est_publie && $v->candidats()->count() < 2) {
                    Notification::make()->warning()->title('Ajoutez au moins deux candidats avant de publier.')->send();

                    return;
                }
                $v->update(['est_publie' => ! $v->est_publie]);
                Notification::make()->success()->title($v->est_publie ? 'Vote publié sur le site.' : 'Vote retiré du site.')->send();
            });
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('tournoi')->withCount('candidats')
                ->withSum(['participations as voix' => fn ($q) => $q->where('statut', 'comptee')], 'voix'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('titre')->weight('semibold')->searchable()->description(fn (Vote $v) => $v->tournoi?->nom),
                TextColumn::make('prix_voix')->label('Voix')->state(fn (Vote $v) => $v->estGratuit() ? 'Gratuit' : $v->prixFormate()),
                TextColumn::make('candidats_count')->label('Candidats')->alignCenter(),
                TextColumn::make('voix')->label('Voix comptées')->numeric(thousandsSeparator: ' ')->placeholder('0')->alignCenter(),
                TextColumn::make('etat')->label('État')->badge()
                    ->state(fn (Vote $v) => ! $v->est_publie ? 'brouillon' : $v->etat())
                    ->formatStateUsing(fn ($state) => ['brouillon' => 'Non publié', 'a_venir' => 'À venir', 'ouvert' => 'Ouvert', 'clos' => 'Clos'][$state])
                    ->color(fn ($state) => ['brouillon' => 'gray', 'a_venir' => 'info', 'ouvert' => 'success', 'clos' => 'warning'][$state]),
                TextColumn::make('fin_at')->label('Clôture')->dateTime('d/m H:i')->placeholder('—'),
            ])
            ->filters([FiltreTournoi::make()->default(null)])
            ->recordActions([
                static::actionPublier(),
                ActionGroup::make([
                    EditAction::make()->label('Modifier et candidats'),
                    Action::make('cloturer')->label('Clore maintenant')->icon(Heroicon::OutlinedLockClosed)
                        ->visible(fn (Vote $v) => $v->etat() !== 'clos')->requiresConfirmation()
                        ->action(fn (Vote $v) => $v->update(['fin_at' => now()]) && Notification::make()->title('Vote clos.')->send()),
                    DeleteAction::make()->visible(fn (Vote $v) => ! $v->participations()->exists()),
                ]),
            ])
            ->emptyStateHeading('Aucun vote')
            ->emptyStateDescription('Créez un vote, ajoutez au moins deux candidats puis publiez-le.');
    }

    public static function getRelations(): array
    {
        return [CandidatsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListVotes::route('/'),
            'create' => CreateVote::route('/create'),
            'edit' => EditVote::route('/{record}/edit'),
        ];
    }
}
