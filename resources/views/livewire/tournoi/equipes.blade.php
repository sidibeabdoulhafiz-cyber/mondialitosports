{{--
    resources/views/livewire/tournoi/equipes.blade.php

    Page équipes du module Tournoi.
    Grille de cartes équipes avec logo, nom, nombre de joueurs.
    Recherche en temps réel.
--}}
<div>

    {{-- ══════════════════════════
         HEADER
    ══════════════════════════ --}}
    <div class="py-12 relative overflow-hidden" style="background: var(--navy);">
        <div class="absolute inset-0 pointer-events-none opacity-[0.04]"
            style="background-image: linear-gradient(var(--jaune) 1px, transparent 1px),
                                      linear-gradient(90deg, var(--jaune) 1px, transparent 1px);
                    background-size: 48px 48px;">
        </div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative">
            <p class="text-xs font-bold tracking-[0.3em] uppercase mb-2" style="color: var(--jaune);">Participants</p>
            <h1 class="font-display text-5xl sm:text-6xl leading-none tracking-wide text-white">
                Équipes
            </h1>
        </div>
    </div>


    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">

        {{-- ══════════════════════════
             CONTRÔLES
        ══════════════════════════ --}}
        <div class="flex flex-col sm:flex-row gap-4 items-start sm:items-center justify-between mb-10">

            {{-- Sélecteur tournoi --}}
            @if ($tournois->count() > 1)
                <div class="flex flex-wrap gap-2">
                    @foreach ($tournois as $t)
                        <button wire:click="$set('tournoiId', {{ $t->id }})"
                            class="px-3 py-1.5 rounded-lg text-xs font-semibold tracking-wide transition-all"
                            style="{{ $tournoiId === $t->id
                                ? 'background: var(--navy); color: white;'
                                : 'background: var(--dark-card); color: rgba(255,255,255,0.5); border: 1px solid var(--dark-border);' }}">
                            {{ $t->nom }}
                            @if ($t->statut === 'en_cours')
                                <span
                                    class="ml-1 inline-block w-1.5 h-1.5 rounded-full bg-green-400 align-middle"></span>
                            @endif
                        </button>
                    @endforeach
                </div>
            @endif

            {{-- Recherche --}}
            <div class="relative w-full sm:w-64">
                <svg class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4" style="color: rgba(255,255,255,0.25);"
                    fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <circle cx="11" cy="11" r="8" />
                    <path d="m21 21-4.35-4.35" />
                </svg>
                <input type="text" wire:model.live.debounce.300ms="recherche" placeholder="Rechercher une équipe…"
                    class="w-full pl-10 pr-4 py-2.5 rounded-xl text-sm outline-none transition-all"
                    style="background: var(--dark-card); border: 1px solid var(--dark-border);
                              color: white; placeholder-color: rgba(255,255,255,0.3);">
            </div>
        </div>


        {{-- Compteur --}}
        <div class="mb-6">
            <p class="text-xs font-medium" style="color: rgba(255,255,255,0.3);">
                {{ $equipes->count() }} équipe{{ $equipes->count() > 1 ? 's' : '' }}
                @if ($recherche)
                    pour "{{ $recherche }}"
                @endif
            </p>
        </div>


        {{-- ══════════════════════════
             GRILLE DES ÉQUIPES
        ══════════════════════════ --}}
        <div wire:loading.class="opacity-50 transition-opacity">

            @if ($equipes->isNotEmpty())
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
                    @foreach ($equipes as $equipe)
                        <div class="group rounded-2xl overflow-hidden transition-all duration-200 hover:-translate-y-0.5"
                            style="background: var(--dark-card); border: 1px solid var(--dark-border);"
                            onmouseenter="this.style.borderColor='rgba(254,245,3,0.25)'"
                            onmouseleave="this.style.borderColor='var(--dark-border)'">



                            {{-- En-tête coloré --}}
                            <div class="px-5 pt-6 pb-4 flex flex-col items-center text-center"
                                style="background: var(--navy);">

                                {{-- Logo ou initiales --}}
                                @if ($equipe->logo)
                                    <div class="w-16 h-16 rounded-full overflow-hidden border-2 mb-3 flex-shrink-0"
                                        style="border-color: var(--jaune);">
                                        <img src="{{ asset('storage/' . $equipe->logo) }}" alt="{{ $equipe->nom }}"
                                            class="w-full h-full object-cover">
                                    </div>
                                @else
                                    <div class="w-16 h-16 rounded-full flex items-center justify-center mb-3 border-2 flex-shrink-0"
                                        style="background: var(--dark); border-color: var(--jaune);">
                                        <span class="font-display text-xl tracking-wider" style="color: var(--jaune);">
                                            {{ strtoupper(substr($equipe->nom, 0, 2)) }}
                                        </span>
                                    </div>
                                @endif

                                <h3 class="font-display text-lg tracking-wide text-white leading-tight">
                                    {{ $equipe->nom }}
                                </h3>

                                @if ($equipe->ville)
                                    <p class="text-[11px] font-medium mt-1" style="color: rgba(255,255,255,0.35);">
                                        {{ $equipe->ville->nom }}
                                    </p>
                                @endif
                            </div>

                            {{-- Corps --}}
                            <div class="px-5 py-4">

                                {{-- ── PLACE POUR IMAGE (photo équipe) ── --}}
                                @if ($equipe?->photo)
                                    <div class="rounded-xl overflow-hidden mb-4" style="aspect-ratio: 16/9;">
                                        <img src="{{ asset('storage/' . $equipe->photo) }}"
                                            alt="Photo {{ $equipe->nom }}" class="w-full h-full object-cover">
                                    </div>
                                @else
                                    <img src="{{ asset('element_graphique/icon2.svg') }}"
                                        class="absolute mx-auto w-50 h-50 animate-[spin_15s_linear_infinite] opacity-2 z-0"
                                        alt="icone">
                                @endif

                                {{-- Stats --}}
                                <div class="grid grid-cols-2 gap-3 mb-4">
                                    <div class="rounded-xl px-3 py-2.5 text-center"
                                        style="background: rgba(53, 0, 166, 0.04); border: 1px solid rgba(255,255,255,0.06);">
                                        <p class="font-display text-2xl text-white leading-none">
                                            {{ $equipe->joueurs->count() }}
                                        </p>
                                        <p class="text-[10px] font-medium tracking-widest uppercase mt-1"
                                            style="color: rgba(255,255,255,0.3);">Joueurs</p>
                                    </div>
                                    <div class="rounded-xl px-3 py-2.5 text-center"
                                        style="background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.06);">
                                        <p class="font-display text-2xl leading-none" style="color: var(--jaune);">
                                            {{ $equipe->poule->nom ?? '—' }}
                                        </p>
                                        <p class="text-[10px] font-medium tracking-widest uppercase mt-1"
                                            style="color: rgba(255,255,255,0.3);">Poule</p>
                                    </div>
                                </div>

                                {{-- Joueurs (3 premiers) --}}
                                @if ($equipe->joueurs->isNotEmpty())
                                    <div class="space-y-1.5">
                                        @foreach ($equipe->joueurs->take(3) as $joueur)
                                            <div class="flex items-center gap-2.5 py-1.5 px-3 rounded-lg"
                                                style="background: rgb(0, 33, 116);">
                                                <div class="w-5 h-5 rounded-full flex items-center justify-center flex-shrink-0 text-[9px] font-bold"
                                                    style="background: var(--navy); color: var(--jaune);">
                                                    {{ $joueur->dorsard ?? '—' }}
                                                </div>
                                                <span class="text-xs font-medium text-white/70 truncate">
                                                    {{ $joueur->nom ?? '-' }}
                                                </span>
                                                @if ($joueur->poste)
                                                    <span class="ml-auto text-[9px] font-medium flex-shrink-0"
                                                        style="color: rgba(255,255,255,0.25);">
                                                        {{ $joueur->poste->nom }}
                                                    </span>
                                                @endif
                                            </div>
                                        @endforeach

                                        @if ($equipe->joueurs->count() > 3)
                                            <p class="text-[11px] text-center pt-1 font-medium"
                                                style="color: rgba(255,255,255,0.25);">
                                                + {{ $equipe->joueurs->count() - 3 }}
                                                autre{{ $equipe->joueurs->count() - 3 > 1 ? 's' : '' }}
                                            </p>
                                        @endif
                                    </div>
                                @else
                                    <p class="text-xs text-center py-2" style="color: rgba(255,255,255,0.2);">
                                        Composition à venir
                                    </p>
                                @endif

                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                {{-- Aucune équipe --}}
                <div class="py-24 text-center">
                    <div class="w-14 h-14 rounded-full flex items-center justify-center mx-auto mb-4"
                        style="background: var(--dark-card);">
                        <svg class="w-7 h-7" style="color: rgba(255,255,255,0.2);" fill="none" stroke="currentColor"
                            stroke-width="1.5" viewBox="0 0 24 24">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                            <circle cx="9" cy="7" r="4" />
                            <path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" />
                        </svg>
                    </div>
                    <p class="font-semibold text-white/40">Aucune équipe trouvée</p>
                    @if ($recherche)
                        <p class="text-sm text-white/25 mt-1">Aucun résultat pour "{{ $recherche }}"</p>
                        <button wire:click="$set('recherche', '')" class="mt-4 text-xs font-semibold"
                            style="color: var(--jaune);">
                            Réinitialiser
                        </button>
                    @endif
                </div>
            @endif

        </div>
    </div>
</div>
