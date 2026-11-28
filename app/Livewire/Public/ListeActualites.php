<?php

namespace App\Livewire\Public;

use App\Models\Actualite;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.public')]

#[Title('Actualités — Mondialito Sports')]
class ListeActualites extends Component
{
    use WithPagination;

    public string $categorie = '';
    public string $recherche = '';

    public function updatedCategorie(): void
    {
        $this->resetPage();
    }

    public function updatedRecherche(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $actualites = Actualite::where('est_publie', true)
            ->when($this->categorie, fn($q) => $q->where('categorie', $this->categorie))
            ->when($this->recherche, fn($q) => $q->where(function ($q) {
                $q->where('titre', 'like', '%' . $this->recherche . '%')
                  ->orWhere('contenu', 'like', '%' . $this->recherche . '%');
            }))
            ->latest('published_at')
            ->paginate(9);

        $categories = Actualite::where('est_publie', true)
            ->whereNotNull('categorie')
            ->distinct()
            ->pluck('categorie');

        \App\Support\Seo::page('Toutes les actualités du football local et des tournois Mondialito Sports : résultats, annonces, coulisses et temps forts.');

        return view('livewire.public.liste-actualites', [
            'actualites' => $actualites,
            'categories' => $categories,
        ]);
    }
}