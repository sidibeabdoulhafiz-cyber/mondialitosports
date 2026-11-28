<?php

namespace App\Services;

use App\Enums\StatutFixture;
use App\Enums\StatutTournoi;
use App\Models\Tournoi;

class TournoiService
{
    /**
     * Actualise automatiquement le statut du tournoi
     */
    public function actualiserStatut(Tournoi $tournoi): void
    {
        // Si tournoi terminé → on ne touche plus
        if ($tournoi->statut === StatutTournoi::Termine) {
            return;
        }

        // 1. Brouillon
        if ($this->verifierBrouillon($tournoi)) {
            $this->changerStatut(
                $tournoi,
                StatutTournoi::Brouillon
            );

            return;
        }

        // 2. Ouvert
        if ($this->verifierOuvert($tournoi)) {
            $this->changerStatut(
                $tournoi,
                StatutTournoi::Ouvert
            );

            return;
        }

        // 3. En cours
        if ($this->verifierEnCours($tournoi)) {
            $this->changerStatut(
                $tournoi,
                StatutTournoi::EnCours
            );

            return;
        }

        // 4. Terminé
        if ($this->verifierTermine($tournoi)) {
            $this->changerStatut(
                $tournoi,
                StatutTournoi::Termine
            );
        }
    }

    /**
     * Vérifie si tournoi en brouillon
     */
    private function verifierBrouillon(
        Tournoi $tournoi
    ): bool {
        // Aucun match généré
        return !$tournoi->fixtures()->exists();
    }

    /**
     * Vérifie si inscriptions ouvertes
     */
    private function verifierOuvert(
        Tournoi $tournoi
    ): bool {
        $matchJoue = $tournoi->fixtures()
            ->where('statut', StatutFixture::Terminer->value)
            ->exists();

        return !$matchJoue;
    }

    /**
     * Vérifie si tournoi en cours
     */
    private function verifierEnCours(
        Tournoi $tournoi
    ): bool {
        $matchsTermines = $tournoi->fixtures()
            ->where('statut', StatutFixture::Terminer->value)
            ->exists();

        $matchsRestants = $tournoi->fixtures()
            ->where('statut', '!=', StatutFixture::Terminer->value)
            ->exists();

        return
            $matchsTermines
            && $matchsRestants;
    }

    /**
     * Vérifie si tournoi terminé
     */
    private function verifierTermine(
        Tournoi $tournoi
    ): bool {
        // au moins un match existe
        if (!$tournoi->fixtures()->exists()) {
            return false;
        }

        // plus aucun match en attente
        return $tournoi->fixtures()
            ->where('statut', '!=', StatutFixture::Terminer->value)
            ->doesntExist();
    }

    /**
     * Change le statut si nécessaire
     */
    private function changerStatut(
        Tournoi $tournoi,
        StatutTournoi $nouveauStatut
    ): void {
        if ($tournoi->statut === $nouveauStatut) {
            return;
        }

        $tournoi->update([
            'statut' => $nouveauStatut,
        ]);
    }
}