<?php

namespace App\Livewire\Admin\Tournois;

use App\Models\Tournoi;

use Flux\Flux;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\WithFileUploads;
use Illuminate\Support\Str;
use Livewire\Attributes\On;

#[Layout('layouts::app')] // On indique à Livewire d'utiliser le layout Flux

class ListeTournois extends Component
{
    use WithPagination, WithFileUploads;

    public string $statut = '';
    public bool $isEdit = false;
    public string $description = '';
    public ?int $type_tournoi_id = null;
    public ?int $ville_id = null;
    public string $date_debut = '';
    public string $date_fin = '';
    public int $max_equipe = 16;
    public float $frais_inscription = 0;
    public int $licence_gratuit = 10;
    public string $nom = '';
    public $logo = null;



    public function resetChamps()
    {
        $this->reset([
            'nom',
            'description',
            'type_tournoi_id',
            'ville_id',
            'date_debut',
            'date_fin',
            'max_equipe',
            'frais_inscription',
            'licence_gratuit',
            'logo',
        ]);
    }
    //ouvrir mon modal de modification
    public function ouvrirModal()
    {
        $this->dispatch('open-modal');
        $this->isEdit = false;
    }

    public function edit(int $id): void
    {
        $this->dispatch('ouvrir-modal-edit', id: $id);
        $this->isEdit = true;
    }
    //changement de statut
    public function changerStatut(Tournoi $tournoi, string $statut): void
    {
        if ($tournoi->statut->value === $statut) {
            Flux::toast(
                heading: 'Erreur',
                text: 'Statut déjà actif',
                variant: 'danger'
            );
        } else {
            $tournoi->changerStatut($statut);

            Flux::toast(
                heading: 'success',
                text: 'Statut du tournoi modifié avec succès',
                variant: 'success'
            );
        }
    }

    // Sauvegarder
    public function store(): void
    {
        $this->validate([
            'nom' => 'required|string|max:255',
            'description' => 'required|string',
            'type_tournoi_id' => 'required|exists:type_tournois,id',
            'ville_id' => 'required|exists:villes,id',
            'date_debut' => 'required|date',
            'date_fin' => 'required|date|after:date_debut',
            'max_equipe' => 'required|integer|min:2',
            'frais_inscription' => 'required|numeric|min:0',
            'licence_gratuit' => 'required|integer|min:0',
            'logo' => 'nullable|image|max:2048',
        ]);

        // Upload du logo
        $logoPath = null;
        if ($this->logo) {
            $logoPath = $this->logo->store('logos/tournois', 'public');
        }

        Tournoi::create([
            'nom' => $this->nom,
            'slug' => Str::slug($this->nom),
            'description' => $this->description,
            'type_tournoi_id' => $this->type_tournoi_id,
            'ville_id' => $this->ville_id,
            'date_debut' => $this->date_debut,
            'date_fin' => $this->date_fin,
            'max_equipe' => $this->max_equipe,
            'frais_inscription' => $this->frais_inscription,
            'licence_gratuit' => $this->licence_gratuit,
            'logo' => $logoPath,
            'statut' => 'brouillon', // tjrs brouillon à la création4
        ]);

        $this->resetChamps();

        // Message de succès
        Flux::toast(
            heading: 'success',
            text: 'Tournoi créé avec succès !',
            variant: 'success'
        );
    }

    public function updatedStatut()
    {
        $this->resetPage();
    }

    /** Un seul « tournoi actif » à la fois sur le site. */
    public function mettreEnAvant(int $id): void
    {
        $t = Tournoi::findOrFail($id);
        if ($t->statut?->value === 'brouillon') {
            \Flux\Flux::toast(variant: 'danger', text: 'Ouvrez d’abord ce tournoi : un brouillon n’est pas visible sur le site.');

            return;
        }
        \Illuminate\Support\Facades\DB::transaction(function () use ($t) {
            Tournoi::where('mis_en_avant', true)->update(['mis_en_avant' => false]);
            $t->update(['mis_en_avant' => true]);
        });
        \Flux\Flux::toast(variant: 'success', text: $t->nom.' est maintenant le tournoi actif du site.');
    }

    public function supprimer(Tournoi $tournoi)
    {
        $tournoi->delete();
    }

    public function voir(int $id): void
    {
        $this->redirectRoute('admin.tournois.detail', ['tournoi' => $id,], navigate: true);
    }

    //rafraichir la liste apres edit ou create
    #[On('tournoi-cree-ou-modifier')]
    public function render()
    {
        $tournois = Tournoi::with(['ville'])
            ->withCount('equipes')
            ->when(
                $this->statut,
                fn($q) => $q->where('statut', $this->statut)
            )
            ->latest()
            ->paginate(10);

        return view(
            'livewire.admin.tournois.liste-tournois',
            compact('tournois')
        );
    }
}
