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
        return view('livewire.public.apropos');
    }
}