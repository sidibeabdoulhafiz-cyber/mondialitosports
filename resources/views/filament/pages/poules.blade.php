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
            <div class="grid gap-4 sm:grid-cols-2 2xl:grid-cols-4">
                @foreach ($poules as $p)
                    <section class="overflow-hidden rounded-xl bg-white ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" wire:key="p-{{ $p->id }}">
                        <header class="flex items-center justify-between gap-2 bg-[#000A67] px-4 py-2.5 text-white">
                            <h2 class="ms-titre text-xl">{{ $p->nom }}</h2>
                            <span class="flex items-center gap-2 text-xs text-white/75">{{ $p->equipes->count() }} équipe(s) {{ ($this->supprimerPouleAction)(['poule' => $p->id]) }}</span>
                        </header>
                        @php $joue = $p->equipes->isNotEmpty(); @endphp
                        @if ($joue)
                            <div class="flex items-center gap-2 bg-gray-50 px-4 py-1 text-[10px] font-semibold uppercase tracking-wide text-gray-500 dark:bg-white/5">
                                <span class="w-5">#</span><span class="flex-1">Équipe</span><span class="w-6 text-center">J</span><span class="w-8 text-center">Diff</span><span class="w-7 text-center">Pts</span><span class="w-7"></span>
                            </div>
                        @endif
                        <ul class="divide-y divide-gray-100 dark:divide-white/5">
                            @forelse ($p->equipes as $e)
                                @php $q = in_array($e->id, $qualifiees, true); $l = $e->ligne; @endphp
                                <li @class(['flex min-h-11 items-center gap-2 px-4 py-1.5 text-sm', 'bg-success-50 dark:bg-success-500/10' => $q]) wire:key="e-{{ $e->id }}">
                                    @if ($joue)
                                        <span @class(['grid size-5 shrink-0 place-items-center rounded-full text-[11px] font-bold', 'bg-success-600 text-white' => $q, 'bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-300' => ! $q])>{{ $l?->rang ?? '–' }}</span>
                                    @endif
                                    <span class="min-w-0 flex-1"><span class="block truncate font-medium text-gray-950 dark:text-white" title="{{ $e->nom }}">{{ $e->nom }}</span>@if ($q)<span class="block text-[10px] font-semibold leading-tight text-success-700 dark:text-success-400">qualifiée</span>@endif</span>
                                    @if ($joue)
                                        <span class="w-6 text-center tabular-nums text-gray-500">{{ $l?->joue ?? 0 }}</span>
                                        <span class="w-8 text-center tabular-nums text-gray-500">{{ ($l?->difference_but ?? 0) > 0 ? '+' : '' }}{{ $l?->difference_but ?? 0 }}</span>
                                        <span class="w-7 text-center font-bold tabular-nums text-gray-950 dark:text-white">{{ $l?->points ?? 0 }}</span>
                                    @endif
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
