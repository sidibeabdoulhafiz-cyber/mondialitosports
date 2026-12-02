<?php

namespace App\Filament\Resources\Villes;

use App\Filament\Resources\Villes\Pages\ManageVilles;
use App\Filament\Support\ColonnesDates;
use App\Models\Ville;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class VilleResource extends Resource
{
    protected static ?string $model = Ville::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static string|UnitEnum|null $navigationGroup = 'Réglages';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'ville ou village';

    protected static ?string $pluralModelLabel = 'villes et villages';

    protected static ?string $navigationLabel = 'Villes et villages';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('nom')->required()->maxLength(120)
                ->rule(fn (?Ville $record) => function (string $attribute, $value, \Closure $fail) use ($record) {
                    $existe = Ville::where('cle', Ville::cle($value))->when($record, fn ($query) => $query->whereKeyNot($record->getKey()))->first();
                    if ($existe) {
                        $fail('« '.$existe->nom.' » existe déjà : choisissez-la dans la liste au lieu de la recréer.');
                    }
                }),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('nom')
            ->modifyQueryUsing(fn ($query) => $query->withCount(['equipes', 'tournois']))
            ->columns([
                TextColumn::make('nom')->searchable()->sortable()->weight('semibold'),
                TextColumn::make('equipes_count')->label('Équipes')->alignCenter(),
                TextColumn::make('tournois_count')->label('Tournois')->alignCenter(),
                ...ColonnesDates::make('Créée le'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->visible(fn (Ville $v) => ! $v->equipes_count && ! $v->tournois_count),
            ])
            ->paginated([25, 50, 100]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageVilles::route('/')];
    }
}
