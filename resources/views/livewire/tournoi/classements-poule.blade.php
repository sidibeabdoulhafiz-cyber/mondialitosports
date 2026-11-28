<div class="mx-auto max-w-6xl px-4 py-6 sm:px-6 sm:py-10">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <h1 class="ms-titre text-4xl sm:text-5xl">Classements</h1>
        @if ($tournois->count() > 1)
            <label class="text-sm">
                <span class="sr-only">Tournoi</span>
                <select wire:change="selectionnerTournoi($event.target.value)" class="ms-focus rounded-full border-ms-ligne bg-white py-2 pl-4 pr-9 text-sm font-semibold">
                    @foreach ($tournois as $t)
                        <option value="{{ $t->id }}" @selected($t->id === $tournoi?->id)>{{ $t->nom }}</option>
                    @endforeach
                </select>
            </label>
        @endif
    </div>

    @if (! $tournoi || $tournoi->poules->isEmpty())
        <div class="ms-carte mt-6 px-6 py-12 text-center text-ms-gris">Les poules seront affichées après le tirage au sort.</div>
    @else
        @php $q = max(1, (int) ($tournoi->nbr_equipe_qualifie_poule ?: 2)); @endphp
        <p class="mt-2 flex items-center gap-2 text-sm text-ms-gris">
            <span class="inline-block h-3.5 w-1 rounded bg-ms-jaune ring-1 ring-ms-navy/10" aria-hidden="true"></span>
            {{ $q > 1 ? "Les $q premiers de chaque poule sont qualifiés." : 'Le premier de chaque poule est qualifié.' }}
        </p>
        <div class="mt-6 grid gap-5 lg:grid-cols-2">
            @foreach ($tournoi->poules as $poule)
                <x-ms.classement :poule="$poule" :lignes="$poule->classements" :qualifies="$q" wire:key="poule-{{ $poule->id }}" />
            @endforeach
        </div>
    @endif
</div>
