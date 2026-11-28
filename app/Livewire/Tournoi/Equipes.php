<?php


namespace App\Livewire\Tournoi;

use App\Models\{Tournoi, Equipe};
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
        $t = Tournoi::where('statut', 'en_cours')->first()
          ?? Tournoi::whereIn('statut', ['en_cours', 'ouvert'])->latest()->first();

        $this->tournoiId = $t?->id;
    }

    public function render()
    {
        $tournois = Tournoi::whereIn('statut', ['en_cours', 'ouvert'])->latest()->get();

        $equipes = Equipe::with(['joueurs'])
            ->when($this->tournoiId, fn($q) => $q->whereHas('tournoi', fn($q2) =>
                $q2->where('tournois.id', $this->tournoiId)
            ))
            ->when($this->recherche, fn($q) => $q->where('nom', 'like', '%' . $this->recherche . '%'))
            ->orderBy('nom')
            ->get();

        \App\Support\Seo::page('Les équipes engagées dans le tournoi Mondialito : effectifs, poules et parcours.');

        return view('livewire.tournoi.equipes', [
            'tournois' => $tournois,
            'equipes'  => $equipes,
        ]);
    }
}
