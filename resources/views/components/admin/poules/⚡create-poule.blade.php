<?php

use Livewire\Component;
use Livewire\Attributes\On;
use Flux\Flux;
use App\Models\Tournoi;
use App\Models\Poule;
use App\Models\Phase;

new class extends Component {
    public $nom;
    public $tournoiId;
    public $tournois = [];
    public $isEdit = false;
    public $pouleId;

    public function mount()
    {
        $this->tournois = Tournoi::all();
    }

    public function resetFields()
    {
        $this->reset(['nom', 'tournoiId', 'isEdit', 'pouleId']);
    }

    #[On('open-modal-poule')]
    public function ouvrirModal()
    {
        $this->resetFields();
        $this->isEdit = false;
        Flux::modal('modal-create-poule')->show();
    }

    public function save()
    {
        $this->validate([
            'nom' => 'required|string|max:255',
            'tournoiId' => 'required|exists:tournois,id',
        ]);
        //creation de la phase
        $phase = Phase::updateOrCreate(
            ['tournoi_id' => $this->tournoiId],
            [
                'nom' => 'Phase de groupes',
                'type' => 'groupes',
                'ordre' => '1',
                'statut' => 'en_attente',
            ],
        );
        //creer la poule avec l'id de la phase
        Poule::create([
            'nom' => $this->nom,
            'tournoi_id' => $this->tournoiId,
            'phase_id' => $phase->id,
        ]);

        Flux::toast(heading: 'Succès', text: 'Poule créée ✅', variant: 'success');

        Flux::modal('modal-create-poule')->close();
        $this->resetFields();
        $this->dispatch('modification-effectue');
    }
};
?>

<div>
    <flux:modal name="modal-create-poule" class="md:w-[450px]">
        <flux:card class="p-6 space-y-5">

            {{-- Titre --}}
            <div>
                <flux:heading size="lg" class="font-bold">
                    @if ($isEdit)
                        Modifier {{ $nom }}
                    @else
                        Nouvelle poule
                    @endif
                </flux:heading>
                <flux:text class="text-zinc-400 text-sm">
                    @if ($isEdit)
                        Modifier les informations de la poule
                    @else
                        Remplissez les informations de la nouvelle poule
                    @endif
                </flux:text>
            </div>

            {{-- Nom --}}
            <flux:input label="Nom de la poule" wire:model="nom" placeholder="ex: Poule A" />

            {{-- Tournoi --}}
            <flux:select label="Tournoi" wire:model="tournoiId">
                <option value="">-- Choisir --</option>
                @foreach ($tournois as $tournoi)
                    <option value="{{ $tournoi->id }}">{{ $tournoi->nom }}</option>
                @endforeach
            </flux:select>

            {{-- Erreurs --}}
            @if ($errors->any())
                <div class="bg-red-50 dark:bg-red-500/10 border border-red-200 dark:border-red-500/20 rounded-lg p-3">
                    <ul class="text-sm text-red-600 dark:text-red-400 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>• {{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Actions --}}
            <div class="flex justify-end gap-3 pt-2">
                <flux:button variant="ghost" x-on:click="$flux.modal('modal-create-poule').close()">
                    Annuler
                </flux:button>
                <flux:button variant="primary" wire:click="save" wire:loading.attr="disabled"
                    style="background-color: #000A67; color: white;">
                    <span wire:loading.remove wire:target="save">
                        @if ($isEdit)
                            Mettre à jour
                        @else
                            Enregistrer
                        @endif
                    </span>
                    <span wire:loading wire:target="save">
                        Enregistrement...
                    </span>
                </flux:button>
            </div>

        </flux:card>
    </flux:modal>
</div>
