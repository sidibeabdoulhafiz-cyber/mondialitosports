<?php

namespace App\Livewire\Public;

use App\Support\Seo;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Pages légales : politique de confidentialité, conditions d'utilisation, politique de cookies. */
#[Layout('layouts.public')]
class PageLegale extends Component
{
    public const PAGES = [
        'confidentialite' => ['Politique de confidentialité', 'Quelles données Mondialito Sports collecte, pourquoi, combien de temps et comment exercer vos droits.'],
        'conditions' => ['Conditions générales d’utilisation', 'Les règles d’utilisation du site Mondialito Sports : compte, rôles, paiements, billets, licences et votes.'],
        'cookies' => ['Politique de cookies', 'Les petits fichiers enregistrés par le site dans votre navigateur : uniquement ceux nécessaires à son fonctionnement.'],
    ];

    public string $page;

    public function mount(): void
    {
        $this->page = (string) request()->route()->defaults['page'];
        abort_unless(isset(self::PAGES[$this->page]), 404);
    }

    public function render()
    {
        [, $description] = self::PAGES[$this->page];
        Seo::page($description);
        $p = \App\Models\PageLegale::trouver($this->page);

        return view('livewire.public.page-legale', [
            'titre' => $p->titre,
            'contenu' => $p->contenuAffiche(),
            'majLe' => ($p->updated_at ?? now())->translatedFormat('j F Y'),
        ])->title($p->titre.' | Mondialito Sports');
    }
}
