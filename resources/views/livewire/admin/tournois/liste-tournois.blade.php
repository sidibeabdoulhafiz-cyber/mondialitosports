<div class="p-6 space-y-6">
    <div>
        <flux:heading size="xl" class="font-bold">Gestion des tournois</flux:heading>
        <flux:text class="text-zinc-500 dark:text-zinc-400">
            Gérez tous vos tournois depuis cet espace
        </flux:text>
    </div>
    <flux:card class="p-4">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">

            <flux:button icon="plus" wire:click="ouvrirModal()">
                Créer un tournoi
            </flux:button>

            <div class="w-full md:w-1/3">
                <flux:select wire:model.live="statut" label="Filtrer par statut">
                    <option value="">Tous</option>
                    <option value="brouillon">Brouillon</option>
                    <option value="ouvert">Ouvert</option>
                    <option value="en_cours">En cours</option>
                    <option value="termine">Terminé</option>
                </flux:select>
            </div>

        </div>
    </flux:card>

    <flux:card>
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="border-b border-zinc-200 dark:border-zinc-700">
                    <tr class="text-sm text-zinc-500">
                        <th class="py-3 px-2">Nom</th>
                        <th class="py-3 px-2">Frais</th>
                        <th class="py-3 px-2">Équipes</th>
                        <th class="py-3 px-2">Ville</th>
                        <th class="py-3 px-2">Statut</th>
                        <th class="py-3 px-2 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">

                    @forelse($tournois as $tournoi)
                        <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800 transition-colors">
                            {{-- NOM --}}
                            <td class="py-3 px-2">
                                <div class="flex items-center gap-3">
                                    @if ($tournoi->logo)
                                        <img src="{{ asset('storage/' . $tournoi->logo) }}"
                                            class="w-8 h-8 rounded-lg object-cover">
                                    @else
                                        <div
                                            class="w-8 h-8 bg-orange-100 dark:bg-orange-500/20
                                                rounded-lg flex items-center justify-center">
                                            <flux:icon name="trophy" class="w-4 h-4 text-orange-500" />
                                        </div>
                                    @endif
                                    <div>
                                        <p class="font-semibold text-sm text-zinc-800 dark:text-white">
                                            {{ $tournoi->nom }}
                                            @if ($tournoi->mis_en_avant)<flux:badge color="yellow" size="sm" class="ml-1">Tournoi actif du site</flux:badge>@endif
                                        </p>
                                        <p class="text-xs text-zinc-400">
                                            {{ $tournoi->date_debut?->format('d/m/Y') }}
                                            →
                                            {{ $tournoi->date_fin?->format('d/m/Y') }}
                                        </p>
                                    </div>
                                </div>
                            </td>

                            {{-- TYPE --}}
                            <td class="py-3 px-2 text-sm text-zinc-600 dark:text-zinc-300">
                               {{ (int) $tournoi->montant_inscription ? number_format((int) $tournoi->montant_inscription, 0, ',', ' ') . ' F CFA' : '—' }}
                            </td>

                            {{-- ÉQUIPES --}}
                            <td class="py-3 px-2 text-sm text-zinc-600 dark:text-zinc-300">
                                {{ $tournoi->equipes_count ?? 0 }} / {{ $tournoi->max_equipe }}
                            </td>

                            {{-- VILLE --}}
                            <td class="py-3 px-2 text-sm text-zinc-600 dark:text-zinc-300">
                                {{ $tournoi->ville?->nom ?? '—' }}
                            </td>


                            {{-- STATUT --}}
                            <td class="py-3 px-2">
                                <flux:badge
                                    :color="match($tournoi->statut->value ?? '') {
                                    'brouillon' => 'zinc',
                                    'ouvert'    => 'green',
                                    'en_cours'  => 'blue',
                                    'termine'   => 'red',
                                    default     => 'zinc'
                                    }">
                                    {{ $tournoi->statut_label }}
                                </flux:badge>
                            </td>

                            {{-- ACTIONS --}}
                            <td class="py-3 px-2 text-right">
                                <div class="flex items-center justify-end gap-1">

                                    <flux:button size="sm" variant="ghost" icon="eye"
                                        wire:click="voir({{ $tournoi->id }})">
                                        Voir
                                    </flux:button>

                                    <flux:button size="sm" variant="ghost" icon="pencil"
                                        wire:click="edit({{ $tournoi->id }})">
                                        Modifier
                                    </flux:button>

                                    <flux:dropdown>
                                        <flux:button size="sm" variant="ghost" icon="ellipsis-horizontal" />
                                        <flux:menu>

                                            <flux:menu.item icon="star"
                                                wire:click="mettreEnAvant({{ $tournoi->id }})">
                                                Mettre en avant (tournoi actif du site)
                                            </flux:menu.item>
                                            <flux:menu.separator />

                                            <flux:menu.item icon="lock-open"
                                                wire:click="changerStatut({{ $tournoi->id }}, 'ouvert')">
                                                Ouvrir les inscriptions
                                            </flux:menu.item>

                                            <flux:menu.item icon="play"
                                                wire:click="changerStatut({{ $tournoi->id }}, 'en_cours')">
                                                Démarrer le tournoi
                                            </flux:menu.item>

                                            <flux:menu.item icon="flag"
                                                wire:click="changerStatut({{ $tournoi->id }}, 'termine')">
                                                Terminer le tournoi
                                            </flux:menu.item>

                                            <flux:menu.separator />
                                            <flux:menu.item icon="trash" variant="danger"
                                                wire:click="supprimer({{ $tournoi->id }})"
                                                wire:confirm="Supprimer ce tournoi ? Action irréversible.">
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
                                <flux:icon name="trophy" class="w-12 h-12 text-zinc-300 mx-auto mb-3" />
                                <flux:text class="text-zinc-400">
                                    Aucun tournoi trouvé
                                </flux:text>
                            </td>
                        </tr>
                    @endforelse

                </tbody>
            </table>
        </div>
        <flux:separator/>
        @if ($tournois->hasPages())
            <div class="mt-4 px-2">
                {{ $tournois->links() }}
            </div>
        @endif

    </flux:card>

    <livewire:admin.tournois.create-tournoi />
</div>
