<?php

namespace App\Enums;

enum StatutEquipe: string implements \Filament\Support\Contracts\HasLabel, \Filament\Support\Contracts\HasColor
{
    case EnAttente = 'en_attente';
    case Approuve = 'approuve';
    case Rejete = 'rejete';
    case Disqualifiee = 'disqualifiee';

    public function label(): string
    {
        return match ($this) {
            self::EnAttente => 'À valider',
            self::Approuve => 'Inscrite',
            self::Rejete => 'Refusée',
            self::Disqualifiee => 'Disqualifiée',
        };
    }

    public function getLabel(): string
    {
        return $this->label();
    }

    public function getColor(): string
    {
        return match ($this) {
            self::EnAttente => 'warning',
            self::Approuve => 'success',
            self::Rejete => 'danger',
            self::Disqualifiee => 'gray',
        };
    }
}
