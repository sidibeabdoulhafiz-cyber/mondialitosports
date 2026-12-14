<?php

namespace App\Filament\Resources\Actualites;

use App\Filament\Resources\Actualites\Pages\CreateActualite;
use App\Filament\Resources\Actualites\Pages\EditActualite;
use App\Filament\Resources\Actualites\Pages\ListActualites;
use App\Filament\Support\ChampImage;
use App\Filament\Support\ColonnesDates;
use App\Models\Actualite;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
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
                    TextInput::make('titre')->required()->maxLength(255)->live(debounce: 400)
                        ->helperText(fn (?string $state) => match (true) {
                            blank($state) => 'Court et précis : 70 caractères au plus pour qu’il tienne en entier sur Google et dans les partages.',
                            mb_strlen($state) <= 70 => mb_strlen($state).' / 70 caractères : parfait.',
                            default => mb_strlen($state).' caractères : il sera coupé dans les partages, raccourcissez si possible.',
                        }),
                    Textarea::make('resume')->label('Résumé')->rows(2)->maxLength(300)->live(debounce: 400)
                        ->helperText(fn (?string $state) => blank($state)
                            ? 'Une ou deux phrases : elles apparaissent sous le titre, sur Google et dans les partages. Vide : le début du texte est repris.'
                            : mb_strlen($state).' / 300 caractères.'),
                    MarkdownEditor::make('contenu')->label('Texte')->required()
                        ->toolbarButtons([['bold', 'italic', 'link'], ['heading', 'blockquote', 'bulletList', 'orderedList'], ['undo', 'redo']])
                        ->helperText('Laissez une ligne vide entre deux paragraphes.'),
                ]),
            ]),
            Group::make()->columnSpan(1)->schema([
                Section::make('Publication')->schema([
                    Toggle::make('est_publie')->label('Publiée')->default(true)->live()
                        ->helperText(fn (Get $get) => $get('est_publie') ? null : 'Brouillon : l’article n’est visible que dans l’administration.'),
                    DateTimePicker::make('published_at')->label('Date de publication')->seconds(false)->native(false)->displayFormat('d/m/Y H:i')
                        ->default(now())->live()->visible(fn (Get $get) => (bool) $get('est_publie'))
                        ->helperText(fn ($state) => $state && \Illuminate\Support\Carbon::parse($state)->isFuture()
                            ? 'Programmée : en ligne le '.\Illuminate\Support\Carbon::parse($state)->translatedFormat('j F à H\hi').'.'
                            : 'En ligne dès l’enregistrement. Une date future programme la publication.'),
                    Toggle::make('a_la_une')->label('À la une (carrousel de l’accueil)')->live()
                        ->helperText(fn (Get $get) => $get('a_la_une') && blank($get('image'))
                            ? 'Ajoutez une photo (section Image) : sans elle, la diapositive n’a qu’un fond bleu.'
                            : 'Seuls les articles cochés passent dans le carrousel.'),
                ]),
                Section::make('Classement')->schema([
                    Select::make('categorie')->label('Catégorie')->options(fn () => collect(self::CATEGORIES)->merge(Actualite::whereNotNull('categorie')->distinct()->pluck('categorie'))->unique()->sort()->mapWithKeys(fn ($c) => [$c => $c])->all())->searchable()
                        ->createOptionForm([TextInput::make('nom')->required()])->createOptionUsing(fn (array $data) => $data['nom']),
                    TextInput::make('mots_cles')->label('Mots-clés')->placeholder('Toumodi, finale, U17')->helperText('Séparés par des virgules.')
                        ->dehydrateStateUsing(fn ($state) => Actualite::normaliserMotsCles($state)),
                ]),
                Section::make('Image')->schema([
                    ChampImage::paysage('image', 'actualites')->hiddenLabel()->live(),
                    \Filament\Forms\Components\ToggleButtons::make('cadrage')->label('Partie à garder visible')->inline()->default('haut')
                        ->options(['haut' => 'Haut', 'centre' => 'Centre', 'bas' => 'Bas'])
                        ->icons(['haut' => Heroicon::OutlinedArrowUp, 'centre' => Heroicon::OutlinedArrowsPointingIn, 'bas' => Heroicon::OutlinedArrowDown])
                        ->visible(fn ($get) => filled($get('image')))
                        ->helperText('Sur l’accueil et dans les listes, la photo est recadrée : « Haut » garde les visages. La page de l’article montre toujours la photo entière.'),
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
                TextColumn::make('published_at')->label('Publication')->dateTime('d/m/Y H:i')->sortable()->placeholder('-'),
                ToggleColumn::make('est_publie')->label('Publiée'),
                ToggleColumn::make('a_la_une')->label('À la une'),
                ...ColonnesDates::make('Créée le'),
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
