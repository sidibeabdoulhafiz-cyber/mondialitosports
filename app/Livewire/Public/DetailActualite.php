<?php

namespace App\Livewire\Public;

use App\Models\Actualite;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.public')]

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

        return view('livewire.public.detail-actualite', [
            'autresActualites' => $autresActualites,
        ]);
    }

    // Titre dynamique — appelé automatiquement par Livewire 3
    public function getTitle(): string
    {
        return $this->actualite->titre . ' — Mondialito Sports';
    }
}
