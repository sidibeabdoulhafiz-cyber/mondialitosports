<?php
namespace App\Enums;

enum MoyenPaiement:string {
  case Wave='wave';
  case OrangeMoney='orange_money';
  case MtnMoney='mtn_money';
  case MoovMoney='moov_money';
  case Cash='cash';
}