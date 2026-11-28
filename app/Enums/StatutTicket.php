<?php

namespace App\Enums;

enum StatutTicket: string
{
    case Reserve  = 'reserve';   // Billet réservé mais pas encore payé
    case Paye     = 'paye';      // Paiement confirmé
    case Utilise  = 'utilise';   // Billet scanné à l'entrée
    case Annule   = 'annule';    // Billet annulé
    case Expire   = 'expire';    // Date du match passée, billet non utilisé
}