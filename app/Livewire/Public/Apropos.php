<?php

namespace App\Livewire\Public;

use App\Support\Seo;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.public')]
#[Title('À propos — Mondialito Sports')]
class Apropos extends Component
{
    public function render()
    {
        Seo::page('Mondialito Sports, média sportif ivoirien fondé par '.config('mondialito.fondateur.nom').' : informer, couvrir les compétitions, valoriser les sportifs et promouvoir toutes les disciplines.');

        return view('livewire.public.apropos');
    }
}
