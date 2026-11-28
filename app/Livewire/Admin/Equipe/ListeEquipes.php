<?php

namespace App\Livewire\Admin\Equipe;

use App\Models\Equipe;
use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\WithPagination;
use UnitEnum;

#[Layout('layouts::app')]

class ListeEquipes extends Component
{
    use WithPagination;

    protected $paginationTheme = 'tailwind';

    public string $statut = '';
    public ?string $nom = null;

    public function updatedStatut()
    {
        $this->resetPage();
    }

    public function supprimer(Equipe $equipe)
    {
        $equipe->delete();

        session()->flash('success', 'Équipe supprimée');
        //revenir a la page 1 si la presente page est vide apres suppression
        if ($this->page > $this->getPageCount()) {
            $this->resetPage();
        }
    }

    public function ouvreModalCreation()
    {
        $this->dispatch('open-modal-equipe');
    }

    public function edit($id)
    {
        $this->dispatch('open-modal-equipe-edit', id: $id);
    }
    #[On('approbation-demande')]
    public function changerStatut(int $id, string $statut)
    {
        $equipe = Equipe::findOrFail($id);

        if ($equipe->statut->value === $statut) {
            session()->flash('warning', 'Statut déjà actif');
        } else {
            $equipe->changerStatut($statut);
            session()->flash('success', 'Statut de l\'Équipe modifié avec succès');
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
        $equipes = Equipe::with(['tournoi', 'ville', 'userPresident']) // adapte le nom ici
            ->when($this->statut !== '', fn($q) => $q->where('statut', $this->statut))
            ->latest()
            ->paginate(10);

        return view('livewire.admin.equipe.liste-equipe', compact('equipes'));
    }
}
