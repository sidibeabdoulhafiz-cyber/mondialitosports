<?php

namespace App\Livewire\Auth;

use App\Models\User;
use App\Services\CodeVerificationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Component;

/**
 * Saisie du code reçu par e-mail pour terminer l'inscription.
 * Fonctionne connecté (juste après l'inscription) ou non (lien de l'e-mail ouvert sur un autre appareil) :
 * un code juste prouve l'adresse, le compte est alors connecté automatiquement, avec un message de bienvenue.
 */
class VerifierCode extends Component
{
    public string $email = '';

    public string $code = '';

    public function mount(): void
    {
        $u = auth()->user();
        $this->email = $u?->email ?? (string) request()->query('email', '');

        // Compte connecté, adresse pas encore confirmée, aucun code en cours (ou expiré) : on en envoie un
        if ($u && ! $u->hasVerifiedEmail() && (! $u->email_code || ! $u->email_code_expire_at || $u->email_code_expire_at->isPast())
            && app(CodeVerificationService::class)->attenteRenvoi($u) === 0) {
            $u->sendEmailVerificationNotification();
            session()->flash('status', 'Un code de confirmation vient de partir à '.$u->email.'.');
        }
    }

    private function compte(): ?User
    {
        return auth()->user() ?? User::where('email', mb_strtolower(trim($this->email)))->first();
    }

    public function valider(CodeVerificationService $service)
    {
        $this->validate(['email' => ['required', 'email'], 'code' => ['required']],
            ['email.required' => 'Indiquez votre adresse e-mail.', 'code.required' => 'Saisissez le code à 6 chiffres reçu par e-mail.']);

        $cle = 'code-email:'.request()->ip();
        if (RateLimiter::tooManyAttempts($cle, 10)) {
            $this->addError('code', 'Trop d’essais. Réessayez dans une minute.');

            return null;
        }
        RateLimiter::hit($cle, 60);

        $u = $this->compte();
        if (! $u) {
            $this->addError('code', 'Ce code ne correspond à aucune inscription en cours.');

            return null;
        }
        if ($erreur = $service->verifier($u, $this->code)) {
            $this->addError('code', $erreur);

            return null;
        }
        RateLimiter::clear($cle);

        // Connexion automatique : le code prouve que l'adresse lui appartient
        if (! auth()->check()) {
            Auth::login($u);
            session()->regenerate();
        }
        if (! auth()->check()) {
            // Cas rare : connexion impossible ; on prépare la page de connexion avec son adresse
            return $this->redirect(route('login', ['email' => $u->email]));
        }
        session()->flash('bienvenue', 'Merci et bienvenue '.Str::of($u->name)->before(' ').' ! Votre compte est confirmé.');

        return $this->redirect(redirect()->intended(route('compte.demarrer'))->getTargetUrl(), navigate: false);
    }

    public function renvoyer(CodeVerificationService $service): void
    {
        $this->resetErrorBag();
        $u = $this->compte();
        if (! $u || $u->hasVerifiedEmail()) {
            $this->addError('code', $u ? 'Votre adresse est déjà confirmée : connectez-vous.' : 'Indiquez l’adresse e-mail utilisée à l’inscription.');

            return;
        }
        if ($attente = $service->attenteRenvoi($u)) {
            $this->addError('code', 'Patientez encore '.$attente.' secondes avant de demander un nouveau code.');

            return;
        }
        $u->sendEmailVerificationNotification();
        $this->code = '';
        session()->flash('status', 'Un nouveau code vient de partir à '.$u->email.'.');
    }

    public function render()
    {
        return view('livewire.auth.verifier-code', ['connecte' => auth()->check()]);
    }
}
