<?php

namespace App\Filament\Resources\Actualites;

use App\Filament\Resources\Actualites\Pages\CreateActualite;
use App\Filament\Resources\Actualites\Pages\EditActualite;
use App\Filament\Resources\Actualites\Pages\ListActualites;
use App\Models\Actualite;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

class ActualiteResource extends Resource
{
    protected static ?string $model = Actualite::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;

    protected static string|UnitEnum|null $navigationGroup = 'Site public';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'actualité';

    protected static ?string $recordTitleAttribute = 'titre';

    public const CATEGORIES = ['Football', 'Basketball', 'Handball', 'Athlétisme', 'Sports de combat', 'Tournois', 'Portraits', 'Événements', 'Communiqués'];

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Group::make()->columnSpan(2)->schema([
                Section::make()->schema([
                    TextInput::make('titre')->required()->maxLength(255),
                    Textarea::make('resume')->label('Résumé')->rows(2)->maxLength(300)
                        ->helperText('Une ou deux phrases : elles apparaissent sous le titre, sur Google et dans les partages.'),
                    MarkdownEditor::make('contenu')->label('Texte')->required()
                        ->toolbarButtons([['bold', 'italic', 'link'], ['heading', 'blockquote', 'bulletList', 'orderedList'], ['undo', 'redo']])
                        ->helperText('Laissez une ligne vide entre deux paragraphes.'),
                ]),
            ]),
            Group::make()->columnSpan(1)->schema([
                Section::make('Publication')->schema([
                    Toggle::make('est_publie')->label('Publiée')->default(true),
                    DateTimePicker::make('published_at')->label('Date de publication')->seconds(false)->native(false)->displayFormat('d/m/Y H:i')
                        ->default(now())->helperText('Une date future programme la publication.'),
                    Toggle::make('a_la_une')->label('À la une (carrousel de l’accueil)')
                        ->helperText('Seuls les articles cochés passent dans le carrousel.'),
                ]),
                Section::make('Classement')->schema([
                    Select::make('categorie')->label('Catégorie')->options(fn () => collect(self::CATEGORIES)->merge(Actualite::whereNotNull('categorie')->distinct()->pluck('categorie'))->unique()->sort()->mapWithKeys(fn ($c) => [$c => $c])->all())->searchable()
                        ->createOptionForm([TextInput::make('nom')->required()])->createOptionUsing(fn (array $data) => $data['nom']),
                    TextInput::make('mots_cles')->label('Mots-clés')->placeholder('Toumodi, finale, U17')->helperText('Séparés par des virgules.')
                        ->dehydrateStateUsing(fn ($state) => Actualite::normaliserMotsCles($state)),
                ]),
                Section::make('Image')->schema([
                    FileUpload::make('image')->hiddenLabel()->image()->disk('public')->directory('actualites')->maxSize(2048)
                        ->imageEditor()->imageAspectRatio('16:9')->automaticallyResizeImagesToWidth('1600'),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('published_at', 'desc')
            ->columns([
                ImageColumn::make('image')->disk('public')->imageHeight(44)->imageWidth(78),
                TextColumn::make('titre')->weight('semibold')->searchable()->wrap()->limit(80)->description(fn (Actualite $a) => $a->categorie),
                TextColumn::make('published_at')->label('Publication')->dateTime('d/m/Y H:i')->sortable()->placeholder('—'),
                ToggleColumn::make('est_publie')->label('Publiée'),
                ToggleColumn::make('a_la_une')->label('À la une'),
            ])
            ->filters([
                TernaryFilter::make('est_publie')->label('Publiée'),
                TernaryFilter::make('a_la_une')->label('À la une'),
            ])
            ->recordActions([
                Action::make('voir')->label('Voir')->icon(Heroicon::OutlinedEye)->color('gray')
                    ->visible(fn (Actualite $a) => $a->est_publie)
                    ->url(fn (Actualite $a) => route('actualites.show', $a->slug))->openUrlInNewTab(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->emptyStateHeading('Aucune actualité')
            ->emptyStateDescription('Rédigez le premier article.');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListActualites::route('/'),
            'create' => CreateActualite::route('/create'),
            'edit' => EditActualite::route('/{record}/edit'),
        ];
    }
}
