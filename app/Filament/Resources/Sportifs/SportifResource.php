<?php

namespace App\Filament\Resources\Sportifs;

use App\Filament\Support\ColonnesDates;
use App\Models\Sportif;
use App\Services\Carrieres;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Validation\ValidationException;
use UnitEnum;

/**
 * Carrières des joueurs : une ligne par personne, avec toutes ses fiches (une par équipe et par tournoi).
 * Le site rattache les fiches automatiquement et prudemment ; l'administration fusionne les doublons ou détache
 * une fiche mal rattachée.
 */
class SportifResource extends Resource
{
    protected static ?string $model = Sportif::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static string|UnitEnum|null $navigationGroup = 'Compétition';

    protected static ?int $navigationSort = 10;

    protected static ?string $navigationLabel = 'Carrières des joueurs';

    protected static ?string $modelLabel = 'carrière';

    protected static ?string $pluralModelLabel = 'carrières des joueurs';

    protected static ?string $slug = 'carrieres';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('nom')
            ->modifyQueryUsing(fn ($query) => $query->withCount('joueurs')->with('joueurs.equipe.tournoi'))
            ->columns([
                TextColumn::make('nom')->label('Nom')->state(fn (Sportif $s) => $s->nomComplet())->searchable(['nom', 'prenom'])->sortable(),
                TextColumn::make('date_naissance')->label('Naissance')->date('d/m/Y')->placeholder('-'),
                TextColumn::make('joueurs_count')->label('Fiches')->sortable(),
                TextColumn::make('parcours')->label('Équipes')->wrap()
                    ->state(fn (Sportif $s) => $s->joueurs->map(fn ($j) => $j->equipe?->nom.' ('.$j->equipe?->tournoi?->nom.')')->implode(' · ')),
                ...ColonnesDates::make('Créée le'),
            ])
            ->recordActions([
                Action::make('voir')->label('Page publique')->icon(Heroicon::OutlinedEye)->color('gray')
                    ->url(fn (Sportif $s) => route('carrieres.joueur', $s))->openUrlInNewTab(),
                Action::make('fusionner')->label('Fusionner un doublon')->icon(Heroicon::OutlinedArrowsPointingIn)
                    ->modalDescription('La carrière choisie est fondue dans celle-ci (toutes ses fiches la rejoignent), puis supprimée. Refusé si les deux ont une fiche dans un même tournoi.')
                    ->schema([Select::make('doublon')->label('Carrière en double')->required()->searchable()
                        ->getSearchResultsUsing(fn (string $search, Sportif $record) => Sportif::whereKeyNot($record->id)
                            ->where(fn ($q) => $q->where('nom', 'like', "%{$search}%")->orWhere('prenom', 'like', "%{$search}%"))->limit(30)->get()
                            ->mapWithKeys(fn ($s) => [$s->id => $s->nomComplet().($s->date_naissance ? ' · '.$s->date_naissance->format('d/m/Y') : '').' · n° '.$s->id]))
                        ->getOptionLabelUsing(fn ($value) => Sportif::find($value)?->nomComplet())])
                    ->action(function (Sportif $record, array $data) {
                        try {
                            app(Carrieres::class)->fusionnerSportifs($record, Sportif::findOrFail($data['doublon']), auth()->user());
                            Notification::make()->success()->title('Carrières fusionnées.')->send();
                        } catch (ValidationException $e) {
                            Notification::make()->danger()->title(collect($e->errors())->flatten()->first())->send();
                        }
                    }),
                Action::make('detacher')->label('Détacher une fiche')->icon(Heroicon::OutlinedScissors)->color('gray')
                    ->visible(fn (Sportif $s) => $s->joueurs_count > 1)
                    ->modalDescription('La fiche choisie quitte cette carrière et reçoit sa propre carrière (homonyme rattaché par erreur).')
                    ->schema([Select::make('joueur')->label('Fiche')->required()
                        ->options(fn (Sportif $record) => $record->joueurs->mapWithKeys(fn ($j) => [$j->id => $j->equipe?->nom.' · '.$j->equipe?->tournoi?->nom]))])
                    ->action(function (Sportif $record, array $data) {
                        app(Carrieres::class)->detacher($record->joueurs()->findOrFail($data['joueur']));
                        Notification::make()->success()->title('Fiche détachée.')->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListSportifs::route('/')];
    }
}
