<?php

namespace App\Filament\Resources\Carrousel;

use App\Filament\Resources\Carrousel\Pages\ManageCarrousel;
use App\Models\Carousel;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use UnitEnum;

/** Visuels du carrousel de l'accueil (en plus des articles « À la une »). */
class CarrouselResource extends Resource
{
    protected static ?string $model = Carousel::class;

    protected static ?string $slug = 'carrousel';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static string|UnitEnum|null $navigationGroup = 'Site public';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Carrousel';

    protected static ?string $modelLabel = 'visuel';

    protected static ?string $pluralModelLabel = 'visuels du carrousel';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('titre')->required()->maxLength(255)->columnSpanFull(),
            TextInput::make('sous_titre')->label('Sous-titre')->maxLength(255)->columnSpanFull(),
            TextInput::make('chemin')->label('Lien du bouton')->maxLength(255)->placeholder('/tournois ou https://…'),
            Toggle::make('est_actif')->label('Affiché')->default(true)->inline(false),
            FileUpload::make('image')->image()->disk('public')->directory('carousels')->maxSize(2048)->imageEditor()
                ->imageAspectRatio('16:9')->automaticallyResizeImagesToWidth('1920')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('ordre')->defaultSort('ordre')
            ->columns([
                ImageColumn::make('image')->disk('public')->imageHeight(48)->imageWidth(86),
                TextColumn::make('titre')->weight('semibold')->description(fn (Carousel $c) => $c->sous_titre),
                TextColumn::make('chemin')->label('Lien')->placeholder('—')->limit(40),
                ToggleColumn::make('est_actif')->label('Affiché'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->emptyStateHeading('Aucun visuel')
            ->emptyStateDescription('Le carrousel de l’accueil affiche ces visuels puis les articles cochés « À la une ».');
    }

    public static function getPages(): array
    {
        return ['index' => ManageCarrousel::route('/')];
    }
}
