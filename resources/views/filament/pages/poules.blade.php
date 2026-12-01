<x-filament-panels::page>
    @include('filament.pages.partials.choix-tournoi')

    @if (! $tournoiId)
        <x-filament::section><p class="text-sm text-gray-500">Choisissez un tournoi pour gérer ses poules.</p></x-filament::section>
    @elseif ($this->tournoi()?->estElimination())
        <x-filament::section><p class="text-sm text-gray-600 dark:text-gray-300">Ce tournoi se joue en élimination directe, sans poules. Le tableau se tire dans « Phases finales ».</p></x-filament::section>
    @else
        <div class="flex flex-wrap gap-2 text-sm">
            <x-filament::badge color="gray">{{ $stats['inscrites'] }} équipe(s) inscrite(s)</x-filament::badge>
            <x-filament::badge :color="$sansPoule->isEmpty() ? 'success' : 'warning'">{{ $sansPoule->count() }} sans poule</x-filament::badge>
            <x-filament::badge :color="$stats['matchs'] ? 'info' : 'gray'">{{ $stats['matchs'] }} match(s) de poule</x-filament::badge>
        </div>

        @if ($poules->isEmpty())
            <x-filament::section>
                <x-slot name="heading">Aucune poule</x-slot>
                <p class="text-sm text-gray-500">Commencez par « Créer les poules » : le nombre proposé découle du format du tournoi.</p>
            </x-filament::section>
        @else
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($poules as $p)
                    <section class="overflow-hidden rounded-xl bg-white ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" wire:key="p-{{ $p->id }}">
                        <header class="flex items-center justify-between gap-2 bg-[#000A67] px-4 py-2.5 text-white">
                            <h2 class="ms-titre text-xl">{{ $p->nom }}</h2>
                            <span class="flex items-center gap-2 text-xs text-white/75">{{ $p->equipes->count() }} équipe(s) {{ ($this->supprimerPouleAction)(['poule' => $p->id]) }}</span>
                        </header>
                        <ul class="divide-y divide-gray-100 dark:divide-white/5">
                            @forelse ($p->equipes as $e)
                                <li class="flex min-h-11 items-center gap-2 px-4 py-1.5 text-sm" wire:key="e-{{ $e->id }}">
                                    <span class="min-w-0 flex-1 truncate font-medium text-gray-950 dark:text-white">{{ $e->nom }}</span>
                                    {{ ($this->retirerAction)(['equipe' => $e->id]) }}
                                </li>
                            @empty
                                <li class="px-4 py-3 text-sm text-gray-500">Vide</li>
                            @endforelse
                        </ul>
                        @if ($sansPoule->isNotEmpty())
                            <div class="border-t border-gray-100 px-4 py-2 dark:border-white/5">{{ ($this->placerAction)(['poule' => $p->id]) }}</div>
                        @endif
                    </section>
                @endforeach
            </div>
        @endif

        @if ($sansPoule->isNotEmpty())
            <x-filament::section :heading="'Équipes sans poule ('.$sansPoule->count().')'" description="Placez-les avec « Ajouter une équipe » sous une poule, ou lancez le tirage au sort.">
                <div class="flex flex-wrap gap-2">
                    @foreach ($sansPoule as $e)
                        <x-filament::badge color="warning">{{ $e->nom }}</x-filament::badge>
                    @endforeach
                </div>
            </x-filament::section>
        @endif
    @endif
</x-filament-panels::page>
