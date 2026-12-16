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
        Seo::jsonLd([
            '@type' => 'Service',
            'name' => $p['court'],
            'serviceType' => $p['court'],
            'description' => $p['description'],
            'url' => $url,
            'areaServed' => ['@type' => 'Country', 'name' => 'Côte d’Ivoire'],
            'provider' => ['@type' => 'SportsOrganization', 'name' => Seo::SITE, 'url' => route('accueil')],
        ]);
        Seo::jsonLd([
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn ($q) => [
                '@type' => 'Question', 'name' => $q[0],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $q[1]],
            ], $p['faq']),
        ]);
        Seo::jsonLd([
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Accueil', 'item' => route('accueil')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => $p['court'], 'item' => $url],
            ],
        ]);

        return view('livewire.public.service', [
            'p' => $p,
            'autres' => collect(PagesServices::PAGES)->except($this->page),
        ])->title($p['onglet']);
    }
}
