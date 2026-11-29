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
        'conditions' => ['Conditions générales d’utilisation', 'Les règles d’utilisation du site Mondialito Sports : compte, rôles, paiements Wave, billets, licences et votes.'],
        'cookies' => ['Politique de cookies', 'Les cookies et le stockage utilisés par Mondialito Sports : uniquement ceux nécessaires au fonctionnement du site.'],
    ];

    public string $page;

    public function mount(): void
    {
        $this->page = (string) request()->route()->defaults['page'];
        abort_unless(isset(self::PAGES[$this->page]), 404);
    }

    public function render()
    {
        [$titre, $description] = self::PAGES[$this->page];
        Seo::page($description);

        return view('livewire.public.page-legale', [
            'titre' => $titre,
            'c' => config('mondialito'),
            'majLe' => '1er décembre 2026',
        ])->title($titre.' | Mondialito Sports');
    }
}
