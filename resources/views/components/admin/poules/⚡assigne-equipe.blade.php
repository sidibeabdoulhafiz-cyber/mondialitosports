<?php

use Livewire\Component;
use Livewire\Attributes\On;
use Flux\Flux;
use App\Models\Tournoi;
use App\Models\Poule;
use App\Models\Equipe;

new class extends Component {
    public $isEdit;
    public $tournoiId = '';
    public $equipeSansPoule = [];
    public $poules;
    public $pouleId;
    public $nom;
    public $tournois = [];
    public $equipesSelectionnees = [];
    public $nbrEquipeParPoule;

    // INITIALISATION
    public function resetFields()
    {
        $this->reset(['tournoiId', 'equipesSelectionnees', 'pouleId']);
    }
    #[On('modal-poule')]
    public function ouvreModalCreation()
    {
        $this->resetFields();
        Flux::modal('modal-poule')->show();
    }

    public function save()
    {
        // Retirer anciennes équipes
        Equipe::where('poule_id', $this->pouleId)->update([
            'poule_id' => null,
        ]);

        // Réassigner équipes cochées
        if (!empty($this->equipesSelectionnees)) {
            Equipe::whereIn('id', $this->equipesSelectionnees)->update([
                'poule_id' => $this->pouleId,
            ]);
        }
        Flux::toast(heading: 'Succès', text: 'Poule modifiée avec succès ✅', variant: 'success');
        $this->dispatch('modification-effectue');
        Flux::modal('modal-poule')->close();
    }

    public function mount()
    {
        $this->tournois = Tournoi::all();
        $this->equipeSansPoule = Equipe::doesntHave('poule')->where('tournoi_id', $this->tournoiId)->get();
        $this->poules = Poule::where('tournoi_id', $this->tournoiId)->get();
        $this->nbrEquipeParPoule = Tournoi::where('id', $this->tournoiId)->value('max_equipe_poule') ?? '4';
    }

    public function updatedTournoiId()
    {
        $this->poules = Poule::where('tournoi_id', $this->tournoiId)->get();

        // En mode édition → montrer équipes sans poule + équipes déjà dans cette poule
        if ($this->isEdit && $this->pouleId) {
            $this->equipeSansPoule = Equipe::where('tournoi_id', $this->tournoiId)->where(fn($q) => $q->whereNull('poule_id')->orWhere('poule_id', $this->pouleId))->get();
        } else {
            $this->equipeSansPoule = Equipe::doesntHave('poule')->where('tournoi_id', $this->tournoiId)->get();
        }
    }
    #[On('open-modal-poule-edit')]
    public function ouvreModalEditionPoule(int $id)
    {
        $this->isEdit = true;

        $poule = Poule::find($id);

        $this->nom = $poule->nom;
        $this->tournoiId = $poule->tournoi_id;
        $this->pouleId = $id;

        // Charger les équipes disponibles + celles DEJA dans la poule
        $this->equipeSansPoule = Equipe::where('tournoi_id', $this->tournoiId)
            ->where(function ($q) use ($id) {
                $q->whereNull('poule_id')->orWhere('poule_id', $id);
            })
            ->get();

        // Pré-cocher
        $this->equipesSelectionnees = Equipe::where('poule_id', $id)->pluck('id')->map(fn($id) => (string) $id)->toArray();

        Flux::modal('modal-poule')->show();
    }
};

?>

<div>
    <flux:modal name="modal-poule" class=" md:w-[500px]">
        <flux:card class="p-6 space-y-5">

            {{-- Titre --}}
            <div>
                <flux:heading size="xl" class="font-bold">
                    @if ($isEdit)
                        Modification de la {{ $nom }}
                    @else
                        Assigner des équipes à une poule
                    @endif
                </flux:heading>
            </div>
            <flux:input wire:model="nom" label="Nom"></flux:input>
            {{-- tournoi --}}
            <div class="w-full md:w-1/3">
                <flux:select wire:model.live="tournoiId" label="Tournoi concerné">
                    <option value="">-- Choisir un tournoi --</option>
                    @foreach ($tournois as $tournoi)
                        <option value="{{ $tournoi->id }}">
                            {{ $tournoi->nom }}
                        </option>
                    @endforeach
                </flux:select>
            </div>

            {{-- equipe --}}
            <flux:checkbox.group wire:model.live="equipesSelectionnees" label="Equipe (s) sans poule :">
                @forelse ($equipeSansPoule as $equipe)
                    <flux:checkbox label="{{ $equipe->nom }}" value="{{ (string) $equipe->id }}"
                        :disabled="count($equipesSelectionnees) >= $nbrEquipeParPoule
                       && !in_array((string) $equipe->id, $equipesSelectionnees)"
                        wire:key="equipe{{ $equipe->id }}-{{ $pouleId }}" />
                @empty
                    <div class="align-items-center justify-items-center">
                        <flux:icon name="user-group" class="w-12 h-12 text-zinc-300 mx-auto mb-3" />
                        <flux:text class="text-zinc-400">Aucune equipe sans poule trouvé</flux:text>
                    </div>
                @endforelse
            </flux:checkbox.group>

            {{-- Actions --}}
            <div class="flex justify-end gap-3 pt-2">
                <flux:button variant="ghost" x-on:click="$flux.modal('modal-poule').close()">
                    Annuler
                </flux:button>
                <flux:button variant="primary" wire:click="save" wire:loading.attr="disabled"
                    style="background-color:#000A67; color:white;">
                    <span wire:loading.remove wire:target="save">
                        @if ($isEdit)
                            Mettre à jour
                        @else
                            Enregistrer
                        @endif

                    </span>
                    <span wire:loading wire:target="save" class="text-green-500">
                        Enregistrement...
                    </span>
                </flux:button>
            </div>

        </flux:card>
    </flux:modal>
