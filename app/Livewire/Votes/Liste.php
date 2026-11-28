<?php

namespace App\Livewire\Votes;

use App\Models\Vote;
use App\Support\Seo;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.public')]
#[Title('Votes et distinctions | Mondialito Sports')]
class Liste extends Component
{
    public function render()
    {
        Seo::page('Votez pour vos joueurs et équipes préférés : meilleur joueur, meilleur buteur, fair-play… Les distinctions des tournois gérés par Mondialito Sports.');

        $votes = Vote::publies()->with('tournoi')->withCount('candidats')->latest('debut_at')->latest('id')->get();

        return view('livewire.votes.liste', [
            'ouverts' => $votes->filter(fn ($v) => $v->etat() !== 'clos'),
            'clos' => $votes->filter(fn ($v) => $v->etat() === 'clos'),
        ]);
    }
}
