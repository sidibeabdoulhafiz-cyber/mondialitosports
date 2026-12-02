<?php

namespace App\Filament\Support;

use Filament\Forms\Components\DatePicker;
use Filament\Tables\Filters\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/** Filtre « Du … au … » sur une date (par défaut la date de création). */
final class FiltrePeriode
{
    public static function make(string $colonne = 'created_at', string $libelle = 'Période'): Filter
    {
        return Filter::make('periode_'.$colonne)->label($libelle)
            ->schema([
                DatePicker::make('du')->label($libelle.' : du')->native(false)->displayFormat('d/m/Y'),
                DatePicker::make('au')->label('au')->native(false)->displayFormat('d/m/Y'),
            ])
            ->query(fn (Builder $query, array $data) => $query
                ->when($data['du'] ?? null, fn ($q, $d) => $q->whereDate($colonne, '>=', $d))
                ->when($data['au'] ?? null, fn ($q, $d) => $q->whereDate($colonne, '<=', $d)))
            ->indicateUsing(function (array $data) use ($libelle) {
                $du = $data['du'] ?? null;
                $au = $data['au'] ?? null;

                return $du || $au ? $libelle.' : '.($du ? Carbon::parse($du)->format('d/m/Y') : '…').' → '.($au ? Carbon::parse($au)->format('d/m/Y') : '…') : null;
            });
    }
}
