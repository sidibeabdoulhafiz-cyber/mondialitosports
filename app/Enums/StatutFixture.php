<?php

namespace App\Enums;

enum StatutFixture: string implements \Filament\Support\Contracts\HasLabel, \Filament\Support\Contracts\HasColor
{
    case Planifier = 'planifie';
    case Encours = 'encours';
    case Terminer = 'termine';
    case Reporter = 'reporte';
    case Annuler = 'annule';

    public function label(): string
    {
        return match ($this) {
            self::Planifier => 'À venir',
            self::Encours => 'En cours',
            self::Terminer => 'Fin du match',
            self::Reporter => 'Reporté',
            self::Annuler => 'Annulé',
        };
    }

    public function getLabel(): string
    {
        return $this->label();
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Planifier => 'gray',
            self::Encours => 'success',
            self::Terminer => 'info',
            self::Reporter => 'warning',
            self::Annuler => 'danger',
        };
    }
}
