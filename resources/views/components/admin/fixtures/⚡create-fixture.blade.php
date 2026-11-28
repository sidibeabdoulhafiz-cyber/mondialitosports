<?php

use Livewire\Component;
use Livewire\Attributes\On;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\WithFileUploads;
use Flux\Flux;
use App\Models\Fixture;
use App\Models\Phase;
use App\Models\Tournoi;
use App\Models\Arbitre;
use App\Models\Equipe;

new class extends Component {
    public $tournoi_id;
    public $phase_id;
    public $equipe_domicile_id;
    public $equipe_exterieur_id;
    public $arbitre_id;
    public $terrain;
    public $date_planifie;
    public $num_match;
    public $fixture_id;
    public $isEdit;

    // selects
    public $tournois = [];
    public $phases = [];
    public $equipes = [];
    public $arbitres = [];

    public function resetFeilds()
    {
        $this->reset(['tournoi_id', 'phase_id', 'equipe_domicile_id', 'equipe_exterieur_id', 'arbitre_id', 'terrain', 'date_planifie', 'num_match', 'fixture_id', 'isEdit']);
    }
    public function mount()
    {
        $this->tournois = Tournoi::all();
        $this->arbitres = Arbitre::all();
    }

    public function updatedTournoiId($value)
    {
        $this->phases = Phase::where('tournoi_id', $value)->get();
        $this->phase_id = '';

        $this->equipes = Equipe::where('tournoi_id', $value)->get();
        $this->equipe_domicile_id = '';
        $this->equipe_exterieur_id = '';
    }

    #[On('ouvre-modal-creation')]
    public function ouvrirModal()
    {
        $this->resetFeilds();
        Flux::modal('modal-fixture')->show();
        $this->isEdit = false;
    }

    #[On('ouvre-modal-edition')]
    public function ouvrirModalEdit($id)
    {
        $fixture = Fixture::with(['phase', 'equipeDomicile', 'equipeExterieur', 'arbitre'])->findOrFail($id);

        Flux::modal('modal-fixture')->show();
        $this->isEdit = true;

        // recharger les listes dépendantes
        $this->phases = Phase::where('tournoi_id', $fixture->tournoi_id)->get();
        $this->equipes = Equipe::where('tournoi_id', $fixture->tournoi_id)->get();
        $this->arbitres = Arbitre::all();

        // remplir les champs
        $this->fixture_id = $id;
        $this->tournoi_id = $fixture->tournoi_id;
        $this->phase_id = $fixture->phase_id;
        $this->equipe_domicile_id = $fixture->equipe_domicile_id;
        $this->equipe_exterieur_id = $fixture->equipe_exterieur_id;
        $this->arbitre_id = $fixture->arbitre_id;
        $this->terrain = $fixture->terrain;
        $this->date_planifie = $fixture->date_planifie?->format('Y-m-d\TH:i') ?? '-';
        $this->num_match = $fixture->num_match;
    }

    public function save()
    {
        if ($this->isEdit) {
            $fixture = Fixture::findOrfail($this->fixture_id);
            $fixture->update([
                'tournoi_id' => $this->tournoi_id,
                'phase_id' => $this->phase_id,
                'equipe_domicile_id' => $this->equipe_domicile_id,
                'equipe_exterieur_id' => $this->equipe_exterieur_id,
                'arbitre_id' => $this->arbitre_id,
                'terrain' => $this->terrain,
                'date_planifie' => $this->date_planifie,
                'num_match' => $this->num_match,
            ]);
            $this->resetFeilds();
            Flux::modal('modal-fixture')->close();
        } else {
            Fixture::create([
                'tournoi_id' => $this->tournoi_id,
                'phase_id' => $this->phase_id,
                'equipe_domicile_id' => $this->equipe_domicile_id,
                'equipe_exterieur_id' => $this->equipe_exterieur_id,
                'arbitre_id' => $this->arbitre_id,
                'terrain' => $this->terrain,
                'date_planifie' => $this->date_planifie,
                'num_match' => $this->num_match,
            ]);
            $this->resetFeilds();
            Flux::modal('modal-fixture')->close();
        }
        $this->dispatch('enregistrement-termine');
    }
};

?>

<div>
    <!-- MODAL -->
    <flux:modal name="modal-fixture" class="md:w-[600px]">
        <flux:card class="p-6 space-y-5">

            {{-- Titre --}}
            <div>
                <flux:heading size="lg" class="font-bold">
                    @if ($isEdit)
                        Modification du match N° {{ $num_match }}
                    @else
                        Ajouter un match
                    @endif
                </flux:heading>
                <flux:text class="text-zinc-400 text-sm">
                    @if ($isEdit)
                        Modifier les informations du match
                    @else
                        Remplissez les informations du nouveau match
                    @endif
                </flux:text>
            </div>

            {{-- Tournoi --}}
            <flux:select label="Tournoi" wire:model.live="tournoi_id" required>
                <option value="">-- Choisir --</option>
                @foreach ($tournois as $tournoi)
                    <option value="{{ $tournoi->id }}">{{ $tournoi->nom }}</option>
                @endforeach
            </flux:select>

            {{-- Phase (dépend du tournoi) --}}
            <flux:select label="Phase" wire:model="phase_id" :disabled="!$isEdit && empty($phases)">
                <option value="">-- Choisir --</option>
                @foreach ($phases as $phase)
                    <option value="{{ $phase->id }}">{{ $phase->nom }}</option>
                @endforeach
            </flux:select>

            <div class="grid grid-cols-2 gap-4">
                {{-- Équipe domicile --}}
                <flux:select label="Équipe domicile" wire:model="equipe_domicile_id"
                    :disabled="!$isEdit && empty($equipes)">
                    <option value="">-- Choisir --</option>
                    @foreach ($equipes as $equipe)
                        <option value="{{ $equipe->id }}">{{ $equipe->nom }}</option>
                    @endforeach
                </flux:select>

                {{-- Équipe extérieur --}}
                <flux:select label="Équipe extérieur" wire:model="equipe_exterieur_id"
                    :disabled="!$isEdit && empty($equipes)">
                    <option value="">-- Choisir --</option>
                    @foreach ($equipes as $equipe)
                        <option value="{{ $equipe->id }}">{{ $equipe->nom }}</option>
                    @endforeach
                </flux:select>
            </div>

            {{-- Arbitre (optionnel) --}}
            <flux:select label="Arbitre" wire:model="arbitre_id">
                <option value="">-- Choisir --</option>

                @foreach ($arbitres as $arbitre)
                    <option value="{{ $arbitre->id }}">{{ $arbitre->nom }}</option>
                @endforeach
            </flux:select>

            {{-- Terrain (optionnel) --}}
            <flux:input type="text" label="Terrain" wire:model="terrain" placeholder="ex: Stade Municipal" />

            {{-- Date planifiée (obligatoire) --}}
            <flux:input type="datetime-local" label="Date planifiée" wire:model="date_planifie" required />

            {{-- Numéro de match (optionnel) --}}
            <flux:input type="text" label="Numéro de match" wire:model="num_match" placeholder="ex: M12" />

            {{-- Messages d'erreur --}}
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
                <flux:button variant="ghost" x-on:click="$flux.modal('modal-fixture').close()">
                    Annuler
                </flux:button>
                <flux:button variant="primary" wire:click="save" wire:loading.attr="disabled">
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
</div>
