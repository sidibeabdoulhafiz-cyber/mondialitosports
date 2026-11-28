<?php

namespace App\Livewire\Admin\Equipe;

use App\Models\Equipe;
use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\WithPagination;
use UnitEnum;

#[Layout('layouts::app')]
#[\Livewire\Attributes\Title('Équipes')]

class ListeEquipes extends Component
{
    use WithPagination;

    protected $paginationTheme = 'tailwind';

    public string $statut = '';
    public ?string $nom = null;
    public $tournoi_id = '';
    public string $recherche = '';

    public function mount(): void
    {
        $this->tournoi_id = \App\Support\TournoiCourant::id();
        if (request()->boolean('creer')) {
            $this->ouvreModalCreation();
        }
    }

    public function updatedTournoiId(): void
    {
        \App\Support\TournoiCourant::definir((int) $this->tournoi_id);
        $this->resetPage();
    }

    public function updatedRecherche(): void
    {
        $this->resetPage();
    }

    public function filtrer(string $statut): void
    {
        $this->statut = in_array($statut, ['', 'en_attente', 'approuve', 'rejete'], true) ? $statut : '';
        $this->resetPage();
    }

    public function updatedStatut()
    {
        $this->resetPage();
    }

    public function supprimer(Equipe $equipe)
    {
        if ($equipe->fixturesDomicile()->exists() || $equipe->fixturesExterieur()->exists()) {
            \Flux\Flux::toast(variant: 'danger', text: 'Cette équipe a déjà des matchs : elle ne peut pas être supprimée. Refusez-la plutôt.');

            return;
        }
        $equipe->delete();
        \Flux\Flux::toast(text: 'Équipe supprimée.');
        //revenir a la page 1 si la presente page est vide apres suppression
        if ($this->page > $this->getPageCount()) {
            $this->resetPage();
        }
    }

    public function ouvreModalCreation()
    {
        $this->dispatch('open-modal-equipe', tournoi: $this->tournoi_id ?: null);
    }

    public function edit($id)
    {
        $this->dispatch('open-modal-equipe-edit', id: $id);
    }
    #[On('approbation-demande')]
    public function changerStatut(int $id, string $statut)
    {
        $equipe = Equipe::findOrFail($id);

        if ($equipe->statut->value !== $statut) {
            $equipe->changerStatut($statut);
            \Flux\Flux::toast(variant: 'success', text: $equipe->nom.' : '.['approuve' => 'inscrite', 'en_attente' => 'remise en attente', 'rejete' => 'refusée'][$statut].'.');
        }
        $this->dispatch('modification-effectue');
    }


    public function voir(int $id): void
    {
        $this->redirectRoute('admin.equipe.detail', ['equipe' => $id], navigate: true);
    }

    public function getColorStatut(string $statut): string
    {
        return match ($statut) {
            'approuve' => 'green',
            'en_attente' => 'yellow',
            'rejete' => 'red',
            default => 'red',
        };
    }
    #[On('modification-effectue')]
    public function render()
    {
        $base = Equipe::when($this->tournoi_id, fn ($q) => $q->where('tournoi_id', $this->tournoi_id));
        $r = trim($this->recherche);
        $equipes = (clone $base)->with(['tournoi', 'ville', 'userPresident', 'poule', 'paiements'])->withCount('joueurs')
            ->when($this->statut !== '', fn ($q) => $q->where('statut', $this->statut))
            ->when($r !== '', fn ($q) => $q->where('nom', 'like', "%$r%"))
            ->orderByRaw("case statut when 'en_attente' then 0 when 'approuve' then 1 else 2 end")
            ->orderBy('nom')
            ->paginate(25);

        return view('livewire.admin.equipe.liste-equipe', [
            'equipes' => $equipes,
            'compteurs' => (clone $base)->selectRaw('statut, count(*) as n')->groupBy('statut')->pluck('n', 'statut'),
            'tournois' => \App\Models\Tournoi::orderByDesc('date_debut')->get(['id', 'nom']),
        ]);
    }
}
