<x-layouts::auth title="Nouveau mot de passe">
    <div class="space-y-6">
        <div>
            <h1 class="ms-titre text-3xl text-ms-navy">Nouveau mot de passe</h1>
            <p class="mt-1 text-ms-gris">Choisissez-le, puis connectez-vous avec.</p>
        </div>
        <form method="POST" action="{{ route('password.update') }}" class="space-y-5" x-data="{ envoi: false }" x-on:submit="envoi = true" novalidate>
            @csrf
            <input type="hidden" name="token" value="{{ request()->route('token') }}">
            <x-auth.champ nom="email" libelle="Adresse e-mail" type="email" :valeur="old('email', request('email'))" required autocomplete="email" inputmode="email" autocapitalize="none" />
            <x-auth.champ nom="password" libelle="Nouveau mot de passe" type="password" required autofocus autocomplete="new-password" placeholder="8 caractères au moins, avec une lettre et un chiffre" />
            <x-auth.champ nom="password_confirmation" libelle="Confirmer le mot de passe" type="password" required autocomplete="new-password" />
            <x-auth.bouton attente="Enregistrement…" data-test="reset-password-button">Enregistrer le mot de passe</x-auth.bouton>
        </form>
    </div>
</x-layouts::auth>
