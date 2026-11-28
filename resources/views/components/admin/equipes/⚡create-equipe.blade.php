<?php

use Livewire\Component;
use App\Models\Ville;
use App\Models\Equipe;
use App\Models\Tournoi;
use App\Models\User;
use Livewire\Attributes\On;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\WithFileUploads;
use Flux\Flux;

new class extends Component {
    public $nom;
    public $tournoiId;
    public $villeId;
    public $presidentId;
    public $logo;
    public $equipeId;
    public $isEdit = false;

    public $tournois = [];
    public $villes = [];
    public $presidents = [];

    use WithFileUploads;

    public function mount()
    {
        $this->tournois = Tournoi::all();
        $this->villes = Ville::orderBy('nom')->get();
        $this->presidents = User::all();
    }

    public function resetFields()
    {
        $this->reset(['nom', 'tournoiId', 'villeId', 'presidentId', 'logo', 'equipeId', 'isEdit']);
    }

    #[On('open-modal-equipe')]
    public function ouvrirModal($tournoi = null)
    {
        $this->resetFields();
        $this->tournoiId = $tournoi ?: \App\Support\TournoiCourant::id();   // pré-rempli avec le tournoi en cours de gestion
        $this->isEdit = false;
        Flux::modal('modal-equipe')->show();
    }

    #[On('open-modal-equipe-edit')]
    public function edit($id)
    {
        $this->resetFields();
        $this->isEdit = true;

        $equipe = Equipe::findOrFail($id);
        $this->equipeId = $equipe->id;
        $this->nom = $equipe->nom;
        $this->tournoiId = $equipe->tournoi_id;
        $this->villeId = $equipe->ville_id;
        $this->presidentId = $equipe->president_id;
        $this->logo = $equipe->logo;

        Flux::modal('modal-equipe')->show();
    }

    public function save()
    {
        $this->validate([
            'nom' => 'required|string|max:255',
            'tournoiId' => 'required|exists:tournois,id',
            'villeId' => 'required|exists:villes,id',
            'presidentId' => 'nullable|exists:users,id',
            'logo' => $this->logo instanceof \Livewire\Features\SupportFileUploads\TemporaryUploadedFile ? 'image|max:2048' : 'nullable',
        ], ['logo.image' => 'Le logo doit être une image (JPG, PNG…).', 'logo.max' => 'Le logo ne doit pas dépasser 2 Mo.']);

        if ($this->isEdit) {
            $equipe = Equipe::findOrFail($this->equipeId);

            if ($this->logo instanceof TemporaryUploadedFile) {
                if ($equipe->logo) {
                    Storage::disk('public')->delete($equipe->logo);
                }
                $cheminLogo = $this->logo->store('logos/equipes', 'public');
            } else {
                $cheminLogo = $this->logo;
            }

            $equipe->update([
                'nom' => $this->nom,
                'tournoi_id' => $this->tournoiId,
                'ville_id' => $this->villeId,
                'president_id' => $this->presidentId,
                'logo' => $cheminLogo,
            ]);

            $this->dispatch('equipe-modifiee');
            session()->flash('success', 'Équipe modifiée avec succès');

        } else {
            $cheminLogo = $this->logo instanceof TemporaryUploadedFile
                ? $this->logo->store('logos/equipes', 'public')
                : null;

            Equipe::create([
                'nom' => $this->nom,
                'tournoi_id' => $this->tournoiId,
                'ville_id' => $this->villeId,
                'president_id' => $this->presidentId,
                'logo' => $cheminLogo,
                'statut' => 'en_attente',
            ]);

            $this->dispatch('equipe-creee');
            session()->flash('success', 'Équipe créée avec succès');
        }

        Flux::modal('modal-equipe')->close();
        $this->resetFields();
    }
};
?>

<div>
    <flux:modal name="modal-equipe" class="md:w-[600px]">
        <flux:card class="p-6 space-y-5">

            {{-- Titre --}}
            <div>
                <flux:heading size="lg" class="font-bold">
                    @if ($isEdit)
                        Modification de {{ $nom }}
                    @else
                        Ajouter une équipe
                    @endif
                </flux:heading>
                <flux:text class="text-zinc-400 text-sm">
                    @if ($isEdit)
                        Modification des informations de l'équipe
                    @else
                        Remplissez les informations de la nouvelle équipe
                    @endif
                </flux:text>
            </div>

            {{-- Nom --}}
            <flux:input label="Nom de l'équipe" wire:model="nom" placeholder="ex: Djibril FC" />

            {{-- Tournoi + Ville --}}
            <div class="grid grid-cols-2 gap-4">
                <flux:select label="Tournoi" wire:model="tournoiId">
                    <option value="">-- Choisir --</option>
                    @foreach ($tournois as $tournoi)
                        <option value="{{ $tournoi->id }}">{{ $tournoi->nom }}</option>
                    @endforeach
                </flux:select>

                <flux:select label="Ville" wire:model="villeId">
                    <option value="">-- Choisir --</option>
                    @foreach ($villes as $ville)
                        <option value="{{ $ville->id }}">{{ $ville->nom }}</option>
                    @endforeach
                </flux:select>
            </div>

            {{-- Président --}}
            <flux:select label="Président de l'équipe" wire:model="presidentId">
                <option value="">-- Choisir (optionnel) --</option>
                @foreach ($presidents as $president)
                    <option value="{{ $president->id }}">{{ $president->name }}</option>
                @endforeach
            </flux:select>

            {{-- Logo --}}
            <flux:input type="file" label="Logo de l'équipe" wire:model="logo" accept="image/*" />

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
                <flux:button variant="ghost" x-on:click="$flux.modal('modal-equipe').close()">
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