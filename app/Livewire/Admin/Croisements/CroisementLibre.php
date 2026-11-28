<?php

namespace App\Livewire\Admin\Croisements;

use App\Enums\TypeCroisementEliminatoire;
use App\Models\Tournoi;
use App\Services\CroisementService;
use Livewire\Component;
use Livewire\Attributes\On;

class CroisementLibre extends Component
{
    public int    $tournoi          = 0;
    public array  $equipes          = [];

    // Équipes sélectionnées — exactement 2 à la fois
    public array  $equipesSelectionnees = [];

    // Paires de croisements confirmées par l'admin
    // Format : [[equipe1_id, equipe2_id], [equipe1_id, equipe2_id]...]
    public array  $croisementsEtablis   = [];

    // Nombre max d'équipes sélectionnables à la fois
    public int    $nbrEquipeParPoule    = 2;

    // Message d'erreur
    public ?string $erreur = null;

    public function mount(int $tournoi): void
    {
        $this->tournoi = $tournoi;

        $tournoiModel  = Tournoi::findOrFail($tournoi);
        $service       = new CroisementService();
        $equipesResult = $service->getEquipesPourPhase($tournoiModel);

        // getEquipesPourPhase retourne une Collection ou []
        // On s'assure d'avoir une Collection
        $this->equipes = collect($equipesResult)->values()->toArray();
    }

    // Ajouter la paire sélectionnée aux croisements établis
    public function ajouterCroisement(): void
    {
        $this->erreur = null;

        if (count($this->equipesSelectionnees) !== 2) {
            $this->erreur = 'Sélectionnez exactement 2 équipes pour former un croisement.';
            return;
        }

        $ids = array_values($this->equipesSelectionnees);

        // Vérifier que les équipes ne sont pas déjà dans un croisement
        $dejaUtilisees = collect($this->croisementsEtablis)
            ->flatten()
            ->toArray();

        foreach ($ids as $id) {
            if (in_array($id, $dejaUtilisees)) {
                $this->erreur = 'Une des équipes sélectionnées est déjà dans un croisement.';
                return;
            }
        }

        // Ajouter la paire
        $this->croisementsEtablis[] = [
            'equipe1_id' => (int) $ids[0],
            'equipe2_id' => (int) $ids[1],
        ];

        // Réinitialiser la sélection
        $this->equipesSelectionnees = [];
    }

    // Supprimer un croisement établi
    public function supprimerCroisement(int $index): void
    {
        unset($this->croisementsEtablis[$index]);
        $this->croisementsEtablis = array_values($this->croisementsEtablis);
    }

    // Enregistrer tous les croisements
    public function enregistrerCroisement(): void
    {
        $this->erreur = null;

        if (empty($this->croisementsEtablis)) {
            $this->erreur = 'Aucun croisement établi.';
            return;
        }

        $tournoiModel = Tournoi::findOrFail($this->tournoi);
        $service      = new CroisementService();

        // Formater les paires pour le service
        $paires = collect($this->croisementsEtablis)
            ->map(fn($c) => [$c['equipe1_id'], $c['equipe2_id']])
            ->toArray();

        $resultat = $service->genererCroisements(
            $tournoiModel,
            TypeCroisementEliminatoire::Libre,
            $paires
        );

        if ($resultat['success']) {
            $this->dispatch('croisements-generes', message: $resultat['message']);
            $this->reset(['croisementsEtablis', 'equipesSelectionnees']);
        } else {
            $this->erreur = $resultat['message'];
        }
    }

    // Nom d'une équipe depuis son id
    public function nomEquipe(int $id): string
    {
        return collect($this->equipes)
            ->firstWhere('id', $id)['nom']
            ?? "Équipe #$id";
    }

    public function render()
    {
        // Ids déjà utilisés dans les croisements établis
        $idsUtilises = collect($this->croisementsEtablis)->flatten()->toArray();

        return view('livewire.admin.croisements.croisement-libre', [
            'idsUtilises' => $idsUtilises,
        ]);
    }
}