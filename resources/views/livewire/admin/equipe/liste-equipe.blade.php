<div class="p-6 space-y-6">

    {{-- HEADER --}}
    <div>
        <flux:heading size="xl" class="font-bold">Gestion des equipes</flux:heading>
        <flux:text class="text-zinc-500 dark:text-zinc-400">
            Gérez tous vos equipe depuis cet espace
        </flux:text>
    </div>

    {{-- FILTRE + BOUTON --}}
    <flux:card class="p-4">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">

            <flux:button icon="plus" wire:click="ouvreModalCreation">
                Inscrire une equipe
            </flux:button>

            <div class="w-full md:w-1/3">
                <flux:select wire:model.live="statut" label="Filtrer par statut">
                    <option value="">Tout</option>
                    <option value="en_attente">En attente</option>
                    <option value="approuve">Approuver</option>
                    <option value="rejete">Rejeter</option>
                </flux:select>
            </div>

        </div>
    </flux:card>

    {{-- TABLE --}}
    <flux:card>
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="border-b border-zinc-200 dark:border-zinc-700">
                    <tr class="text-sm text-zinc-500">
                        <th class="py-3 px-2">Nom</th>
                        <th class="py-3 px-2">President</th>
                        <th class="py-3 px-2">Inscription</th>
                        <th class="py-3 px-2">Ville</th>
                        <th class="py-3 px-2">Tournoi</th>
                        <th class="py-3 px-2">Statut</th>
                        <th class="py-3 px-2 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">

                    @forelse($equipes as $equipe)
                        <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800 transition-colors">

                            {{-- NOM --}}
                            <td class="py-3 px-2">
                                <div class="flex items-center gap-3">
                                    @if ($equipe->logo)
                                        <img src="{{ asset('storage/' . $equipe->logo) }}"
                                            class="w-8 h-8 rounded-lg object-cover">
                                    @else
                                        <div
                                            class="w-8 h-8 bg-orange-100 dark:bg-orange-500/20
                                                rounded-lg flex items-center justify-center">
                                            <flux:icon name="user-group" class="w-4 h-4 text-orange-500" />
                                        </div>
                                    @endif
                                    <div>
                                        <p class="font-semibold text-sm text-zinc-800 dark:text-white">
                                            {{ $equipe->nom }}
                                        </p>
                                        <p class="text-xs text-zinc-400">
                                            Inscrite le {{ $equipe->created_at?->format('d/m/Y') }}
                                        </p>
                                    
                                    </div>
                                </div>
                            </td>

                            {{-- President --}}
                            <td class="py-3 px-2 text-sm text-zinc-600 dark:text-zinc-300">
                                {{ $equipe->userPresident->name ?? '—' }}
                            </td>
                            {{-- frais --}}
                            <td class="py-3 px-2 text-sm text-zinc-600 dark:text-zinc-300">
                                {{ $equipe->tournoi->frais_inscription . ' FCFA' ?? '—' }}
                            </td>

                            {{-- VILLE --}}
                            <td class="py-3 px-2 text-sm text-zinc-600 dark:text-zinc-300">
                                {{ $equipe->ville?->nom ?? '—' }}
                            </td>

                            {{-- TOURNOI --}}
                            <td class="py-3 px-2 text-sm text-zinc-600 dark:text-zinc-300">
                                {{ $equipe->tournoi?->nom ?? '—' }}
                            </td>


                            {{-- STATUT --}}
                            <td class="py-3 px-2">
                                <flux:badge
                                    :color="match($equipe->statut->value ?? '') {
                                    'approuve'  => 'green',
                                    'en_attente' => 'blue',
                                    'rejete'=> 'red',
                                    default => 'zinc'
                                    }">
                                    {{ $equipe->statut_label }}
                                </flux:badge>
                            </td>

                            {{-- ACTIONS --}}
                            <td class="py-3 px-2 text-right">
                                <div class="flex items-center justify-end gap-1">

                                    <flux:button size="sm" variant="ghost" icon="eye"
                                        wire:click="voir({{ $equipe->id }})">
                                        Voir
                                    </flux:button>

                                    <flux:button size="sm" variant="ghost" icon="pencil"
                                        wire:click="edit({{ $equipe->id }})">
                                        Modifier
                                    </flux:button>

                                    <flux:dropdown>
                                        <flux:button size="sm" variant="ghost" icon="ellipsis-horizontal" />
                                        <flux:menu>

                                            <flux:menu.item icon="check-badge"
                                                wire:click="changerStatut({{ $equipe->id }}, 'approuve')">
                                                Approuve l'equipe
                                            </flux:menu.item>

                                            <flux:menu.item icon="stop"
                                                wire:click="changerStatut({{ $equipe->id }}, 'en_attente')">
                                                Mettre l'equipe en attente
                                            </flux:menu.item>

                                            <flux:menu.item icon="x-circle"
                                                wire:click="changerStatut({{ $equipe->id }}, 'rejete')">
                                                Rejeter l'equipe
                                            </flux:menu.item>

                                            <flux:menu.separator />
                                            <flux:menu.item icon="trash" variant="danger"
                                                wire:click="supprimer({{ $equipe->id }})"
                                                wire:confirm="Supprimer ce equipe ? Action irréversible.">
                                                Supprimer
                                            </flux:menu.item>
                                        </flux:menu>
                                    </flux:dropdown>

                                </div>
                            </td>

                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center">
                                <flux:icon name="user-group" class="w-12 h-12 text-zinc-300 mx-auto mb-3" />
                                <flux:text class="text-zinc-400">
                                    Aucune equipe trouvée
                                </flux:text>
                            </td>
                        </tr>
                    @endforelse

                </tbody>
            </table>
        </div>

        {{-- PAGINATION --}}
        @if ($equipes->hasPages())
            <div class="mt-4 px-2">
                {{ $equipes->links() }}
            </div>
        @endif

    </flux:card>

    {{-- MODAL CRÉATION --}}
    <livewire:admin.equipes.create-equipe />
</div>
