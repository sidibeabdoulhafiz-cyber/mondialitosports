<?php

namespace App\Enums;

enum StatutPaiement:string
{
    case En_attente = 'en_attente';
    case Confirmer = 'confirme';
    case Echouer = 'echoue';
    case Rembourser = 'rembourse';
}
