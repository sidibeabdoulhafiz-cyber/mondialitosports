<?php

namespace App\Livewire\Public;

use App\Support\Seo;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.public')]
#[Title('À propos | Mondialito Sports')]
class Apropos extends Component
{
    public function render()
    {
        Seo::page(Seo::IDENTITE);

        return view('livewire.public.apropos');
    }
}
