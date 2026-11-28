<?php

namespace App\Livewire\Public;

use App\Models\Tournoi;
use App\Support\Seo;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Présentation des tournois gérés par Mondialito Sports (qu'ils lui appartiennent ou non). */
#[Layout('layouts.public')]
#[Title('Tournois | Mondialito Sports')]
class Tournois extends Component
{
    public function render()
    {
        // 1. Les compétitions propres à Mondialito Sports, épinglées dans l'administration : toujours affichées.
        $competitions = Tournoi::where('est_epingle', true)->with(['ville', 'typeTournoi', 'champion'])
            ->orderBy('ordre_epingle')->orderBy('nom')->get();

        // 2. Les autres tournois organisés ou gérés par Mondialito Sports (section affichée seulement s'il y en a).
        $organises = Tournoi::publics()->where('est_epingle', false)
            ->with(['ville', 'typeTournoi', 'champion'])
            ->orderByRaw("case statut when 'en_cours' then 0 when 'ouvert' then 1 else 2 end")
            ->latest('date_debut')
            ->get();

        Seo::page('Les tournois gérés par Mondialito Sports en Côte d’Ivoire : présentation, organisateur, parrain, calendrier, résultats et classements.');

        return view('livewire.public.tournois', compact('competitions', 'organises'));
    }
}
