<?php
namespace App\Enums;

enum RoleUser: string implements \Filament\Support\Contracts\HasLabel, \Filament\Support\Contracts\HasColor
{
    case Admin     = 'admin';     // Gère tout
    case President = 'president'; // Gère son équipe
    case Spectateur   = 'spectateur';   // spectateur
    case Controleur   = 'controleur';   // agent de contrôle des billets à l'entrée
    case Gestionnaire = 'gestionnaire'; // gestionnaire de match : tient la feuille des matchs qui lui sont confiés

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrateur',
            self::President => 'Président d’équipe',
            self::Spectateur => 'Spectateur',
            self::Controleur => 'Agent de contrôle',
            self::Gestionnaire => 'Gestionnaire de match',
        };
    }

    public function getLabel(): string
    {
        return $this->label();
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Admin => 'primary',
            self::President => 'info',
            self::Spectateur => 'gray',
            self::Controleur => 'warning',
            self::Gestionnaire => 'success',
        };
    }
}
