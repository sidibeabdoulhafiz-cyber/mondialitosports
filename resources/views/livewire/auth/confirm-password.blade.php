<x-layouts::auth title="Confirmer le mot de passe">
    <div class="space-y-6">
        <div>
            <h1 class="ms-titre text-3xl text-ms-navy">Zone protégée</h1>
            <p class="mt-1 text-ms-gris">Pour ouvrir les réglages de sécurité, confirmez votre mot de passe.</p>
        </div>

        <x-auth-session-status class="text-center" :status="session('status')" />

        <form method="POST" action="{{ route('password.confirm.store') }}" class="space-y-5" x-data="{ envoi: false }" x-on:submit="envoi = true">
            @csrf
            <flux:input name="password" label="Mot de passe" type="password" required autocomplete="current-password" placeholder="Votre mot de passe" viewable autofocus />
            @error('password')<p class="text-sm font-medium text-ms-direct">{{ $message }}</p>@enderror
            <x-auth.bouton attente="Vérification…" data-test="confirm-password-button">Confirmer</x-auth.bouton>
        </form>

        <p class="text-center text-sm">
            <a href="{{ route('password.request') }}" class="ms-lien">Mot de passe oublié ?</a>
        </p>
    </div>
</x-layouts::auth>
