<?php

namespace App\Livewire\Public;

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.public')]
#[Title('À Propos — Mondialito Sports')]
class APropos extends Component
{
    public function render()
    {
        \App\Support\Seo::page('Découvrez Mondialito Sports : notre mission, nos valeurs et notre engagement pour la promotion du sport et l’organisation de tournois en Côte d’Ivoire.');

        return view('livewire.public.apropos');
    }
}