<?php

namespace App\Livewire\Public;

use App\Models\Tournoi;
use App\Support\Seo;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Tous les tournois publics : ceux de Mondialito Sports et ceux qu'elle accompagne pour d'autres organisateurs. */
#[Layout('layouts.public')]
#[Title('Tournois — Mondialito Sports')]
class Tournois extends Component
{
    public function render()
    {
        $tous = Tournoi::whereIn('statut', ['en_cours', 'ouvert', 'termine'])
            ->with(['ville', 'typeTournoi', 'champion'])
            ->withCount(['equipes' => fn ($q) => $q->where('statut', 'approuve')])
            ->orderByRaw("case statut when 'en_cours' then 0 when 'ouvert' then 1 else 2 end")
            ->latest('date_debut')
            ->get();

        Seo::page('Les tournois organisés et accompagnés par Mondialito Sports en Côte d’Ivoire : Mondialito Toumodi, KO Mondialito, Veteran League, challenges partenaires. Calendrier, résultats, classements et inscriptions.');

        return view('livewire.public.tournois', [
            'tournois' => $tous,
        ]);
    }
}
