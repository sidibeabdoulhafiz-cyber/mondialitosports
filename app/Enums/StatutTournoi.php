<?php

namespace App\Enums;

enum StatutTournoi: string implements \Filament\Support\Contracts\HasLabel, \Filament\Support\Contracts\HasColor
{
    case Brouillon = 'brouillon'; // Tournoi créé mais pas encore ouvert
    case Ouvert    = 'ouvert';    // Inscriptions ouvertes
    case EnCours   = 'en_cours';   // Tournoi en cours de jeu
    case Termine   = 'termine';   // Tournoi terminé
    case Annule    = 'annule';    // Tournoi annulé (n'apparaît plus sur le site, sauf compétition épinglée)

    public function label(): string
    {
        return match ($this) {
            self::Brouillon => 'Brouillon',
            self::Ouvert => 'Inscriptions ouvertes',
            self::EnCours => 'En cours',
            self::Termine => 'Terminé',
            self::Annule => 'Annulé',
        };
    }

    public function couleur(): string
    {
        return match ($this) {
            self::Brouillon => 'gray',
            self::Ouvert => 'success',
            self::EnCours => 'info',
            self::Termine => 'gray',
            self::Annule => 'danger',
        };
    }

    public function getLabel(): string
    {
        return $this->label();
    }

    public function getColor(): string
    {
        return $this->couleur();
    }
}
