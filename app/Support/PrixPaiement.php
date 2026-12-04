<?php

namespace App\Support;

/**
 * Règle unique des prix payés en ligne (mission §13, décision du 1er décembre 2026) :
 * le prix affiché sur le site est exactement le total débité au client. Aucune ligne de frais n'est ajoutée ;
 * les frais SasPay sont déduits de ce que reçoit Mondialito (mode « DEDUCTED »).
 *
 * Le montant n'est jamais modifié : il est transmis tel quel, en chaîne décimale (« 5000.00 »).
 */
final class PrixPaiement
{
    /** Mode de frais SasPay imposé : frais déduits du montant reçu, jamais ajoutés au client. */
    public const MODE_FRAIS = 'DEDUCTED';

    /** Plus petit montant payable en ligne (SasPay), 0 si le paiement en ligne n'est pas activé. */
    public static function minimum(): int
    {
        return \App\Services\SasPay::estConfigure() ? max(0, (int) config('mondialito.saspay.minimum', 200)) : 0;
    }

    /** Règle de formulaire : un prix est gratuit (0) ou au moins le minimum du paiement en ligne. */
    public static function regle(): \Closure
    {
        return function ($attribute, $value, $fail) {
            $min = self::minimum();
            if ($min > 0 && (int) $value > 0 && (int) $value < $min) {
                $fail('Le paiement en ligne commence à '.number_format($min, 0, ',', ' ').' F CFA : mettez 0 (gratuit) ou au moins '.number_format($min, 0, ',', ' ').' F.');
            }
        };
    }

    /** Montant à demander au client, identique au prix affiché, en chaîne décimale. */
    public static function montantClient(int $prixAffiche): string
    {
        if ($prixAffiche < 0) {
            throw new \InvalidArgumentException('Un prix ne peut pas être négatif.');
        }

        return number_format($prixAffiche, 2, '.', '');
    }

    /**
     * Le client a-t-il été débité d'autre chose que le prix affiché ? (contrôle après paiement, sans rien modifier)
     * Retourne l'écart en francs (positif = débité en plus), ou null si SasPay n'a pas donné le montant débité.
     */
    public static function ecartDebite(int $prixAffiche, array $infos): ?int
    {
        $debite = $infos['debited_amount'] ?? $infos['charged'] ?? null;
        if (! is_numeric($debite)) {
            return null;
        }

        return (int) round((float) $debite) - $prixAffiche;
    }
}
