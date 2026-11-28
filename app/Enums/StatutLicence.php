<?php

namespace App\Enums;

enum StatutLicence: string implements \Filament\Support\Contracts\HasLabel, \Filament\Support\Contracts\HasColor
{
    case Active = 'active';
    case Suspendus = 'suspendu';
    case Expire = 'expire';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Suspendus => 'Suspendue',
            self::Expire => 'Expirée',
        };
    }

    public function getLabel(): string
    {
        return $this->label();
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Suspendus => 'danger',
            self::Expire => 'gray',
        };
    }
}
