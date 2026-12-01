<div class="mx-auto max-w-3xl space-y-6">
    <div>
        <h1 class="ms-titre text-3xl">Mes matchs à gérer</h1>
        <p class="mt-1 text-sm text-ms-gris">Ouvrez un match pour tenir sa feuille : coup d’envoi, buts, cartons, remplacements, incidents et fin du match.</p>
    </div>

    @foreach (['À venir et en cours' => $aVenir, 'Terminés' => $termines] as $titre => $liste)
        <section aria-labelledby="t-{{ $loop->index }}" class="space-y-2">
            <h2 id="t-{{ $loop->index }}" class="text-sm font-bold uppercase tracking-wide text-ms-gris">{{ $titre }}</h2>
            @forelse ($liste as $f)
                <a href="{{ route('gestion.match', $f) }}" wire:navigate class="ms-carte ms-focus flex items-center gap-4 p-4 hover:ring-2 hover:ring-ms-bleu/40">
                    <div class="w-16 shrink-0 text-center">
                        @if ($f->date_planifie)
                            <p class="text-xs font-bold uppercase text-ms-gris">{{ $f->date_planifie->translatedFormat('D j M') }}</p>
                            <p class="ms-score text-xl text-ms-navy">{{ $f->date_planifie->format('H\hi') }}</p>
                        @else
                            <p class="text-xs text-ms-gris">Date à venir</p>
                        @endif
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-bold">{{ $f->equipeDomicile?->nom ?? 'À déterminer' }} – {{ $f->equipeExterieur?->nom ?? 'À déterminer' }}</p>
                        <p class="truncate text-sm text-ms-gris">{{ $f->tournoi?->nom }} · {{ $f->poule?->nom ?? $f->libelleTour() }}@if ($f->terrain) · {{ $f->terrain }}@endif</p>
                    </div>
                    <div class="shrink-0 text-right">
                        @if (in_array($f->statut?->value, ['encours', 'termine'], true))
                            <p class="ms-score text-xl">{{ (int) $f->score_domicile }} - {{ (int) $f->score_exterieur }}</p>
                        @endif
                        <p class="text-xs font-semibold {{ $f->statut?->value === 'encours' ? 'text-green-700' : 'text-ms-gris' }}">
                            {{ $f->feuilleMatch?->validated_at ? 'Feuille validée' : $f->statut?->label() }}
                        </p>
                    </div>
                </a>
            @empty
                <p class="ms-carte p-5 text-sm text-ms-gris">Aucun match pour l’instant. L’administration vous attribue les matchs depuis leur fiche.</p>
            @endforelse
        </section>
    @endforeach
</div>
