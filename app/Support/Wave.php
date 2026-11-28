<?php

namespace App\Support;

use Illuminate\Support\Facades\App;

/**
 * Lien de paiement Wave (marchand) avec le montant exact pré-rempli (« amount »).
 * Ce n'est pas une API : le client confirme le paiement dans son application Wave,
 * puis envoie le justificatif sur le site (voir PaiementService).
 *
 * Réglage : WAVE_LINK dans le .env (lien « https://pay.wave.com/m/… » de votre compte Wave Business).
 */
final class Wave
{
    public static function lienDeBase(): string
    {
        return self::nettoyer((string) config('mondialito.wave_link', ''));
    }

    public static function lien(?int $montant = null): ?string
    {
        $lien = self::lienDeBase();
        if (! self::lienAccepte($lien)) {
            return null;
        }

        return $montant && $montant > 0 ? self::avecMontant($lien, $montant) : $lien;
    }

    public static function avecMontant(string $lien, int $montant): string
    {
        $base = self::nettoyer($lien);

        return $base.(str_contains($base, '?') ? '&' : '?').'amount='.$montant;
    }

    /** Retire un « amount=… » déjà collé au lien copié depuis Wave. */
    public static function nettoyer(string $lien): string
    {
        $lien = trim($lien);
        if ($lien === '' || ! str_contains($lien, '?')) {
            return $lien;
        }
        [$chemin, $requete] = explode('?', $lien, 2);
        parse_str($requete, $params);
        unset($params['amount']);

        return $params ? $chemin.'?'.http_build_query($params) : $chemin;
    }

    public static function lienAccepte(string $lien): bool
    {
        if ($lien === '') {
            return false;
        }

        return str_starts_with($lien, 'https://') || (! App::environment('production') && str_starts_with($lien, 'http://'));
    }

    /** Numéro WhatsApp/Wave de secours affiché si le lien n'est pas configuré. */
    public static function estConfigure(): bool
    {
        return self::lien() !== null;
    }
}
