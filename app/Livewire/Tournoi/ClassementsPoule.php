<?php

namespace App\Livewire\Tournoi;

use App\Models\Tournoi;
use App\Support\Seo;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.tournoi')]
#[Title('Classements — Tournoi Mondialito')]
class ClassementsPoule extends Component
{
    #[Url(as: 'tournoi', except: null)]
    public ?int $tournoiId = null;

    public function mount(): void
    {
        if (! $this->tournoiId || ! Tournoi::whereKey($this->tournoiId)->whereIn('statut', ['en_cours', 'ouvert', 'termine'])->exists()) {
            $this->tournoiId = Tournoi::whereIn('statut', ['en_cours', 'ouvert', 'termine'])
                ->orderByRaw("case statut when 'en_cours' then 0 when 'ouvert' then 1 else 2 end")
                ->latest('date_debut')
                ->value('id');
        }
    }

    public function selectionnerTournoi(int $id): void
    {
        if (Tournoi::whereKey($id)->whereIn('statut', ['en_cours', 'ouvert', 'termine'])->exists()) {
            $this->tournoiId = $id;
        }
    }

    public function render()
    {
        $tournois = Tournoi::whereIn('statut', ['en_cours', 'ouvert', 'termine'])->latest('date_debut')->get(['id', 'nom']);

        $tournoi = $this->tournoiId
            ? Tournoi::with([
                'poules' => fn ($q) => $q->orderBy('nom'),
                'poules.classements' => fn ($q) => $q->orderByDesc('points')->orderByDesc('difference_but')->orderByDesc('but_marque'),
                'poules.classements.equipe',
            ])->find($this->tournoiId)
            : null;

        Seo::page('Classements des poules du tournoi Mondialito, mis à jour après chaque match : points, buts marqués, différence de buts.');

        return view('livewire.tournoi.classements-poule', compact('tournois', 'tournoi'));
    }
}
