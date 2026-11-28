<?php

namespace App\Enums;

enum StatutTournoi: string
{
    case Brouillon = 'brouillon'; // Tournoi créé mais pas encore ouvert
    case Ouvert    = 'ouvert';    // Inscriptions ouvertes
    case EnCours   = 'en_cours';   // Tournoi en cours de jeu
    case Termine   = 'termine';   // Tournoi terminé
    
}