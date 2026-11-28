<div>

    {{-- ── HEADER ── --}}
    
    <div class="py-12 relative overflow-hidden" style="background: var(--navy);">
        <div class="absolute inset-0 opacity-[0.04] pointer-events-none"
            style="background-image: linear-gradient(var(--jaune) 1px, transparent 1px),
                                      linear-gradient(90deg, var(--jaune) 1px, transparent 1px);
                    background-size: 48px 48px;">
        </div>
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 relative">
            <p class="text-xs font-bold tracking-[0.3em] uppercase mb-2" style="color: var(--jaune);">
             {{ $tournoi->nom }}
            </p>
            <h1 class="font-display text-5xl sm:text-6xl leading-none tracking-wide text-white">
               Phase Finale
            </h1>
            <div class="mt-5">
                <x-partage theme="sombre" :titre="'Phase finale — '.$tournoi->nom" texte="Le tableau des phases finales" />
            </div>
        </div>
    </div>

    {{-- ── PAS ENCORE PRÊTE ── --}}
    @if(!$prete)
    <div class="max-w-5xl mx-auto px-6 py-28 text-center">
        <div class="w-16 h-16 rounded-2xl flex items-center justify-center mx-auto mb-6"
             style="background: var(--dark-card); border: 1px solid var(--dark-border);">
            <svg class="w-7 h-7" style="color: var(--jaune);"
                 fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="10"/>
                <path d="M12 6v6l4 2"/>
            </svg>
        </div>
        <h2 class="font-display text-4xl text-white tracking-wide mb-3">
            Phase finale à venir
        </h2>
        <p class="text-sm max-w-sm mx-auto mb-8" style="color: var(--dark-muted);">
            La phase finale sera disponible une fois que la phase de groupes
            sera terminée.
        </p>
        <a wire:navigate href="{{ route('tournoi.accueil') }}"
           class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-sm font-semibold
                  transition-colors"
           style="background: var(--dark-card); color: white;
                  border: 1px solid var(--dark-border);"
           onmouseenter="this.style.borderColor='rgba(254,245,3,0.4)'"
           onmouseleave="this.style.borderColor='var(--dark-border)'">
            <svg class="w-4 h-4" fill="none" stroke="currentColor"
                 stroke-width="2" viewBox="0 0 24 24">
                <path d="M19 12H5M12 19l-7-7 7-7"/>
            </svg>
            Retour à l'accueil
        </a>
    </div>

    @else

    <div class="max-w-5xl mx-auto px-6 py-12 space-y-14">

        @forelse($phases as $phase)
        <div>

            {{-- ── Séparateur titre phase ── --}}
            <div class="flex items-center gap-4 mb-7">
                <div class="flex-1 h-px" style="background: var(--dark-border);"></div>
                <div class="flex items-center gap-3 px-5 py-2 rounded-full"
                     style="background: var(--dark-card);
                            border: 1px solid var(--dark-border);">
                    <span class="font-display text-lg tracking-widest text-white leading-none">
                        {{ strtoupper($phase->nom) }}
                    </span>
                    {{-- Badge statut --}}
                    @php
                        $statutVal = $phase->statut->value ?? $phase->statut;
                    @endphp
                    <span class="text-[10px] font-bold tracking-wider uppercase px-2 py-0.5 rounded-full
                        {{ $statutVal === 'en_cours'
                            ? 'text-green-400 bg-green-400/10'
                            : ($statutVal === 'termine'
                                ? 'text-white/30 bg-white/05'
                                : 'text-yellow-400 bg-yellow-400/10') }}">
                        {{ match($statutVal) {
                            'en_cours'   => 'En cours',
                            'termine'    => 'Terminée',
                            'en_attente' => 'À venir',
                            default      => '—'
                        } }}
                    </span>
                </div>
                <div class="flex-1 h-px" style="background: var(--dark-border);"></div>
            </div>

            {{-- ── Croisements ── --}}
            @if(isset($croisements[$phase->id]) && $croisements[$phase->id]->count())
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                @foreach($croisements[$phase->id] as $croisement)
                @php
                    $fixture    = $croisement->fixture;
                    $estTermine = $fixture?->statut?->value === 'termine';
                    $estLive    = $fixture?->statut?->value === 'encours';
                    $gagne1     = $croisement->gagnant_id === $croisement->equipe1_id;
                    $gagne2     = $croisement->gagnant_id === $croisement->equipe2_id;
                @endphp

                <div class="rounded-2xl overflow-hidden transition-all duration-200"
                     style="background: var(--dark-card);
                            border: 1px solid var(--dark-border);">

                    {{-- Bandeau header --}}
                    <div class="px-5 pt-3 pb-0 flex items-center justify-between">
                        <span class="text-[10px] font-bold tracking-[0.2em] uppercase"
                              style="color: rgba(255,255,255,0.25);">
                            Match {{ $croisement->position_croisement }}
                        </span>

                        @if($croisement->gagnant)
                            <span class="text-[10px] font-bold tracking-widest uppercase"
                                  style="color: var(--jaune);">FT</span>
                        @elseif($estLive)
                            <span class="flex items-center gap-1.5 text-[10px]
                                         font-bold text-green-400">
                                <span class="w-1.5 h-1.5 rounded-full
                                             bg-green-400 animate-pulse"></span>
                                Live
                            </span>
                        @else
                            <span class="text-[10px] font-bold uppercase"
                                  style="color: rgba(255,255,255,0.2);">À venir</span>
                        @endif
                    </div>

                    {{-- Corps --}}
                    <div class="px-5 py-5 grid grid-cols-3 items-center gap-3">

                        {{-- Équipe 1 --}}
                        <div class="flex flex-col items-center gap-2 text-center">
                            <div class="w-12 h-12 rounded-xl flex items-center justify-center
                                        font-display text-xl tracking-wider transition-all"
                                 style="background: {{ $gagne1 ? 'var(--jaune)' : 'rgba(255,255,255,0.06)' }};
                                        color: {{ $gagne1 ? 'var(--navy)' : 'rgba(255,255,255,0.6)' }};
                                        border: 1px solid {{ $gagne1 ? 'var(--jaune)' : 'var(--dark-border)' }};">
                                {{ strtoupper(substr($croisement->equipe1?->nom ?? '?', 0, 2)) }}
                            </div>
                            <span class="text-xs font-medium leading-tight line-clamp-2"
                                  style="color: {{ $gagne1 ? 'white' : 'rgba(255,255,255,0.65)' }};">
                                {{ $croisement->equipe1?->nom ?? 'À définir' }}
                            </span>
                            @if($gagne1)
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full"
                                      style="background: var(--jaune); color: var(--navy);">
                                    Qualifié
                                </span>
                            @endif
                        </div>

                        {{-- Score / VS --}}
                        <div class="flex flex-col items-center justify-center">
                            @if($estTermine || $estLive)
                                <div class="flex items-center gap-2.5">
                                    <span class="font-display text-4xl leading-none
                                                 {{ $estLive ? '' : '' }}"
                                          style="color: {{ $estLive ? 'var(--jaune)' : 'white' }};">
                                        {{ $fixture->score_domicile ?? 0 }}
                                    </span>
                                    <span class="text-lg font-light"
                                          style="color: rgba(255,255,255,0.2);">—</span>
                                    <span class="font-display text-4xl leading-none"
                                          style="color: {{ $estLive ? 'var(--jaune)' : 'white' }};">
                                        {{ $fixture->score_exterieur ?? 0 }}
                                    </span>
                                </div>
                                <span class="text-[10px] font-bold tracking-widest uppercase mt-1
                                             {{ $estLive ? 'text-green-400' : '' }}"
                                      style="{{ !$estLive ? 'color: rgba(255,255,255,0.2);' : '' }}">
                                    {{ $estLive ? 'En cours' : 'Terminé' }}
                                </span>
                            @elseif($fixture?->date_planifie)
                                <span class="font-display text-3xl text-white leading-none tracking-wider">
                                    {{ \Carbon\Carbon::parse($fixture->date_planifie)->format('H\hi') }}
                                </span>
                                <span class="text-[10px] mt-1"
                                      style="color: rgba(255,255,255,0.25);">
                                    {{ \Carbon\Carbon::parse($fixture->date_planifie)->format('d/m/Y') }}
                                </span>
                            @else
                                <span class="font-display text-3xl tracking-widest"
                                      style="color: rgba(255,255,255,0.15);">VS</span>
                                <span class="text-[10px] mt-1"
                                      style="color: rgba(255,255,255,0.2);">À planifier</span>
                            @endif
                        </div>

                        {{-- Équipe 2 --}}
                        <div class="flex flex-col items-center gap-2 text-center">
                            <div class="w-12 h-12 rounded-xl flex items-center justify-center
                                        font-display text-xl tracking-wider transition-all"
                                 style="background: {{ $gagne2 ? 'var(--jaune)' : 'rgba(255,255,255,0.06)' }};
                                        color: {{ $gagne2 ? 'var(--navy)' : 'rgba(255,255,255,0.6)' }};
                                        border: 1px solid {{ $gagne2 ? 'var(--jaune)' : 'var(--dark-border)' }};">
                                {{ strtoupper(substr($croisement->equipe2?->nom ?? '?', 0, 2)) }}
                            </div>
                            <span class="text-xs font-medium leading-tight line-clamp-2"
                                  style="color: {{ $gagne2 ? 'white' : 'rgba(255,255,255,0.65)' }};">
                                {{ $croisement->equipe2?->nom ?? 'À définir' }}
                            </span>
                            @if($gagne2)
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full"
                                      style="background: var(--jaune); color: var(--navy);">
                                    Qualifié
                                </span>
                            @endif
                        </div>

                    </div>

                    {{-- Footer carte : arbitre --}}
                    @if($fixture?->arbitre)
                    <div class="px-5 pb-3 flex items-center justify-center gap-2"
                         style="border-top: 1px solid var(--dark-border);">
                        <svg class="w-3 h-3 flex-shrink-0"
                             style="color: rgba(255,255,255,0.2);"
                             fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <circle cx="12" cy="8" r="4"/>
                            <path d="M4 20c0-4 3.6-7 8-7s8 3 8 7"/>
                        </svg>
                        <span class="text-[10px] font-medium"
                              style="color: rgba(255,255,255,0.25);">
                            {{ $fixture->arbitre->prenom }} {{ $fixture->arbitre->nom }}
                        </span>
                    </div>
                    @endif

                </div>
                @endforeach
            </div>

            @else
            <div class="py-10 text-center rounded-2xl"
                 style="background: var(--dark-card);
                        border: 1px solid var(--dark-border);">
                <p class="text-sm" style="color: rgba(255,255,255,0.3);">
                    Aucun croisement généré pour cette phase
                </p>
            </div>
            @endif

        </div>
        @empty
        <div class="py-28 text-center">
            <p class="font-display text-3xl tracking-wide mb-3"
               style="color: rgba(255,255,255,0.15);">
                AUCUNE PHASE ÉLIMINATOIRE
            </p>
            <p class="text-sm" style="color: rgba(255,255,255,0.25);">
                Les phases éliminatoires n'ont pas encore été générées.
            </p>
        </div>
        @endforelse

        {{-- ── CHAMPION ── --}}
        @if($tournoi->champion)
        <div class="rounded-2xl overflow-hidden"
             style="background: var(--dark-card);
                    border: 1px solid var(--dark-border);">

            {{-- Ligne jaune en haut --}}
            <div class="h-1 w-full" style="background: var(--jaune);"></div>

            <div class="py-14 text-center px-6">
                <p class="text-[11px] font-bold tracking-[0.3em] uppercase mb-3"
                   style="color: var(--jaune);">
                    Champion du tournoi
                </p>
                <h2 class="font-display text-6xl text-white tracking-widest">
                    {{ strtoupper($tournoi->champion->nom) }}
                </h2>
                <div class="mt-6 inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs font-semibold"
                     style="background: rgba(254,245,3,0.1);
                            color: var(--jaune);
                            border: 1px solid rgba(254,245,3,0.2);">
                    Vainqueur — {{ $tournoi->nom }}
                </div>
            </div>
        </div>
        @endif

    </div>
    @endif

</div>