<?php

namespace App\Livewire\Public;

use App\Models\Actualite;
use App\Support\Seo;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.public')]
class ListeActualites extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $categorie = '';

    #[Url(as: 'q', except: '')]
    public string $recherche = '';

    /** Page « sujet » (/actualites/sujet/{sujet}) : articles partageant un mot-clé. */
    public string $sujet = '';

    public function mount(?string $sujet = null): void
    {
        $this->sujet = Str::slug((string) $sujet);
    }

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
        $libelleSujet = null;
        $idsSujet = null;
        if ($this->sujet !== '') {
            $idsSujet = Actualite::publiees()->whereNotNull('mots_cles')->get(['id', 'mots_cles'])
                ->filter(function ($a) use (&$libelleSujet) {
                    foreach ($a->liste_mots_cles as $m) {
                        if (Str::slug($m) === $this->sujet) {
                            $libelleSujet ??= $m;

                            return true;
                        }
                    }

                    return false;
                })->pluck('id');
            abort_if($idsSujet->isEmpty(), 404);
        }

        $actualites = Actualite::publiees()
            ->when($idsSujet, fn ($q) => $q->whereIn('id', $idsSujet))
            ->when($this->categorie, fn ($q) => $q->where('categorie', $this->categorie))
            ->when(trim($this->recherche) !== '', fn ($q) => $q->where(function ($q) {
                $r = '%'.trim($this->recherche).'%';
                $q->where('titre', 'like', $r)->orWhere('contenu', 'like', $r)->orWhere('mots_cles', 'like', $r);
            }))
            ->latest('published_at')
            ->paginate(9);

        $categories = Actualite::publiees()->whereNotNull('categorie')->distinct()->pluck('categorie');

        if ($libelleSujet) {
            $titre = 'Actualités : '.$libelleSujet.' | Mondialito Sports';
            Seo::page('Toutes les actualités Mondialito Sports sur « '.$libelleSujet.' » : résultats, annonces et temps forts du football à Toumodi et en Côte d’Ivoire.');
        } else {
            $titre = 'Actualités du football à Toumodi | Mondialito Sports';
            Seo::page('Toutes les actualités du football local et des tournois Mondialito Sports : résultats, annonces, coulisses et temps forts.', null, 'website', $this->recherche === '' && $this->categorie === '');
        }

        return view('livewire.public.liste-actualites', [
            'actualites' => $actualites,
            'categories' => $categories,
            'libelleSujet' => $libelleSujet,
        ])->title($titre);
    }
}
