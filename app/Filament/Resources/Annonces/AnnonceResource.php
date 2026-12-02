<?php

namespace App\Filament\Resources\Annonces;

use App\Filament\Resources\Annonces\Pages\ManageAnnonces;
use App\Filament\Support\ChampImage;
use App\Filament\Support\ColonnesDates;
use App\Models\Annonce;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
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

/** Espaces partenaires / publicités affichés sur le site. */
class AnnonceResource extends Resource
{
    protected static ?string $model = Annonce::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static string|UnitEnum|null $navigationGroup = 'Site public';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'annonce';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('titre')->required()->maxLength(120),
            TextInput::make('annonceur')->maxLength(120)->placeholder('Nom du partenaire'),
            Textarea::make('texte')->maxLength(300)->rows(2)->columnSpanFull(),
            TextInput::make('lien')->url()->maxLength(500)->placeholder('https://…'),
            TextInput::make('libelle_bouton')->label('Texte du bouton')->maxLength(40)->placeholder('Découvrir'),
            CheckboxList::make('emplacements')->options(Annonce::EMPLACEMENTS)->required()->columns(3)->columnSpanFull(),
            DatePicker::make('debut_at')->label('Du')->native(false)->displayFormat('d/m/Y'),
            DatePicker::make('fin_at')->label('Au')->native(false)->displayFormat('d/m/Y')->afterOrEqual('debut_at'),
            TextInput::make('ordre')->numeric()->default(0)->minValue(0),
            Toggle::make('est_active')->label('Active')->default(true)->inline(false),
            ChampImage::paysage('image', 'annonces')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('ordre')
            ->columns([
                ImageColumn::make('image')->disk('public')->imageHeight(40),
                TextColumn::make('titre')->weight('semibold')->searchable()->description(fn (Annonce $a) => $a->annonceur),
                TextColumn::make('emplacements')->badge()->formatStateUsing(fn ($state) => Annonce::EMPLACEMENTS[$state] ?? $state),
                TextColumn::make('periode')->label('Période')
                    ->state(fn (Annonce $a) => ($a->debut_at?->format('d/m/Y') ?? '…').' → '.($a->fin_at?->format('d/m/Y') ?? '…')),
                TextColumn::make('clics')->numeric()->alignCenter()->placeholder('0'),
                ToggleColumn::make('est_active')->label('Active'),
                ...ColonnesDates::make('Créée le'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->emptyStateHeading('Aucune annonce');
    }

    public static function getPages(): array
    {
        return ['index' => ManageAnnonces::route('/')];
    }
}
