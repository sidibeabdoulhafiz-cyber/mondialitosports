<?php

namespace App\Livewire\Tournoi;

use App\Models\Equipe;
use App\Models\Tournoi;
use App\Support\Seo;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.tournoi')]
#[Title('Équipes — Tournoi Mondialito')]
class Equipes extends Component
{
    public ?int $tournoiId = null;

    public string $recherche = '';

    public function mount(): void
    {
        $this->tournoiId = Tournoi::whereIn('statut', ['en_cours', 'ouvert', 'termine'])
            ->orderByRaw("case statut when 'en_cours' then 0 when 'ouvert' then 1 else 2 end")
            ->latest('date_debut')
            ->value('id');
    }

    public function render()
    {
        // Seules les équipes validées par l'organisation sont publiques.
        $equipes = Equipe::with(['poule', 'joueurs' => fn ($q) => $q->where('est_actif', true)->orderBy('dorsard')->with('poste')])
            ->where('tournoi_id', $this->tournoiId)
            ->where('statut', 'approuve')
            ->when(trim($this->recherche) !== '', fn ($q) => $q->where('nom', 'like', '%'.trim($this->recherche).'%'))
            ->orderBy('nom')
            ->get();

        Seo::page('Les équipes engagées dans le tournoi Mondialito : effectifs, poules et parcours.');

        return view('livewire.tournoi.equipes', compact('equipes'));
    }
}
