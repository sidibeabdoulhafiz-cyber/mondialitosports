<?php

namespace App\Livewire\Carrieres;

use App\Models\Club;
use App\Models\Entraineur;
use App\Models\Sportif;
use App\Models\User;
use App\Support\Seo;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Statistiques : chercher un joueur, une équipe, un président ou un entraîneur et ouvrir sa carrière. */
#[Layout('layouts.public')]
#[Title('Statistiques et carrières | Mondialito Sports')]
class Annuaire extends Component
{
    #[Url(as: 'q')]
    public string $recherche = '';

    #[Url(as: 'voir')]
    public string $onglet = 'joueurs';

    public function render()
    {
        Seo::page('Carrières des joueurs, bilans des équipes, présidents et entraîneurs des tournois Mondialito Sports.');
        $q = trim($this->recherche);
        $public = fn ($t) => $t->publics();
        $mots = fn ($query, array $colonnes) => $q === '' ? $query : $query->where(function ($w) use ($q, $colonnes) {
            foreach (preg_split('/\s+/', $q) as $mot) {
                $w->where(fn ($x) => collect($colonnes)->each(fn ($c) => $x->orWhere($c, 'like', '%'.$mot.'%')));
            }
        });

        $resultats = match ($this->onglet) {
            'equipes' => $mots(Club::whereHas('equipes.tournoi', $public)->withCount(['equipes' => fn ($e) => $e->whereHas('tournoi', $public)]), ['nom'])
                ->orderBy('nom')->limit(60)->get(),
            'presidents' => $mots(User::whereHas('equipesPresidees.tournoi', $public)->withCount(['equipesPresidees' => fn ($e) => $e->whereHas('tournoi', $public)]), ['name'])
                ->orderBy('name')->limit(60)->get(['id', 'name']),
            'entraineurs' => $mots(Entraineur::whereHas('equipes.tournoi', $public)->withCount(['equipes' => fn ($e) => $e->whereHas('tournoi', $public)]), ['nom', 'prenom'])
                ->orderBy('nom')->limit(60)->get(),
            default => $mots(Sportif::whereHas('joueurs.equipe.tournoi', $public)->withCount(['joueurs' => fn ($j) => $j->whereHas('equipe.tournoi', $public)]), ['nom', 'prenom'])
                ->orderBy('nom')->orderBy('prenom')->limit(60)->get(),
        };

        return view('livewire.carrieres.annuaire', ['resultats' => $resultats]);
    }
}
