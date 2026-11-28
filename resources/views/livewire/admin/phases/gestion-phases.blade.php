<div class="p-6 space-y-6">

    {{-- HEADER --}}
    <div class="flex justify-between flex-col md:flex-row gap-4">
        <div>
            <flux:heading size="xl" class="font-bold">Phases finales</flux:heading>
            <flux:text class="text-zinc-500 dark:text-zinc-400">
                Gérez les qualifications et les croisements.
            </flux:text>

        </div>
        <div>
            <flux:select wire:model.live="tournoi_id" label="Tournoi">
                <option value="">-- Sélectionner --</option>
                @foreach ($tournois as $tournoi)
                    <option value="{{ $tournoi->id }}">{{ $tournoi->nom }}</option>
                @endforeach
            </flux:select>
        </div>
    </div>

    {{-- TOURNOI --}}
    <flux:card class="p-5 space-y-5">
        <div class="flex justify-between flex-col md:flex-row gap-4">
            <div class="flex gap-2">
                <div>
                    @if ($croisementsGeneres)
                        <flux:button icon="eye" :disabled="!$tournoiSelectionne"  wire:loading.attr="disabled"
                            wire:click="voirCroisements()"
                            style="background-color: #FEF503; color: #000A67; font-weight: bold;">
                            Voir les croisements
                        </flux:button>

                        <flux:button icon="trash" :disabled="!$tournoiSelectionne"  wire:loading.attr="disabled"
                            wire:click="supprimerCroisements(tournoi_id)"
                            variant="danger">
                            Supprimer les croisements
                        </flux:button>
                    @else
                        <flux:button icon="bolt" wire:click="$dispatch('ouvre-modal-croisement-type')"
                            style="background-color: #000A67; color: white;">
                            Générer les croisements
                        </flux:button>
                    @endif
                </div>
                <flux:button variant="primary" icon="shield-check" wire:click="determinerQualifies"
                    :disabled="!$tournoiSelectionne || count($equipesQualifiees) > 0">
                    Obtenir les qualifiées
                </flux:button>

                @if ($equipesQualifiees && count($equipesQualifiees) > 0)
                    <flux:button variant="ghost" icon="arrow-path" wire:click="actualiserQualifies"
                        wire:confirm="Actualiser les qualifiés ? Les données actuelles seront remplacées."
                        :disabled="!$tournoiSelectionne">
                        Actualiser
                    </flux:button>
                @endif
            </div>
        </div>
        @if ($tournoiSelectionne)
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="rounded-2xl border p-4">
                    <p class="text-sm text-zinc-500">Équipes</p>
                    <h2 class="text-2xl font-bold">{{ $tournoiSelectionne->equipes->count() }}</h2>
                </div>

                <div class="rounded-2xl border p-4">
                    <p class="text-sm text-zinc-500">Poules</p>
                    <h2 class="text-2xl font-bold">{{ $tournoiSelectionne->poules->count() }}</h2>
                </div>

                <div class="rounded-2xl border p-4">
                    <p class="text-sm text-zinc-500">Qualifiés / poule</p>
                    <h2 class="text-2xl font-bold">{{ $tournoiSelectionne->nbr_equipe_qualifie_poule }}</h2>
                </div>

                <div class="rounded-2xl border p-4">
                    <p class="text-sm text-zinc-500">Type croisement</p>
                    <h2 class="text-sm font-semibold">{{$typeCroisement ?? 'Non défini' }}</h2>
                </div>
            </div>
        @endif
    </flux:card>

    {{-- QUALIFIÉS --}}
    @if ($tournoiSelectionne && !empty($equipesQualifiees) && count($equipesQualifiees))
        <flux:card class="p-5 space-y-4">
            <div>
                <flux:heading size="lg">Équipes qualifiées</flux:heading>
                <flux:text class="text-zinc-500 dark:text-zinc-400">
                    {{ count($equipesQualifiees) }} équipes qualifiées pour les phases finales.
                </flux:text>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach ($equipesQualifiees as $index => $equipe)
                    <div class="rounded-2xl border p-4 flex items-center justify-between">
                        <div>
                            <p class="font-medium">{{ $equipe->equipe?->nom ?? '-' }}</p>
                            <p class="text-sm text-zinc-500">{{ $equipe->poule?->nom ?? '—' }}</p>
                        </div>
                        <flux:badge color="green">Qualifiée</flux:badge>
                    </div>
                @endforeach
            </div>
        </flux:card>
    @elseif(!empty($equipesQualifiees))
        <flux:card class="p-5 space-y-4">
            <div>
                <flux:heading size="lg">Les équipes qualifiées</flux:heading>
                <flux:text class="text-zinc-500 dark:text-zinc-400">
                    Les équipes qualifiées pour les éliminatoires apparaîtront ici une fois générées.
                </flux:text>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                @for ($i = 0; $i < 6; $i++)
                    <div class="rounded-2xl border p-4 flex items-center justify-between">
                        <div class="space-y-2">
                            <div class="h-4 bg-zinc-300 rounded animate-pulse"></div>
                            <div class="h-3 bg-zinc-200 rounded animate-pulse w-1/2"></div>
                        </div>
                        <div class="h-6 w-12 bg-green-200 rounded animate-pulse"></div>
                    </div>
                @endfor
            </div>
            <div class="text-center text-zinc-400 mt-4">
                En attente de la fin des phases de poules...
            </div>
        </flux:card>
    @endif
    {{-- MODAL CHOIX 4e (égalité) --}}
    <flux:modal name="modal-choix-4e" class="max-w-2xl">
        <flux:card class="p-6 space-y-6">
            <div class="text-center">
                <flux:heading size="lg" class="font-bold">Choix du meilleur 4e</flux:heading>
                <flux:text class="text-zinc-500 mt-2">
                    Plusieurs équipes 4e sont à égalité. Choisissez celle qui se qualifie par tiarage ou autre moyen.
                </flux:text>
            </div>

            <div class="space-y-3 max-h-96 overflow-y-auto">
                @foreach ($meilleursQuatriemes as $equipe)
                    <button wire:click="selectionnerMeilleur4e({{ $equipe['equipe_id'] }})"
                        class="w-full p-4 rounded-xl border hover:border-blue-500 hover:bg-blue-50 dark:hover:bg-blue-500/10 transition text-left">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="font-semibold">{{ $equipe['equipe_nom'] }}</p>
                                <p class="text-sm text-zinc-500">{{ $equipe['poule']['nom'] }}</p>
                            </div>
                            <div class="text-right">
                                <p class="font-bold">{{ $equipe['points'] }} pts</p>
                                <p class="text-sm text-zinc-500">
                                    {{ $equipe['difference_but'] > 0 ? '+' : '' }}{{ $equipe['difference_but'] }} DB
                                </p>
                                <p class="text-xs text-zinc-400">{{ $equipe['but_marque'] }} buts</p>
                            </div>
                        </div>
                    </button>
                @endforeach
            </div>

            <div class="flex gap-3">
                <flux:button variant="ghost" class="flex-1" x-on:click="$flux.modal('modal-choix-4e').close()">
                    Annuler
                </flux:button>
            </div>
        </flux:card>
    </flux:modal>
    {{-- INCLUSION DU composant croisement --}}
    @livewire('admin.phases.type-croisements-modal')
</div>
