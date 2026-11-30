<?php

namespace App\Livewire\Public;

use App\Support\Guide;
use App\Support\Seo;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Guide d'utilisation : chapitres en étapes, filtrables par profil (supporter / président), téléchargeable en PDF. */
#[Layout('layouts.public')]
#[Title('Guide d’utilisation | Mondialito Sports')]
class GuideUtilisation extends Component
{
    #[Url(as: 'pour', except: 'tous')]
    public string $profil = 'tous';

    public function render()
    {
        if (! in_array($this->profil, ['tous', 'spectateur', 'president'], true)) {
            $this->profil = 'tous';
        }
        Seo::page('Le guide pour bien utiliser Mondialito Sports : suivre les matchs en direct, acheter vos billets, voter, inscrire et gérer votre équipe.');

        return view('livewire.public.guide', ['chapitres' => Guide::pour($this->profil)]);
    }
}
