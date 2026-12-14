<div class="ms-page">
    <header class="bg-ms-navy text-white">
        <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 sm:py-14">
            <h1 class="ms-titre text-4xl uppercase sm:text-6xl">Palmarès</h1>
            <p class="mt-3 max-w-xl text-white/80 sm:text-lg">Titres et distinctions de chaque édition, validés par l’organisation.</p>
            <label class="mt-5 block max-w-md">
                <span class="sr-only">Chercher une équipe, un joueur ou un tournoi</span>
                <input type="search" wire:model.live.debounce.400ms="recherche" placeholder="Chercher une équipe, un joueur, un tournoi" class="ms-focus min-h-12 w-full rounded-full border-0 bg-white px-5 text-ms-navy">
            </label>
        </div>
    </header>
    <div class="mx-auto grid max-w-6xl gap-6 px-4 py-8 sm:px-6 lg:grid-cols-[1fr_320px]">
        <div class="min-w-0 space-y-5">
            @forelse ($editions as $e)
                <section class="ms-carte p-5" wire:key="e-{{ $e['tournoi']->id }}" aria-labelledby="ed-{{ $e['tournoi']->id }}">
                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                        <h2 id="ed-{{ $e['tournoi']->id }}" class="ms-titre text-2xl">{{ $e['tournoi']->nom }}</h2>
                        <a href="{{ route('tournois.show', $e['tournoi']) }}" wire:navigate class="ms-lien text-sm">Voir l’édition</a>
                    </div>
                    <ul class="mt-3 divide-y divide-ms-ligne">
                        @foreach ($e['distinctions'] as $d)
                            <li class="flex flex-wrap items-baseline gap-x-3 gap-y-0.5 py-2.5">
                                <span class="w-40 shrink-0 text-sm font-semibold text-ms-gris">{{ $d->intitule() }}</span>
                                <span class="min-w-0 flex-1 font-bold">
                                    @if ($d->joueur){{ trim($d->joueur->prenom.' '.$d->joueur->nom) }}<span class="font-normal text-ms-gris">@if ($d->equipe) · {{ $d->equipe->nom }}@endif</span>
                                    @else{{ $d->equipe?->nom }}@endif
                                </span>
                                @if ($d->valeur)<span class="text-sm text-ms-gris">{{ $d->valeur }}</span>@endif
                            </li>
                        @endforeach
                    </ul>
                </section>
            @empty
                <p class="ms-carte p-8 text-center text-ms-gris">{{ $aucunHistorique ? 'Le palmarès sera publié à la fin de la première édition.' : 'Aucun résultat pour cette recherche.' }}</p>
            @endforelse
        </div>
        @if ($titrees->isNotEmpty())
            <aside class="ms-carte h-fit p-5" aria-labelledby="titre-titrees">
                <h2 id="titre-titrees" class="ms-titre text-xl">Équipes les plus titrées</h2>
                <ol class="mt-3 space-y-2">
                    @foreach ($titrees as $i => $eq)
                        <li class="flex items-baseline gap-3">
                            <span class="w-5 text-sm tabular-nums text-ms-gris">{{ $i + 1 }}.</span>
                            <span class="min-w-0 flex-1 font-semibold">{{ $eq['nom'] }}</span>
                            <span class="text-sm font-bold text-ms-bleu">{{ $eq['titres'] }} titre{{ $eq['titres'] > 1 ? 's' : '' }}</span>
                        </li>
                    @endforeach
                </ol>
            </aside>
        @endif
    </div>
</div>
