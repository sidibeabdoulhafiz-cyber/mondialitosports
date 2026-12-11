<?php

namespace App\Filament\Resources\DiaposTournoi;

use App\Filament\Resources\DiaposTournoi\Pages\ManageDiaposTournoi;
use App\Filament\Support\ChampImage;
use App\Filament\Support\FiltreTournoi;
use App\Models\DiapoTournoi;
use App\Models\Fixture;
use App\Models\Tournoi;
use App\Support\TournoiCourant;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use UnitEnum;

/** Carrousel de l'accueil de chaque tournoi : résultats et matchs à venir mis en avant, ou annonces. */
class DiapoTournoiResource extends Resource
{
    protected static ?string $model = DiapoTournoi::class;

    protected static ?string $slug = 'carrousel-tournois';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Compétition';

    protected static ?int $navigationSort = 6;

    protected static ?string $navigationLabel = 'Carrousel des tournois';

    protected static ?string $modelLabel = 'diapositive';

    protected static ?string $pluralModelLabel = 'diapositives du carrousel';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Select::make('tournoi_id')->label('Tournoi')->required()->live()->native(false)
                ->options(fn () => Tournoi::orderByDesc('date_debut')->pluck('nom', 'id'))
                ->default(fn () => TournoiCourant::id() ?? Tournoi::actif()?->id)
                ->afterStateUpdated(fn (Set $set) => $set('fixture_id', null)),
            Select::make('fixture_id')->label('Match à mettre en avant (facultatif)')->placeholder('Aucun : annonce libre')->searchable()
                ->helperText('Résultat ou match à venir : équipes, score, date et lien s’affichent tout seuls.')
                ->options(fn (Get $get) => Fixture::with(['equipeDomicile', 'equipeExterieur'])->where('tournoi_id', $get('tournoi_id'))
                    ->orderByDesc('date_planifie')->get()
                    ->mapWithKeys(fn ($f) => [$f->id => ($f->equipeDomicile?->nom ?? 'À désigner').' – '.($f->equipeExterieur?->nom ?? 'À désigner')
                        .($f->score_domicile !== null ? ' ('.$f->score_domicile.'-'.$f->score_exterieur.')' : '')
                        .($f->date_planifie ? ' · '.$f->date_planifie->format('d/m H:i') : '')])),
            TextInput::make('titre')->maxLength(120)->placeholder('Vide : le nom des deux équipes')->columnSpanFull(),
            TextInput::make('sous_titre')->label('Sous-titre')->maxLength(160)->placeholder('Vide : la phase du match')->columnSpanFull(),
            TextInput::make('lien')->label('Lien (facultatif)')->maxLength(255)->placeholder('Vide : la fiche du match'),
            Toggle::make('est_actif')->label('Affichée')->default(true)->inline(false),
            ChampImage::paysage('image', 'carrousel-tournois')->label('Image')
                ->helperText('Vide : la photo du match, sinon la couverture du tournoi.')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('ordre')->defaultSort('ordre')
            ->modifyQueryUsing(fn ($query) => $query->with(['tournoi', 'fixture.equipeDomicile', 'fixture.equipeExterieur']))
            ->columns([
                ImageColumn::make('image')->label('')->disk('public')->imageHeight(48)->imageWidth(86),
                TextColumn::make('titre')->weight('semibold')
                    ->state(fn (DiapoTournoi $d) => $d->titre ?: ($d->fixture ? ($d->fixture->equipeDomicile?->nom ?? 'À désigner').' – '.($d->fixture->equipeExterieur?->nom ?? 'À désigner') : '-'))
                    ->description(fn (DiapoTournoi $d) => $d->sous_titre),
                TextColumn::make('tournoi.nom')->label('Tournoi')->toggleable(),
                ToggleColumn::make('est_actif')->label('Affichée'),
            ])
            ->filters([FiltreTournoi::make()])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->emptyStateHeading('Carrousel automatique')
            ->emptyStateDescription('Sans diapositive, l’accueil du tournoi montre tout seul le match en direct, les derniers résultats et les prochains matchs. Ajoutez des diapositives pour choisir vous-même.');
    }

    public static function getPages(): array
    {
        return ['index' => ManageDiaposTournoi::route('/')];
    }
}
