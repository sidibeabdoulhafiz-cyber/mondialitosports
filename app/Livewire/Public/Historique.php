<?php

namespace App\Livewire\Public;

use App\Models\Distinction;
use App\Models\Tournoi;
use App\Services\PalmaresService;
use App\Support\Seo;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Historique : la mémoire des compétitions terminées, publiées par l'administration (mission §14). */
#[Layout('layouts.public')]
#[Title('Historique des tournois | Mondialito Sports')]
class Historique extends Component
{
    public function render(PalmaresService $palmares)
    {
        Seo::page('Les éditions passées des tournois Mondialito Sports : champions, chiffres et bilans.');
        $tournois = Tournoi::dansHistorique()->with(['ville', 'distinctions' => fn ($q) => $q->validees()->with(['equipe', 'joueur'])])
            ->orderByDesc('date_debut')->get();

        return view('livewire.public.historique', [
            'tournois' => $tournois,
            'chiffres' => $tournois->mapWithKeys(fn ($t) => [$t->id => $palmares->chiffres($t)]),
        ]);
    }
}
