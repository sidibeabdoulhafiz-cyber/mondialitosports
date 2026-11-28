<?php
namespace App\Enums;

enum TypeBut: string implements \Filament\Support\Contracts\HasLabel, \Filament\Support\Contracts\HasColor
{
    case Normal   = 'normal';
    case Csc  = 'csc';
    case Penalty  = 'penalty';

    public function label(): string
    {
        return match ($this) {
            self::Normal => 'But',
            self::Csc => 'Contre son camp',
            self::Penalty => 'Penalty',
        };
    }

    public function getLabel(): string
    {
        return $this->label();
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Normal => 'success',
            self::Csc => 'gray',
            self::Penalty => 'info',
        };
    }
}
