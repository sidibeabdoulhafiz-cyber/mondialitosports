<x-filament-panels::page>
    @include('filament.pages.partials.choix-tournoi')

    <div class="grid gap-4 xl:grid-cols-2">
        @forelse ($classements as $poule => $lignes)
            <section class="overflow-hidden rounded-xl bg-white ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                <h2 class="bg-[#000A67] px-4 py-2.5 text-sm font-semibold text-white">{{ $poule }}</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="text-xs text-gray-500">
                            <tr class="border-b border-gray-100 dark:border-white/5">
                                <th class="px-3 py-2 text-left">#</th><th class="px-3 py-2 text-left">Équipe</th>
                                <th class="px-2 py-2 text-center" title="Joués">J</th><th class="px-2 py-2 text-center" title="Gagnés">G</th>
                                <th class="px-2 py-2 text-center" title="Nuls">N</th><th class="px-2 py-2 text-center" title="Perdus">P</th>
                                <th class="px-2 py-2 text-center" title="Buts pour">BP</th><th class="px-2 py-2 text-center" title="Buts contre">BC</th>
                                <th class="px-2 py-2 text-center">Diff.</th><th class="px-3 py-2 text-center">Pts</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                            @foreach ($lignes as $l)
                                <tr @class(['bg-success-50/60 dark:bg-success-500/5' => $l->rang <= $qualifies])>
                                    <td class="px-3 py-2 tabular-nums text-gray-500">{{ $l->rang }}</td>
                                    <td class="px-3 py-2 font-medium text-gray-950 dark:text-white">{{ $l->equipe?->nom ?? '—' }}</td>
                                    <td class="px-2 py-2 text-center tabular-nums">{{ $l->joue }}</td>
                                    <td class="px-2 py-2 text-center tabular-nums">{{ $l->gagne }}</td>
                                    <td class="px-2 py-2 text-center tabular-nums">{{ $l->nul }}</td>
                                    <td class="px-2 py-2 text-center tabular-nums">{{ $l->defaite }}</td>
                                    <td class="px-2 py-2 text-center tabular-nums">{{ $l->but_marque }}</td>
                                    <td class="px-2 py-2 text-center tabular-nums">{{ $l->but_encaisse }}</td>
                                    <td class="px-2 py-2 text-center tabular-nums">{{ $l->difference_but > 0 ? '+' : '' }}{{ $l->difference_but }}</td>
                                    <td class="px-3 py-2 text-center font-bold tabular-nums">{{ $l->points }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @empty
            <x-filament::section class="xl:col-span-2"><p class="text-sm text-gray-500">Le classement apparaît dès que les équipes sont placées dans les poules.</p></x-filament::section>
        @endforelse
    </div>
    <p class="text-xs text-gray-500">Lignes vertes : places qualificatives ({{ $qualifies }} par poule).</p>
</x-filament-panels::page>
