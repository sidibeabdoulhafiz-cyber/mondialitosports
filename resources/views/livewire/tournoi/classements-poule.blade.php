
<div>
    {{-- ══════════════════ HEADER ══════════════════ --}}
    <div class="py-12 relative overflow-hidden" style="background: var(--navy);">
        <div class="absolute inset-0 opacity-[0.04] pointer-events-none"
            style="background-image: linear-gradient(var(--jaune) 1px, transparent 1px),
                                      linear-gradient(90deg, var(--jaune) 1px, transparent 1px);
                    background-size: 48px 48px;">
        </div>
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 relative">
            <p class="text-xs font-bold tracking-[0.3em] uppercase mb-2" style="color: var(--jaune);">
                Compétition
            </p>
            <h1 class="font-display text-5xl sm:text-6xl leading-none tracking-wide text-white">
                Classements
            </h1>
        </div>
    </div>

    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10">

        {{-- ══════════════════ SÉLECTEUR TOURNOI ══════════════════ --}}
        @if ($tournois->isNotEmpty())
            <div class="flex flex-wrap gap-2 mb-10">
                @foreach ($tournois as $t)
                    <button wire:click="selectionnerTournoi({{ $t->id }})"
                        class="px-4 py-2 rounded-xl text-sm font-bold tracking-wide transition-all"
                        style="{{ $this->tournoiId === $t->id
                            ? 'background: var(--jaune); color: var(--navy);'
                            : 'background: var(--dark-card); color: rgba(255,255,255,0.5); border: 1px solid var(--dark-border);' }}">
                        {{ $t->nom }}
                        @if ($t->statut === 'en_cours')
                            <span class="ml-1.5 inline-block w-1.5 h-1.5 rounded-full bg-green-400 align-middle animate-pulse"></span>
                        @endif
                    </button>
                @endforeach
            </div>
        @endif

        {{-- ══════════════════ CLASSEMENTS ══════════════════ --}}
        <div wire:loading.class="opacity-40 transition-opacity duration-200">
            @if ($tournoi)
                @forelse($tournoi->phases as $phase)
                    {{-- Label de phase --}}
                    @if ($phase->type->value === 'groupes')
                        <div class="flex items-center gap-3 mb-5 mt-8 first:mt-0">
                            <h2 class="font-display text-2xl tracking-wide text-white">{{ $phase->nom }}</h2>
                        </div>
                    @endif

                    {{-- Grille de cartes poules — style SportyBlocks V3 --}}
                    <div class="grid grid-cols-1 xl:grid-cols-2 gap-5 mb-4">

                        @forelse($phase->poules as $poule)
                            {{-- ── CARTE POULE (fond blanc) ── --}}
                            <div class="rounded-2xl overflow-hidden shadow-lg">

                                {{-- En-tête carte : fond navy, nom poule --}}
                                <div class="px-5 py-3.5 flex items-center justify-between"
                                    style="background: var(--navy);">
                                    <div class="flex items-center gap-2.5">
                                        <div class="w-5 h-5 rounded flex items-center justify-center flex-shrink-0"
                                            style="background: var(--jaune);">
                                            <svg class="w-3 h-3" style="color: var(--navy);" fill="none"
                                                stroke="currentColor" stroke-width="3" viewBox="0 0 24 24">
                                                <path d="M18 2H6v7a6 6 0 0 0 12 0V2z" />
                                            </svg>
                                        </div>
                                        <span class="font-display text-base tracking-wider text-white">
                                            {{ $poule->nom }}
                                        </span>
                                    </div>
                                    <span
                                        class="text-[10px] font-bold tracking-[0.2em] uppercase px-2 py-1 rounded-full"
                                        style="background: rgba(254,245,3,0.15); color: var(--jaune);">
                                        {{ $phase->nom }}
                                    </span>
                                </div>

                                {{-- Tableau standings — fond blanc --}}
                                <div class="bg-white">

                                    {{-- Entête colonnes --}}
                                    <div class="grid items-center px-4 py-2.5 border-b border-gray-100"
                                        style="grid-template-columns: 2rem 1fr 2.5rem 2.5rem 2.5rem 2.5rem 2.5rem 3rem;">
                                        <span
                                            class="text-[10px] font-bold tracking-widest uppercase text-gray-300">#</span>
                                        <span
                                            class="text-[10px] font-bold tracking-widest uppercase text-gray-300">Équipe</span>
                                        <span
                                            class="text-[10px] font-bold tracking-widest uppercase text-gray-300 text-center">MJ</span>
                                        <span
                                            class="text-[10px] font-bold tracking-widest uppercase text-green-500 text-center">V</span>
                                        <span
                                            class="text-[10px] font-bold tracking-widest uppercase text-gray-300 text-center">N</span>
                                        <span
                                            class="text-[10px] font-bold tracking-widest uppercase text-red-400 text-center">D</span>
                                        <span
                                            class="text-[10px] font-bold tracking-widest uppercase text-gray-300 text-center hidden sm:block">Diff</span>
                                        <span class="text-[10px] font-bold tracking-widest uppercase text-center"
                                            style="color: var(--navy);">Pts</span>
                                    </div>

                                    {{-- Lignes équipes --}}
                                    @foreach ($poule->classements as $i => $ligne)
                                        @php $leader = $i === 0; @endphp

                                        <div class="grid items-center px-4 py-3 border-b border-gray-50 last:border-b-0
                                hover:bg-gray-50 transition-colors"
                                            style="grid-template-columns: 2rem 1fr 2.5rem 2.5rem 2.5rem 2.5rem 2.5rem 3rem;
                                {{ $leader ? 'background: #fffbeb;' : '' }}">

                                            {{-- Rang --}}
                                            <div class="flex items-center justify-center">
                                                @if ($leader)
                                                    <div class="w-6 h-6 rounded-full flex items-center justify-center text-[11px] font-black"
                                                        style="background: var(--navy); color: var(--jaune);">1</div>
                                                @else
                                                    <span
                                                        class="text-xs font-bold text-gray-500">{{ $i + 1 }}</span>
                                                @endif
                                            </div>

                                            {{-- Équipe --}}
                                            <div class="flex items-center gap-2 min-w-0">
                                                @if ($ligne->equipe?->logo)
                                                    <img src="{{ asset('storage/' . $ligne->equipe->logo) }}"
                                                        alt="{{ $ligne->equipe->nom }}"
                                                        class="w-7 h-7 rounded-full object-cover flex-shrink-0 border border-gray-100">
                                                @else
                                                    <div class="w-7 h-7 rounded-full flex items-center justify-center
                                        text-[10px] font-black flex-shrink-0"
                                                        style="background: var(--navy); color: var(--jaune);">
                                                        {{ strtoupper(substr($ligne->equipe?->nom ?? '?', 0, 2)) }}
                                                    </div>
                                                @endif
                                                <span
                                                    class="text-sm font-semibold text-gray-800 truncate leading-tight">
                                                    {{ $ligne->equipe?->nom ?? '—' }}
                                                </span>
                                            </div>

                                            {{-- MJ --}}
                                            <span class="text-xs font-medium text-gray-400 text-center">
                                                {{ $ligne->joue }}
                                            </span>

                                            {{-- V --}}
                                            <span class="text-xs font-bold text-green-600 text-center">
                                                {{ $ligne->gagne }}
                                            </span>

                                            {{-- N --}}
                                            <span class="text-xs font-medium text-gray-400 text-center">
                                                {{ $ligne->nul }}
                                            </span>

                                            {{-- D --}}
                                            <span class="text-xs font-bold text-red-400 text-center">
                                                {{ $ligne->defaite }}
                                            </span>

                                            {{-- Diff --}}
                                            <span
                                                class="text-xs font-bold text-center hidden sm:block
                                     {{ $ligne->difference_but > 0
                                         ? 'text-green-500'
                                         : ($ligne->difference_but < 0
                                             ? 'text-red-400'
                                             : 'text-gray-300') }}">
                                                {{ $ligne->difference_but > 0 ? '+' : '' }}{{ $ligne->difference_but }}
                                            </span>

                                            {{-- Points --}}
                                            <div class="flex justify-center">
                                                <span class="font-display text-lg leading-none tracking-wider"
                                                    style="{{ $leader ? 'color: var(--navy);' : 'color: #374151;' }}">
                                                    {{ $ligne->points }}
                                                </span>
                                            </div>

                                        </div>
                                    @endforeach

                                </div>{{-- fin bg-white --}}

                            </div>{{-- fin carte poule --}}

                        @empty
                            <p class="text-sm col-span-2" style="color: rgba(255,255,255,0.3);">
                                Aucune poule configurée pour cette phase.
                            </p>
                        @endforelse

                    </div>{{-- fin grille poules --}}

                @empty
                    <div class="py-20 text-center">
                        <p class="text-sm" style="color: rgba(255,255,255,0.3);">
                            Aucune phase configurée pour ce tournoi.
                        </p>
                    </div>
                @endforelse
            @else
                <div class="py-20 text-center">
                    <p class="text-sm" style="color: rgba(255,255,255,0.3);">
                        Sélectionnez un tournoi pour afficher les classements.
                    </p>
                </div>
            @endif

        </div>
    </div>
</div>
