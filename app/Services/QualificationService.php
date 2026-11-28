<?php

namespace App\Services;

use App\Enums\ChoixDerniereEquipe;
use App\Models\Tournoi;
use App\Models\Classement;
use App\Models\Qualification;
use Illuminate\Support\Facades\DB;

class QualificationService
{
    // ─── Point d'entrée public ────────────────────────────────

    public function determinerQualifies(Tournoi $tournoi): array
    {

        try {
            $this->validerTournoi($tournoi);

            $qualifies = $this->extraireQualifies($tournoi);
            $qualifies = $this->completerQualifies($tournoi, $qualifies);

            // Vérifier si admin doit choisir
            if (isset($qualifies['action']) && $qualifies['action'] === 'admin_choisis') {
                return $qualifies; // retourne le tableau avec meilleurs_4e
            }

            DB::transaction(function () use ($tournoi, $qualifies) {
                foreach ($qualifies as $equipe) {
                    Qualification::updateOrCreate(
                        [
                            'tournoi_id' => $tournoi->id,
                            'equipe_id'  => $equipe['equipe_id'],
                            'poule_id'   => $equipe['poule']['id'],
                        ],
                        [
                            'rang' => $equipe['rang'] ?? '4',
                            'type' => $tournoi->choix_derniere_equipe ?? null,
                        ]
                    );
                }
            });
        } catch (\Exception $e) {
            return $this->erreur($e->getMessage());
            
        }

        return $this->succes('Qualifiés déterminés avec succès !');
    }


    // ─── Méthodes privées ─────────────────────────────────────

    private function validerTournoi(Tournoi $tournoi): void
    {
        if ($tournoi->poules->isEmpty()) {
            throw new \Exception('Le tournoi ne possède aucune poule.');
        }

        if ($tournoi->classements->isEmpty()) {
            throw new \Exception('Le tournoi ne possède aucun classement.');
        }

        if (!$tournoi->nbr_equipe_qualifie_poule) {
            throw new \Exception('Nombre d\'équipes qualifiées par poule non défini, rendez-vous dans les parametre du tournoi pour le choix.');
        }

        if (!$tournoi->choix_derniere_equipe) {
            throw new \Exception('Mode de qualification non défini, rendez-vous dans les parametre du tournoi pour le choix.');
        }
    }

    public  function extraireQualifies(Tournoi $tournoi): array
    {
        $qualifies = [];
        $nbQualifies = (int) $tournoi->nbr_equipe_qualifie_poule;

        foreach ($tournoi->poules as $poule) {
            $classements = $poule->classements
                ->sortBy('rang')
                ->take($nbQualifies)
                ->values();

            foreach ($classements as $classement) {
                $qualifies[] = [                          // ← tableau complet
                    'equipe_id' => $classement->equipe_id,
                    'rang'      => $classement->rang,
                    'poule'     => [
                        'id'  => $poule->id,
                        'nom' => $poule->nom,
                    ],
                ];
            }
        }

        return $qualifies;
    }

    private function completerQualifies(Tournoi $tournoi, array $qualifies): array
    {
        // Vérifier si on doit ajouter une équipe supplémentaire
        if ($this->doitAjouterEquipeSupplementaire(count($qualifies))) {

            $meilleursQuatriemes = $this->extraireMeilleursQuatriemes($tournoi);

            if (empty($meilleursQuatriemes)) {
                throw new \Exception('Aucune équipe 4e disponible pour compléter les qualifications.');
            }

            // Mode : tirage au sort
            if ($tournoi->choix_derniere_equipe === ChoixDerniereEquipe::Tirage) {
                $equipeSelectionnee = $meilleursQuatriemes[array_rand($meilleursQuatriemes)];
                $qualifies[] = $equipeSelectionnee;
            } elseif ($tournoi->choix_derniere_equipe === ChoixDerniereEquipe::Best4e) {

                if (count($meilleursQuatriemes) > 1) {
                    return [
                        'success'      => false,
                        'message'      => 'Plusieurs 4e à égalité. Admin doit choisir.',
                        'meilleurs_4e' => $meilleursQuatriemes,
                        'action'       => 'admin_choisis',
                    ];
                }

                $qualifies[] = $meilleursQuatriemes[0];
            }
        }

        return $qualifies;
    }

    private function extraireMeilleursQuatriemes(Tournoi $tournoi): array
    {
        $quatriemes = [];

        foreach ($tournoi->poules as $poule) {
            $classement4e = $poule->classements()
                ->orderBy('rang')
                ->skip(3)   // ignore les 3 premiers (1er, 2e, 3e)
                ->take(1)   // prend le suivant (le 4e)
                ->first();

            if ($classement4e) {
                $quatriemes[] = [
                    'equipe_id'      => $classement4e->equipe_id,
                    'equipe_nom'     => $classement4e->equipe->nom,
                    'poule'     => [
                        'id'  => $classement4e->poule_id,
                        'nom' => $classement4e->poule->nom,
                    ],
                    'points'         => $classement4e->points,
                    'difference_but' => $classement4e->difference_but,
                    'but_marque'     => $classement4e->but_marque,
                    'carton_jaune'   => $classement4e->carton_jaune,
                ];
            }
        }

        // Trier par critères Mondialito (points, diff, buts, cartons)
        usort($quatriemes, function ($a, $b) {
            if ($a['points'] !== $b['points']) {
                return $b['points'] - $a['points'];
            }
            if ($a['difference_but'] !== $b['difference_but']) {
                return $b['difference_but'] - $a['difference_but'];
            }
            if ($a['but_marque'] !== $b['but_marque']) {
                return $b['but_marque'] - $a['but_marque'];
            }
            return $a['carton_jaune'] - $b['carton_jaune'];
        });

        // Garder seulement ceux à égalité parfaite avec le premier
        if (count($quatriemes) > 1) {
            $premier = $quatriemes[0];
            $quatriemes = array_values(array_filter(
                $quatriemes,
                fn($q) => $q['points']         === $premier['points']
                    && $q['difference_but'] === $premier['difference_but']
                    && $q['but_marque']     === $premier['but_marque']
                    && $q['carton_jaune']   === $premier['carton_jaune']
            ));
        }
        return $quatriemes;
    }

    private function doitAjouterEquipeSupplementaire(int $count): bool
    {
        return !in_array($count, [4, 8, 16, 32]) && ($count % 2 !== 0);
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
