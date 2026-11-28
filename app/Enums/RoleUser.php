<?php
namespace App\Enums;

enum RoleUser: string
{
    case Admin     = 'admin';     // Gère tout
    case President = 'president'; // Gère son équipe
    case Spectateur   = 'spectateur';   // spectateur
    case Controleur   = 'controleur';   // agent de contrôle des billets à l'entrée
}