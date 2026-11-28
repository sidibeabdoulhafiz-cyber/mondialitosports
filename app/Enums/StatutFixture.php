<?php
namespace App\Enums;

enum StatutFixture:string {
    case Planifier= 'planifie';
    case Encours= 'encours';
    case Terminer= 'termine';
    case Annuler= 'annule';
}