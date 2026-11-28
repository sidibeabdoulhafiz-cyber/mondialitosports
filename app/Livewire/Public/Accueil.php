<?php

namespace App\Livewire\Public;

use App\Models\Actualite;
use App\Models\Carousel;
use App\Models\Tournoi;
use App\Support\Seo;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.public')]
#[Title('Mondialito Sports — Le média qui fait vivre le sport')]
class Accueil extends Component
{
    public function render()
    {
        // Tournoi « en cours » ou « inscriptions ouvertes » : sinon, ni bandeau ni scores sur l'accueil.
        $actif = Tournoi::actif()?->load('ville')->loadCount(['equipes' => fn ($q) => $q->where('statut', 'approuve')]);

        Seo::page('Mondialito Sports, le média qui fait vivre le sport : actualité sportive en Côte d’Ivoire, en Afrique et dans le monde, couverture des compétitions et valorisation des sportifs.');

        return view('livewire.public.accueil', [
            // Carrousel : visuels de l'administration + actualités marquées « à la une » (jamais automatiquement)
            'carousels' => Carousel::where('est_actif', true)->orderBy('ordre')->get(),
            'aLaUne' => Actualite::publiees()->where('a_la_une', true)->latest('published_at')->take(5)->get(),
            'actualites' => Actualite::publiees()->latest('published_at')->take(8)->get(),
            'competitions' => Tournoi::where('est_epingle', true)->with(['ville', 'typeTournoi', 'champion'])
                ->orderBy('ordre_epingle')->orderBy('nom')->get(),
            'actif' => $actif,
        ]);
    }
}
