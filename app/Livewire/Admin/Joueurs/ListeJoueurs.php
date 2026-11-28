<?php

namespace App\Livewire\Admin\Joueurs;

use App\Models\Equipe;
use App\Models\Joueur;
use App\Models\Tournoi;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;


class ListeJoueurs extends Component
{

    use WithPagination;
    public $tournois = [];
    public $equipes = [];
    public $tournoi_id = '';
    public $equipe_id = '';
    public $recherche = '';
    public $joueurId = '';




    public function mount()
    {
        $this->tournois = Tournoi::orderByDesc('date_debut')->get();
        $this->tournoi_id = \App\Support\TournoiCourant::id();
        $this->equipes = $this->tournoi_id ? Equipe::where('tournoi_id', $this->tournoi_id)->orderBy('nom')->get() : [];
    }


    public function voir(int $id): void
    {
        $this->redirectRoute('admin.joueur.detail', ['joueur' => $id], navigate: true);
    }


    
    public function ouvrirModal()
    {
        $this->dispatch('open-modal');
    }
    
    public function ouvrirModalEdit(int $joueurId)
    {
        $this->dispatch('open-modal-edit', id: $joueurId);
    }

    public function updatedTournoiId()
    {
        $this->equipe_id = '';
        \App\Support\TournoiCourant::definir((int) $this->tournoi_id);
        $this->equipes = Equipe::where('tournoi_id', $this->tournoi_id)->orderBy('nom')->get();
        $this->resetPage();
    }

    public function updatedEquipeId()
    {
        $this->resetPage();
    }

    public function updatedRecherche()
    {
        $this->resetPage();
    }

    public function supprimer(Joueur $joueur)
    {
        $joueur->delete();
    }

    #[On('joueur-modifie')]
    public function render()
    {

        $joueurs = Joueur::query()
            ->when($this->equipe_id, fn($q) => $q->where('equipe_id', $this->equipe_id))   // filtre equipe
            ->when(
                $this->recherche,
                fn($q) => $q->where(function ($sub) {
                    $sub->where('nom', 'like', "%{$this->recherche}%")
                        ->orWhere('prenom', 'like', "%{$this->recherche}%")
                        ->orWhere('dorsard', 'like', "%{$this->recherche}%");
                })
            )
            ->when($this->tournoi_id, fn($q) => $q->whereHas('equipe', fn($e) => $e->where('tournoi_id', $this->tournoi_id)))
            ->with('equipe', 'poste')
            ->paginate(10);
        return view('livewire.admin.joueurs.liste-joueurs', compact(['joueurs',]));
    }
}
