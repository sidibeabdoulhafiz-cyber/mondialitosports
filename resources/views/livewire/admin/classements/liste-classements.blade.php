<div class="p-4 md:p-6 space-y-6">

    {{-- HEADER --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <flux:heading size="xl" class="font-bold">Classements</flux:heading>
            <flux:text class="text-zinc-500 dark:text-zinc-400">
                Classements par poule
            </flux:text>
        </div>

        <div class="w-full md:w-64">
            <flux:select wire:model.live="tournoi_id" label="Tournoi">
                <option value="">-- Choisir --</option>
                @foreach ($tournois as $tournoi)
                    <option value="{{ $tournoi->id }}">{{ $tournoi->nom }}</option>
                @endforeach
            </flux:select>
        </div>
    </div>
    <div wire:poll.5s>
        {{-- POULES --}}
        @if ($tournoi_id)
            <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
                @forelse($poules as $poule)
                    <div class="rounded-2xl overflow-hidden shadow border border-zinc-200 dark:border-zinc-700"
                        wire:key="poule-{{ $poule->id }}">

                        {{-- HEADER POULE --}}
                        <div class="flex items-center justify-between px-5 py-4" style="background-color: #000A67;">
                            <div>
                                <h2 class="font-black text-white text-lg">{{ $poule->nom }}</h2>
                                <p class="text-xs" style="color: #FEF503;">
                                    {{ $poule->classements->count() }} équipes
                                </p>
                            </div>
                            <div class="w-10 h-10 rounded-xl flex items-center justify-center font-black text-sm"
                                style="background-color: #FEF503; color: #000A67;">
                                {{ strtoupper(substr($poule->nom, -1)) }}
                            </div>
                        </div>

                        {{-- TABLEAU --}}
                        <div class="overflow-x-auto bg-white dark:bg-zinc-900">
                            <table class="min-w-full text-sm">

                                <thead>
                                    <tr
                                        class="text-xs text-zinc-500 uppercase tracking-wider border-b border-zinc-200 dark:border-zinc-700">
                                        <th class="px-3 py-3 text-left">#</th>
                                        <th class="px-3 py-3 text-left">Équipe</th>
                                        <th class="px-3 py-3 text-center" title="Matchs joués">MJ</th>
                                        <th class="px-3 py-3 text-center" title="Victoires">V</th>
                                        <th class="px-3 py-3 text-center" title="Nuls">N</th>
                                        <th class="px-3 py-3 text-center" title="Défaites">D</th>
                                        <th class="px-3 py-3 text-center" title="Buts pour">BP</th>
                                        <th class="px-3 py-3 text-center" title="Buts contre">BC</th>
                                        <th class="px-3 py-3 text-center" title="Différence de buts">DB</th>
                                        <th class="px-3 py-3 text-center" title="Points">Pts</th>
                                    </tr>
                                </thead>

                                <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                                    @forelse($poule->classements
                                            ->sortBy('rang')
                                            ->values()
                                    as $index => $classement)
                                        <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800 transition-colors"
                                            wire:key="classement-{{ $classement->id }}">

                                            {{-- POSITION --}}
                                            <td class="px-3 py-3">
                                                <div class="w-7 h-7 rounded-full flex items-center justify-center text-white text-xs font-black"
                                                    style="{{ $index === 0 ? 'background-color: #FEF503; color: #000A67;' : ($index < 3 ? 'background-color: #000A67;' : 'background-color: #d1d5db;') }}">
                                                    {{ $index + 1 }}
                                                </div>
                                            </td>

                                            {{-- ÉQUIPE --}}
                                            <td class="px-3 py-3">
                                                <div class="flex items-center gap-2">
                                                    @if ($classement->equipe?->logo)
                                                        <img src="{{ asset('storage/' . $classement->equipe->logo) }}"
                                                            class="w-8 h-8 rounded-lg object-cover flex-shrink-0">
                                                    @else
                                                        <div class="w-8 h-8 rounded-lg flex items-center justify-center flex-shrink-0 text-xs font-black"
                                                            style="background-color: #FEF503; color: #000A67;">
                                                            {{ strtoupper(substr($classement->equipe?->nom ?? '?', 0, 2)) }}
                                                        </div>
                                                    @endif
                                                    <div>
                                                        <p class="font-semibold text-zinc-800 dark:text-white text-sm">
                                                            {{ $classement->equipe?->nom ?? '—' }}
                                                        </p>
                                                        <p class="text-xs text-zinc-400">
                                                            {{ $classement->equipe?->ville?->nom ?? '—' }}
                                                        </p>
                                                    </div>
                                                </div>
                                            </td>

                                            {{-- MJ --}}
                                            <td class="px-3 py-3 text-center text-zinc-600 dark:text-zinc-300">
                                                {{ $classement->joue ?? 0 }}
                                            </td>

                                            {{-- V --}}
                                            <td class="px-3 py-3 text-center font-semibold text-green-600">
                                                {{ $classement->gagne ?? 0 }}
                                            </td>

                                            {{-- N --}}
                                            <td class="px-3 py-3 text-center text-zinc-500">
                                                {{ $classement->nul ?? 0 }}
                                            </td>

                                            {{-- D --}}
                                            <td class="px-3 py-3 text-center font-semibold text-red-500">
                                                {{ $classement->defaite ?? 0 }}
                                            </td>

                                            {{-- BP --}}
                                            <td class="px-3 py-3 text-center text-zinc-600 dark:text-zinc-300">
                                                {{ $classement->but_marque ?? 0 }}
                                            </td>

                                            {{-- BC --}}
                                            <td class="px-3 py-3 text-center text-zinc-600 dark:text-zinc-300">
                                                {{ $classement->but_encaisse ?? 0 }}
                                            </td>

                                            {{-- DB --}}
                                            <td
                                                class="px-3 py-3 text-center font-semibold
                                            {{ ($classement->difference_but ?? 0) > 0 ? 'text-green-600' : (($classement->difference_but ?? 0) < 0 ? 'text-red-500' : 'text-zinc-400') }}">
                                                {{ ($classement->difference_but ?? 0) > 0 ? '+' : '' }}{{ $classement->difference_but ?? 0 }}
                                            </td>

                                            {{-- POINTS --}}
                                            <td class="px-3 py-3 text-center">
                                                <span
                                                    class="inline-flex items-center justify-center w-8 h-8 rounded-full font-black text-sm"
                                                    style="background-color: #000A67; color: #FEF503;">
                                                    {{ $classement->points ?? 0 }}
                                                </span>
                                            </td>

                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="10" class="py-10 text-center">
                                                <flux:icon name="chart-bar"
                                                    class="w-10 h-10 text-zinc-300 mx-auto mb-2" />
                                                <p class="text-zinc-400 text-sm">Aucun classement disponible</p>
                                                <p class="text-zinc-400 text-xs mt-1">Les classements apparaîtront après
                                                    les
                                                    premiers matchs</p>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>

                            </table>
                        </div>

                        {{-- LÉGENDE --}}
                        <div
                            class="px-5 py-3 bg-zinc-50 dark:bg-zinc-800 flex flex-wrap gap-4 text-xs text-zinc-500 border-t border-zinc-200 dark:border-zinc-700">
                            <span class="flex items-center gap-1">
                                <span class="w-3 h-3 rounded-full inline-block"
                                    style="background-color: #FEF503;"></span>
                                1er — Qualifié direct
                            </span>
                            <span class="flex items-center gap-1">
                                <span class="w-3 h-3 rounded-full inline-block"
                                    style="background-color: #000A67;"></span>
                                2e/3e — Qualifiés
                            </span>
                            <span class="flex items-center gap-1">
                                <span class="w-3 h-3 rounded-full inline-block bg-zinc-300"></span>
                                Éliminé
                            </span>
                        </div>

                    </div>
                @empty
                    <div class="xl:col-span-2">
                        <flux:card class="p-12 text-center">
                            <flux:icon name="chart-bar" class="w-12 h-12 text-zinc-300 mx-auto mb-3" />
                            <flux:heading size="sm" class="text-zinc-400">Aucune poule disponible</flux:heading>
                            <flux:text class="text-zinc-400 text-sm mt-1">
                                Sélectionnez un tournoi avec des poules configurées
                            </flux:text>
                        </flux:card>
                    </div>
                @endforelse
            </div>
        @else
            <flux:card class="p-12 text-center">
                <flux:icon name="trophy" class="w-12 h-12 text-zinc-300 mx-auto mb-3" />
                <flux:heading size="sm" class="text-zinc-400">Choisissez un tournoi</flux:heading>
                <flux:text class="text-zinc-400 text-sm mt-1">
                    Sélectionnez un tournoi pour voir les classements
                </flux:text>
            </flux:card>
        @endif
    </div>
</div>
