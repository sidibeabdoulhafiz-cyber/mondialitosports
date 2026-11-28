<?php

namespace App\Enums;

enum TypeCroisementEliminatoire: string
{
  case Tirage = 'Tirage au sort';
  case Classement = 'Classement';
  case Poule = 'Par poules';
  case Libre = 'Libre';
}
