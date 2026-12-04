<?php

namespace App\Livewire\Tournoi;

use App\Models\Equipe;
use App\Models\Tournoi;
use App\Support\Seo;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.tournoi')]
class Equipes extends Component
{
    public ?int $tournoiId = null;

    public string $recherche = '';

    public function mount(Tournoi $tournoi): void
    {
        abort_unless($tournoi->estPublic() || auth()->user()?->estAdmin(), 404);
        $this->tournoiId = $tournoi->id;
    }

    public function render()
    {
        // Seules les équipes validées par l'organisation sont publiques.
        $equipes = Equipe::with(['poule', 'club', 'entraineur', 'joueurs' => fn ($q) => $q->where('est_actif', true)->where('inconnu', false)->orderBy('dorsard')->with(['poste', 'sportif'])])
            ->where('tournoi_id', $this->tournoiId)
            ->where('statut', 'approuve')
            ->when(trim($this->recherche) !== '', fn ($q) => $q->where('nom', 'like', '%'.trim($this->recherche).'%'))
            ->orderBy('nom')
            ->get();

        Seo::page('Les équipes engagées dans le tournoi Mondialito : effectifs, poules et parcours.');

        $tournoi = Tournoi::find($this->tournoiId);

        return view('livewire.tournoi.equipes', compact('equipes', 'tournoi'))
            ->title('Équipes | '.$tournoi->nom)->layoutData(['tournoi' => $tournoi]);
    }
}
