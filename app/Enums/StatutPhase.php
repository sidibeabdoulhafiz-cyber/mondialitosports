<?php
namespace App\Enums;

enum StatutPhase:string {
    case EnAttente='en_attente';
    case EnCours='en_cours';
    case Terminer='termine';
}