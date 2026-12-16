@php
    $liens = [
        ['Accueil', route('accueil'), request()->routeIs('accueil')],
        ['Actualités', route('actualites'), request()->routeIs('actualites', 'actualites.*')],
        ['Tournois', route('tournois'), request()->routeIs('tournois', 'tournois.*')],
        ...($billetsEnVente ? [['Billetterie', route('tournois.billets', $tournoiActif), false]] : []),
        ...($voteOuvert ? [['Votes', route('tournois.votes', $tournoiActif), false]] : []),
        ['Nos services', route('services.organisation-de-tournois'), request()->routeIs('services.*')],
        ['À propos', route('apropos'), request()->routeIs('apropos')],
        ['Contact', route('contact'), request()->routeIs('contact')],
    ];
    // Téléphone : barre du bas façon application (4 onglets + « Plus »). Site institutionnel : Accueil, Actualités et
    // À propos restent toujours visibles ; la 4e place, à côté de « Plus », revient à la Billetterie quand elle est
    // ouverte (sinon au vote ouvert, sinon aux Tournois). Les statistiques sont dans le pied de page et le tournoi.
    $parNom = collect($liens)->keyBy(0);
    $chaud = collect($liens)->first(fn ($l) => $l[0] === 'Billetterie') ?? collect($liens)->first(fn ($l) => $l[0] === 'Votes');
    $bas = collect([$parNom['Accueil'], $parNom['Actualités'], $parNom['À propos'], $chaud ?? $parNom['Tournois']]);
    $plus = collect($liens)->reject(fn ($l) => $bas->contains(fn ($b) => $b[0] === $l[0]))
        ->concat([['Palmarès', route('palmares'), request()->routeIs('palmares')], ['Historique', route('historique'), request()->routeIs('historique')],
            ['Alertes', route('alertes'), request()->routeIs('alertes')]])->values();
    $plusActif = $plus->contains(fn ($l) => $l[2]);
@endphp
<div class="contents">
<header data-nosnippet class="sticky top-0 z-50 bg-ms-navy text-white">
    <a href="#contenu" class="sr-only focus:not-sr-only focus:fixed focus:left-3 focus:top-3 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:text-ms-navy">Aller au contenu</a>
    <div class="mx-auto flex h-16 max-w-6xl items-center gap-2 px-4 pt-[env(safe-area-inset-top)] sm:h-[72px] sm:px-6 lg:gap-2 xl:h-20 xl:max-w-[1320px] xl:gap-5 2xl:max-w-[1520px] 2xl:gap-8">
        <a href="{{ route('accueil') }}" wire:navigate class="ms-focus shrink-0 rounded-md" aria-label="Mondialito Sports · accueil">
            <img src="{{ asset('images/logo-blanc.png') }}" alt="Mondialito Sports" width="128" height="58" class="h-10 w-auto sm:h-11 xl:h-12 2xl:h-14">
        </a>

        <nav class="hidden min-w-0 flex-1 items-center justify-center gap-0.5 lg:flex xl:gap-1 2xl:gap-2" aria-label="Navigation principale">
            @foreach ($liens as [$libelle, $url, $actif])
                <a href="{{ $url }}" wire:navigate @if ($actif) aria-current="page" @endif
                    class="ms-focus relative flex shrink-0 items-center gap-1.5 whitespace-nowrap rounded-full px-2 py-2 text-[13px] font-semibold transition-colors xl:px-3 xl:py-2.5 xl:text-[15px] 2xl:px-4 2xl:text-base {{ $actif ? 'bg-white/12 text-white' : 'text-white/75 hover:text-white' }}">
                    <x-ms.icone-onglet :nom="$libelle" :class="\Illuminate\Support\Arr::toCssClasses(['size-5 shrink-0', 'hidden 2xl:block' => true, 'text-ms-jaune' => in_array($libelle, ['Billetterie', 'Votes'], true) || $actif])" />
                    {{ $libelle }}
                    @if ($libelle === 'Tournois' && $enDirect)<span class="ms-direct-point size-1.5 rounded-full bg-ms-jaune" aria-hidden="true"></span><span class="sr-only">(match en direct)</span>@endif
                    @if (in_array($libelle, ['Billetterie', 'Votes'], true))<x-ms.point-clignotant /><span class="sr-only">{{ $libelle === 'Votes' ? '(vote ouvert)' : '(en vente)' }}</span>@endif
                </a>
            @endforeach
        </nav>
        <span class="flex-1 lg:hidden"></span>

        @if ($tournoiActif)
            <a href="{{ route('tournois.show', $tournoiActif) }}" wire:navigate class="ms-focus inline-flex min-h-9 shrink-0 items-center gap-1.5 rounded-full bg-ms-jaune px-3 text-sm font-bold text-ms-navy transition hover:brightness-95 xl:min-h-11 xl:px-5 xl:text-[15px]" title="{{ $tournoiActif->nom }}">
                @if ($enDirect)<span class="ms-direct-point inline-block size-1.5 rounded-full bg-ms-direct" aria-hidden="true"></span>@endif
                <span class="xl:hidden">Tournoi</span><span class="hidden xl:inline">Tournoi actif</span>
            </a>
        @endif

        <a href="{{ route('alertes') }}" wire:navigate class="ms-focus relative grid size-11 shrink-0 place-items-center rounded-full hover:bg-white/10" aria-label="Alertes">
            <x-ms.icone-onglet nom="Alertes" class="size-6" />
            <span data-ms-alertes-badge hidden class="absolute right-0.5 top-0.5 grid min-w-5 place-items-center rounded-full bg-ms-jaune px-1 text-[11px] font-bold text-ms-navy"></span>
        </a>

        @auth
            {{-- Compte connecté : espace, administration, déconnexion --}}
            <div class="relative shrink-0" x-data="{ compte: false }" x-on:keydown.escape="compte = false" x-on:click.outside="compte = false">
                <button type="button" x-on:click="compte = !compte" x-bind:aria-expanded="compte" aria-haspopup="true" aria-label="Mon compte"
                    class="ms-focus flex items-center gap-2 rounded-full p-1 text-sm font-semibold text-white/90 ring-1 ring-white/20 hover:bg-white/10">
                    <x-ms.avatar :user="auth()->user()" taille="sm" class="!ring-0" />
                    
                </button>
                <div x-show="compte" x-cloak x-transition.opacity class="absolute right-0 top-full z-50 mt-2 w-56 overflow-hidden rounded-2xl bg-white py-1 text-ms-navy shadow-xl ring-1 ring-ms-ligne" role="menu">
                    <p class="truncate border-b border-ms-ligne px-4 py-2.5 text-sm font-bold">{{ auth()->user()->name }}</p>
                    <a href="{{ route('compte') }}" wire:navigate role="menuitem" class="block px-4 py-2.5 text-sm font-semibold hover:bg-[#F3F5FC]">Mon espace</a>
                    <a href="{{ route('compte.billets') }}" wire:navigate role="menuitem" class="block px-4 py-2.5 text-sm font-semibold hover:bg-[#F3F5FC]">Mes billets</a>
                    <a href="{{ route('profile.edit') }}" wire:navigate role="menuitem" class="block px-4 py-2.5 text-sm font-semibold hover:bg-[#F3F5FC]">Mon profil</a>
                    @if (auth()->user()->estAdmin())
                        <a href="{{ url('/admin') }}" role="menuitem" class="block px-4 py-2.5 text-sm font-semibold hover:bg-[#F3F5FC]">Administration</a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}" class="border-t border-ms-ligne">
                        @csrf
                        <button type="submit" role="menuitem" class="block w-full px-4 py-2.5 text-left text-sm font-semibold text-ms-direct hover:bg-red-50">Se déconnecter</button>
                    </form>
                </div>
            </div>
        @else
            <a href="{{ route('login') }}" class="ms-focus grid size-11 shrink-0 place-items-center rounded-full ring-1 ring-white/25 hover:bg-white/10 xl:flex xl:min-h-11 xl:size-auto xl:items-center xl:whitespace-nowrap xl:px-5 xl:text-[15px] xl:font-semibold" aria-label="Se connecter">
                <x-ms.icone-onglet nom="Compte" class="size-5 xl:hidden" /><span class="hidden xl:inline">Se connecter</span>
            </a>
        @endauth
    </div>
</header>

{{-- Téléphone : onglets en bas de l'écran, comme une application --}}
<nav data-nosnippet x-data="{ plus: false }" x-on:keydown.escape.window="plus = false"
    class="fixed inset-x-0 bottom-0 z-40 border-t border-white/10 bg-ms-navy/97 pb-[env(safe-area-inset-bottom)] text-white shadow-[0_-8px_24px_-12px_rgba(0,10,103,.6)] backdrop-blur lg:hidden"
    aria-label="Navigation principale">
    <div x-show="plus" x-cloak x-transition.opacity class="fixed inset-0 -z-10 bg-ms-navy/40" x-on:click="plus = false" aria-hidden="true"></div>
    <div x-show="plus" x-cloak x-transition:enter="transition duration-200" x-transition:enter-start="translate-y-4 opacity-0"
        class="absolute inset-x-2 bottom-[calc(100%+0.5rem)] max-h-[70dvh] overflow-y-auto rounded-3xl bg-white p-2 text-ms-navy shadow-2xl ring-1 ring-ms-ligne" role="menu">
        <div class="grid grid-cols-2 gap-1">
            @foreach ($plus as [$libelle, $url, $actif])
                <a href="{{ $url }}" wire:navigate role="menuitem" @if ($actif) aria-current="page" @endif
                    class="ms-focus flex min-h-12 items-center gap-3 rounded-2xl px-3 text-sm font-semibold {{ $actif ? 'bg-ms-navy text-white' : 'hover:bg-ms-fond' }}">
                    <x-ms.icone-onglet :nom="$libelle" class="size-5 shrink-0 {{ $actif ? 'text-ms-jaune' : 'text-ms-bleu' }}" />
                    <span class="min-w-0 flex-1 truncate">{{ $libelle }}</span>
                    @if (in_array($libelle, ['Billetterie', 'Votes'], true))<x-ms.point-clignotant couleur="rouge" />@endif
                </a>
            @endforeach
        </div>
        <div class="mt-1 border-t border-ms-ligne pt-1">
            <x-ms.installer-app />
            @auth
                <a href="{{ route('compte') }}" wire:navigate role="menuitem" class="ms-focus flex min-h-12 items-center gap-3 rounded-2xl px-3 text-sm font-semibold hover:bg-ms-fond">
                    <x-ms.avatar :user="auth()->user()" taille="sm" class="!ring-0" /> Mon espace
                </a>
            @else
                <a href="{{ route('login') }}" role="menuitem" class="ms-focus flex min-h-12 items-center gap-3 rounded-2xl px-3 text-sm font-semibold hover:bg-ms-fond">
                    <x-ms.icone-onglet nom="Compte" class="size-5 text-ms-bleu" /> Se connecter
                </a>
            @endauth
        </div>
    </div>

    <ul class="mx-auto grid max-w-lg grid-cols-5">
        @foreach ($bas as [$libelle, $url, $actif])
            <li>
                <a href="{{ $url }}" wire:navigate @if ($actif) aria-current="page" @endif
                    class="ms-focus relative flex min-h-16 flex-col items-center justify-center gap-1 px-1 text-[11px] font-semibold {{ $actif ? 'text-ms-jaune' : 'text-white/75' }}">
                    <span class="relative grid h-8 w-14 place-items-center rounded-full {{ $actif ? 'bg-white/12' : '' }}">
                        <x-ms.icone-onglet :nom="$libelle" :epais="$actif" :class="\Illuminate\Support\Arr::toCssClasses(['size-6', 'text-ms-jaune' => in_array($libelle, ['Billetterie', 'Votes'], true)])" />
                        @if (in_array($libelle, ['Billetterie', 'Votes'], true) || ($libelle === 'Tournois' && $enDirect))
                            <span class="absolute right-2 top-0.5"><x-ms.point-clignotant couleur="rouge" /></span>
                        @endif
                    </span>
                    <span class="max-w-full truncate">{{ $libelle }}</span>
                    @if ($libelle === 'Tournois' && $enDirect)<span class="sr-only">(match en direct)</span>@endif
                </a>
            </li>
        @endforeach
        <li>
            <button type="button" x-on:click="plus = ! plus" x-bind:aria-expanded="plus" aria-haspopup="menu"
                class="ms-focus relative flex min-h-16 w-full flex-col items-center justify-center gap-1 px-1 text-[11px] font-semibold {{ $plusActif ? 'text-ms-jaune' : 'text-white/75' }}"
                x-bind:class="plus && 'text-ms-jaune'">
                <span class="relative grid h-8 w-14 place-items-center rounded-full {{ $plusActif ? 'bg-white/12' : '' }}">
                    <svg class="size-6" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="5" cy="12" r="2"/><circle cx="12" cy="12" r="2"/><circle cx="19" cy="12" r="2"/></svg>
                </span>
                <span>Plus</span>
            </button>
        </li>
    </ul>
</nav>
</div>
