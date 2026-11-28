<?php

namespace App\Enums;

enum TypeTicket: string
{
    case Tribune      = 'tribune';       // Place assise standard
    case Pelouse      = 'pelouse';       // Debout autour du terrain
    case Famille      = 'famille';       // Zone familles des joueurs
}