{{-- Buts contre son camp : $csc (StatistiquesCarriere::butsContreSonCamp), $avecTournoi --}}
<section class="ms-carte p-5" aria-labelledby="t-csc-{{ $cle ?? 'x' }}">
    <div class="flex items-center gap-3">
        <span class="grid size-10 shrink-0 place-items-center rounded-2xl bg-red-50 text-ms-direct" aria-hidden="true">
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 14 4 9l5-5"/><path d="M4 9h11a5 5 0 0 1 0 10h-3"/></svg>
        </span>
        <div>
            <h2 id="t-csc-{{ $cle ?? 'x' }}" class="ms-titre text-xl">Buts contre son camp</h2>
            <p class="text-xs text-ms-gris">Comptés pour l’adversaire, jamais dans les buts du joueur.</p>
        </div>
        <span class="ms-titre ml-auto text-3xl tabular-nums">{{ $csc->count() }}</span>
    </div>
    @if ($csc->isNotEmpty())
        <ul class="mt-4 divide-y divide-ms-ligne text-sm">
            @foreach ($csc->take(15) as $b)
                @php $f = $b->fixture; $adverse = $f?->equipe_domicile_id === $b->equipe_id ? $f?->equipeExterieur : $f?->equipeDomicile; @endphp
                <li class="flex flex-wrap items-baseline gap-x-2 gap-y-0.5 py-2" wire:key="csc-{{ $b->id }}">
                    <span class="font-semibold">
                        @if ($b->joueur?->sportif)<a href="{{ route('carrieres.joueur', $b->joueur->sportif) }}" wire:navigate class="ms-lien">{{ $b->joueur->prenom }} {{ $b->joueur->nom }}</a>@else{{ trim(($b->joueur?->prenom ?? '').' '.($b->joueur?->nom ?? 'Joueur')) }}@endif
                    </span>
                    <span class="text-ms-gris">({{ $b->equipe?->nom }})</span>
                    <span class="text-ms-gris">· contre {{ $adverse?->nom ?? '—' }}@if ($b->minute), {{ $b->minute }}e min @endif</span>
                    @if ($avecTournoi ?? false)<span class="text-xs text-ms-gris">· {{ $f?->tournoi?->nom }}</span>@endif
                </li>
            @endforeach
        </ul>
    @else
        <p class="mt-3 text-sm text-ms-gris">Aucun but contre son camp.</p>
    @endif
</section>
