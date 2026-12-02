<?php

namespace App\Filament\Resources\Distinctions;

use App\Filament\Support\ColonnesDates;
use App\Models\Distinction;
use App\Models\Equipe;
use App\Models\Joueur;
use App\Models\Tournoi;
use App\Services\PalmaresService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Palmarès (mission §15) : distinctions proposées à partir des résultats ou ajoutées à la main, puis validées par
 * l'administration. Seules les validées, d'une édition publiée dans l'historique, apparaissent sur le site.
 */
class DistinctionResource extends Resource
{
    protected static ?string $model = Distinction::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTrophy;

    protected static string|UnitEnum|null $navigationGroup = 'Compétition';

    protected static ?int $navigationSort = 9;

    protected static ?string $navigationLabel = 'Palmarès';

    protected static ?string $modelLabel = 'distinction';

    protected static ?string $pluralModelLabel = 'palmarès';

    protected static ?string $slug = 'palmares';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Select::make('tournoi_id')->label('Tournoi')->options(fn () => Tournoi::orderByDesc('date_debut')->pluck('nom', 'id'))->required()->live()->searchable(),
            Select::make('type')->label('Distinction')->options(Distinction::TYPES)->required()->live()->native(false),
            TextInput::make('libelle')->label('Intitulé (facultatif)')->maxLength(120)->placeholder('Ex. : Révélation du tournoi')
                ->helperText('Remplace l’intitulé standard. Obligatoire pour « Distinction ».')->required(fn (Get $get) => $get('type') === 'autre'),
            Select::make('equipe_id')->label('Équipe')->searchable()
                ->options(fn (Get $get) => Equipe::where('tournoi_id', $get('tournoi_id'))->orderBy('nom')->pluck('nom', 'id'))
                ->required(fn (Get $get) => in_array($get('type'), Distinction::D_EQUIPE, true)),
            Select::make('joueur_id')->label('Joueur')->searchable()
                ->options(fn (Get $get) => Joueur::whereHas('equipe', fn ($q) => $q->where('tournoi_id', $get('tournoi_id'))->when($get('equipe_id'), fn ($q, $e) => $q->whereKey($e)))
                    ->with('equipe')->orderBy('nom')->get()->mapWithKeys(fn ($j) => [$j->id => trim($j->prenom.' '.$j->nom).' · '.$j->equipe?->nom]))
                ->visible(fn (Get $get) => ! in_array($get('type'), Distinction::D_EQUIPE, true))
                ->required(fn (Get $get) => in_array($get('type'), ['meilleur_buteur', 'meilleur_joueur', 'meilleur_gardien'], true)),
            TextInput::make('valeur')->label('Précision (facultatif)')->maxLength(60)->placeholder('Ex. : 7 buts'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('tournoi_id', 'desc')
            ->columns([
                TextColumn::make('tournoi.nom')->label('Tournoi')->searchable()->wrap(),
                TextColumn::make('type')->label('Distinction')->state(fn (Distinction $d) => $d->intitule()),
                TextColumn::make('laureat')->label('Lauréat')->state(fn (Distinction $d) => $d->joueur ? trim($d->joueur->prenom.' '.$d->joueur->nom).' · '.$d->equipe?->nom : $d->equipe?->nom)->wrap(),
                TextColumn::make('valeur')->label('Précision')->placeholder('-'),
                TextColumn::make('statut')->badge()->formatStateUsing(fn ($s) => $s === 'validee' ? 'Validée' : 'À valider')->color(fn ($s) => $s === 'validee' ? 'success' : 'warning'),
                ...ColonnesDates::make('Ajoutée le'),
            ])
            ->filters([
                SelectFilter::make('tournoi_id')->label('Tournoi')->options(fn () => Tournoi::orderByDesc('date_debut')->pluck('nom', 'id')),
                SelectFilter::make('statut')->options(['proposee' => 'À valider', 'validee' => 'Validée']),
            ])
            ->recordActions([
                Action::make('valider')->label('Valider')->icon(Heroicon::OutlinedCheck)->color('success')
                    ->visible(fn (Distinction $d) => $d->statut !== 'validee')
                    ->action(function (Distinction $d) {
                        app(PalmaresService::class)->valider($d, auth()->user());
                        Notification::make()->success()->title('Distinction validée.')->send();
                    }),
                Action::make('devalider')->label('Retirer la validation')->icon(Heroicon::OutlinedArrowUturnLeft)->color('gray')
                    ->visible(fn (Distinction $d) => $d->statut === 'validee')->requiresConfirmation()
                    ->action(fn (Distinction $d) => app(PalmaresService::class)->devalider($d, auth()->user())),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDistinctions::route('/'),
            'create' => Pages\CreateDistinction::route('/create'),
            'edit' => Pages\EditDistinction::route('/{record}/edit'),
        ];
    }
}
