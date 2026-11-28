<?php

namespace App\Livewire\Admin\Actualites;

use Livewire\Component;
use Livewire\WithPagination;
use Livewire\WithFileUploads;
use App\Models\Actualite;
use Illuminate\Support\Str;

class GestionActualites extends Component
{
    use WithPagination, WithFileUploads;

    public $search = '';

    // Champs du formulaire
    public $actualite_id;
    public $titre;
    public $slug;
    public $contenu;
    public $image;
    public $newImage;
    public $est_publie = 0;
    public $categorie;
    public $resume;
    public $mots_cles;

    public $isEdit = false;

    protected $paginationTheme = 'tailwind';

    protected function rules(): array
    {
        return [
            'titre'    => 'required|min:3',
            'contenu'  => 'required',
            'newImage' => 'nullable|image|max:2048',
            'categorie'=> 'nullable|string|max:100',
            'resume'   => 'nullable|string|max:300',
            'mots_cles'=> 'nullable|string|max:255',
        ];
    }

    protected $messages = [
        'titre.required'   => 'Le titre est obligatoire.',
        'titre.min'        => 'Le titre doit contenir au moins 3 caractères.',
        'contenu.required' => 'Le contenu est obligatoire.',
        'newImage.image'   => 'Le fichier doit être une image.',
        'newImage.max'     => 'L\'image ne doit pas dépasser 2 Mo.',
    ];

    public function updatedTitre(): void
    {
        $this->slug = Str::slug($this->titre);
    }

    public function resetForm(): void
    {
        $this->reset([
            'actualite_id',
            'titre',
            'slug',
            'contenu',
            'image',
            'newImage',
            'est_publie',
            'categorie',
            'resume',
            'mots_cles',
            'isEdit',
        ]);
        $this->est_publie = 0;
        $this->resetValidation();
    }

    public function openCreate(): void
    {
        $this->resetForm();
        $this->dispatch('open-modal', name: 'modal-actualite');
    }

    public function store(): void
    {
        $this->validate();

        $path = $this->newImage
            ? $this->newImage->store('actualites', 'public')
            : null;

        Actualite::create([
            'titre'        => $this->titre,
            'slug'         => $this->slug ?? Str::slug($this->titre),
            'contenu'      => $this->contenu,
            'image'        => $path,
            'est_publie'   => $this->est_publie,
            'categorie'    => $this->categorie,
            'resume'       => $this->resume,
            'mots_cles'    => $this->mots_cles,
            'user_id'      => auth()->id(),
            'published_at' => $this->est_publie ? now() : null,
        ]);

        $this->resetForm();
        $this->dispatch('close-modal', name: 'modal-actualite');
        session()->flash('success', 'Actualité créée avec succès.');
    }

    public function edit(int $id): void
    {
        $actu = Actualite::findOrFail($id);

        $this->actualite_id = $actu->id;
        $this->titre        = $actu->titre;
        $this->slug         = $actu->slug;
        $this->contenu      = $actu->contenu;
        $this->image        = $actu->image;
        $this->est_publie   = $actu->est_publie;
        $this->categorie    = $actu->categorie;
        $this->resume       = $actu->resume;
        $this->mots_cles    = $actu->mots_cles;
        $this->isEdit       = true;

        $this->dispatch('open-modal', name: 'modal-actualite');
    }

    public function update(): void
    {
        $this->validate();

        $actu = Actualite::findOrFail($this->actualite_id);

        $path = $this->image;

        if ($this->newImage) {
            $path = $this->newImage->store('actualites', 'public');
        }

        $actu->update([
            'titre'        => $this->titre,
            'slug'         => $this->slug,
            'contenu'      => $this->contenu,
            'image'        => $path,
            'est_publie'   => $this->est_publie,
            'categorie'    => $this->categorie,
            'resume'       => $this->resume,
            'mots_cles'    => $this->mots_cles,
            'published_at' => $this->est_publie && !$actu->published_at ? now() : $actu->published_at,
        ]);

        $this->resetForm();
        $this->dispatch('close-modal', name: 'modal-actualite');
        session()->flash('success', 'Actualité mise à jour avec succès.');
    }

    public function delete(int $id): void
    {
        Actualite::findOrFail($id)->delete();
        session()->flash('success', 'Actualité supprimée avec succès.');
    }

    public function render()
    {
        $actualites = Actualite::where('titre', 'like', "%{$this->search}%")
            ->latest()
            ->paginate(10);

        return view('livewire.admin.actualites.gestion-actualites', [
            'actualites' => $actualites,
        ]);
    }
}