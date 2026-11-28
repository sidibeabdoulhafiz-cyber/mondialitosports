<?php

namespace App\services;

use App\Models\Croisement;

class TypeCroisementService
{
    /**
     * Create a new class instance.
     */
    public function croisementParTirage($tournoi, $equipes, $nombrequipes, $position_croisement, $phaseCree, $nomPhase)
    {
        $croisements = [];
        for ($i = 0; $i < $nombrequipes; $i += 2) {
            $croisements[] = [
                'tournoi_id'          => $tournoi->id,
                'phase_id'            => $phaseCree->id,
                'fixture_id'          => null,
                'equipe1_id'          => $equipes[$i]->id,
                'equipe2_id'          => $equipes[$i + 1]->id,
                'gagnant_id'          => null,
                'position_croisement' => $position_croisement,
            ];
            $position_croisement++;
        }
        //enregistrement des croisements en base
        foreach ($croisements as $croisement) {
            Croisement::create(
                $croisement
            );
        }
        return [
            'success' => true,
            'titre' => "Succès",
            'message' => "Les croisements de la $nomPhase sont générés avec succès",
            'croisements' => $croisements,
        ];
    }
    public function croisementLibre(
        $tournoi,
        $paires,            // [[equipe1_id, equipe2_id], ...] choix de l'admin
        $position_croisement,
        $phaseCree,
        $nomPhase
    ) {

        if (empty($paires)) {
            return [
                'success' => false,
                'titre'   => 'Aucune paire',
                'message' => 'Aucun croisement établi. Il faut minimum 2 equipes',
            ];
        }

        $croisements = [];

        foreach ($paires as $paire) {
            $croisements[] = [
                'tournoi_id'          => $tournoi->id,
                'phase_id'            => $phaseCree->id,
                'fixture_id'          => null,
                'equipe1_id'          => $paire[0],
                'equipe2_id'          => $paire[1],
                'gagnant_id'          => null,
                'position_croisement' => $position_croisement,
            ];
            $position_croisement++;
        }

        foreach ($croisements as $croisement) {
            Croisement::create($croisement);
        }

        return [
            'success'     => true,
            'titre'       => 'Succès',
            'message'     => "Les croisements de la $nomPhase sont générés avec succès",
            'croisements' => $croisements,
        ];
    }

    public function croisementParClassement(
        $tournoi,
        $equipes,           // Collection triée par classement global
        $position_croisement,
        $phaseCree,
        $nomPhase
    ) {
        // Convertir en tableau indexé
        $equipes = collect($equipes)->values();
        $total   = $equipes->count();

        if ($total < 2) {
            return [
                'success' => false,
                'titre'   => 'Pas assez d\'équipes',
                'message' => 'Il faut au minimum 2 équipes qualifiées.',
            ];
        }

        $croisements = [];

        // 1er vs dernier, 2e vs avant-dernier...
        for ($i = 0; $i < $total / 2; $i++) {
            $equipe1 = $equipes[$i];              // depuis le début
            $equipe2 = $equipes[$total - 1 - $i]; // depuis la fin

            // Récupérer l'id selon le type d'objet
            $equipe1Id = $this->extraireId($equipe1);
            $equipe2Id = $this->extraireId($equipe2);

            $croisements[] = [
                'tournoi_id'          => $tournoi->id,
                'phase_id'            => $phaseCree->id,
                'fixture_id'          => null,
                'equipe1_id'          => $equipe1Id,
                'equipe2_id'          => $equipe2Id,
                'gagnant_id'          => null,
                'position_croisement' => $position_croisement,
            ];
            $position_croisement++;
        }

        foreach ($croisements as $croisement) {
            Croisement::create($croisement);
        }

        return [
            'success'     => true,
            'titre'       => 'Succès',
            'message'     => "Les croisements de la $nomPhase sont générés avec succès",
            'croisements' => $croisements,
        ];
    }

    public function croisementParPoule(
        $tournoi,
        $equipes,           // Collection des qualifiés avec leur poule
        $position_croisement,
        $phaseCree,
        $nomPhase
    ) {
        // Grouper les qualifiés par poule
        // On attend des objets avec poule_id et rang
        $parPoule = collect($equipes)->groupBy(function ($equipe) {
            // Selon que c'est un objet Qualification ou Equipe
            return $equipe->poule_id ?? $equipe->equipe?->poule_id;
        });

        $poules = $parPoule->values(); // [[poule1equipes], [poule2equipes], ...]
        $nbPoules = $poules->count();

        if ($nbPoules < 2) {
            return [
                'success' => false,
                'titre'   => 'Pas assez de poules',
                'message' => 'Il faut au minimum 2 poules pour ce type de croisement.',
            ];
        }

        $croisements = [];

        // 1er Poule i vs 2e Poule i+1 (circulaire)
        for ($i = 0; $i < $nbPoules; $i++) {
            $pouleActuelle  = $poules[$i];
            $pouleSuivante  = $poules[($i + 1) % $nbPoules]; // circulaire

            // Trier par rang dans chaque poule
            $premier        = $pouleActuelle->sortBy('rang')->first();
            $deuxieme       = $pouleSuivante->sortBy('rang')->skip(1)->first();

            if (!$premier || !$deuxieme) continue;

            $croisements[] = [
                'tournoi_id'          => $tournoi->id,
                'phase_id'            => $phaseCree->id,
                'fixture_id'          => null,
                'equipe1_id'          => $this->extraireId($premier),
                'equipe2_id'          => $this->extraireId($deuxieme),
                'gagnant_id'          => null,
                'position_croisement' => $position_croisement,
            ];
            $position_croisement++;
        }

        foreach ($croisements as $croisement) {
            Croisement::create($croisement);
        }

        return [
            'success'     => true,
            'titre'       => 'Succès',
            'message'     => "Les croisements de la $nomPhase sont générés avec succès",
            'croisements' => $croisements,
        ];
    }

    // Méthode utilitaire — extrait l'id selon le type d'objet
    private function extraireId($equipe): int
    {
        // Objet Qualification avec relation equipe
        if (isset($equipe->equipe)) {
            return $equipe->equipe->id;
        }
        // Objet Equipe direct
        if (isset($equipe->id)) {
            return $equipe->id;
        }
        // Tableau
        return $equipe['id'] ?? $equipe[0];
    }
}
