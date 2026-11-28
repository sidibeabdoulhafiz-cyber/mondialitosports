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
#[Title('Mondialito Sports — Tournois de football à Toumodi, Côte d’Ivoire')]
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

        Seo::page('Mondialito Sports, association de promotion du sport à Toumodi (Côte d’Ivoire) : organisation de tournois, calendrier des matchs, résultats, classements et actualités du football local.');

        return view('livewire.public.accueil', [
            'carousels' => Carousel::where('est_actif', true)->orderBy('ordre')->get(),
            'actualites' => Actualite::where('est_publie', true)->latest('published_at')->take(5)->get(),
            'tournois' => $tournois,
            'enCours' => $enCours,
        ]);
    }
}
