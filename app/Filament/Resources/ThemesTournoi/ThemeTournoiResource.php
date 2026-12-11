<?php

namespace App\Filament\Resources\ThemesTournoi;

use App\Filament\Resources\ThemesTournoi\Pages\ManageThemesTournoi;
use App\Models\ThemeTournoi;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Thèmes graphiques des éditions : les fichiers vectorisés du graphiste (PNG transparent ou SVG), posés par le site
 * autour des écussons, entre les équipes, sur l'annonce du tournoi. Le thème se choisit dans la fiche du tournoi.
 */
class ThemeTournoiResource extends Resource
{
    protected static ?string $model = ThemeTournoi::class;

    protected static ?string $slug = 'themes-tournoi';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSwatch;

    protected static string|UnitEnum|null $navigationGroup = 'Compétition';

    protected static ?int $navigationSort = 7;

    protected static ?string $navigationLabel = 'Thèmes des éditions';

    protected static ?string $modelLabel = 'thème';

    protected static ?string $pluralModelLabel = 'thèmes des éditions';

    /** PNG transparent, SVG ou WebP : aucun recadrage (le dessin du graphiste reste intact). */
    private static function fichier(string $nom, string $libelle, string $aide): FileUpload
    {
        return FileUpload::make($nom)->label($libelle)->helperText($aide)
            ->acceptedFileTypes(['image/png', 'image/svg+xml', 'image/webp'])
            ->disk('public')->directory('themes')->visibility('public')->maxSize(2048);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('nom')->required()->maxLength(80)->placeholder('Ex. : Mondialito 10e édition')->columnSpanFull(),
            Section::make('Écussons des équipes')->columnSpanFull()->columns(2)->schema([
                self::fichier('cadre_logo', 'Cadre autour des écussons', 'PNG transparent ou SVG, carré, le trou au centre. Posé sur chaque écusson du site (grands formats).'),
                TextInput::make('cadre_marge')->label('Débord du cadre (%)')->numeric()->minValue(0)->maxValue(60)->default(18)
                    ->helperText('De combien le cadre dépasse l’écusson. 18 % convient le plus souvent ; augmentez si le cadre cache le logo.'),
            ]),
            Section::make('Entre les équipes')->columnSpanFull()->schema([
                self::fichier('symbole_vs', 'Symbole à la place de « VS »', 'Petit élément (souvent rond). Affiché plus petit que les écussons. Sans fichier : « VS ».'),
            ]),
            Section::make('Annonce du tournoi (accueil)')->columnSpanFull()->columns(3)->schema([
                self::fichier('element_tournant', 'Élément qui tourne', 'Rond, de préférence. Il tourne lentement en haut de l’accueil du tournoi.'),
                self::fichier('decor_gauche', 'Décor en haut à gauche', 'Formes du visuel de l’édition (ex. : traits jaunes).'),
                self::fichier('decor_droite', 'Décor en haut à droite', 'Idem, côté droit.'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount('tournois'))
            ->columns([
                ImageColumn::make('cadre_logo')->label('Cadre')->disk('public')->imageHeight(40),
                ImageColumn::make('symbole_vs')->label('VS')->disk('public')->imageHeight(40),
                TextColumn::make('nom')->weight('semibold')->searchable(),
                TextColumn::make('tournois_count')->label('Tournois')->badge(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->emptyStateHeading('Aucun thème')
            ->emptyStateDescription('Créez le thème d’une édition avec les fichiers du graphiste, puis choisissez-le dans la fiche du tournoi (section Images).');
    }

    public static function getPages(): array
    {
        return ['index' => ManageThemesTournoi::route('/')];
    }
}
