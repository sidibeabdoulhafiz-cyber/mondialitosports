<?php

namespace App\Enums;

enum TypeCarton: string implements \Filament\Support\Contracts\HasLabel, \Filament\Support\Contracts\HasColor
{
    case Jaune   = 'jaune';
    case Rouge  = 'rouge';
    case Jaune_rouge  = 'jaune_rouge';

    public function label(): string
    {
        return match ($this) {
            self::Jaune => 'Jaune',
            self::Rouge => 'Rouge',
            self::Jaune_rouge => 'Deuxième jaune (rouge)',
        };
    }

    public function getLabel(): string
    {
        return $this->label();
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Jaune => 'warning',
            self::Rouge => 'danger',
            self::Jaune_rouge => 'danger',
        };
    }
}
