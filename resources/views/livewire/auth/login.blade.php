<x-layouts::auth title="Connexion">
    <div class="space-y-6">
        <x-auth.onglets actif="login" />

        <div>
            <h1 class="ms-titre text-3xl text-ms-navy">Bon retour !</h1>
            <p class="mt-1 text-ms-gris">Connectez-vous pour retrouver vos billets, votre équipe et vos votes.</p>
        </div>

        @if (session('status'))
            <p class="rounded-2xl bg-green-50 px-4 py-3 text-sm font-medium text-green-800 ring-1 ring-green-200" role="status">{{ session('status') }}</p>
        @endif

        <form method="POST" action="{{ route('login.store') }}" class="space-y-5" x-data="{ envoi: false }" x-on:submit="envoi = true" novalidate>
            @csrf
            <x-auth.champ nom="email" libelle="Adresse e-mail" type="email" :valeur="old('email', request('email'))" required autofocus autocomplete="email" inputmode="email" autocapitalize="none" spellcheck="false" placeholder="vous@exemple.com" />

            <x-auth.champ nom="password" libelle="Mot de passe" type="password" required autocomplete="current-password" placeholder="Votre mot de passe">
                @if (Route::has('password.request'))
                    <x-slot:lien><a href="{{ route('password.request') }}" class="ms-lien text-sm">Oublié ?</a></x-slot:lien>
                @endif
            </x-auth.champ>

            <label class="flex items-center gap-3 text-sm text-ms-navy">
                <input type="checkbox" name="remember" value="1" @checked(old('remember', true)) class="size-5 rounded border-ms-ligne text-ms-bleu focus:ring-ms-bleu">
                Rester connecté sur cet appareil
            </label>

            <x-auth.bouton attente="Connexion…" data-test="login-button">Se connecter</x-auth.bouton>
        </form>

        @if (Route::has('register'))
            <p class="text-center text-sm text-ms-gris">Pas encore de compte ? <a href="{{ route('register') }}" class="ms-lien">Créez-le en une minute</a></p>
        @endif
    </div>
</x-layouts::auth>
