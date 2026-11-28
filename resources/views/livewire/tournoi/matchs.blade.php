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
                Programme
            </p>
            <h1 class="font-display text-5xl sm:text-6xl leading-none tracking-wide text-white">
                Matchs
            </h1>
        </div>
    </div>

    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10">

        {{-- ══════════════════ CONTRÔLES ══════════════════ --}}
        <div class="flex flex-col sm:flex-row gap-3 items-start sm:items-center justify-between mb-10">

            {{-- Sélecteur tournoi --}}
            @if ($tournois->count() > 1)
                <div class="flex flex-wrap gap-2">
                    @foreach ($tournois as $t)
                        <button wire:click="$set('tournoiId', {{ $t->id }})"
                            class="px-3 py-1.5 rounded-lg text-xs font-bold tracking-wide uppercase transition-all"
                            style="{{ $tournoiId === $t->id
                                ? 'background: var(--navy); color: white; border: 1px solid rgba(255,255,255,0.2);'
                                : 'background: var(--dark-card); color: rgba(255,255,255,0.45); border: 1px solid var(--dark-border);' }}">
                            {{ $t->nom }}
                            @if ($t->statut === 'en_cours')
                                <span
                                    class="ml-1 inline-block w-1.5 h-1.5 rounded-full bg-green-400 align-middle animate-pulse"></span>
                            @endif
                        </button>
                    @endforeach
                </div>
            @else
                <div></div>
            @endif
            @php
                $tournoiActuel = $tournois->firstWhere('id', $tournoiId);
            @endphp

            {{-- Filtres --}}
            <div class="flex flex-col sm:flex-row gap-3 items-start sm:items-center justify-between">
                @if ($tournoiActuel && $tournoiActuel->phases->isNotEmpty() && $tournoiActuel->phases->count() > 1)
                    <flux:select wire:model="phaseId" class="w-full sm:w-auto text-xs font-bold tracking-wide py-1">
                        <option value="">Filtrer par phase</option>
                        @foreach ($tournoiActuel->phases as $phase)
                            <option value="{{ $phase->id }}">{{ $phase->nom }}</option>
                        @endforeach
                    </flux:select>
                @endif

                @if ($tournoiActuel && $tournoiActuel->phases->contains(fn($p) => $p->type->value === 'groupes'))
                    <flux:select wire:model.live="pouleId" class="w-full sm:w-auto text-xs font-bold tracking-wide">
                        <option value="">Filtrer par poule</option>
                        @foreach ($tournoiActuel->poules as $poule)
                            <option value="{{ $poule->id }}">{{ $poule->nom }}</option>
                        @endforeach
                    </flux:select>
                @endif
            </div>



            <div class="flex rounded-xl overflow-hidden" style="border: 1px solid var(--dark-border);">
                @foreach ([['tous', 'Tous'], ['a_venir', 'À venir'], ['termine', 'Terminés']] as [$val, $label])
                    <button wire:click="filtrer('{{ $val }}')"
                        class="px-4 py-2 text-xs font-bold tracking-wide transition-all"
                        style="{{ $filtre === $val
                            ? 'background: var(--jaune); color: var(--navy);'
                            : 'background: var(--dark-card); color: rgba(255,255,255,0.4);' }}">
                        {{ $label }}
                    </button>
                @endforeach
            </div>

        </div>

        {{-- ══════════════════ LISTE DES MATCHS ══════════════════ --}}
        <div wire:loading.class="opacity-40 transition-opacity duration-200">

            @if ($matchs->isNotEmpty())
                @php
                    $parDate = $matchs->groupBy(fn($m) => \Carbon\Carbon::parse($m->date_planifie)->format('Y-m-d'));
                @endphp

                @foreach ($parDate as $date => $groupe)
                    <div class="mb-8 ">

                        {{-- ── Label de journée style SportyBlocks ── --}}
                        <div class="flex items-center gap-3 mb-3">
                            <div class="flex-1 h-px" style="background: var(--dark-border);"></div>
                            <span class="text-[11px] font-bold tracking-[0.2em] uppercase px-3 py-1 rounded-full"
                                style="background: var(--dark-card); color: rgb(255, 255, 255);
                             border: 1px solid var(--dark-border);">
                                {{ \Carbon\Carbon::parse($date)->translatedFormat('l d F Y') }}
                            </span>
                            <div class="flex-1 h-px" style="background: var(--dark-border);"></div>
                        </div>

                        {{-- ── Cartes de matchs ── --}}
                        <div class="flex">
                            <div class="space-y-2 w-[400px]">
                                {{-- ── Cartes de matchs ── --}}
                                <div class="space-y-2">
                                    @foreach ($groupe as $match)
                                        @php
                                            $estTermine = $match->statut->value == 'termine';
                                            $estLive = $match->statut->value == 'encours';
                                            $estPlanifie = $match->statut->value == 'planifie';
                                        @endphp

                                        <div class="rounded-2xl overflow-hidden transition-all duration-200 hover:scale-[1.005]"
                                            style="background: white; border: 1px solid #e5e7eb;">

                                            {{-- ── BANDEAU PHASE/POULE ── --}}
                                            <div class="px-5 py-2 flex items-center justify-between"
                                                style="background: #000A67;">

                                                <span
                                                    class="text-[10px] font-bold tracking-[0.2em] uppercase text-white">
                                                    @if ($match->poule)
                                                        {{ $match->poule->phase->nom ?? '' }}
                                                        @if ($match->poule->nom)
                                                            — {{ $match->poule->nom }}
                                                        @endif
                                                    @elseif($match->phase)
                                                        {{ $match->phase->nom }}
                                                    @else
                                                        Mondialito Sports
                                                    @endif
                                                </span>
                                                <span
                                                    class="text-[10px] font-bold tracking-[0.2em] uppercase text-white">
                                                    @if ($match?->poule)
                                                        #{{ $match->num_match }}
                                                    @endif
                                                </span>

                                                {{-- Badge statut --}}
                                                @if ($estLive)
                                                    <span
                                                        class="flex items-center gap-1.5 text-[10px] font-bold
                                                    tracking-widest uppercase text-green-400">
                                                        <span
                                                            class="w-1.5 h-1.5 rounded-full bg-green-400 animate-pulse"></span>
                                                        Live
                                                    </span>
                                                @elseif($estTermine)
                                                    <span class="text-[10px] font-bold tracking-widest uppercase"
                                                        style="color: rgba(255,255,255,0.35);">Terminé</span>
                                                @else
                                                    <span class="text-[10px] font-bold tracking-widest uppercase"
                                                        style="color: #FEF503;">
                                                        {{ \Carbon\Carbon::parse($match->date_planifie)->format('d/m') }}
                                                    </span>
                                                @endif
                                            </div>

                                            {{-- ── CORPS DU MATCH ── --}}
                                            <div class="px-5 py-4 grid grid-cols-3 items-center gap-4">

                                                {{-- Équipe domicile --}}
                                                <div class="flex flex-col items-center gap-2 text-center">
                                                    @if ($match->equipeDomicile?->logo)
                                                        <img src="{{ asset('storage/' . $match->equipeDomicile->logo) }}"
                                                            class="w-11 h-11 rounded-xl object-cover"
                                                            style="border: 2px solid #e5e7eb;">
                                                    @else
                                                        <div class="w-11 h-11 rounded-xl flex items-center justify-center
                                                            font-black text-sm flex-shrink-0"
                                                            style="background: #000A67; color: #FEF503;">
                                                            {{ strtoupper(substr($match->equipeDomicile?->nom ?? 'A', 0, 2)) }}
                                                        </div>
                                                    @endif

                                                    {{-- Nom desktop --}}
                                                    <span
                                                        class="text-xs font-semibold text-gray-800 leading-tight
                                                        line-clamp-2 hidden sm:block">
                                                        {{ $match->equipeDomicile?->nom ?? 'Équipe A' }}
                                                    </span>
                                                    {{-- Nom mobile --}}
                                                    <span class="text-xs font-bold text-gray-800 sm:hidden">
                                                        {{ strtoupper(substr($match->equipeDomicile?->nom ?? 'A', 0, 3)) }}
                                                    </span>
                                                </div>

                                                {{-- ── Score / Heure ── --}}
                                                <div class="flex flex-col items-center justify-center">

                                                    @if ($estTermine)
                                                        <div class="flex items-center gap-2.5">
                                                            <span
                                                                class="text-3xl font-black text-gray-900 leading-none">
                                                                {{ $match->score_domicile }}
                                                            </span>
                                                            <span class="text-lg font-light text-gray-300">—</span>
                                                            <span
                                                                class="text-3xl font-black text-gray-900 leading-none">
                                                                {{ $match->score_exterieur }}
                                                            </span>
                                                        </div>
                                                        <span
                                                            class="text-[10px] font-bold tracking-widest uppercase
                             mt-1 text-gray-400">
                                                            Terminé
                                                        </span>
                                                    @elseif($estLive)
                                                        <div class="flex items-center gap-2.5">
                                                            <span class="text-3xl font-black leading-none"
                                                                style="color: #000A67;">
                                                                {{ $match->score_domicile ?? '0' }}
                                                            </span>
                                                            <span class="text-lg font-light text-gray-300">—</span>
                                                            <span class="text-3xl font-black leading-none"
                                                                style="color: #000A67;">
                                                                {{ $match->score_exterieur ?? '0' }}
                                                            </span>
                                                        </div>
                                                        <span
                                                            class="text-[10px] font-bold tracking-widest uppercase
                             mt-1 text-green-500">
                                                            En cours
                                                        </span>
                                                    @else
                                                        <span class="text-2xl font-black leading-none"
                                                            style="color: #000A67;">
                                                            {{ \Carbon\Carbon::parse($match->date_planifie)->format('H\hi') }}
                                                        </span>
                                                        <span
                                                            class="text-[10px] text-gray-400 font-medium mt-1
                             uppercase tracking-wide">
                                                            {{ $match->terrain ?? 'Au Kirou Tournoi' }}
                                                        </span>
                                                    @endif

                                                </div>

                                                {{-- Équipe extérieure --}}
                                                <div class="flex flex-col items-center gap-2 text-center">
                                                    @if ($match->equipeExterieur?->logo)
                                                        <img src="{{ asset('storage/' . $match->equipeExterieur->logo) }}"
                                                            class="w-11 h-11 rounded-xl object-cover"
                                                            style="border: 2px solid #e5e7eb;">
                                                    @else
                                                        <div class="w-11 h-11 rounded-xl flex items-center justify-center
                                                         font-black text-sm flex-shrink-0"
                                                            style="background: #000A67; color: #FEF503;">
                                                            {{ strtoupper(substr($match->equipeExterieur?->nom ?? 'B', 0, 2)) }}
                                                        </div>
                                                    @endif

                                                    <span
                                                        class="text-xs font-semibold text-gray-800 leading-tight
                                                        line-clamp-2 hidden sm:block">
                                                        {{ $match->equipeExterieur?->nom ?? 'Équipe B' }}
                                                    </span>
                                                    <span class="text-xs font-bold text-gray-800 sm:hidden">
                                                        {{ strtoupper(substr($match->equipeExterieur?->nom ?? 'B', 0, 3)) }}
                                                    </span>
                                                </div>

                                            </div>

                                            {{-- ── FOOTER CARTE : arbitre ── --}}
                                            @if ($match->arbitre)
                                                <div
                                                    class="px-5 pb-3 flex items-center justify-center gap-1.5
                                                     border-t border-gray-50">
                                                    <span class="text-[10px] text-gray-400">⚖️</span>
                                                    <span class="text-[10px] font-semibold text-gray-400">
                                                        {{ $match->arbitre->prenom }} {{ $match->arbitre->nom }}
                                                    </span>
                                                </div>
                                            @endif

                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>


                    </div>
                @endforeach
            @else
                <div class="py-24 text-center">
                    <div class="w-14 h-14 rounded-full flex items-center justify-center mx-auto mb-4"
                        style="background: var(--dark-card);">
                        <svg class="w-7 h-7" style="color: rgba(255,255,255,0.2);" fill="none" stroke="currentColor"
                            stroke-width="1.5" viewBox="0 0 24 24">
                            <circle cx="12" cy="12" r="10" />
                            <path d="M12 6v6l4 2" />
                        </svg>
                    </div>
                    <p class="font-semibold" style="color: rgba(255,255,255,0.35);">Aucun match</p>
                    @if ($filtre !== 'tous')
                        <button wire:click="filtrer('tous')" class="mt-4 text-xs font-bold"
                            style="color: var(--jaune);">Voir tous les matchs</button>
                    @endif
                </div>
            @endif
            {{ $matchs->links() }}
        </div>

    </div>
</div>
