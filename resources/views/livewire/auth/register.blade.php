<x-layouts::auth title="Créer un compte">
    <div class="space-y-6">
        <x-auth.onglets actif="register" />

        <div>
            <h1 class="ms-titre text-3xl text-ms-navy">Bienvenue chez Mondialito</h1>
            <p class="mt-1 text-ms-gris">Votre compte est prêt tout de suite : vous êtes connecté dès la fin de l’inscription.</p>
        </div>

        <form method="POST" action="{{ route('register.store') }}" class="space-y-5" x-data="{ envoi: false, mdp: '' }" x-on:submit="envoi = true" novalidate>
            @csrf
            <x-auth.champ nom="name" libelle="Prénom et nom" :valeur="old('name')" required autofocus autocomplete="name" autocapitalize="words" placeholder="Ex. : Awa Koné" />
            <x-auth.champ nom="email" libelle="Adresse e-mail" type="email" :valeur="old('email')" required autocomplete="email" inputmode="email" autocapitalize="none" spellcheck="false" placeholder="vous@exemple.com"
                aide="Vos billets et la confirmation de vos paiements y seront envoyés." />
            <x-auth.champ nom="telephone" libelle="Téléphone (facultatif)" type="tel" :valeur="old('telephone')" inputmode="tel" autocomplete="tel" placeholder="07 00 00 00 00"
                aide="Utile pour vous joindre le jour du match." />
            <div>
                <x-auth.champ nom="password" libelle="Mot de passe" type="password" required autocomplete="new-password" placeholder="8 caractères au moins" x-model="mdp" />
                <ul class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-xs" aria-live="polite">
                    <li class="flex items-center gap-1.5" x-bind:class="mdp.length >= 8 ? 'text-green-700' : 'text-ms-gris'"><span x-text="mdp.length >= 8 ? '✓' : '•'">•</span> 8 caractères</li>
                    <li class="flex items-center gap-1.5" x-bind:class="/[A-Za-zÀ-ÿ]/.test(mdp) ? 'text-green-700' : 'text-ms-gris'"><span x-text="/[A-Za-zÀ-ÿ]/.test(mdp) ? '✓' : '•'">•</span> une lettre</li>
                    <li class="flex items-center gap-1.5" x-bind:class="/\d/.test(mdp) ? 'text-green-700' : 'text-ms-gris'"><span x-text="/\d/.test(mdp) ? '✓' : '•'">•</span> un chiffre</li>
                </ul>
            </div>
            <x-auth.champ nom="password_confirmation" libelle="Confirmer le mot de passe" type="password" required autocomplete="new-password" placeholder="Le même, une seconde fois" />

            <label class="flex cursor-pointer items-start gap-3 rounded-2xl border border-ms-ligne bg-[#F3F5FC] p-4 text-sm">
                <input type="checkbox" name="je_suis_president" value="1" @checked(old('je_suis_president')) class="mt-0.5 size-5 shrink-0 rounded border-ms-ligne text-ms-navy">
                <span>
                    <span class="block font-bold text-ms-navy">Je suis président d’une équipe</span>
                    <span class="mt-0.5 block text-ms-gris">Cochez cette case si vous voulez inscrire une équipe, gérer vos joueurs et acheter des licences. Mondialito Sports valide votre demande ; en attendant, vous avez un compte de spectateur.</span>
                </span>
            </label>

            <x-auth.bouton attente="Création du compte…" data-test="register-user-button">Créer mon compte</x-auth.bouton>
            <p class="text-center text-xs text-ms-gris">En créant un compte, vous acceptez que Mondialito Sports vous écrive au sujet de vos achats et inscriptions.</p>
        </form>

        <p class="text-center text-sm text-ms-gris">Déjà inscrit ? <a href="{{ route('login') }}" class="ms-lien">Se connecter</a></p>
    </div>
</x-layouts::auth>
