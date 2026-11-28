<?php

namespace App\Livewire\Public;

use App\Models\Tournoi;
use App\Support\Seo;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Présentation des tournois gérés par Mondialito Sports (qu'ils lui appartiennent ou non). */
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

        Seo::page('Les tournois gérés par Mondialito Sports en Côte d’Ivoire : présentation, organisateur, parrain, calendrier, résultats et classements.');

        return view('livewire.public.tournois', [
            'tournois' => $tous,
        ]);
    }
}
