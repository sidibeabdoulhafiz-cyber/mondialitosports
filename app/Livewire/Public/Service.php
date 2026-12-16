<?php

namespace App\Livewire\Public;

use App\Support\PagesServices;
use App\Support\Seo;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Page d'un service (organisation de tournois, couverture médiatique, partenariat). */
#[Layout('layouts.public')]
class Service extends Component
{
    public string $page;

    public function mount(string $page): void
    {
        abort_unless(PagesServices::existe($page), 404);
        $this->page = $page;
    }

    public function render()
    {
        $p = PagesServices::PAGES[$this->page];
        $url = route('services.'.$this->page);

        Seo::page($p['description']);
        Seo::jsonLd(Seo::service($p['court'], $p['description'], $url));
        Seo::jsonLd(Seo::faq($p['faq']));
        Seo::jsonLd(Seo::filAriane(['Accueil' => route('accueil'), $p['court'] => $url]));

        return view('livewire.public.service', [
            'p' => $p,
            'autres' => collect(PagesServices::PAGES)->except($this->page),
        ])->title($p['onglet']);
    }
}
