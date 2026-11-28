<?php

namespace App\Livewire\Public;

use App\Models\{Tournoi, Actualite};
use App\Models\Carousel;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.public')]
#[Title('Mondialito Sports — Tournois de football à Toumodi, Côte d’Ivoire')]
class Accueil extends Component
{
    public function render()
    {
        \App\Support\Seo::page('Mondialito Sports, association de promotion du sport à Toumodi (Côte d’Ivoire) : organisation de tournois, calendrier des matchs, résultats, classements et actualités du football local.');

        return view('livewire.public.accueil', [

            // Slides du carousel hero
            'carousels' => Carousel::where('est_actif', true)
                            ->orderBy('ordre')
                            ->get(),

            // 6 dernières actualités publiées (vie du club)
            'actualites' => Actualite::where('est_publie', true)
                            ->latest('published_at')
                            ->take(6)
                            ->get(),

            // présentation uniquement
            'tournois' => Tournoi::whereIn('statut', ['ouvert', 'en_cours', 'termine'])
                            ->orderByRaw("case statut when 'en_cours' then 0 when 'ouvert' then 1 else 2 end")
                            ->latest('date_debut')
                            ->withCount('equipes')
                            ->take(3)
                            ->get(),
        ]);
    }
}