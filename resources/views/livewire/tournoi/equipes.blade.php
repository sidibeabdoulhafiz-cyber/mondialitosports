<div class="mx-auto max-w-6xl px-4 py-6 sm:px-6 sm:py-10">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <h1 class="ms-titre text-3xl sm:text-4xl">Équipes</h1>
        <label class="relative w-full sm:w-72">
            <span class="sr-only">Rechercher une équipe</span>
            <svg class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-ms-gris" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            <input type="search" wire:model.live.debounce.300ms="recherche" placeholder="Rechercher une équipe"
                class="ms-focus w-full rounded-full border border-ms-ligne bg-white py-2.5 pl-10 pr-4 text-sm placeholder:text-ms-gris">
        </label>
    </div>

    @if ($equipes->isEmpty())
        <div class="ms-carte mt-6 px-6 py-12 text-center text-ms-gris">
            {{ $recherche ? 'Aucune équipe ne correspond à « '.$recherche.' ».' : 'La liste des équipes sera publiée après validation des inscriptions.' }}
        </div>
    @else
        <p class="mt-2 text-sm text-ms-gris">{{ $equipes->count() }} équipe{{ $equipes->count() > 1 ? 's' : '' }} engagée{{ $equipes->count() > 1 ? 's' : '' }}</p>
        <div class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($equipes as $e)
                <details class="ms-carte group" wire:key="e-{{ $e->id }}">
                    <summary class="ms-focus flex cursor-pointer list-none items-center gap-3 rounded-[14px] p-4 [&::-webkit-details-marker]:hidden">
                        <x-ms.equipe-logo :equipe="$e" taille="lg" />
                        <span class="min-w-0 flex-1">
                            <span class="block truncate font-semibold">{{ $e->nom }}</span>
                            <span class="block text-sm text-ms-gris">{{ $e->poule?->nom ?? 'Poule à venir' }} · {{ $e->joueurs->count() }} joueurs</span>
                        </span>
                        <svg class="size-5 shrink-0 text-ms-gris transition-transform group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </summary>
                    <ul class="border-t border-ms-ligne/70 px-4 py-2 text-sm">
                        @forelse ($e->joueurs as $j)
                            <li class="flex items-center gap-3 py-1.5">
                                <span class="ms-score w-7 text-center text-lg text-ms-gris">{{ $j->dorsard ?? '–' }}</span>
                                @if ($j->sportif)
                                    <a href="{{ route('carrieres.joueur', $j->sportif) }}" wire:navigate class="ms-lien flex-1 truncate" title="Carrière de {{ $j->prenom }} {{ $j->nom }}">{{ $j->prenom }} {{ $j->nom }}</a>
                                @else
                                    <span class="flex-1 truncate">{{ $j->prenom }} {{ $j->nom }}</span>
                                @endif
                                @if ($j->poste)<span class="text-xs text-ms-gris">{{ $j->poste->nom }}</span>@endif
                            </li>
                        @empty
                            <li class="py-2 text-ms-gris">Effectif pas encore publié.</li>
                        @endforelse
                    </ul>
                    <div class="flex flex-wrap gap-x-4 gap-y-1 border-t border-ms-ligne/70 px-4 py-3 text-sm">
                        @if ($e->club)<a href="{{ route('carrieres.club', $e->club) }}" wire:navigate class="ms-lien font-semibold">Bilan de l’équipe, tous tournois</a>@endif
                        @if ($e->entraineur)<span class="text-ms-gris">Entraîneur : <a href="{{ route('carrieres.entraineur', $e->entraineur) }}" wire:navigate class="ms-lien">{{ $e->entraineur->nomComplet() }}</a></span>@endif
                    </div>
                </details>
            @endforeach
        </div>
    @endif
</div>
