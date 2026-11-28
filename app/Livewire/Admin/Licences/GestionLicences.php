<?php

namespace App\Livewire\Admin\Licences;

use App\Enums\StatutLicence;
use App\Models\Licence;
use App\Models\Tournoi;
use Flux\Flux;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::app')]
#[Title('Licences')]
class GestionLicences extends Component
{
    use WithPagination;

    #[Url]
    public ?int $tournoi = null;

    #[Url]
    public string $recherche = '';

    public function mount(): void
    {
        $this->tournoi ??= Tournoi::actif()?->id;
    }

    public function updated(): void
    {
        $this->resetPage();
    }

    public function generer(): void
    {
        $t = Tournoi::findOrFail($this->tournoi);
        $n = Licence::genererPourTournoi($t);
        Flux::toast(variant: $n ? 'success' : 'warning', text: $n
            ? $n.' licence'.($n > 1 ? 's créées' : ' créée').' pour les joueurs des équipes inscrites.'
            : 'Tous les joueurs des équipes inscrites ont déjà leur licence.');
    }

    public function changerStatut(int $id, string $statut): void
    {
        $l = Licence::findOrFail($id);
        $l->update(['statut' => StatutLicence::from($statut)]);
        Flux::toast(text: 'Licence '.$l->numero_licence.' : '.['active' => 'réactivée', 'suspendu' => 'suspendue', 'expire' => 'expirée'][$statut].'.');
    }

    public function render()
    {
        $r = trim($this->recherche);

        return view('livewire.admin.licences.gestion-licences', [
            'tournois' => Tournoi::orderByDesc('date_debut')->get(['id', 'nom']),
            'licences' => Licence::with(['joueur', 'equipe'])
                ->when($this->tournoi, fn ($q) => $q->where('tournoi_id', $this->tournoi))
                ->when($r !== '', fn ($q) => $q->where(fn ($q) => $q->where('numero_licence', 'like', "%$r%")
                    ->orWhereHas('joueur', fn ($j) => $j->where('nom', 'like', "%$r%")->orWhere('prenom', 'like', "%$r%"))
                    ->orWhereHas('equipe', fn ($e) => $e->where('nom', 'like', "%$r%"))))
                ->orderBy('equipe_id')->latest('id')->paginate(30),
        ]);
    }
}
