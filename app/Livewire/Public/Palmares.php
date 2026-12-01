<?php

namespace App\Livewire\Public;

use App\Models\Distinction;
use App\Models\Tournoi;
use App\Services\PalmaresService;
use App\Support\Seo;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Palmarès : titres et distinctions validés par l'administration, par édition, équipe et joueur (mission §15). */
#[Layout('layouts.public')]
#[Title('Palmarès | Mondialito Sports')]
class Palmares extends Component
{
    #[Url(as: 'q')]
    public string $recherche = '';

    public function render(PalmaresService $palmares)
    {
        Seo::page('Palmarès des tournois Mondialito Sports : champions, finalistes, meilleurs buteurs et distinctions de chaque édition.');
        $q = mb_strtolower(trim($this->recherche));
        $distinctions = Distinction::validees()->whereHas('tournoi', fn ($t) => $t->dansHistorique())
            ->with(['tournoi', 'equipe', 'joueur'])->get()
            ->filter(fn ($d) => $q === '' || str_contains(mb_strtolower($d->equipe?->nom.' '.$d->joueur?->prenom.' '.$d->joueur?->nom.' '.$d->tournoi?->nom), $q));
        $editions = $distinctions->groupBy('tournoi_id')->map(fn ($g) => ['tournoi' => $g->first()->tournoi, 'distinctions' => $g->sortBy('ordre')->values()])
            ->sortByDesc(fn ($e) => $e['tournoi']->date_debut)->values();

        return view('livewire.public.palmares', [
            'editions' => $editions,
            'titrees' => $q === '' ? $palmares->equipesTitrees() : collect(),
            'aucunHistorique' => ! Tournoi::dansHistorique()->exists(),
        ]);
    }
}
