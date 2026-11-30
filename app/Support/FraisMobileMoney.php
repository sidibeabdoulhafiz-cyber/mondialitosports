<?php

namespace App\Support;

/**
 * Estimation des frais Mobile Money (encaissement + retrait) et prix conseillés.
 * Toutes les valeurs sont en F CFA, arrondies à l'unité supérieure (estimation prudente).
 */
final class FraisMobileMoney
{
    private static function c(string $cle): float
    {
        return (float) config('mondialito.frais.'.$cle);
    }

    /** Frais d'encaissement payés sur un paiement de $prix. */
    public static function encaissement(int $prix): int
    {
        if ($prix <= 0) {
            return 0;
        }
        $f = (int) ceil($prix * self::c('encaissement_taux') / 100);

        return $prix >= self::c('encaissement_min_des') ? max((int) self::c('encaissement_min'), $f) : $f;
    }

    /** Part variable des frais de retrait (le fixe est payé une seule fois par retrait groupé). */
    public static function retrait(int $montant): int
    {
        return $montant > 0 ? (int) ceil($montant * self::c('retrait_taux') / 100) : 0;
    }

    /** Détail pour un client qui paie $prix. */
    public static function detail(int $prix): array
    {
        $enc = self::encaissement($prix);
        $ret = self::retrait($prix - $enc);

        return [
            'prix' => $prix,
            'encaissement' => $enc,
            'retrait' => $ret,
            'frais' => $enc + $ret,
            'net' => max(0, $prix - $enc - $ret),
            'fixe' => (int) self::c('retrait_fixe'),
        ];
    }

    public static function net(int $prix): int
    {
        return self::detail($prix)['net'];
    }

    /** Plus petit prix client qui laisse au moins $net après tous les frais (hors fixe de retrait). */
    public static function prixPourNet(int $net): int
    {
        if ($net <= 0) {
            return 0;
        }
        $p = max(1, (int) floor($net / ((1 - self::c('encaissement_taux') / 100) * (1 - self::c('retrait_taux') / 100))) - 2);
        while (self::net($p) < $net) {
            $p++;
        }

        return $p;
    }

    /**
     * Deux prix « ronds » au-dessus de $prix : arrondi proche (50 F sous 1 000 F, 100 F au-delà)
     * et palier psychologique (500, 1 000, 1 500, 2 000…).
     *
     * @return array<int, int>
     */
    public static function prixRonds(int $prix): array
    {
        if ($prix <= 0) {
            return [];
        }
        $pas = $prix < 1000 ? 50 : 100;
        $proche = (int) (ceil($prix / $pas) * $pas);

        $paliers = [500, 1000, 1500, 2000, 2500, 3000, 4000, 5000, 7500, 10000, 15000, 20000, 25000, 30000, 40000, 50000, 75000, 100000];
        $palier = null;
        foreach ($paliers as $v) {
            if ($v >= $prix && $v > $proche) {
                $palier = $v;
                break;
            }
        }
        $palier ??= (int) (ceil(($proche + 1) / 50000) * 50000);

        return array_values(array_unique([$proche, $palier]));
    }

    public static function petitMontant(int $prix): bool
    {
        return $prix > 0 && $prix < self::c('petit_montant');
    }

    /** Pourcentage de frais (pour l'affichage). */
    public static function pourcentage(int $base, int $prix): string
    {
        return $base > 0 ? number_format(($prix - $base) / $base * 100, 1, ',', ' ').' %' : '0 %';
    }
}
