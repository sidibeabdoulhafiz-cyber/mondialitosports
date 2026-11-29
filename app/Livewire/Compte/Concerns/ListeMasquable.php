<?php

namespace App\Livewire\Compte\Concerns;

use App\Models\ElementMasque;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

/**
 * Listes de l'espace utilisateur : recherche, éléments cachés (masquer / réafficher), pagination.
 * La page fournit TYPE et appartient() (l'élément est-il bien à cet utilisateur ?).
 */
trait ListeMasquable
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $recherche = '';

    #[Url(as: 'caches', except: false)]
    public bool $voirMasques = false;

    abstract protected function appartient(int $id): bool;

    public function updatedRecherche(): void
    {
        $this->resetPage();
    }

    public function updatedVoirMasques(): void
    {
        $this->resetPage();
    }

    public function masquer(int $id): void
    {
        abort_unless($this->appartient($id), 404);
        ElementMasque::firstOrCreate(['user_id' => auth()->id(), 'type' => static::TYPE, 'element_id' => $id]);
        $this->dispatch('ms-annonce', message: 'Élément caché. Retrouvez-le avec « Afficher les éléments cachés ».');
    }

    public function reafficher(int $id): void
    {
        ElementMasque::where(['user_id' => auth()->id(), 'type' => static::TYPE, 'element_id' => $id])->delete();
    }

    public function toutReafficher(): void
    {
        ElementMasque::where(['user_id' => auth()->id(), 'type' => static::TYPE])->delete();
        $this->voirMasques = false;
    }

    protected function idsMasques(): array
    {
        return ElementMasque::ids((int) auth()->id(), static::TYPE);
    }

    /** Recherche insensible aux accents et majuscules sur la liste de colonnes donnée. */
    protected function termes(): array
    {
        return array_values(array_filter(preg_split('/\s+/', trim(mb_substr($this->recherche, 0, 80)))));
    }
}
