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
