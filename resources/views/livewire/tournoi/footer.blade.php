{{--
    resources/views/livewire/tournoi/footer.blade.php

    Footer simple du module Tournoi.
    Fond : légèrement plus sombre que le body pour marquer la limite.
    Contenu : logo, liens rapides, lien retour vitrine, copyright.
--}}
<footer style="background:#040a38; border-top: 1px solid var(--dark-border);">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-8 items-start mb-8">

            {{-- Logo --}}
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-lg flex items-center justify-center flex-shrink-0"
                     style="background: var(--jaune);">
                    <svg class="w-4 h-4" style="color: var(--navy);"
                         fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/>
                        <path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/>
                        <path d="M4 22h16"/>
                        <path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/>
                        <path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/>
                        <path d="M18 2H6v7a6 6 0 0 0 12 0V2z"/>
                    </svg>
                </div>
                <div class="leading-none">
                    <p class="font-display text-base tracking-widest text-white">TOURNOI</p>
                    <p class="text-[10px] font-bold tracking-[0.3em] uppercase mt-0.5"
                       style="color: var(--jaune);">Mondialito</p>
                </div>
            </div>

            {{-- Liens rapides --}}
            <nav class="flex flex-col gap-2">
                <p class="text-[10px] font-bold tracking-[0.2em] uppercase mb-1"
                   style="color: rgba(255,255,255,0.25);">Navigation</p>
                @foreach([
                    ['Bienvenue', 'tournoi.accueil'],
                    ['Matchs',    'tournoi.matchs'],
                    ['Équipes',   'tournoi.equipes'],
                    ['Classements',   'tournoi.classements'],
                ] as [$label, $route])
                <a wire:navigate href="{{ route($route) }}"
                   class="text-sm transition-colors w-fit"
                   style="color: rgba(255,255,255,0.4);"
                   onmouseenter="this.style.color='rgba(255,255,255,0.8)'"
                   onmouseleave="this.style.color='rgba(255,255,255,0.4)'">
                    {{ $label }}
                </a>
                @endforeach
            </nav>

            {{-- Retour vitrine --}}
            <div class="flex flex-col gap-2">
                <p class="text-[10px] font-bold tracking-[0.2em] uppercase mb-1"
                   style="color: rgba(255,255,255,0.25);">Mondialito Sports</p>
                <a wire:navigate href="{{ route('accueil') }}"
                   class="flex items-center gap-2 text-sm transition-colors w-fit"
                   style="color: rgba(255,255,255,0.4);"
                   onmouseenter="this.style.color='rgba(255,255,255,0.8)'"
                   onmouseleave="this.style.color='rgba(255,255,255,0.4)'">
                    <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path d="M19 12H5M12 19l-7-7 7-7"/>
                    </svg>
                    Site officiel
                </a>
                <a wire:navigate href="{{ route('actualites') }}"
                   class="text-sm transition-colors w-fit"
                   style="color: rgba(255,255,255,0.4);"
                   onmouseenter="this.style.color='rgba(255,255,255,0.8)'"
                   onmouseleave="this.style.color='rgba(255,255,255,0.4)'">
                    Actualités
                </a>
                <a wire:navigate href="{{ route('contact') }}"
                   class="text-sm transition-colors w-fit"
                   style="color: rgba(255,255,255,0.4);"
                   onmouseenter="this.style.color='rgba(255,255,255,0.8)'"
                   onmouseleave="this.style.color='rgba(255,255,255,0.4)'">
                    Contact
                </a>
            </div>

        </div>

        {{-- Barre basse --}}
        <div class="flex flex-col sm:flex-row items-center justify-between gap-2 pt-6"
             style="border-top: 1px solid rgba(255,255,255,0.06);">
            <p class="text-xs" style="color: rgba(255,255,255,0.2);">
                &copy; {{ date('Y') }} Mondialito Sports. Tous droits réservés.
            </p>
            <p class="text-xs" style="color: rgba(255,255,255,0.15);">
                Module Tournoi — Suivi supporter
            </p>
        </div>

    </div>
</footer>