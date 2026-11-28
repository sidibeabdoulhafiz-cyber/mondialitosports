<div class="p-4 md:p-6 space-y-6">

    {{-- HEADER --}}
    <div>
        <flux:heading size="xl" class="font-bold">Poules et tirage</flux:heading>
        <flux:text class="text-zinc-500 dark:text-zinc-400">
            Placez les équipes dans les poules (à la main ou par tirage), puis générez tous les matchs de poule en une fois.
        </flux:text>
    </div>

    {{-- ACTIONS --}}
    <flux:card class="p-4">
        <div class="flex flex-col md:flex-row md:items-end gap-3">
            {{-- Select Tournoi --}}
            <div class="w-full md:w-64">
                <flux:select wire:model.live="tournoi_id" label="Tournoi">
                    <option value="">-- Choisir un tournoi --</option>
                    @foreach ($tournois as $tournoi)
                        <option value="{{ $tournoi->id }}">{{ $tournoi->nom }}</option>
                    @endforeach
                </flux:select>
            </div>

            <div class="flex flex-wrap gap-2 md:ml-auto">
                {{-- Créer poule --}}
                <flux:button icon="plus" wire:click="ouvreModalCreationPoule">
                    Nouvelle poule
                </flux:button>

                {{-- Tirage --}}
                <flux:button icon="cube-transparent" wire:click="confirmerTirage"
                    style="background-color: #000A67; color: white;">
                    Tirage auto
                </flux:button>

                {{-- Vider --}}
                <flux:button icon="trash" wire:click="deleteEquipePouleConfirmation"
                    variant="danger">
                    Vider les poules
                </flux:button>

                {{-- Générer matchs --}}
                <flux:button icon="calendar-days" wire:click="confirmerGenerationMatchs"
                    style="background-color: #FEF503; color: #000A67; font-weight: bold;">
                    Générer les matchs
                </flux:button>
            </div>

        </div>

        {{-- Infos tournoi sélectionné --}}
        @if ($tournoi_id)
            <div class="mt-4 flex flex-wrap gap-4 p-3 rounded-xl bg-zinc-50 dark:bg-zinc-800">
                <div class="flex items-center gap-2">
                    <flux:icon name="trophy" class="w-4 h-4 text-zinc-400" />
                    <span class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">
                        {{ $nomTournoi }}
                    </span>
                </div>
                <div class="flex items-center gap-2">
                    <flux:icon name="user-group" class="w-4 h-4 text-zinc-400" />
                    <span class="text-sm text-zinc-600 dark:text-zinc-300">
                        <span class="font-bold" style="color: #000A67;">{{ $nbrEquipe }}</span> équipes
                    </span>
                </div>
                <div class="flex items-center gap-2">
                    <flux:icon name="squares-2x2" class="w-4 h-4 text-zinc-400" />
                    <span class="text-sm text-zinc-600 dark:text-zinc-300">
                        <span class="font-bold" style="color: #000A67;">{{ $poules->count() }}</span> poules
                    </span>
                </div>
            </div>
        @endif
    </flux:card>

    {{-- POULES --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        @forelse($poules as $poule)
            <flux:card class="p-4 space-y-4">

                {{-- Header poule --}}
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl flex items-center justify-center font-black text-sm"
                            style="background-color: #000A67; color: #FEF503;">
                            {{ strtoupper(substr($poule->nom, -1)) }}
                        </div>
                        <div>
                            <h3 class="font-black text-zinc-800 dark:text-white">{{ $poule->nom }}</h3>
                            <p class="text-xs text-zinc-400">
                                {{ $poule->equipes->count() }}/{{$nbrEquipeParPoule}} équipe(s)
                            </p>
                        </div>
                    </div>
                    <div>
                        <flux:button size="sm" variant="ghost" icon="pencil"
                            wire:click="ouvreModalEditionPoule({{ $poule->id }})">
                        </flux:button>
                        <flux:button size="sm" variant="ghost" icon="trash"
                            wire:click="confirmSupprimerPouleEtEquipe({{ $poule->id }})">
                        </flux:button>
                    </div>
                </div>

                <flux:separator />

                {{-- Équipes --}}
                <div class="space-y-2">
                    @forelse($poule->equipes as $index => $equipe)
                        <div class="flex items-center gap-3 p-2 rounded-lg hover:bg-zinc-50 dark:hover:bg-zinc-800 transition-colors">

                            {{-- Rang --}}
                            <span class="w-6 h-6 rounded-full flex items-center justify-center text-xs font-black flex-shrink-0 bg-zinc-100 dark:bg-zinc-700 text-zinc-500">
                                {{ $index + 1 }}
                            </span>

                            {{-- Logo --}}
                            @if($equipe->logo)
                                <img src="{{ asset('storage/' . $equipe->logo) }}"
                                    class="w-8 h-8 rounded-lg object-cover flex-shrink-0">
                            @else
                                <div class="w-8 h-8 rounded-lg flex items-center justify-center flex-shrink-0"
                                    style="background-color: #FEF503;">
                                    <span class="text-xs font-black" style="color: #000A67;">
                                        {{ strtoupper(substr($equipe->nom, 0, 2)) }}
                                    </span>
                                </div>
                            @endif

                            {{-- Nom --}}
                            <span class="text-sm font-medium text-zinc-800 dark:text-white flex-1">
                                {{ $equipe->nom }}
                            </span>

                            {{-- Ville --}}
                            <span class="text-xs text-zinc-400">
                                {{ $equipe->ville?->nom ?? '—' }}
                            </span>

                        </div>
                    @empty
                        <div class="text-center py-6">
                            <flux:icon name="user-group" class="w-8 h-8 text-zinc-300 mx-auto mb-2" />
                            <p class="text-sm text-zinc-400">Aucune équipe dans cette poule</p>
                        </div>
                    @endforelse
                </div>

            </flux:card>
        @empty
            <div class="md:col-span-2">
                <flux:card class="p-12 text-center">
                    <flux:icon name="squares-2x2" class="w-12 h-12 text-zinc-300 mx-auto mb-3" />
                    <flux:heading size="sm" class="text-zinc-400">Aucune poule disponible</flux:heading>
                    <flux:text class="text-zinc-400 text-sm mt-1">
                        Sélectionnez un tournoi ou créez une poule
                    </flux:text>
                </flux:card>
            </div>
        @endforelse
    </div>

    {{-- MODAL TIRAGE --}}
    <flux:modal name="modal-tirage" class="max-w-lg">
        <div class="space-y-6">

            <div class="text-center space-y-3">
                <div class="flex justify-center">
                    <div class="w-16 h-16 rounded-full flex items-center justify-center"
                        style="background-color: #FEF503;">
                        <flux:icon name="cube-transparent" class="w-8 h-8" style="color: #000A67;" />
                    </div>
                </div>
                <flux:heading size="lg" class="font-black">Tirage Automatique</flux:heading>
                <flux:text class="text-zinc-500">
                    Les équipes seront réparties aléatoirement dans les poules.
                </flux:text>
            </div>

            <flux:select wire:model.live="tournoi_id" label="Tournoi">
                <option value="">-- Choisir --</option>
                @foreach ($tournois as $tournoi)
                    <option value="{{ $tournoi->id }}">{{ $tournoi->nom }}</option>
                @endforeach
            </flux:select>

            @if($tournoi_id)
                <div class="rounded-xl p-4 bg-zinc-50 dark:bg-zinc-800 space-y-2 text-sm">
                    <div class="flex justify-between">
                        <span class="text-zinc-500">Tournoi</span>
                        <span class="font-semibold">{{ $nomTournoi }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-zinc-500">Équipes</span>
                        <span class="font-bold" style="color: #000A67;">{{ $nbrEquipe }}</span>
                    </div>
                </div>
            @endif

            <div class="rounded-xl border border-red-200 bg-red-50 dark:bg-red-500/10 p-4">
                <div class="flex gap-3">
                    <flux:icon name="exclamation-triangle" class="w-5 h-5 text-red-500 flex-shrink-0 mt-0.5" />
                    <p class="text-sm text-zinc-600 dark:text-zinc-300">
                        Les affectations existantes seront réinitialisées avant le nouveau tirage.
                    </p>
                </div>
            </div>

            <div class="flex gap-3">
                <flux:button variant="ghost" class="flex-1"
                    x-on:click="$flux.modal('modal-tirage').close()">
                    Annuler
                </flux:button>
                <flux:button class="flex-1" wire:click="lancerTirage"
                    wire:loading.attr="disabled"
                    style="background-color: #000A67; color: white;">
                    <span wire:loading.remove>Lancer le tirage</span>
                    <span wire:loading>Génération...</span>
                </flux:button>
            </div>

        </div>
    </flux:modal>

    {{-- MODAL GÉNÉRATION MATCHS --}}
    <flux:modal name="confirm-matchs" class="max-w-md">
        <div class="space-y-6">
            <div class="flex justify-center">
                <div class="w-16 h-16 rounded-full flex items-center justify-center"
                    style="background-color: #FEF503;">
                    <flux:icon name="calendar-days" class="w-8 h-8" style="color: #000A67;" />
                </div>
            </div>
            <div class="text-center space-y-2">
                <flux:heading size="lg" class="font-black">Générer les matchs ?</flux:heading>
                <flux:text class="text-zinc-500">
                    Les matchs existants seront supprimés et régénérés automatiquement en Round Robin.
                </flux:text>
            </div>
            <div class="flex gap-3">
                <flux:button variant="ghost" class="flex-1"
                    x-on:click="$flux.modal('confirm-matchs').close()">
                    Annuler
                </flux:button>
                <flux:button class="flex-1" wire:click="genererMatchsPoules"
                    style="background-color: #000A67; color: white;">
                    Générer
                </flux:button>
            </div>
        </div>
    </flux:modal>

    {{-- MODAL VIDER POULES --}}
    <flux:modal name="modal-suppression-equipe-poule" class="max-w-md">
        <div class="space-y-6">
            <div class="flex justify-center">
                <div class="w-16 h-16 rounded-full bg-red-100 flex items-center justify-center">
                    <flux:icon name="trash" class="w-8 h-8 text-red-600" />
                </div>
            </div>
            <div class="text-center space-y-2">
                <flux:heading size="lg" class="font-black">Vider les poules ?</flux:heading>
                <flux:text class="text-zinc-500">
                    Toutes les équipes seront détachées de leurs poules. Action irréversible.
                </flux:text>
            </div>
            <flux:select wire:model.live="tournoi_id" label="Tournoi concerné">
                <option value="">-- Choisir --</option>
                @foreach ($tournois as $tournoi)
                    <option value="{{ $tournoi->id }}">{{ $tournoi->nom }}</option>
                @endforeach
            </flux:select>
            <div class="flex gap-3">
                <flux:button variant="ghost" class="flex-1"
                    x-on:click="$flux.modal('modal-suppression-equipe-poule').close()">
                    Annuler
                </flux:button>
                <flux:button variant="danger" class="flex-1"
                    wire:click="supprimerEquipesPoule">
                    Vider les poules
                </flux:button>
            </div>
        </div>
    </flux:modal>

    {{-- MODAL VIDER POULES ET SUPPRESSION DES EQUIPES --}}
    <flux:modal name="modal-suppression-equipe&poule" class="max-w-md">
        <div class="space-y-6">
            <div class="flex justify-center">
                <div class="w-16 h-16 rounded-full bg-red-100 flex items-center justify-center">
                    <flux:icon name="trash" class="w-8 h-8 text-red-600" />
                </div>
            </div>
            <div class="text-center space-y-2">
                <flux:heading size="lg" class="font-black">Supprimer cette poule ?</flux:heading>
                <flux:text class="text-zinc-500">
                    Toutes les équipes la poule seront détachées et la poule sera supprimé. Action irréversible.
                </flux:text>
            </div>
        
            <div class="flex gap-3">
                <flux:button variant="ghost" class="flex-1"
                    x-on:click="$flux.modal('modal-suppression-equipe&poule').close()">
                    Annuler
                </flux:button>
                <flux:button variant="danger" class="flex-1"
                    wire:click="supprimerPouleEtEquipe()">
                    Supprimer quand même
                </flux:button>
            </div>
        </div>
    </flux:modal>

    {{-- composant modal création poule --}}
    <livewire:admin.poules.create-poule />

    {{--composant Modal édition poule --}}
    <livewire:admin.poules.assigne-equipe />

</div>