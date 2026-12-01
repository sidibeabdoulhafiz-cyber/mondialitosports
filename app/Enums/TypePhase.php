<?php

namespace App\Enums;

enum TypePhase: string
{
    case Groupes           = 'groupes';
    case TrenteDeuziemeFin = 'trente_deuxieme_finale'; // 32 équipes
    case SeiziemeFin       = 'seizieme_finale';         // 16 équipes
    case HuitiemeFin       = 'huitieme_finale';         // 8 équipes
    case QuartFin          = 'quart_finale';            // 4 équipes
    case DemiFin           = 'demi_finale';             // 2 équipes
    case TroisiemePlace    = 'troisieme_place';         // match de classement
    case Finale            = 'finale';                  // match final
    case Tour              = 'tour';                    // élimination « tour par tour » : un tour quel que soit le nombre d'équipes (24, 12, 6…)
    case Barrage           = 'barrage';                 // tour à nombre impair : match de qualification (ex. 3 équipes → 1 exemptée + 1 barrage)
}