<?php

namespace App\Enums;

enum StatutFixture: string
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
            self::Terminer => 'Terminé',
            self::Reporter => 'Reporté',
            self::Annuler => 'Annulé',
        };
    }
}
