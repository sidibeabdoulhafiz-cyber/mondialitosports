<div class="p-6 space-y-6">

    {{-- HEADER --}}
    <div>
        <flux:heading size="xl" class="font-bold">Joueurs</flux:heading>
        <flux:text class="text-zinc-500 dark:text-zinc-400">
            Les joueurs des équipes du tournoi. Leurs licences se créent dans « Licences ».
        </flux:text>
    </div>

    {{-- FILTRES --}}
    <flux:card class="p-4">
        <div class="flex flex-col md:flex-row md:items-end gap-3">

            {{-- Bouton --}}
            <flux:button icon="plus" wire:click="ouvrirModal()">
                Nouveau joueur
            </flux:button>

            {{-- Recherche --}}
            <div class="flex-1">
                <flux:input wire:model.live.debounce.300ms="recherche" icon="magnifying-glass"
                    placeholder="Rechercher par nom, prénom, numéro..." clearable />
            </div>

            {{-- Select Tournoi --}}
            <div class="w-full md:w-48">
                <flux:select wire:model.live="tournoi_id" label="Tournoi">
                    <option value="">-- Tous --</option>
                    @foreach ($tournois as $tournoi)
                        <option value="{{ $tournoi->id }}">{{ $tournoi->nom }}</option>
                    @endforeach
                </flux:select>
            </div>

            {{-- Select Équipe --}}
            <div class="w-full md:w-48">
                <flux:select wire:model.live="equipe_id" label="Équipe" :disabled="empty($equipes)">
                    <option value="">-- Toutes --</option>
                    @foreach ($equipes as $equipe)
                        <option value="{{ $equipe->id }}">{{ $equipe->nom }}</option>
                    @endforeach
                </flux:select>
            </div>

        </div>
    </flux:card>

    {{-- TABLEAU --}}
    <flux:card>
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="border-b border-zinc-200 dark:border-zinc-700">
                    <tr class="text-sm text-zinc-500">
                        <th class="py-3 px-2">Joueur</th>
                        <th class="py-3 px-2">Équipe</th>
                        <th class="py-3 px-2">Poste</th>
                        <th class="py-3 px-2 text-center">N° Maillot</th>
                        <th class="py-3 px-2 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                    @forelse($joueurs as $joueur)
                        <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800 transition-colors">

                            {{-- JOUEUR --}}
                            <td class="py-3 px-2">
                                <div class="flex items-center gap-3">
                                    @if ($joueur->photo)
                                        <img src="{{ asset('storage/' . $joueur->photo) }}"
                                            class="w-9 h-9 rounded-full object-cover ring-2 ring-orange-200">
                                    @else
                                        <div
                                            class="w-9 h-9 bg-orange-100 dark:bg-orange-500/20 rounded-full flex items-center justify-center ring-2 ring-orange-200">
                                            <span class="text-xs font-bold text-orange-500">
                                                {{ strtoupper(substr($joueur->prenom, 0, 1)) }}{{ strtoupper(substr($joueur->nom, 0, 1)) }}
                                            </span>
                                        </div>
                                    @endif
                                    <div>
                                        <p class="font-semibold text-sm text-zinc-800 dark:text-white">
                                            {{ $joueur->prenom }} {{ $joueur->nom }}
                                        </p>
                                        <p class="text-xs text-zinc-400">
                                            Inscrit le {{ $joueur->created_at?->format('d/m/Y') }}
                                        </p>
                                    </div>
                                </div>
                            </td>

                            {{-- ÉQUIPE --}}
                            <td class="py-3 px-2 text-sm text-zinc-600 dark:text-zinc-300">
                                {{ $joueur->equipe?->nom ?? '—' }}
                            </td>

                            {{-- POSTE --}}
                            <td class="py-3 px-2">
                                @if ($joueur->poste)
                                    <flux:badge color="blue" size="sm">
                                        {{ $joueur->poste->nom }}
                                    </flux:badge>
                                @else
                                    <span class="text-zinc-400">—</span>
                                @endif
                            </td>

                            {{-- N° MAILLOT --}}
                            <td class="py-3 px-2 text-center">
                                <span
                                    class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-zinc-100 dark:bg-zinc-700 text-sm font-bold text-zinc-700 dark:text-zinc-200">
                                    {{ $joueur->dorsard ?? '?' }}
                                </span>
                            </td>

                            {{-- ACTIONS --}}
                            <td class="py-3 px-2 text-right">
                                <div class="flex items-center justify-end gap-1">
                                    <flux:button size="sm" variant="ghost" icon="eye"
                                        wire:click="voir({{ $joueur->id }})">
                                        Voir
                                    </flux:button>
                                    <flux:button size="sm" variant="ghost" icon="pencil"
                                        wire:click="ouvrirModalEdit({{ $joueur->id }})">
                                        Modifier
                                    </flux:button>
                                    <flux:dropdown>
                                        <flux:button size="sm" variant="ghost" icon="ellipsis-horizontal" />
                                        <flux:menu>
                                            <flux:menu.separator />
                                            <flux:menu.item icon="trash" variant="danger"
                                                wire:click="supprimer({{ $joueur->id }})"
                                                wire:confirm="Supprimer ce joueur ? Action irréversible.">
                                                Supprimer
                                            </flux:menu.item>
                                        </flux:menu>
                                    </flux:dropdown>
                                </div>
                            </td>

                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-12 text-center">
                                <flux:icon name="user" class="w-12 h-12 text-zinc-300 mx-auto mb-3" />
                                <flux:text class="text-zinc-400">Aucun joueur trouvé</flux:text>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- PAGINATION --}}
        @if ($joueurs->hasPages())
            <div class="mt-4 px-2">
                {{ $joueurs->links() }}
            </div>
        @endif

    </flux:card>
    {{-- include pour modal de modif et creation --}}
    <livewire:admin.joueurs.create-joueur />

</div>
