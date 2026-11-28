<?php

namespace App\Livewire\Admin\Carousel;

use App\Models\Carousel;
use Flux\Flux;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
 
class GestionCarousel extends Component
{
    use WithFileUploads, WithPagination;
 
    // ── Recherche ─────────────────────────────────────────────
    public string $search = '';
 
    // ── État du formulaire ────────────────────────────────────
    public bool $isEdit    = false;
    public ?int $editingId = null;
 
    // ── Champs du modèle ──────────────────────────────────────
    public string $titre      = '';
    public string $sous_titre = '';
    public string $chemin     = '';
    public int    $ordre      = 0;
    public bool   $est_actif  = true;
 
    /** Chemin de l'image existante (mode édition) */
    public ?string $image = null;
 
    /** Nouveau fichier uploadé */
    public $newImage = null;
 
    // ── Règles de validation ──────────────────────────────────
    protected function rules(): array
    {
        return [
            'titre'      => 'required|string|max:255',
            'sous_titre' => 'nullable|string|max:255',
            'chemin'     => 'nullable|string|max:255',
            'ordre'      => 'required|integer|min:0',
            'est_actif'  => 'boolean',
            'newImage'   => ($this->isEdit ? 'nullable' : 'nullable') . '|image|max:2048',
        ];
    }
 
    // ── Reset pagination lors de la recherche ─────────────────
    public function updatingSearch(): void
    {
        $this->resetPage();
    }
 
    // ── Reset du formulaire ───────────────────────────────────
    public function resetForm(): void
    {
        $this->reset([
            'titre', 'sous_titre', 'chemin', 'ordre',
            'image', 'newImage', 'editingId',
        ]);
        $this->est_actif = true;
        $this->isEdit    = false;
        $this->resetValidation();
    }
 
    // ── Pré-remplissage pour l'édition ───────────────────────
    public function edit(int $id): void
    {
        $slide = Carousel::findOrFail($id);
 
        $this->editingId  = $slide->id;
        $this->titre      = $slide->titre;
        $this->sous_titre = $slide->sous_titre ?? '';
        $this->chemin     = $slide->chemin     ?? '';
        $this->ordre      = $slide->ordre;
        $this->est_actif  = $slide->est_actif;
        $this->image      = $slide->image;
        $this->newImage   = null;
        $this->isEdit     = true;
 
        $this->resetValidation();
    }
 
    // ── Création ──────────────────────────────────────────────
    public function store(): void
    {
        $this->validate();
 
        $data = [
            'titre'      => $this->titre,
            'sous_titre' => $this->sous_titre ?: null,
            'chemin'     => $this->chemin     ?: null,
            'ordre'      => $this->ordre,
            'est_actif'  => $this->est_actif,
        ];
 
        if ($this->newImage) {
            $data['image'] = $this->newImage->store('carousels', 'public');
        }
 
        Carousel::create($data);
         Flux::toast(
                heading: 'success',
                text: 'La slide a été créée avec succès.',
                variant: 'success'
            );
        $this->resetForm();
        $this->dispatch('close-modal', name: 'modal-carousel');
    }
 
    // ── Mise à jour ───────────────────────────────────────────
    public function update(): void
    {
        $this->validate();
 
        $slide = Carousel::findOrFail($this->editingId);
 
        $data = [
            'titre'      => $this->titre,
            'sous_titre' => $this->sous_titre ?: null,
            'chemin'     => $this->chemin     ?: null,
            'ordre'      => $this->ordre,
            'est_actif'  => $this->est_actif,
        ];
 
        if ($this->newImage) {
            // Supprime l'ancienne image si elle existe
            if ($slide->image) {
                Storage::disk('public')->delete($slide->image);
            }
            $data['image'] = $this->newImage->store('carousels', 'public');
        }
 
        $slide->update($data);
 
         Flux::toast(
                heading: 'success',
                text: 'La slide a été mise à jour avec succès.',
                variant: 'success'
            );

        $this->resetForm();
        Flux::modal('modal-carousel')->close();
    }
 
    // ── Suppression ───────────────────────────────────────────
    public function delete(int $id): void
    {
        $slide = Carousel::findOrFail($id);
 
        if ($slide->image) {
            Storage::disk('public')->delete($slide->image);
        }
 
        $slide->delete();
 
        session()->flash('success', 'La slide a été supprimée.');
    }
 
    // ── Basculer le statut actif/inactif ──────────────────────
    public function toggleActif(int $id): void
    {
        $slide = Carousel::findOrFail($id);
        $slide->update(['est_actif' => !$slide->est_actif]);
    }
 
    // ── Rendu ─────────────────────────────────────────────────
    public function render()
    {
        $slides = Carousel::query()
            ->when($this->search, fn ($q) =>
                $q->where('titre', 'like', "%{$this->search}%")
                  ->orWhere('sous_titre', 'like', "%{$this->search}%")
            )
            ->orderBy('ordre')
            ->paginate(10);
 
        return view('livewire.admin.carousel.gestion-carousel', compact('slides'));
    }
}