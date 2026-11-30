<?php

namespace App\Livewire\Compte;

use App\Support\Guide;
use App\Support\Seo;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Accompagnement juste après l'inscription : « Que voulez-vous faire ? », puis les étapes clés
 * (tirées du guide) avec un bouton vers la bonne page à chaque fois.
 */
#[Layout('layouts.public')]
#[Title('Bien démarrer | Mondialito Sports')]
class BienDemarrer extends Component
{
    #[Url(as: 'pour')]
    public string $profil = '';

    public function choisir(string $profil): void
    {
        $this->profil = in_array($profil, ['spectateur', 'president'], true) ? $profil : '';
    }

    public function render()
    {
        Seo::page(indexable: false);
        $actif = \App\Models\Tournoi::actif();

        // Bouton d'action de chaque chapitre : la page où le faire
        $actions = [
            'suivre' => $actif ? [route('tournois.show', $actif), 'Ouvrir le tournoi en cours'] : [route('tournois'), 'Voir les tournois'],
            'billets' => [route('billetterie'), 'Voir la billetterie'],
            'president' => [route('compte'), 'Aller dans Mon espace'],
            'effectif' => [auth()->user()?->peutGererEquipe() ? route('compte.equipes') : route('compte'), 'Mon équipe et licences'],
        ];

        return view('livewire.compte.bien-demarrer', [
            'chapitres' => $this->profil ? Guide::demarrage($this->profil) : [],
            'actions' => $actions,
            'prenom' => \Illuminate\Support\Str::of(auth()->user()->name)->before(' '),
        ]);
    }
}
