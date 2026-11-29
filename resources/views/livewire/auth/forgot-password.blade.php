<x-layouts::auth title="Mot de passe oublié">
    <div class="space-y-6">
        <a href="{{ route('login') }}" class="ms-lien inline-flex items-center gap-1 text-sm">
            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="m15 6-6 6 6 6"/></svg> Retour à la connexion
        </a>
        <div>
            <h1 class="ms-titre text-3xl text-ms-navy">Mot de passe oublié ?</h1>
            <p class="mt-1 text-ms-gris">Indiquez votre adresse e-mail : vous recevrez un lien pour en choisir un nouveau.</p>
        </div>

        @if (session('status'))
            <p class="rounded-2xl bg-green-50 px-4 py-3 text-sm font-medium text-green-800 ring-1 ring-green-200" role="status">{{ session('status') }}</p>
        @endif

        <form method="POST" action="{{ route('password.email') }}" class="space-y-5" x-data="{ envoi: false }" x-on:submit="envoi = true" novalidate>
            @csrf
            <x-auth.champ nom="email" libelle="Adresse e-mail" type="email" :valeur="old('email')" required autofocus autocomplete="email" inputmode="email" autocapitalize="none" spellcheck="false" placeholder="vous@exemple.com" />
            <x-auth.bouton attente="Envoi…" data-test="email-password-reset-link-button">Recevoir le lien</x-auth.bouton>
        </form>
        <p class="text-center text-xs text-ms-gris">Rien reçu après quelques minutes ? Regardez dans les courriers indésirables.</p>
    </div>
</x-layouts::auth>
