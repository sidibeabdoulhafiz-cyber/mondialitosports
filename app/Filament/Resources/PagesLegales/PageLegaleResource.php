<?php

namespace App\Filament\Resources\PagesLegales;

use App\Filament\Resources\PagesLegales\Pages\ManagePagesLegales;
use App\Filament\Support\ColonnesDates;
use App\Models\PageLegale;
use App\Support\TextesLegaux;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/** Pages légales du site (confidentialité, conditions d'utilisation, cookies) : textes modifiables. */
class PageLegaleResource extends Resource
{
    protected static ?string $model = PageLegale::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    protected static string|UnitEnum|null $navigationGroup = 'Site public';

    protected static ?int $navigationSort = 90;

    protected static ?string $modelLabel = 'page légale';

    protected static ?string $pluralModelLabel = 'pages légales';

    protected static ?string $recordTitleAttribute = 'titre';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('titre')->required()->maxLength(120),
            Text::make('Repères remplacés automatiquement : {email} (adresse e-mail du site), {ville}, {contact} (lien vers la page Contact).'),
            RichEditor::make('contenu')->label('Texte')->required()
                ->toolbarButtons(['h2', 'h3', 'bold', 'italic', 'link', 'bulletList', 'orderedList', 'undo', 'redo']),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('titre')->weight('semibold'),
                TextColumn::make('slug')->label('Adresse')->formatStateUsing(fn (string $state) => route('legal.'.$state))->color('gray'),
                TextColumn::make('updated_at')->label('Mise à jour')->dateTime('d/m/Y H:i'),
                ...ColonnesDates::make('Créée le', avecModifie: false),
            ])
            ->recordActions([
                EditAction::make()->modalWidth('5xl'),
                Action::make('voir')->label('Voir')->icon(Heroicon::OutlinedEye)->url(fn (PageLegale $p) => route('legal.'.$p->slug))->openUrlInNewTab(),
                Action::make('reinitialiser')->label('Texte par défaut')->icon(Heroicon::OutlinedArrowPath)->color('gray')
                    ->requiresConfirmation()->modalDescription('Le texte actuel sera remplacé par le texte par défaut de Mondialito Sports.')
                    ->action(function (PageLegale $p) {
                        $p->update(['titre' => TextesLegaux::PAGES[$p->slug] ?? $p->titre, 'contenu' => TextesLegaux::defaut($p->slug)]);
                        Notification::make()->success()->title('Texte par défaut rétabli.')->send();
                    }),
            ])
            ->paginated(false);
    }

    public static function getPages(): array
    {
        return ['index' => ManagePagesLegales::route('/')];
    }
}
