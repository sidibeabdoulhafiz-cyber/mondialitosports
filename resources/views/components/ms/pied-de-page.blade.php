{{--
    Pied de page commun (site et espace d'un tournoi), en 4 colonnes :
    marque, « Mondialito », « Équipes et tournois », « Confiance et support », puis une ligne de copyright.
    $tournoi : tournoi affiché (espace d'un tournoi), sinon le tournoi actif.
--}}
@props(['tournoi' => null])
@php
    $c = config('mondialito');
    $actif = $tournoi ?? \App\Models\Tournoi::actif();
    $ouvert = $actif?->statut?->value === 'ouvert' ? $actif : \App\Models\Tournoi::where('statut', 'ouvert')->latest('date_debut')->first();
    $inscription = $ouvert && \App\Support\Acces::voitInscription() ? route('tournois.inscription', $ouvert) : null;
    $u = auth()->user();
    $lien = 'ms-focus rounded hover:text-white';
    $titre = 'text-sm font-bold uppercase tracking-wide text-white';
@endphp
<footer data-nosnippet {{ $attributes->class('bg-ms-navy text-white/75') }}>
    <div class="mx-auto grid grid-cols-1 max-w-6xl gap-10 px-4 py-12 sm:grid-cols-2 sm:px-6 lg:grid-cols-[1.4fr_1fr_1fr_1.2fr] lg:gap-8">
        {{-- Marque --}}
        <div>
            <img src="{{ asset('images/logo-blanc.png') }}" alt="Mondialito Sports" width="150" height="68" class="h-14 w-auto" loading="lazy">
            <p class="mt-4 max-w-sm text-sm leading-relaxed">
                @if ($tournoi)
                    {{ $tournoi->nom }}{{ $tournoi->date_debut ? ' · '.$tournoi->date_debut->translatedFormat('j M').($tournoi->date_fin ? ' – '.$tournoi->date_fin->translatedFormat('j M Y') : '') : '' }}{{ $tournoi->ville ? ' · '.$tournoi->ville->nom : '' }}
                @else
                    Le média qui fait vivre le sport : actualité sportive, tournois, billetterie, votes et licences en Côte d’Ivoire.
                @endif
            </p>
            <x-ms.reseaux class="mt-5" />
            <div class="mt-6">
                <p class="mb-2 text-sm font-semibold text-ms-jaune">Alertes</p>
                <x-ms.alertes ton="sombre" />
            </div>
        </div>

        {{-- Le site --}}
        <nav aria-labelledby="pp-site">
            <h2 id="pp-site" class="{{ $titre }}">Mondialito</h2>
            <ul class="mt-4 space-y-2.5 text-sm">
                @if ($actif)
                    <li><a href="{{ route('tournois.show', $actif) }}" wire:navigate class="{{ $lien }}">Tournoi en cours : {{ $actif->nom }}</a></li>
                @endif
                <li><a href="{{ route('tournois') }}" wire:navigate class="{{ $lien }}">Tous les tournois</a></li>
                <li><a href="{{ route('actualites') }}" wire:navigate class="{{ $lien }}">Actualités</a></li>
                <li><a href="{{ route('billetterie') }}" wire:navigate class="{{ $lien }}">Billetterie</a></li>
                <li><a href="{{ route('votes') }}" wire:navigate class="{{ $lien }}">Votes et distinctions</a></li>
                <li><a href="{{ route('historique') }}" wire:navigate class="{{ $lien }}">Historique</a></li>
                <li><a href="{{ route('palmares') }}" wire:navigate class="{{ $lien }}">Palmarès</a></li>
                <li><a href="{{ route('carrieres') }}" wire:navigate class="{{ $lien }}">Statistiques et carrières</a></li>
                <li><a href="{{ route('apropos') }}" wire:navigate class="{{ $lien }} font-semibold text-white/90">À propos de Mondialito</a></li>
            </ul>
        </nav>

        {{-- Équipes, tournois et compte --}}
        <nav aria-labelledby="pp-equipes">
            <h2 id="pp-equipes" class="{{ $titre }}">Équipes et tournois</h2>
            <ul class="mt-4 space-y-2.5 text-sm">
                @if ($inscription)
                    <li><a href="{{ $inscription }}" wire:navigate class="{{ $lien }}">Inscrire une équipe</a></li>
                @endif
                @if ($u)
                    <li><a href="{{ route('compte') }}" wire:navigate class="{{ $lien }}">Mon espace</a></li>
                    @if ($u->peutGererEquipe())
                        <li><a href="{{ route('compte.equipes') }}" wire:navigate class="{{ $lien }}">Mon équipe et licences</a></li>
                    @endif
                    <li><a href="{{ route('compte.billets') }}" wire:navigate class="{{ $lien }}">Mes billets</a></li>
                @else
                    <li><a href="{{ route('connexion') }}" x-data x-bind:href="@js(route('connexion')) + '?retour=' + encodeURIComponent(window.location.href)" class="{{ $lien }}">Se connecter</a></li>
                    <li><a href="{{ route('connexion', ['creer' => 1]) }}" x-data x-bind:href="@js(route('connexion', ['creer' => 1])) + '&retour=' + encodeURIComponent(window.location.href)" class="{{ $lien }}">Créer un compte</a></li>
                @endif
                <li><a href="{{ route('services.organisation-de-tournois') }}" wire:navigate class="{{ $lien }}">Organisation de tournois</a></li>
                <li><a href="{{ route('services.couverture-mediatique') }}" wire:navigate class="{{ $lien }}">Couverture médiatique</a></li>
                <li><a href="{{ route('services.partenariat-sponsoring') }}" wire:navigate class="{{ $lien }}">Partenariat et sponsoring</a></li>
                @if ($actif)
                    <li><a href="{{ route('tournois.schema', $actif) }}" wire:navigate class="{{ $lien }}">Comment se joue le tournoi</a></li>
                @endif
            </ul>
        </nav>

        {{-- Confiance et support --}}
        <div aria-labelledby="pp-support">
            <h2 id="pp-support" class="{{ $titre }}">Confiance et support</h2>
            <ul class="mt-4 space-y-2.5 text-sm">
                @if ($c['whatsapp'] ?? null)
                    <li><a href="https://wa.me/{{ $c['whatsapp'] }}" target="_blank" rel="noopener" class="{{ $lien }} inline-flex items-center gap-2 font-bold text-white">
                        <svg class="size-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm0 18.2a8.2 8.2 0 0 1-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2Zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8s-.4-.1-.6.1-.6.8-.8 1-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.2-.4.2-.4.7-1.3a.4.4 0 0 0 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.7 11.8 11.8 0 0 0 4.5 4c1.7.7 2.3.8 3.2.6a2.7 2.7 0 0 0 1.8-1.3 2.2 2.2 0 0 0 .1-1.3c0-.1-.2-.2-.4-.3Z"/></svg>
                        {{ $c['telephone'] ?? 'WhatsApp' }}
                    </a></li>
                @elseif ($c['telephone'] ?? null)
                    <li><a href="tel:{{ preg_replace('/\s+/', '', $c['telephone']) }}" class="{{ $lien }} font-bold text-white">{{ $c['telephone'] }}</a></li>
                @endif
                @if ($c['email'] ?? null)
                    <li><a href="mailto:{{ $c['email'] }}" class="{{ $lien }} break-all">{{ $c['email'] }}</a></li>
                @endif
                <li><a href="{{ route('guide') }}" wire:navigate class="{{ $lien }} font-semibold text-white/90">Guide d’utilisation</a></li>
                <li><a href="{{ route('contact') }}" wire:navigate class="{{ $lien }}">Support et réclamations</a></li>
                <li><a href="{{ route('legal.confidentialite') }}" wire:navigate class="{{ $lien }}">Politique de confidentialité</a></li>
                <li><a href="{{ route('legal.conditions') }}" wire:navigate class="{{ $lien }}">Conditions générales d’utilisation</a></li>
                <li><a href="{{ route('legal.cookies') }}" wire:navigate class="{{ $lien }}">Politique de cookies</a></li>
                <li class="pt-1 text-white/60">Paiements Wave vérifiés un par un</li>
            </ul>
        </div>
    </div>

    <div class="mx-auto flex max-w-6xl flex-col gap-1 border-t border-white/10 px-4 py-5 text-xs text-white/60 sm:flex-row sm:items-center sm:justify-between sm:px-6">
        <p>© {{ date('Y') }} <strong class="text-white/85">Mondialito Sports</strong>. Tous droits réservés.</p>
        <p>{{ $c['ville'] ?? 'Côte d’Ivoire' }} · Le média qui fait vivre le sport</p>
    </div>
</footer>
