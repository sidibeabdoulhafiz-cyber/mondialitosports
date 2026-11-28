<div class="mx-auto max-w-6xl px-4 py-6 sm:px-6 sm:py-10">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="ms-titre text-3xl sm:text-4xl">Phase finale</h1>
            <p class="mt-1 text-sm text-ms-gris">{{ $tournoi->nom }}</p>
        </div>
        <x-partage :titre="'Phase finale · '.$tournoi->nom" texte="Le tableau des phases finales" />
    </div>

    <div class="mt-6">
        @if (! $prete)
            <div class="ms-carte px-6 py-12 text-center">
                <p class="font-semibold">Le tableau sera publié à la fin de la phase de poules.</p>
                <p class="mt-1 text-sm text-ms-gris">En attendant, suivez la course à la qualification.</p>
                <a href="{{ route('tournois.classements', $tournoi) }}" wire:navigate class="ms-lien mt-3 inline-block text-sm">Voir les classements</a>
            </div>
        @else
            <x-ms.bracket :phases="$phases" :croisements="$croisements" />
        @endif
    </div>
</div>
