<?php

use Livewire\Component;
use App\Models\Ville;
use App\Models\Poste;
use App\Models\Joueur;
use App\Models\Equipe;
use App\Models\Tournoi;
use Livewire\Attributes\On;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\WithFileUploads;
use Flux\Flux;

new class extends Component {
    public $postes = [];
    public $villes = [];
    public $equipesTournoiChoisir = [];
    public $Tournois = [];
    public $isEdit;
    public $joueurId;
    public $nom;
    public $prenom;
    public $dateNaiss;
    public $photo;
    public $equipeId;
    public $posteId;
    public $villeId;
    public $dorsard;
    public $tournoiChoisirId;

    use WithFileUploads;

    public function mount()
    {
        $this->postes = Poste::all();
        $this->villes = Ville::orderBy('nom')->get();
        $this->Tournois = Tournoi::all();
        //les equipes du tournoi choisis
        $this->equipesTournoiChoisir = Equipe::where('tournoi_id', $this->tournoiChoisirId)->get();
    }

    //filtrer le select avec que les equipes du tournoi choisis
    public function updatedTournoiChoisirId()
    {
        $this->equipeId = '';
        $this->equipesTournoiChoisir = Equipe::where('tournoi_id', $this->tournoiChoisirId)->get();
    }
    public function resetFields()
    {
        $this->reset(['isEdit', 'nom', 'prenom', 'dateNaiss', 'photo', 'posteId', 'villeId', 'dorsard','tournoiChoisirId','equipeId']);
    }

    #[On('open-modal')]
    public function ouvrirModal()
    {
        $this->resetFields();
        Flux::modal('modal-joueur')->show();
        $this->isEdit = false;
    }

    #[On('open-modal-edit')]
    public function edit($id)
    {
        $this->resetFields();
        Flux::modal('modal-joueur')->show();
        $this->isEdit = true;

        $joueur = Joueur::findOrFail($id);
        //reremplissage du formulaire
        $this->joueurId = $id;
        $this->nom = $joueur->nom;
        $this->prenom = $joueur->prenom;
        $this->dateNaiss = $joueur->date_naissance?->format('Y-m-d');
        $this->posteId = $joueur->poste_id;
        $this->villeId = $joueur->equipe?->ville_id ?? '-';
        $this->dorsard = $joueur->dorsard;
        $this->photo = $joueur->photo;
        $this->tournoiChoisirId = $joueur->equipe->tournoi_id ?? '-';
        $this->equipesTournoiChoisir = Equipe::where('tournoi_id', $this->tournoiChoisirId)->get(); // charger les équipes
        $this->equipeId = $joueur->equipe->id ?? '-';
    }

    public function save()
    {
        $this->validate([
            'nom' => 'required',
            'prenom' => 'required',
            'dateNaiss' => 'required',
            'tournoiChoisirId' => 'required',
            
        ]);

        if ($this->isEdit) {
            $joueur = Joueur::findOrFail($this->joueurId);
            // Vérifions si une nouvelle photo est uploadée
            if ($this->photo instanceof TemporaryUploadedFile) {
                // Supprimer l'ancienne photo si elle existe déjà en base
                if ($joueur?->photo) {
                    Storage::disk('public')->delete($joueur->photo);
                }
                // Stocker la nouvelle photo
                $cheminPhoto = $this->photo->store('photo/joueurs', 'public');
            } else {
                // Garder le chemin existant (aucun nouvel upload)
                $cheminPhoto = $this->photo;
            }

            $joueur->update([
                'nom' => $this->nom,
                'prenom' => $this->prenom,
                'date_naissance' => $this->dateNaiss,
                'poste_id' => $this->posteId,
                'equipe_id' => $this->equipeId,
                'ville_id' => $this->villeId,
                'dorsard' => $this->dorsard,
                'photo' => $cheminPhoto,
            ]);
            $this->dispatch('joueur-modifie');
            session()->flash('success', 'joueur modifié avec succès');
        } else {
            // Ici $cheminPhoto n'existe pas encore → on doit le calculer
            $cheminPhoto = $this->photo instanceof TemporaryUploadedFile ? $this->photo->store('photo/joueurs', 'public') : null;

            Joueur::create([
                'nom' => $this->nom,
                'prenom' => $this->prenom,
                'date_naissance' => $this->dateNaiss,
                'poste_id' => $this->posteId,
                'equipe_id' => $this->equipeId,
                'dorsard' => $this->dorsard,
                'photo' => $cheminPhoto,
                'est_actif' => true,
            ]);
        }

        Flux::modal('modal-joueur')->close();
        $this->resetFields();
    }
};

?>

<div>
    <!-- MODAL -->
    <flux:modal name="modal-joueur" class=" md:w-[600px]">
        <flux:card class="p-6 space-y-5">

            {{-- Titre --}}
            <div>
                <flux:heading size="lg" class="font-bold">
                    @if ($isEdit)
                        Modification du joueur {{ $nom }}
                    @else
                        Ajouter un joueur
                    @endif
                </flux:heading>
                <flux:text class="text-zinc-400 text-sm">
                    @if ($isEdit)
                        Modification des informations du joueur
                    @else
                        Remplissez les informations du nouveau joueur
                    @endif

                </flux:text>
            </div>

            {{-- Nom --}}
            <flux:input label="Nom" wire:model="nom" placeholder="ex: Sidibé" />
            {{-- Prenom --}}
            <flux:input label="Prenom(s)" wire:model="prenom" placeholder="ex: Abdoul Hafiz" />

            <div class="grid grid-cols-2 gap-4">
                {{-- Date de naissance --}}
                <flux:input type="date" label="Date de naissance" wire:model="dateNaiss" />
                {{-- ville --}}
                <flux:select label="Ville" wire:model="villeId">
                    <option value="">-- Choisir --</option>
                    @foreach ($villes as $ville)
                        <option value="{{ $ville->id }}">{{ $ville->nom }}</option>
                    @endforeach
                </flux:select>
            </div>
            {{-- poste + Dossard --}}
            <div class="grid grid-cols-2 gap-4">
                <flux:select label="Poste du joueur" wire:model="posteId">
                    <option value="">-- Choisir --</option>
                    @foreach ($postes as $poste)
                        <option value="{{ $poste->id }}">{{ $poste->nom }}</option>
                    @endforeach
                </flux:select>
                {{-- Dossard --}}
                <flux:input type="number" label="Numero de maillot" wire:model="dorsard" placeholder="ex: 7"
                    max="99" />

            </div>

            <div class="grid grid-cols-2 gap-4">
                {{-- Tournoi --}}
                <flux:select label="Tournoi" wire:model.live="tournoiChoisirId">
                    <option value="">-- Choisir --</option>
                    @foreach ($Tournois as $tournoi)
                        <option value="{{ $tournoi->id }}">{{ $tournoi->nom }}</option>
                    @endforeach
                </flux:select>

                {{-- Équipe (dépend du tournoi) --}}
                <flux:select label="Équipe" wire:model="equipeId" :disabled="empty($equipesTournoiChoisir)">
                    <option value="">-- Choisir --</option>
                    @foreach ($equipesTournoiChoisir as $equipe)
                        <option value="{{ $equipe->id }}">{{ $equipe->nom }}</option>
                    @endforeach
                </flux:select>
            </div>



            {{-- Photo --}}
            <flux:input type="file" label="Photo" wire:model="photo" accept="image/*" />


            {{-- Messages d'erreur --}}
            @if ($errors->any())
                <div
                    class="bg-red-50 dark:bg-red-500/10 border border-red-200
                        dark:border-red-500/20 rounded-lg p-3">
                    <ul class="text-sm text-red-600 dark:text-red-400 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>• {{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Actions --}}
            <div class="flex justify-end gap-3 pt-2">
                <flux:button variant="ghost" x-on:click="$flux.modal('modal-joueur').close()">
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
