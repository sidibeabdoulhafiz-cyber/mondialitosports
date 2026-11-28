<?php

namespace App\Livewire\Public;

use App\Models\Actualite;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.public')]

class DetailActualite extends Component
{
    public Actualite $actualite;

    public function mount(string $slug): void
    {
        $this->actualite = Actualite::where('slug', $slug)
            ->where('est_publie', true)
            ->firstOrFail();
    }

    public function render()
    {
        $autresActualites = Actualite::where('est_publie', true)
            ->where('id', '!=', $this->actualite->id)
            ->latest('published_at')
            ->take(3)
            ->get();

        $a = $this->actualite;
        \App\Support\Seo::page($a->contenu, $a->image, 'article');
        \App\Support\Seo::jsonLd([
            '@type' => 'NewsArticle',
            'headline' => \Illuminate\Support\Str::limit($a->titre, 110),
            'image' => [\App\Support\Seo::image()],
            'datePublished' => $a->published_at?->toAtomString(),
            'dateModified' => $a->updated_at?->toAtomString(),
            'publisher' => ['@type' => 'Organization', 'name' => 'Mondialito Sports', 'logo' => ['@type' => 'ImageObject', 'url' => asset('images/logo-noir.png')]],
            'mainEntityOfPage' => route('actualites.show', $a->slug),
        ]);

        return view('livewire.public.detail-actualite', [
            'autresActualites' => $autresActualites,
        ])->title($a->titre.' — Mondialito Sports');
    }

}
