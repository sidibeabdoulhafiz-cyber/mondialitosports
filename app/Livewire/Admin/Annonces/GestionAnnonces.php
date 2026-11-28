<?php

namespace App\Livewire\Admin\Annonces;

use App\Models\Annonce;
use Flux\Flux;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts::app')]
#[Title('Annonces')]
class GestionAnnonces extends Component
{
    use WithFileUploads;

    public ?int $annonceId = null;
    public string $titre = '';
    public string $texte = '';
    public string $annonceur = '';
    public string $lien = '';
    public string $libelle_bouton = '';
    public array $emplacements = ['accueil'];
    public ?string $debut_at = null;
    public ?string $fin_at = null;
    public int $ordre = 0;
    public bool $est_active = true;
    public $image = null;          // nouveau fichier
    public ?string $imageActuelle = null;

    protected function rules(): array
    {
        return [
            'titre' => 'required|string|max:90',
            'texte' => 'nullable|string|max:220',
            'annonceur' => 'nullable|string|max:80',
            'lien' => ['nullable', 'url:http,https', 'max:255'],
            'libelle_bouton' => 'nullable|string|max:30',
            'emplacements' => 'required|array|min:1',
            'emplacements.*' => 'in:'.implode(',', array_keys(Annonce::EMPLACEMENTS)),
            'debut_at' => 'nullable|date',
            'fin_at' => 'nullable|date|after_or_equal:debut_at',
            'ordre' => 'integer|min:0|max:999',
            'est_active' => 'boolean',
            'image' => 'nullable|image|max:2048',
        ];
    }

    protected $messages = [
        'titre.required' => 'Donnez un titre à l’annonce.',
        'lien.url' => 'Le lien doit commencer par https:// (adresse complète).',
        'emplacements.required' => 'Choisissez au moins un emplacement.',
        'fin_at.after_or_equal' => 'La date de fin doit suivre la date de début.',
        'image.max' => 'L’image ne doit pas dépasser 2 Mo.',
    ];

    public function nouvelle(): void
    {
        $this->reinitialiser();
        Flux::modal('annonce')->show();
    }

    public function modifier(int $id): void
    {
        $a = Annonce::findOrFail($id);
        $this->reinitialiser();
        $this->annonceId = $a->id;
        $this->fill($a->only(['titre', 'ordre', 'est_active']));
        $this->texte = (string) $a->texte;
        $this->annonceur = (string) $a->annonceur;
        $this->lien = (string) $a->lien;
        $this->libelle_bouton = (string) $a->libelle_bouton;
        $this->emplacements = $a->emplacements ?? [];
        $this->debut_at = $a->debut_at?->toDateString();
        $this->fin_at = $a->fin_at?->toDateString();
        $this->imageActuelle = $a->image;
        Flux::modal('annonce')->show();
    }

    public function enregistrer(): void
    {
        $data = $this->validate();
        unset($data['image']);
        $data['debut_at'] = $data['debut_at'] ?: null;
        $data['fin_at'] = $data['fin_at'] ?: null;

        $annonce = $this->annonceId ? Annonce::findOrFail($this->annonceId) : new Annonce;
        if ($this->image) {
            if ($annonce->image) {
                Storage::disk('public')->delete($annonce->image);
            }
            $data['image'] = $this->image->store('annonces', 'public');
        }
        $annonce->fill($data)->save();

        Flux::modal('annonce')->close();
        Flux::toast(variant: 'success', text: $this->annonceId ? 'Annonce mise à jour.' : 'Annonce publiée.');
        $this->reinitialiser();
    }

    public function basculer(int $id): void
    {
        $a = Annonce::findOrFail($id);
        $a->update(['est_active' => ! $a->est_active]);
        Flux::toast(text: $a->est_active ? 'Annonce affichée.' : 'Annonce masquée.');
    }

    public function supprimer(int $id): void
    {
        $a = Annonce::findOrFail($id);
        if ($a->image) {
            Storage::disk('public')->delete($a->image);
        }
        $a->delete();
        Flux::toast(text: 'Annonce supprimée.');
    }

    private function reinitialiser(): void
    {
        $this->reset(['annonceId', 'titre', 'texte', 'annonceur', 'lien', 'libelle_bouton', 'debut_at', 'fin_at', 'ordre', 'image', 'imageActuelle']);
        $this->emplacements = ['accueil'];
        $this->est_active = true;
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.admin.annonces.gestion-annonces', [
            'annonces' => Annonce::orderByDesc('est_active')->orderBy('ordre')->latest('id')->get(),
        ]);
    }
}
