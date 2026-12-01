{{--
    Tableau des phases finales.
    • Ordinateur (≥ lg) : arbre en colonnes, chaque duel relié au suivant ; le vainqueur avance.
    • Téléphone : un tour à la fois (onglets), ouvert par défaut sur le tour en cours.

    $phases      : phases éliminatoires (ordre croissant), sans la phase de groupes
    $croisements : collection groupée par phase_id (equipe1, equipe2, gagnant, fixture chargés)
--}}
@props(['phases', 'croisements'])
@php
    $petiteFinale = $phases->first(fn ($p) => ($p->type?->value ?? $p->type) === 'troisieme_place');
    $tours = $phases->reject(fn ($p) => $p === $petiteFinale)->values();

    // Duels de chaque tour (complétés par des cases « À déterminer » quand le tour n'est pas encore tiré)
    $duels = [];
    $attendus = null;
    foreach ($tours as $i => $tour) {
        $liste = ($croisements[$tour->id] ?? collect())->sortBy('position_croisement')->values()->all();
        $attendus = $i === 0 ? max(count($liste), 1) : max(1, intdiv($attendus + 1, 2));
        $duels[$tour->id] = array_pad($liste, max($attendus, count($liste)), null);
    }
    $finale = $tours->last();
    // Champion seulement quand le dernier tour est la finale (sinon le « vainqueur » d'une exemption passerait pour champion)
    $champion = $finale && ($finale->type?->value ?? $finale->type) === 'finale' ? collect($duels[$finale->id] ?? [])->first()?->gagnant : null;

    // Onglet ouvert par défaut : premier tour qui contient un duel non joué
    $tourCourant = $tours->first(fn ($t) => collect($duels[$t->id])->contains(fn ($c) => ! $c?->gagnant_id))?->id ?? $tours->last()?->id;
@endphp

@if ($tours->isEmpty())
    <div class="ms-carte px-6 py-12 text-center text-ms-gris">Le tableau des phases finales sera publié à la fin des poules.</div>
@else
    @if ($champion)
        <div class="mb-6 flex items-center gap-4 rounded-2xl bg-ms-navy p-5 text-white">
            <span class="grid size-14 shrink-0 place-items-center rounded-full bg-ms-jaune text-ms-navy" aria-hidden="true">
                <svg class="size-7" viewBox="0 0 24 24" fill="currentColor"><path d="M17 3V2H7v1H3v4a4 4 0 0 0 4 4h.4A5 5 0 0 0 11 13.9V17H8v2h8v-2h-3v-3.1a5 5 0 0 0 3.6-2.9h.4a4 4 0 0 0 4-4V3h-4ZM5 7V5h2v4a2 2 0 0 1-2-2Zm14 0a2 2 0 0 1-2 2V5h2v2Z"/></svg>
            </span>
            <div>
                <p class="text-sm text-white/70">Champion</p>
                <p class="ms-titre text-3xl text-ms-jaune">{{ $champion->nom }}</p>
            </div>
        </div>
    @endif

    {{-- ── Téléphone : un tour à la fois ── --}}
    <div class="lg:hidden" x-data="{ tour: {{ $tourCourant ?? 'null' }} }">
        <div class="ms-defile -mx-4 mb-4 flex gap-2 overflow-x-auto px-4" role="tablist" aria-label="Tours de la phase finale">
            @foreach ($tours as $tour)
                <button type="button" role="tab" x-on:click="tour = {{ $tour->id }}" :aria-selected="tour === {{ $tour->id }}"
                    class="ms-focus shrink-0 rounded-full px-4 py-2 text-sm font-semibold transition-colors"
                    :class="tour === {{ $tour->id }} ? 'bg-ms-navy text-white' : 'bg-white text-ms-navy ring-1 ring-ms-ligne'">
                    {{ $tour->nom }}
                </button>
            @endforeach
        </div>
        @foreach ($tours as $tour)
            <div x-show="tour === {{ $tour->id }}" x-cloak role="tabpanel" class="grid grid-cols-1 gap-3 sm:grid-cols-2"
                x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-x-3" x-transition:enter-end="opacity-100 translate-x-0">
                @foreach ($duels[$tour->id] as $c)
                    @include('components.ms.partials.duel', ['c' => $c])
                @endforeach
            </div>
        @endforeach
    </div>

    {{-- ── Ordinateur : l'arbre complet ── --}}
    <div class="hidden overflow-x-auto pb-2 lg:block">
        @php $hauteur = max(1, count($duels[$tours->first()->id])) * 132; @endphp
        <div class="flex min-w-max gap-10">
            @foreach ($tours as $i => $tour)
                @php $liste = $duels[$tour->id]; $dernier = $loop->last; @endphp
                <div class="flex w-64 flex-col">
                    <h3 class="mb-3 text-sm font-semibold text-ms-gris">{{ $tour->nom }}</h3>
                    <div class="flex flex-col" style="height: {{ $hauteur }}px">
                        @foreach (array_chunk($liste, $dernier ? 1 : 2) as $paire)
                            <div class="relative flex flex-1 flex-col justify-around">
                                @foreach ($paire as $c)
                                    <div class="relative">
                                        @include('components.ms.partials.duel', ['c' => $c, 'compact' => true])
                                    </div>
                                @endforeach
                                @if (! $dernier && count($paire) === 2)
                                    {{-- Accolade reliant les deux duels, puis trait vers le tour suivant --}}
                                    <span aria-hidden="true" class="pointer-events-none absolute -right-5 top-1/4 bottom-1/4 w-5 rounded-r-lg border-2 border-l-0 border-ms-ligne"></span>
                                    <span aria-hidden="true" class="pointer-events-none absolute -right-10 top-1/2 w-5 border-t-2 border-ms-ligne"></span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    @if ($petiteFinale && ! empty($croisements[$petiteFinale->id] ?? null))
        <div class="mt-8 max-w-sm">
            <h3 class="mb-3 text-sm font-semibold text-ms-gris">{{ $petiteFinale->nom }}</h3>
            @foreach ($croisements[$petiteFinale->id] as $c)
                @include('components.ms.partials.duel', ['c' => $c])
            @endforeach
        </div>
    @endif
@endif
