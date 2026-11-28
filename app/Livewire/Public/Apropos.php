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
        Seo::page('Mondialito Sports, association-média sportive de Côte d’Ivoire fondée par '.config('mondialito.fondateur.nom').' : promouvoir le sport ivoirien, organiser des compétitions structurées, former et valoriser les jeunes talents.');

        return view('livewire.public.apropos');
    }
}
