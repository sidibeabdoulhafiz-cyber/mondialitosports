<?php

use Livewire\Component;
use Livewire\Attributes\On;
use App\Enums\StatutPhase;
use App\Models\Croisement;
use App\Models\Phase;
use App\Services\CroisementService;
use App\Enums\TypeCroisementEliminatoire;

use App\Models\Qualification;
use App\Models\Tournoi;
use Flux\Flux;

new class extends Component {
    public $type_croisement = '';
    public $typeSelectionne = '';
    public $tournoiSelectionne = '';
    public $tournoiId = '';
    public $tournois = '';

    public function mount()
    {
        $tournoiActif = Tournoi::where('statut', 'en_cours')->first();
        $this->tournoiId = $tournoiActif?->id;
        $this->tournois = Tournoi::latest()->take(3)->where('statut', 'en_cours')->get();
        $this->dispatch('croisement-generer', tournoiId: $this->tournoiId);
    }

    public function updatedTournoiId()
    {
        $this->dispatch('croisement-generer', tournoiId: $this->tournoiId);
    }
    #[On('ouvre-modal-croisement-type')]
    public function confirmerGenerationCroisements()
    {
        Flux::modal('modal-croisement-type')->show();
        $this->reset(['tournoiId', 'typeSelectionne', 'type_croisement']);
    }

    public function genererCroisements()
    {
        $this->tournoiSelectionne = Tournoi::where('id', $this->tournoiId)->first();
        $this->typeSelectionne = match ($this->type_croisement) {
            'tirage' => TypeCroisementEliminatoire::Tirage,
            'poules' => TypeCroisementEliminatoire::Poule,
            'classement' => TypeCroisementEliminatoire::Classement,
            'libre' => TypeCroisementEliminatoire::Libre,
            default => null,
        };

        if (!$this->tournoiSelectionne || !$this->typeSelectionne) {
            Flux::toast(heading: 'Données manquantes', text: 'Tournoi et type de croisement requis.', variant: 'danger');
            return;
        }
        //si il s'agit d'un tirage libre, on ouvre une nouvelle page avec les donnees
        if ($this->tournoiSelectionne && $this->typeSelectionne && $this->typeSelectionne == TypeCroisementEliminatoire::Libre) {
            $this->redirectRoute('admin.croisements.libre', ['type' => $this->typeSelectionne, 'tournoi' => $this->tournoiSelectionne], navigate: true);
            Flux::toast(heading: 'Cool', text: 'Next modal of bracket', variant: 'success');
            return;
        }

        // Appele du  service CroisementsService
        $resultat = (new CroisementService())->genererCroisements($this->tournoiSelectionne, $this->typeSelectionne);
        if (!$resultat['success']) {
            return Flux::toast(heading: $resultat['titre'], text: $resultat['message'], variant: 'danger');
        }
        $phaseExiste = Phase::where('tournoi_id', $this->tournoiId)->exists();
        if (!$resultat['success']) {
            if ($phaseExiste && ($phaseExiste->type->value = $resultat['phase'])) {
                return Flux::toast(heading: 'Phase existe', text: 'Ce Tournoi possede déjà une phase', variant: 'danger');
            }
        }

      
        //si non success, message
        Flux::toast(heading: $resultat['titre'], text: $resultat['message'], variant: 'success');
        Flux::modal('modal-croisement-type')->close();

        $this->updatedTournoiId();
    }
};
?>

<div>
    {{-- MODAL TYPE CROISEMENT --}}
    <flux:modal name="modal-croisement-type" class="max-w-md">
        <flux:card class="p-6 space-y-6">
            <flux:heading size="lg">Méthode des croisements</flux:heading>
            <flux:select wire:model.live="tournoiId" label="Tournoi">
                <option value="">-- Sélectionner --</option>
                @foreach ($tournois as $tournoi)
                    <option value="{{ $tournoi->id }}">{{ $tournoi->nom }}</option>
                @endforeach
            </flux:select>

            <flux:select wire:model="type_croisement" label="Choisir le type">
                <option value="">-- Sélectionner --</option>
                <option value="poules">1er de poule vs 2e d'une autre poule</option>
                <option value="classement">Meilleur qualifié vs dernier qualifié</option>
                <option value="tirage">Tirage aléatoire</option>
                <option value="libre">Libre (l'organisateur)</option>
            </flux:select>

            <div class="flex gap-3">
                <flux:button variant="ghost" class="flex-1" x-on:click="$flux.modal('modal-croisement-type').close()">
                    Annuler
                </flux:button>
                <flux:button class="flex-1" wire:click="genererCroisements">
                    Générer
                </flux:button>
            </div>
        </flux:card>
    </flux:modal>
</div>
