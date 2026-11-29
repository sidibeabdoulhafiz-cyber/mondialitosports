<?php

namespace App\Services;

use App\Mail\CodeVerification;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

/**
 * Confirmation de l'adresse e-mail par code à 6 chiffres :
 * code chiffré en base, valable 30 minutes, 5 essais au plus, renvoi possible après 60 secondes.
 */
class CodeVerificationService
{
    public const DUREE_MINUTES = 30;

    public const ESSAIS = 5;

    public const DELAI_RENVOI = 60;

    public function envoyer(User $u): void
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $u->forceFill([
            'email_code' => Hash::make($code),
            'email_code_expire_at' => now()->addMinutes(self::DUREE_MINUTES),
            'email_code_essais' => 0,
            'email_code_envoye_at' => now(),
        ])->save();
        Mail::to($u->email)->send(new CodeVerification($u, $code));
    }

    /** Secondes à attendre avant de pouvoir renvoyer un code (0 = possible). */
    public function attenteRenvoi(User $u): int
    {
        if (! $u->email_code_envoye_at) {
            return 0;
        }

        return max(0, self::DELAI_RENVOI - (int) $u->email_code_envoye_at->diffInSeconds(now()));
    }

    /** null si le code est bon (adresse confirmée), sinon le message d'erreur à afficher. */
    public function verifier(User $u, string $code): ?string
    {
        $code = preg_replace('/\D/', '', $code);
        if ($u->hasVerifiedEmail()) {
            return null;
        }
        if (! $u->email_code || ! $u->email_code_expire_at || $u->email_code_expire_at->isPast()) {
            return 'Ce code a expiré. Demandez-en un nouveau.';
        }
        if ($u->email_code_essais >= self::ESSAIS) {
            return 'Trop d’essais avec ce code. Demandez-en un nouveau.';
        }
        if (strlen($code) !== 6 || ! Hash::check($code, $u->email_code)) {
            $u->forceFill(['email_code_essais' => $u->email_code_essais + 1])->save();
            $reste = self::ESSAIS - $u->email_code_essais;

            return $reste > 0 ? 'Code incorrect. Il vous reste '.$reste.' essai'.($reste > 1 ? 's' : '').'.' : 'Trop d’essais avec ce code. Demandez-en un nouveau.';
        }
        $u->forceFill(['email_code' => null, 'email_code_expire_at' => null, 'email_code_essais' => 0])->save();
        $u->markEmailAsVerified();
        event(new \Illuminate\Auth\Events\Verified($u));

        return null;
    }
}
