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
#[Title('Mondialito Sports — Promotion du sport en Côte d’Ivoire')]
class Accueil extends Component
{
    public function render()
    {
        $tournois = Tournoi::whereIn('statut', ['ouvert', 'en_cours', 'termine'])
            ->with(['ville', 'typeTournoi', 'champion'])
            ->withCount(['equipes' => fn ($q) => $q->where('statut', 'approuve')])
            ->orderByRaw("case statut when 'en_cours' then 0 when 'ouvert' then 1 else 2 end")
            ->latest('date_debut')
            ->take(3)
            ->get();

        $enCours = $tournois->firstWhere('statut.value', 'en_cours');

        Seo::page('Mondialito Sports, structure de promotion du sport en Côte d’Ivoire basée à Toumodi : actualités sportives, mise en valeur des talents, accompagnement de projets sportifs et organisation de tournois.');

        return view('livewire.public.accueil', [
            'carousels' => Carousel::where('est_actif', true)->orderBy('ordre')->get(),
            'actualites' => Actualite::publiees()->latest('published_at')->take(5)->get(),
            'tournois' => $tournois,
            'enCours' => $enCours,
        ]);
    }
}
