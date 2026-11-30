<?php

namespace App\Filament\Support;

use App\Support\FraisMobileMoney;
use Filament\Actions\Action;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\HtmlString;

/**
 * Aide au calcul des frais Mobile Money, affichée sous un champ de montant (le champ doit être ->live()).
 * Montre ce que l'organisation reçoit vraiment et propose des prix ronds à appliquer d'un clic.
 */
final class AideFrais
{
    public static function sous(string $champ): Group
    {
        $valeur = fn (Get $get): int => max(0, (int) preg_replace('/\D/', '', (string) $get($champ)));
        $propositions = fn (Get $get): array => FraisMobileMoney::prixRonds(FraisMobileMoney::prixPourNet($valeur($get)));

        $bouton = fn (int $i) => Action::make('aide_frais_'.$champ.'_'.$i)
            ->label(fn (Get $get) => 'Utiliser '.self::f($propositions($get)[$i] ?? 0))
            ->icon('heroicon-m-check')->size('sm')->color($i === 0 ? 'primary' : 'gray')->outlined($i > 0)
            ->visible(fn (Get $get) => $valeur($get) > 0 && isset($propositions($get)[$i]) && $propositions($get)[$i] !== $valeur($get))
            ->action(fn (Get $get, Set $set) => $set($champ, $propositions($get)[$i]));

        return Group::make([
            Text::make(fn (Get $get) => new HtmlString(view('filament.aide.frais', [
                'montant' => $valeur($get),
                'rempli' => filled($get($champ)),
            ])->render())),
            Actions::make([$bouton(0), $bouton(1)])->key('aide_frais_'.$champ)->visible(fn (Get $get) => $valeur($get) > 0),
        ])->columnSpanFull();
    }

    public static function f(int $v): string
    {
        return number_format($v, 0, ',', ' ').' F';
    }
}
