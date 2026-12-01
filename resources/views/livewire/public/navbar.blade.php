@php
    $liens = [
        ['Accueil', route('accueil'), request()->routeIs('accueil')],
        ['Actualités', route('actualites'), request()->routeIs('actualites', 'actualites.show')],
        ['Tournois', route('tournois'), request()->routeIs('tournois', 'tournois.*')],
        ['Statistiques', route('carrieres'), request()->routeIs('carrieres', 'carrieres.*')],
        ...($billetsEnVente ? [['Billetterie', route('tournois.billets', $tournoiActif), false]] : []),
        ...($voteOuvert ? [['Votes', route('tournois.votes', $tournoiActif), false]] : []),
        ['À propos', route('apropos'), request()->routeIs('apropos')],
        ['Contact', route('contact'), request()->routeIs('contact')],
    ];
@endphp
<header x-data="{ ouvert: false }" x-on:keydown.escape.window="ouvert = false" class="sticky top-0 z-50 bg-ms-navy text-white">
    <a href="#contenu" class="sr-only focus:not-sr-only focus:fixed focus:left-3 focus:top-3 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:text-ms-navy">Aller au contenu</a>
    <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-6 px-4 sm:h-[72px] sm:px-6">
        <a href="{{ route('accueil') }}" wire:navigate class="ms-focus shrink-0 rounded-md" aria-label="Mondialito Sports · accueil">
            <img src="{{ asset('images/logo-blanc.png') }}" alt="Mondialito Sports" width="128" height="58" class="h-10 w-auto sm:h-11">
        </a>

        <nav class="hidden items-center gap-1 md:flex" aria-label="Navigation principale">
            @foreach ($liens as [$libelle, $url, $actif])
                <a href="{{ $url }}" wire:navigate @if ($actif) aria-current="page" @endif
                    class="ms-focus relative flex items-center gap-1.5 rounded-full px-3.5 py-2 text-sm font-semibold transition-colors {{ $actif ? 'bg-white/12 text-white' : 'text-white/75 hover:text-white' }}">
                    @if ($libelle === 'Tournois' && $enDirect)
                        <span class="ms-direct-point size-1.5 rounded-full bg-ms-jaune" aria-hidden="true"></span>
                    @endif
                    @if ($libelle === 'Billetterie')<x-ms.icone-billet class="size-4 text-ms-jaune" />@elseif ($libelle === 'Votes')<x-ms.icone-vote class="size-4 text-ms-jaune" />@endif
                    {{ $libelle }}
                    @if (in_array($libelle, ['Billetterie', 'Votes'], true))<x-ms.point-clignotant /><span class="sr-only">{{ $libelle === 'Votes' ? '(vote ouvert)' : '(en vente)' }}</span>@endif
                    @if ($libelle === 'Tournois' && $enDirect)<span class="sr-only">(match en direct)</span>@endif
                </a>
            @endforeach
        </nav>

        @auth
            {{-- Compte connecté : espace, administration, déconnexion --}}
            <div class="relative hidden shrink-0 md:block" x-data="{ compte: false }" x-on:keydown.escape="compte = false" x-on:click.outside="compte = false">
                <button type="button" x-on:click="compte = !compte" x-bind:aria-expanded="compte" aria-haspopup="true"
                    class="ms-focus flex items-center gap-2 rounded-full py-1 pl-1 pr-3 text-sm font-semibold text-white/90 ring-1 ring-white/20 hover:bg-white/10">
                    <x-ms.avatar :user="auth()->user()" taille="sm" class="!ring-0" />
                    <span class="hidden max-w-32 truncate lg:inline">{{ \Illuminate\Support\Str::of(auth()->user()->name)->before(' ') }}</span>
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </button>
                <div x-show="compte" x-cloak x-transition.opacity class="absolute right-0 top-full z-50 mt-2 w-56 overflow-hidden rounded-2xl bg-white py-1 text-ms-navy shadow-xl ring-1 ring-ms-ligne" role="menu">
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
            <a href="{{ route('login') }}" class="ms-focus hidden shrink-0 text-sm font-semibold text-white/80 hover:text-white md:inline">Se connecter</a>
        @endauth
        @if ($tournoiActif)
            <a href="{{ route('tournois.show', $tournoiActif) }}" wire:navigate class="ms-focus hidden shrink-0 items-center rounded-full bg-ms-jaune px-4 py-2 text-sm font-bold text-ms-navy transition hover:brightness-95 md:inline-flex" title="{{ $tournoiActif->nom }}">
                @if ($enDirect)<span class="ms-direct-point mr-1.5 inline-block size-1.5 rounded-full bg-ms-direct align-middle" aria-hidden="true"></span>@endif
                Tournoi actif
            </a>
        @endif

        <a href="{{ route('alertes') }}" wire:navigate class="ms-focus relative -mr-1 ml-auto grid size-11 shrink-0 place-items-center rounded-full hover:bg-white/10 md:ml-0" aria-label="Alertes">
            <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
            <span data-ms-alertes-badge hidden class="absolute right-0.5 top-0.5 grid min-w-5 place-items-center rounded-full bg-ms-jaune px-1 text-[11px] font-bold text-ms-navy"></span>
        </a>
        <button type="button" x-on:click="ouvert = ! ouvert" :aria-expanded="ouvert" aria-controls="menu-mobile"
            class="ms-focus -mr-2 grid size-11 place-items-center rounded-full md:hidden" aria-label="Menu">
            <svg x-show="! ouvert" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            <svg x-show="ouvert" x-cloak class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
        </button>
    </div>

    {{-- Menu mobile --}}
    <nav id="menu-mobile" x-show="ouvert" x-cloak x-transition.origin.top class="border-t border-white/10 px-4 pb-5 pt-2 md:hidden" aria-label="Navigation principale">
        @foreach ($liens as [$libelle, $url, $actif])
            <a href="{{ $url }}" wire:navigate x-on:click="ouvert = false"
                class="flex items-center justify-between rounded-xl px-3 py-3 text-base font-semibold {{ $actif ? 'bg-white/10 text-white' : 'text-white/80' }}">
                <span class="flex items-center gap-2">
                    @if ($libelle === 'Billetterie')<x-ms.icone-billet class="size-5 text-ms-jaune" />@elseif ($libelle === 'Votes')<x-ms.icone-vote class="size-5 text-ms-jaune" />@endif
                    {{ $libelle }}
                    @if (in_array($libelle, ['Billetterie', 'Votes'], true))<x-ms.point-clignotant />@endif
                </span>
                @if ($libelle === 'Tournois' && $enDirect)
                    <span class="flex items-center gap-1.5 rounded-full bg-ms-jaune px-2 py-0.5 text-xs font-bold text-ms-navy"><span class="ms-direct-point size-1.5 rounded-full bg-ms-direct"></span>En direct</span>
                @endif
            </a>
        @endforeach
        @auth
            <div class="mt-2 border-t border-white/10 pt-2">
                <a href="{{ route('compte') }}" wire:navigate x-on:click="ouvert = false" class="flex items-center gap-3 rounded-xl px-3 py-3 text-base font-semibold text-white/90">
                    <x-ms.avatar :user="auth()->user()" taille="sm" class="!ring-0" /> Mon espace
                </a>
                @if (auth()->user()->estAdmin())
                    <a href="{{ url('/admin') }}" class="flex rounded-xl px-3 py-3 text-base font-semibold text-white/80">Administration</a>
                @endif
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="flex w-full rounded-xl px-3 py-3 text-left text-base font-semibold text-white/80">Se déconnecter</button>
                </form>
            </div>
        @else
            <a href="{{ route('login') }}" x-on:click="ouvert = false" class="mt-1 flex rounded-xl px-3 py-3 text-base font-semibold text-white/80">Se connecter</a>
        @endauth
        @if ($tournoiActif)
            <a href="{{ route('tournois.show', $tournoiActif) }}" wire:navigate class="mt-3 flex justify-center rounded-full bg-ms-jaune px-4 py-3 text-sm font-bold text-ms-navy">Tournoi actif : {{ $tournoiActif->nom }}</a>
        @endif
    </nav>
</header>
