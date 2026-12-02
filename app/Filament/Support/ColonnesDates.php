<?php

namespace App\Filament\Support;

use Filament\Tables\Columns\TextColumn;

/**
 * Dates de création et de dernière modification, ajoutées à toutes les listes de l'administration.
 * Triables ; la colonne « Modifié le » est masquée par défaut (menu des colonnes pour l'afficher).
 */
final class ColonnesDates
{
    public static function make(string $cree = 'Créé le', bool $creeVisible = true, bool $avecCree = true, bool $avecModifie = true): array
    {
        return array_values(array_filter([
            $avecCree ? TextColumn::make('created_at')->label($cree)->dateTime('d/m/Y H:i')->sortable()
                ->toggleable(isToggledHiddenByDefault: ! $creeVisible) : null,
            $avecModifie ? TextColumn::make('updated_at')->label('Modifié le')->dateTime('d/m/Y H:i')->sortable()
                ->toggleable(isToggledHiddenByDefault: true) : null,
        ]));
    }
}
