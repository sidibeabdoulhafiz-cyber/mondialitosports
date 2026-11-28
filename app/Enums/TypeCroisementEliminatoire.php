<?php

namespace App\Enums;

enum TypeCroisementEliminatoire: string
{
    case Tirage = 'tirage';
    case Classement = 'classement';
    case Poule = 'poules';
    case Libre = 'libre';

    public function label(): string
    {
        return match ($this) {
            self::Tirage => 'Tirage au sort',
            self::Classement => 'Classement',
            self::Poule => 'Par poules',
            self::Libre => 'Libre',
        };
    }
}
