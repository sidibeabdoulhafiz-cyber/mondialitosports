<?php

namespace App\Services;

use App\Models\Fixture;
use App\Models\Phase;
use App\Models\Poule;
use App\Models\Tournoi;
use Illuminate\Support\Facades\DB;

class GenerateurMatchsService
{
    // ─── Point d'entrée public ────────────────────────────────

    public function genererMatchs(int $tournoiId): array
    {
        // Validation
        $tournoi = Tournoi::find($tournoiId);
        if (!$tournoi) {
            return $this->erreur('Tournoi introuvable.');
        }

        $poules = Poule::where('tournoi_id', $tournoiId)
            ->with('equipes')
            ->get();

        if ($poules->isEmpty()) {
            return $this->erreur('Aucune poule trouvée. Faites d\'abord le tirage.');
        }

        // Vérifier les poules invalides
        $poulesInvalides = $poules
            ->filter(fn($p) => $p->equipes->count() < 2)
            ->pluck('nom')
            ->toArray();

        if (!empty($poulesInvalides)) {
            return $this->erreur(
                'Poule(s) insuffisantes : ' . implode(', ', $poulesInvalides) . '. Minimum 2 équipes par poule.'
            );
        }

        try {
            DB::transaction(function () use ($tournoi, $poules) {

                $phase = $this->recupererOuCreerPhase($tournoi);
                $this->supprimerAnciensMatchs($tournoi, $phase);
                $this->genererRoundRobin($tournoi, $phase, $poules);

            });
        } catch (\Exception $e) {
            return $this->erreur('Erreur lors de la génération : ' . $e->getMessage());
        }

        $total = $poules->sum(fn($p) => $this->calculerNombreMatchs($p->equipes->count()));

        return $this->succes("$total matchs générés avec succès !");
    }

    // ─── Méthodes privées ─────────────────────────────────────

    private function recupererOuCreerPhase(Tournoi $tournoi): Phase
    {
        return Phase::firstOrCreate(
            [
                'tournoi_id' => $tournoi->id,
                'type'       => 'groupes',
            ],
            [
                'tournoi_id' => $tournoi->id,
                'nom'        => 'Phase de Groupes',
                'type'       => 'groupes',
                'ordre'      => 1,
                'statut'     => 'en_attente',
            ]
        );
    }

    private function supprimerAnciensMatchs(Tournoi $tournoi, Phase $phase): void
    {
        Fixture::where('tournoi_id', $tournoi->id)
            ->where('phase_id', $phase->id)
            ->delete();
    }

    private function genererRoundRobin(Tournoi $tournoi, Phase $phase, $poules): void
    {
        $matchs   = [];
        $numMatch = 1;
        $now      = now();

        foreach ($poules as $poule) {
            $equipes       = $poule->equipes->values();
            $nombreEquipes = $equipes->count();

            for ($i = 0; $i < $nombreEquipes; $i++) {
                for ($j = $i + 1; $j < $nombreEquipes; $j++) {
                    $matchs[] = [
                        'tournoi_id'          => $tournoi->id,
                        'phase_id'            => $phase->id,
                        'poule_id'            => $poule->id,
                        'equipe_domicile_id'  => $equipes[$i]->id,
                        'equipe_exterieur_id' => $equipes[$j]->id,
                        'statut'              => 'planifie',
                        'num_match'           => 'M' . str_pad($numMatch, 2, '0', STR_PAD_LEFT),
                        'created_at'          => $now,
                        'updated_at'          => $now,
                    ];
                    $numMatch++;
                }
            }
        }

        // Insert() → une seule requête SQL au lieu de N requêtes
        Fixture::insert($matchs);
    }

    private function calculerNombreMatchs(int $nombreEquipes): int
    {
        // Formule Round Robin : n*(n-1)/2
        return ($nombreEquipes * ($nombreEquipes - 1)) / 2;
    }

    // ─── Helpers retour ───────────────────────────────────────

    private function succes(string $message): array
    {
        return ['success' => true, 'message' => $message];
    }

    private function erreur(string $message): array
    {
        return ['success' => false, 'message' => $message];
    }
}