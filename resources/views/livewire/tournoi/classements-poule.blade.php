<div class="mx-auto max-w-6xl px-4 py-6 sm:px-6 sm:py-10">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <h1 class="ms-titre text-3xl sm:text-4xl">Classements</h1>
        <x-partage :titre="'Classements · '.$tournoi->nom" texte="Les classements des poules" />
    </div>

    @if (! $tournoi || $tournoi->poules->isEmpty())
        <div class="ms-carte mt-6 px-6 py-12 text-center text-ms-gris">Les poules seront affichées après le tirage au sort.</div>
    @else
        @php $q = max(1, (int) ($tournoi->nbr_equipe_qualifie_poule ?: 2)); @endphp
        <p class="mt-2 flex items-center gap-2 text-sm text-ms-gris">
            <span class="inline-block h-3.5 w-1 rounded bg-ms-jaune ring-1 ring-ms-navy/10" aria-hidden="true"></span>
            {{ $q > 1 ? "Les $q premiers de chaque poule sont qualifiés." : 'Le premier de chaque poule est qualifié.' }}
        </p>
        <div class="mt-6 grid grid-cols-1 gap-5 lg:grid-cols-2">
            @foreach ($tournoi->poules as $poule)
                <x-ms.classement :poule="$poule" :lignes="$poule->classements" :qualifies="$q" wire:key="poule-{{ $poule->id }}" />
            @endforeach
        </div>
    @endif
</div>
