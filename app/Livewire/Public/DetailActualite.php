<?php

namespace App\Livewire\Public;

use App\Models\Actualite;
use App\Support\Seo;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.public')]
class DetailActualite extends Component
{
    public Actualite $actualite;

    public function mount(string $slug): void
    {
        $this->actualite = Actualite::publiees()->where('slug', $slug)->firstOrFail();
    }

    public function render()
    {
        $a = $this->actualite;
        $mots = collect($a->liste_mots_cles);

        // « À lire aussi » : d'abord les articles qui partagent un mot-clé ou la catégorie, puis les plus récents.
        $autres = Actualite::publiees()->whereKeyNot($a->id)->latest('published_at')->take(30)->get();
        $autresActualites = $autres->sortByDesc(function ($x) use ($a, $mots) {
            $communs = collect($x->liste_mots_cles)->map(fn ($m) => Str::slug($m))
                ->intersect($mots->map(fn ($m) => Str::slug($m)))->count();

            return $communs * 10 + ($x->categorie && $x->categorie === $a->categorie ? 5 : 0) - $x->published_at?->diffInDays(now()) / 100;
        })->take(3)->values();

        Seo::page($a->extrait, $a->image, 'article');
        Seo::visuel(route('visuels.actualite', [$a->id, 'lien', 'v' => substr(md5((string) $a->updated_at), 0, 8)]));
        Seo::jsonLd(array_filter([
            '@type' => 'NewsArticle',
            'headline' => Str::limit($a->titre, 110),
            'description' => $a->extrait,
            'image' => [Seo::image()],
            'datePublished' => $a->published_at?->toAtomString(),
            'dateModified' => $a->updated_at?->toAtomString(),
            'articleSection' => $a->categorie,
            'keywords' => $mots->implode(', ') ?: null,
            'inLanguage' => 'fr-CI',
            'author' => ['@type' => 'Organization', 'name' => 'Mondialito Sports', 'url' => url('/')],
            'publisher' => ['@type' => 'Organization', 'name' => 'Mondialito Sports', 'logo' => ['@type' => 'ImageObject', 'url' => asset('images/logo-noir.png')]],
            'mainEntityOfPage' => route('actualites.show', $a->slug),
        ]));
        Seo::jsonLd([
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Accueil', 'item' => route('accueil')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Actualités', 'item' => route('actualites')],
                ['@type' => 'ListItem', 'position' => 3, 'name' => $a->titre, 'item' => route('actualites.show', $a->slug)],
            ],
        ]);

        return view('livewire.public.detail-actualite', [
            'autresActualites' => $autresActualites,
        ])->title($a->titre.' | Mondialito Sports');
    }
}
