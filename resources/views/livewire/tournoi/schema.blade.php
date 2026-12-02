<div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 sm:py-10 print:max-w-none print:p-0">
    @unless ($apercu)
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4 print:mb-3">
        <div>
            <p class="text-sm font-semibold text-ms-bleu">{{ $tournoi->nom }}</p>
            <p class="text-sm text-ms-gris">{{ collect([$tournoi->date_debut?->translatedFormat('j F Y'), $tournoi->ville?->nom])->filter()->implode(' · ') }}</p>
        </div>
        <div class="flex flex-wrap gap-2 print:hidden">
            <button type="button" onclick="window.print()" class="ms-focus inline-flex min-h-11 items-center gap-2 rounded-full bg-ms-navy px-5 text-sm font-bold text-white">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path d="M6 9V3h12v6M6 18H4a1 1 0 0 1-1-1v-6a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v6a1 1 0 0 1-1 1h-2M6 14h12v7H6z"/></svg>
                Imprimer
            </button>
            <x-partage :url="route('tournois.schema', $tournoi)" :titre="'Comment se joue · '.$tournoi->nom" texte="Le parcours du tournoi, jusqu’à la finale" />
        </div>
    </div>
    @endunless
    @if ($apercu)
        {{-- Back-office : l'état réel du tournoi au-dessus du dessin public --}}
        @php
            $phasesReelles = \App\Models\Phase::where('tournoi_id', $tournoi->id)->orderBy('ordre')->withCount(['fixtures', 'fixtures as joues_count' => fn ($q) => $q->where('statut', 'termine')])->get();
        @endphp
        <div class="mb-6 rounded-3xl bg-white p-4 ring-1 ring-ms-ligne sm:p-5">
            <p class="text-xs font-bold uppercase tracking-wide text-ms-gris">{{ $tournoi->nom }} · phases du tournoi</p>
            @if ($phasesReelles->isEmpty())
                <p class="mt-2 text-sm"><span class="font-bold text-ms-navy">Aucune phase pour le moment.</span> <span class="text-ms-gris">Ci-dessous, le squelette prévu par les règles du tournoi : ce que verront les participants.</span></p>
            @else
                <ul class="mt-3 flex flex-wrap gap-2">
                    @foreach ($phasesReelles as $ph)
                        @php $brouillon = (bool) ($ph->regles['brouillon'] ?? false); $etat = $brouillon ? 'brouillon' : ($ph->statut?->value ?? $ph->statut); @endphp
                        <li @class(['rounded-2xl px-3 py-2 text-sm ring-1', 'bg-green-50 ring-green-200' => $etat === 'termine', 'bg-ms-ciel ring-ms-bleu/20' => $etat === 'en_cours', 'bg-amber-50 ring-amber-200' => $brouillon, 'bg-ms-fond ring-ms-ligne' => $etat === 'en_attente'])>
                            <span class="font-bold text-ms-navy">{{ $ph->nom }}</span>
                            <span class="block text-xs text-ms-gris">{{ ['termine' => 'terminée', 'en_cours' => 'en cours', 'en_attente' => 'à venir', 'brouillon' => 'brouillon (invisible)'][$etat] ?? $etat }} · {{ $ph->joues_count }}/{{ $ph->fixtures_count }} match(s) joué(s)</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif
    <x-ms.schema-tournoi :tournoi="$tournoi" :en-direct="true" />
</div>
