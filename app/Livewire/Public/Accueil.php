<?php

namespace App\Livewire\Public;

use App\Models\{Tournoi, Actualite};
use App\Models\Carousel;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.public')]
#[Title('Mondialito Sports — CI')]
class Accueil extends Component
{
    public function render()
    {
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
            'tournois' => Tournoi::whereIn('statut', ['brouillon'])
                            ->withCount('equipes')
                            ->take(3)
                            ->get(),
        ]);
    }
}