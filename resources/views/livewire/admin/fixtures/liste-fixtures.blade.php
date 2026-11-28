<div class="p-6 space-y-6">

    {{-- HEADER --}}
    <div>
        <flux:heading size="xl" class="font-bold">Gestion des matchs</flux:heading>
        <flux:text class="text-zinc-500 dark:text-zinc-400">
            Tous les matchs du tournoi
        </flux:text>
    </div>

    {{-- FILTRES --}}
    <flux:card class="p-4">
        <div class="flex flex-col md:flex-row md:items-end gap-3">

            <flux:button icon="plus" wire:click="ouvrirModal()" style="background-color: #FEF503;">
                Nouveau match
            </flux:button>

            <div class="w-full md:w-48">
                <flux:select wire:model.live="tournoi_id" label="Tournoi">
                    <option value="">-- Tous --</option>
                    @foreach ($tournois as $tournoi)
                        <option value="{{ $tournoi->id }}">{{ $tournoi->nom }}</option>
                    @endforeach
                </flux:select>
            </div>

            <div class="w-full md:w-48">
                <flux:select wire:model.live="phase_id" label="Phase">
                    <option value="">-- Toutes --</option>
                    @foreach ($phases as $phase)
                        <option value="{{ $phase->id }}">{{ $phase->nom }}</option>
                    @endforeach
                </flux:select>
            </div>

            @if ($phaseSelectionnee && $phaseSelectionnee->type->value === 'groupes')
                <div class="w-full md:w-48">
                    <flux:select wire:model.live="poule_id" label="Filtrer par poule">
                        <option value="">-- Toutes --</option>
                        @foreach ($phaseSelectionnee->poules as $poule)
                            <option value="{{ $poule->id }}">{{ $poule->nom }}</option>
                        @endforeach
                    </flux:select>
                </div>
            @endif

            <div class="w-full md:w-48">
                <flux:select wire:model.live="statut" label="Statut">
                    <option value="">-- Tous --</option>
                    <option value="planifie">Planifié</option>
                    <option value="encours">En cours</option>
                    <option value="termine">Terminé</option>
                    <option value="annule">Annulé</option>
                </flux:select>
            </div>
            <flux:button icon="check-circle" wire:click="ouvrirModal()" style="background-color: #000A67; color:white;">
                Terminé les matchs
            </flux:button>
        </div>
    </flux:card>

    {{-- TABLEAU --}}
    <flux:card>
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="border-b border-zinc-200 dark:border-zinc-700">
                    <tr class="text-sm text-zinc-500">
                        <th class="py-3 px-2">N° Match</th>
                        <th class="py-3 px-2">Date</th>
                        <th class="py-3 px-2 text-center">Rencontre</th>
                        <th class="py-3 px-2 text-center">Score</th>
                        <th class="py-3 px-2">Phase</th>
                        <th class="py-3 px-2">Terrain</th>
                        <th class="py-3 px-2">Statut</th>
                        <th class="py-3 px-2 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                    @forelse($fixtures as $fixture)
                        <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800 transition-colors">

                            {{-- N° MATCH --}}
                            <td class="py-3 px-2">
                                <span
                                    class="inline-flex items-center justify-center w-10 h-10 rounded-full font-black text-sm"
                                    style="background-color: #000A67; color: #FEF503;">
                                    {{ $fixture->num_match ?? '—' }}
                                </span>
                            </td>

                            {{-- DATE --}}
                            <td class="py-3 px-2">
                                <p class="text-sm font-medium text-zinc-800 dark:text-white">
                                    {{ $fixture->date_planifie?->format('d/m/Y') ?? '—' }}
                                </p>
                                <p class="text-xs text-zinc-400">
                                    {{ $fixture->date_planifie?->format('H:i') ?? '' }}
                                </p>
                            </td>

                            {{-- RENCONTRE --}}
                            <td class="py-3 px-2">
                                <div class="flex items-center justify-center gap-3">
                                    {{-- Domicile --}}
                                    <div class="text-right">
                                        <p class="text-sm font-semibold text-zinc-800 dark:text-white">
                                            {{ $fixture->equipeDomicile?->nom ?? '?' }}
                                        </p>
                                        <p class="text-xs text-zinc-400">Domicile</p>
                                    </div>

                                    <span class="text-xs font-black text-zinc-400">VS</span>

                                    {{-- Extérieur --}}
                                    <div class="text-left">
                                        <p class="text-sm font-semibold text-zinc-800 dark:text-white">
                                            {{ $fixture->equipeExterieur?->nom ?? '?' }}
                                        </p>
                                        <p class="text-xs text-zinc-400">Extérieur</p>
                                    </div>
                                </div>
                            </td>

                            {{-- SCORE --}}
                            <td class="py-3 px-2 text-center">
                                @if ($fixture->score_domicile !== null && $fixture->score_exterieur !== null)
                                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-lg"
                                        style="background-color: #000A67;">
                                        <span class="font-black text-white">{{ $fixture->score_domicile }}</span>
                                        <span class="text-zinc-400 text-xs">-</span>
                                        <span class="font-black text-white">{{ $fixture->score_exterieur }}</span>
                                    </div>
                                @else
                                    <span class="text-zinc-400 text-sm">—</span>
                                @endif
                            </td>

                            {{-- PHASE --}}
                            <td class="py-3 px-2 text-sm text-zinc-600 dark:text-zinc-300">
                                {{ $fixture->phase?->nom ?? '—' }}
                            </td>

                            {{-- TERRAIN --}}
                            <td class="py-3 px-2 text-sm text-zinc-600 dark:text-zinc-300">
                                {{ $fixture->terrain ?? '—' }}
                            </td>

                            {{-- STATUT --}}
                            <td class="py-3 px-2">
                                <flux:badge
                                    :color="match($fixture->statut->value ?? '') {
                                                                                                                                                                                                                                                            'planifie' => 'zinc',
                                                                                                                                                                                                                                                            'encours'  => 'green',
                                                                                                                                                                                                                                                            'termine'  => 'blue',
                                                                                                                                                                                                                                                            'annule'   => 'red',
                                                                                                                                                                                                                                                            default    => 'zinc'
                                                                                                                                                                                                                                                        }">
                                    {{ match ($fixture->statut->value ?? '') {
                                        'planifie' => 'Planifié',
                                        'encours' => 'En cours',
                                        'termine' => 'Terminé',
                                        'annule' => 'Annulé',
                                        default => '—',
                                    } }}
                                </flux:badge>
                            </td>

                            {{-- ACTIONS --}}
                            <td class="py-3 px-2 text-right">
                                <div class="flex items-center justify-end gap-1">
                                    <flux:button size="sm" variant="ghost" icon="numbered-list"
                                        wire:click="saisirScore({{ $fixture->id }})">
                                        Saisir score
                                    </flux:button>
                                    <flux:button size="sm" variant="ghost" icon="eye"
                                        wire:click="voir({{ $fixture->id }})">
                                        Voir
                                    </flux:button>
                                    <flux:button size="sm" variant="ghost" icon="pencil"
                                        wire:click="ouvrirModalEdit({{ $fixture->id }})">
                                        Modifier
                                    </flux:button>
                                    <flux:dropdown>
                                        <flux:button size="sm" variant="ghost" icon="ellipsis-horizontal" />
                                        <flux:menu>
                                            <flux:menu.item icon="play"
                                                wire:click="changerStatut({{ $fixture->id }}, 'encours')">
                                                Démarrer le match
                                            </flux:menu.item>
                                            <flux:menu.item icon="flag"
                                                wire:click="changerStatut({{ $fixture->id }}, 'termine')">
                                                Terminer le match
                                            </flux:menu.item>
                                            <flux:menu.item icon="x-mark"
                                                wire:click="changerStatut({{ $fixture->id }}, 'annule')">
                                                Annuler le match
                                            </flux:menu.item>
                                            <flux:menu.separator />
                                            <flux:menu.item icon="trash" variant="danger"
                                                wire:click="supprimer({{ $fixture->id }})"
                                                wire:confirm="Supprimer ce match ? Action irréversible.">
                                                Supprimer
                                            </flux:menu.item>
                                        </flux:menu>
                                    </flux:dropdown>
                                </div>
                            </td>

                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-12 text-center">
                                <flux:icon name="calendar" class="w-12 h-12 text-zinc-300 mx-auto mb-3" />
                                <flux:text class="text-zinc-400">Aucun match trouvé</flux:text>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- PAGINATION --}}

        <div class="mt-4 px-2">
            {{ $fixtures->links() }}
        </div>


    </flux:card>

    {{-- MODAL --}}
    <livewire:admin.fixtures.create-fixture />

</div>
