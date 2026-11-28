<div class="p-6 space-y-6">

    {{-- HEADER --}}
    <div class="flex flex-col justify-between md:flex-row md:items-center gap-4">
        <flux:button variant="ghost" icon="arrow-left"
            wire:navigate href="{{ route('admin.matchs.index') }}">
            Retour
        </flux:button>
        <div>
            <flux:heading size="xl" class="font-bold">
                Méthode de croisement libre
            </flux:heading>
            <flux:text class="text-zinc-500 dark:text-zinc-400">
                Choisissez les équipes deux à deux pour créer les croisements désirés
            </flux:text>
        </div>
    </div>

    {{-- ERREUR --}}
    @if($erreur)
        <div class="bg-red-50 dark:bg-red-500/10 border border-red-200
                    dark:border-red-500/20 rounded-lg p-3">
            <flux:text class="text-sm text-red-600 dark:text-red-400">
                ⚠️ {{ $erreur }}
            </flux:text>
        </div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

        {{-- COLONNE GAUCHE : Sélection des équipes --}}
        <flux:card class="p-4 space-y-4">
            <flux:heading size="sm"
                class="font-bold uppercase tracking-wider text-xs text-zinc-500">
                Équipes disponibles
            </flux:heading>

            <flux:text class="text-xs text-zinc-400">
                Sélectionnez exactement 2 équipes puis cliquez sur "Ajouter le croisement"
            </flux:text>

            <flux:checkbox.group
                wire:model.live="equipesSelectionnees"
                label="Équipes disponibles :">

                @forelse(collect($equipes) as $equipe)
                    @php
                        $equipeId  = (string) $equipe['id'];
                        $estUtilisee = in_array((int)$equipeId, $idsUtilises);
                        $estDisabled = $estUtilisee
                            || (count($equipesSelectionnees) >= $nbrEquipeParPoule
                                && !in_array($equipeId, $equipesSelectionnees));
                    @endphp

                    <flux:checkbox
                        label="{{ $equipe['nom'] ?? '-' }}"
                        value="{{ $equipeId }}"
                        :disabled="$estDisabled"
                        wire:key="equipe-{{ $equipeId }}" />

                @empty
                    <div class="text-center py-6">
                        <flux:icon name="user-group"
                                   class="w-12 h-12 text-zinc-300 mx-auto mb-3" />
                        <flux:text class="text-zinc-400">
                            Aucune équipe disponible
                        </flux:text>
                    </div>
                @endforelse

            </flux:checkbox.group>

            {{-- Bouton ajouter la paire --}}
            <flux:button
                variant="primary"
                class="w-full"
                wire:click="ajouterCroisement"
                :disabled="count($equipesSelectionnees) !== 2">
                Ajouter ce croisement →
            </flux:button>
        </flux:card>

        {{-- COLONNE DROITE : Croisements établis --}}
        <flux:card class="p-4 space-y-4">
            <flux:heading size="sm"
                class="font-bold uppercase tracking-wider text-xs text-zinc-500">
                Croisements établis
                @if(count($croisementsEtablis) > 0)
                    <flux:badge color="green" class="ml-2">
                        {{ count($croisementsEtablis) }}
                    </flux:badge>
                @endif
            </flux:heading>

            @if(empty($croisementsEtablis))
                <div class="text-center py-8">
                    <flux:icon name="arrows-right-left"
                               class="w-10 h-10 text-zinc-300 mx-auto mb-2" />
                    <flux:text class="text-zinc-400 text-sm">
                        Aucun croisement établi pour l'instant
                    </flux:text>
                </div>
            @else
                <div class="space-y-2">
                    @foreach($croisementsEtablis as $index => $croisement)
                    <div class="flex items-center justify-between p-3
                                bg-zinc-100 dark:bg-zinc-800 rounded-lg">
                        <div class="flex items-center gap-2 text-sm font-medium">
                            <flux:badge color="blue" size="sm">
                                M{{ $index + 1 }}
                            </flux:badge>
                            <span>{{ $this->nomEquipe($croisement['equipe1_id']) }}</span>
                            <span class="text-zinc-400 font-bold">VS</span>
                            <span>{{ $this->nomEquipe($croisement['equipe2_id']) }}</span>
                        </div>
                        <flux:button
                            size="sm"
                            variant="ghost"
                            icon="trash"
                            wire:click="supprimerCroisement({{ $index }})" />
                    </div>
                    @endforeach
                </div>
            @endif

            {{-- Actions --}}
            <div class="flex gap-3 pt-2">
                <flux:button
                    variant="ghost"
                    class="flex-1"
                    wire:click="$set('croisementsEtablis', [])">
                    Tout effacer
                </flux:button>
                <flux:button
                    variant="primary"
                    class="flex-1"
                    wire:click="enregistrerCroisement"
                    :disabled="empty($croisementsEtablis)"
                    wire:confirm="Confirmer la génération des croisements ?">
                    Enregistrer
                </flux:button>
            </div>
        </flux:card>

    </div>
</div>