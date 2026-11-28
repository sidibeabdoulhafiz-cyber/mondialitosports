<?php

namespace App\Enums;

enum StatutEquipe: string
{
    case EnAttente = 'en_attente';
    case Approuve = 'approuve';
    case Rejete = 'rejete';
}
