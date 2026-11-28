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
            ->latest('date_debut')
            ->get();

        Seo::page('Les tournois organisés et accompagnés par Mondialito Sports en Côte d’Ivoire : Mondialito Toumodi, KO Mondialito, Veteran League, challenges partenaires. Calendrier, résultats, classements et inscriptions.');

        return view('livewire.public.tournois', [
            'enCours' => $tous->where('statut.value', 'en_cours'),
            'ouverts' => $tous->where('statut.value', 'ouvert'),
            'termines' => $tous->where('statut.value', 'termine'),
        ]);
    }
}
