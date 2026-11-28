<header x-data="{ open: false, scrolled: false }" x-init="window.addEventListener('scroll', () => scrolled = window.scrollY > 10)" :class="scrolled ? 'shadow-lg shadow-black/30' : ''"
    class="sticky top-0 z-50 transition-shadow duration-300"
    style="background: var(--navy); border-bottom: 1px solid rgba(255,255,255,0.07);">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-16">

            {{-- ── Logo Tournoi ── --}}
            <a wire:navigate href="{{ route('tournoi.accueil') }}" class="flex items-center gap-3 flex-shrink-0 group">

                {{-- Icône trophée --}}
                <div class="w-9 h-9 rounded-lg flex items-center justify-center flex-shrink-0 transition-transform group-hover:scale-105"
                    style="background: var(--jaune);">
                    <svg class="w-5 h-5" style="color: var(--navy);" fill="none" stroke="currentColor"
                        stroke-width="2.5" viewBox="0 0 24 24">
                        <path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6" />
                        <path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18" />
                        <path d="M4 22h16" />
                        <path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22" />
                        <path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22" />
                        <path d="M18 2H6v7a6 6 0 0 0 12 0V2z" />
                    </svg>
                </div>

                <div class="leading-none">
                    <p class="font-display text-lg tracking-widest text-white leading-none">TOURNOI</p>
                    <p class="text-[10px] font-bold tracking-[0.3em] uppercase leading-none mt-0.5"
                        style="color: var(--jaune);">Mondialito</p>
                </div>
            </a>

            {{-- ── Navigation desktop ── --}}
            <nav class="hidden md:flex items-center gap-0.5">
                @php
                    $liens = [
                        ['label' => 'Bienvenue', 'route' => 'tournoi.accueil', 'params' => []],
                        ['label' => 'Équipes', 'route' => 'tournoi.equipes', 'params' => []],
                        ['label' => 'Matchs', 'route' => 'tournoi.matchs', 'params' => []],
                        ['label' => 'Classements', 'route' => 'tournoi.classements', 'params' => []],
                        // Éliminatoire seulement si tournoi actif existe
                    ];
                @endphp

                @foreach ($liens as $lien)
                    <a wire:navigate href="{{ route($lien['route'], $lien['params']) }}"
                        class="relative px-4 py-2 text-sm font-medium transition-colors duration-150 rounded-lg
                          {{ request()->routeIs($lien['route']) ? 'text-white' : 'text-white/55 hover:text-white hover:bg-white/05' }}">

                        {{ $lien['label'] }}

                        {{-- Indicateur actif : trait jaune sous le lien --}}
                        @if (request()->routeIs($lien['route']))
                            <span class="absolute bottom-0.5 left-1/2 -translate-x-1/2 w-4 h-0.5 rounded-full"
                                style="background: var(--jaune);"></span>
                        @endif
                    </a>
                @endforeach

                {{-- Lien éliminatoire séparé car besoin du tournoi --}}
                @if ($tournoiActif)
                    <a wire:navigate href="{{ route('tournois.phase-finale', $tournoiActif) }}"
                        class="relative px-4 py-2 text-sm font-medium transition-colors duration-150 rounded-lg
          {{ request()->routeIs('tournois.phase-finale')
              ? 'text-white'
              : 'text-white/55 hover:text-white hover:bg-white/05' }}">
                        Éliminatoire
                        @if (request()->routeIs('tournois.phase-finale'))
                            <span class="absolute bottom-0.5 left-1/2 -translate-x-1/2 w-4 h-0.5 rounded-full"
                                style="background: var(--jaune);"></span>
                        @endif
                    </a>
                @endif
            </nav>

            {{-- ── Actions droite ── --}}
            <div class="hidden md:flex items-center gap-3">

                {{-- Indicateur live si tournoi en cours --}}
                {{-- À activer dynamiquement depuis le composant si besoin --}}
                {{-- <span class="flex items-center gap-1.5 text-xs font-semibold text-green-400">
                    <span class="w-1.5 h-1.5 rounded-full bg-green-400 animate-pulse"></span>
                    En direct
                </span> --}}

                {{-- Retour vitrine —  lien discret --}}
                <a wire:navigate href="{{ route('accueil') }}"
                    class="flex items-center gap-1.5 text-xs font-medium transition-colors px-3 py-1.5 rounded-lg"
                    style="color: rgba(255,255,255,0.35); border: 1px solid rgba(255,255,255,0.1);"
                    onmouseenter="this.style.color='rgba(255,255,255,0.7)'; this.style.borderColor='rgba(255,255,255,0.25)'"
                    onmouseleave="this.style.color='rgba(255,255,255,0.35)'; this.style.borderColor='rgba(255,255,255,0.1)'">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path d="M19 12H5M12 19l-7-7 7-7" />
                    </svg>
                    Site officiel
                </a>
            </div>

            {{-- ── Burger mobile ── --}}
            <button @click="open = !open" class="md:hidden p-2 rounded-lg transition-colors"
                style="color: rgba(255,255,255,0.6);" aria-label="Ouvrir le menu">
                <svg x-show="!open" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2"
                    viewBox="0 0 24 24">
                    <path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
                <svg x-show="open" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2"
                    viewBox="0 0 24 24">
                    <path stroke-linecap="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>

        </div>
    </div>

    {{-- ── Menu mobile ── --}}
    <div x-show="open" x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 -translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 -translate-y-2" class="md:hidden px-4 pb-4 pt-2 space-y-1"
        style="border-top: 1px solid rgba(255,255,255,0.07); background: var(--navy);">

        @foreach ($liens as $lien)
            <a wire:navigate href="{{ route($lien['route']) }}" @click="open = false"
                class="flex items-center justify-between px-3 py-2.5 rounded-lg text-sm font-medium transition-colors
                  {{ request()->routeIs($lien['route'])
                      ? 'text-white bg-white/08'
                      : 'text-white/55 hover:text-white hover:bg-white/05' }}">
                {{ $lien['label'] }}
                @if (request()->routeIs($lien['route']))
                    <span class="w-1 h-4 rounded-full" style="background: var(--jaune);"></span>
                @endif
            </a>
        @endforeach

        <div class="pt-2" style="border-top: 1px solid rgba(255,255,255,0.07);">
            <a wire:navigate href="{{ route('accueil') }}" @click="open = false"
                class="flex items-center gap-2 px-3 py-2.5 text-xs font-medium rounded-lg"
                style="color: rgba(255,255,255,0.4);">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path d="M19 12H5M12 19l-7-7 7-7" />
                </svg>
                Retour au site officiel
            </a>
        </div>
    </div>

</header>
