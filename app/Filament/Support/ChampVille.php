<?php

namespace App\Filament\Support;

use App\Models\Ville;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;

/**
 * Choix d'une ville, identique dans tous les formulaires du back-office.
 * Toutes les villes sont proposées (avant : 50 au plus, Toumodi n'apparaissait pas sans recherche),
 * et ajouter une ville qui existe déjà la réutilise au lieu de créer un doublon.
 */
final class ChampVille
{
    public static function make(string $nom = 'ville_id'): Select
    {
        return Select::make($nom)
            ->label('Ville ou village')
            ->options(fn () => Ville::options())
            ->searchable()
            ->optionsLimit(1000)
            ->default(fn () => array_key_first(Ville::options()))
            ->createOptionForm([TextInput::make('nom')->label('Nom de la ville ou du village')->required()->maxLength(120)])
            ->createOptionUsing(fn (array $data) => Ville::trouverOuCreer($data['nom'])->getKey())
            ->helperText('Tapez quelques lettres pour chercher. « + » ajoute une ville absente de la liste.');
    }
}
