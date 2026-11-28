@php
    $liens = [
        ['Accueil', route('accueil'), request()->routeIs('accueil')],
        ['Actualités', route('actualites'), request()->routeIs('actualites', 'actualites.show')],
        ['Tournois', route('tournois'), request()->routeIs('tournois', 'tournois.*')],
        ['À propos', route('apropos'), request()->routeIs('apropos')],
        ['Contact', route('contact'), request()->routeIs('contact')],
    ];
@endphp
<header x-data="{ ouvert: false }" x-on:keydown.escape.window="ouvert = false" class="sticky top-0 z-50 bg-ms-navy text-white">
    <a href="#contenu" class="sr-only focus:not-sr-only focus:fixed focus:left-3 focus:top-3 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:text-ms-navy">Aller au contenu</a>
    <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-6 px-4 sm:h-[72px] sm:px-6">
        <a href="{{ route('accueil') }}" wire:navigate class="ms-focus shrink-0 rounded-md" aria-label="Mondialito Sports — accueil">
            <img src="{{ asset('images/logo-blanc.png') }}" alt="Mondialito Sports" width="128" height="58" class="h-10 w-auto sm:h-11">
        </a>

        <nav class="hidden items-center gap-1 md:flex" aria-label="Navigation principale">
            @foreach ($liens as [$libelle, $url, $actif])
                <a href="{{ $url }}" wire:navigate @if ($actif) aria-current="page" @endif
                    class="ms-focus relative flex items-center gap-1.5 rounded-full px-3.5 py-2 text-sm font-semibold transition-colors {{ $actif ? 'bg-white/12 text-white' : 'text-white/75 hover:text-white' }}">
                    @if ($libelle === 'Tournois' && $enDirect)
                        <span class="ms-direct-point size-1.5 rounded-full bg-ms-jaune" aria-hidden="true"></span>
                    @endif
                    {{ $libelle }}
                    @if ($libelle === 'Tournois' && $enDirect)<span class="sr-only">(match en direct)</span>@endif
                </a>
            @endforeach
        </nav>

        <a href="{{ auth()->check() ? (auth()->user()->estAdmin() ? route('dashboard') : route('compte')) : route('login') }}"
            class="ms-focus hidden shrink-0 text-sm font-semibold text-white/80 hover:text-white lg:inline">
            {{ auth()->check() ? (auth()->user()->estAdmin() ? 'Administration' : 'Mon espace') : 'Se connecter' }}
        </a>
        @if ($tournoiActif)
            <a href="{{ route('tournois.show', $tournoiActif) }}" wire:navigate class="ms-focus hidden shrink-0 items-center rounded-full bg-ms-jaune px-4 py-2 text-sm font-bold text-ms-navy transition hover:brightness-95 md:inline-flex" title="{{ $tournoiActif->nom }}">
                @if ($enDirect)<span class="ms-direct-point mr-1.5 inline-block size-1.5 rounded-full bg-ms-direct align-middle" aria-hidden="true"></span>@endif
                Tournoi actif
            </a>
        @endif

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
                {{ $libelle }}
                @if ($libelle === 'Tournois' && $enDirect)
                    <span class="flex items-center gap-1.5 rounded-full bg-ms-jaune px-2 py-0.5 text-xs font-bold text-ms-navy"><span class="ms-direct-point size-1.5 rounded-full bg-ms-direct"></span>En direct</span>
                @endif
            </a>
        @endforeach
        <a href="{{ auth()->check() ? (auth()->user()->estAdmin() ? route('dashboard') : route('compte')) : route('login') }}" x-on:click="ouvert = false"
            class="mt-1 flex rounded-xl px-3 py-3 text-base font-semibold text-white/80">{{ auth()->check() ? (auth()->user()->estAdmin() ? 'Administration' : 'Mon espace') : 'Se connecter' }}</a>
        @if ($tournoiActif)
            <a href="{{ route('tournois.show', $tournoiActif) }}" wire:navigate class="mt-3 flex justify-center rounded-full bg-ms-jaune px-4 py-3 text-sm font-bold text-ms-navy">Tournoi actif : {{ $tournoiActif->nom }}</a>
        @endif
    </nav>
</header>
