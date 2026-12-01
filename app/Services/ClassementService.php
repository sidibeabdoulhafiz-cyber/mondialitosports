<?php

namespace App\Services;

use App\Models\Carton;
use App\Models\Classement;
use App\Models\Fixture;
use App\Models\Poule;
use Illuminate\Support\Facades\DB;

class ClassementService
{
    // ─── Point d'entrée public ────────────────────────────────

    public function recalculer(Poule $poule): array
    {
        try {
            DB::transaction(function () use ($poule) {

                $equipes  = $this->recupererEquipes($poule);
                $fixtures = $this->recupererFixturesTermines($poule);
                $stats    = $this->calculerStats($equipes, $fixtures, $poule);
                $classement = $this->trierClassement($stats, $poule, $fixtures);
                $this->sauvegarderClassement($poule, $classement);
            });
        } catch (\Exception $e) {
            return $this->erreur('Erreur lors du calcul : ' . $e->getMessage());
        }

        return $this->succes('Classement recalculé avec succès !');
    }

    // ─── Méthodes privées ─────────────────────────────────────

    private function recupererEquipes(Poule $poule)
    {
        return $poule->equipes()
            ->with([
                'joueurs.cartons'
            ])
            ->get();
    }

    private function recupererFixturesTermines(Poule $poule)
    {
        return Fixture::where('poule_id', $poule->id)
            ->whereIn('statut', ['encours', 'termine'])
            ->whereNotNull('score_domicile')
            ->whereNotNull('score_exterieur')
            ->get();
    }

    private function calculerStats($equipes, $fixtures, $poule,): array
    {

        // Initialiser les stats à zéro pour chaque équipe
        $stats = [];

        foreach ($equipes as $equipe) {
            $stats[$equipe->id] = [
                'equipe_id'      => $equipe->id,
                'points'         => 0,
                'joue'           => 0,
                'gagne'          => 0,
                'nul'            => 0,
                'defaite'        => 0,
                'but_marque'     => 0,
                'but_encaisse'   => 0,
                'difference_but' => 0,
                'carton_jaune'   => 0,
                'carton_rouge'   => 0,
            ];
        }

        // Calculer les stats depuis les fixtures terminés
        foreach ($fixtures as $fixture) {
            $domId = $fixture->equipe_domicile_id;
            $extId = $fixture->equipe_exterieur_id;
            $sDom  = $fixture->score_domicile;
            $sExt  = $fixture->score_exterieur;

            // Ignorer si équipes pas dans cette poule
            if (!isset($stats[$domId]) || !isset($stats[$extId])) {
                continue;
            }

            // Matchs joués
            $stats[$domId]['joue']++;
            $stats[$extId]['joue']++;

            // Buts
            $stats[$domId]['but_marque']   += $sDom;
            $stats[$domId]['but_encaisse'] += $sExt;
            $stats[$extId]['but_marque']   += $sExt;
            $stats[$extId]['but_encaisse'] += $sDom;

            // Résultat (double forfait : les deux perdent, sauf vainqueur désigné par l'organisation)
            if (($fixture->forfait ?? null) === 'double') {
                $v = (int) $fixture->forfait_vainqueur_id;
                foreach ([$domId, $extId] as $e) {
                    if ($v && (int) $e === $v) {
                        $stats[$e]['gagne']++;
                        $stats[$e]['points'] += 3;
                    } else {
                        $stats[$e]['defaite']++;
                    }
                }
            } elseif ($sDom > $sExt) {
                // Domicile gagne
                $stats[$domId]['gagne']++;
                $stats[$domId]['points']  += 3;
                $stats[$extId]['defaite']++;
            } elseif ($sDom < $sExt) {
                // Extérieur gagne
                $stats[$extId]['gagne']++;
                $stats[$extId]['points']  += 3;
                $stats[$domId]['defaite']++;
            } else {
                // Match nul
                $stats[$domId]['nul']++;
                $stats[$domId]['points'] += 1;
                $stats[$extId]['nul']++;
                $stats[$extId]['points'] += 1;
            }
        }
        //recuperation de l'id de chaque match
        $fixtureIds = $fixtures->pluck('id');

        //filtrer les cartons de chaque equipe
        $cartonsParEquipe = Carton::whereIn('fixture_id', $fixtureIds)
            ->get()
            ->groupBy(fn($c) => (string) $c->equipe_id);

        // Calculer différence de buts + cartons
        foreach ($equipes as $equipe) {
            $id = $equipe->id;

            $stats[$id]['difference_but'] =
                $stats[$id]['but_marque'] - $stats[$id]['but_encaisse'];

            $cartonsEquipe = $cartonsParEquipe->get((string) $id, collect());

            $stats[$id]['carton_jaune'] = (int) $cartonsEquipe
                ->filter(fn($c) => $c->type->value === 'jaune')
                ->count();

            $stats[$id]['carton_rouge'] = (int) $cartonsEquipe
                ->filter(fn($c) => $c->type->value === 'rouge')
                ->count();
        }

        return $stats;
    }

    /**
     * Classement de la poule : points, puis les critères de départage configurés (règle de la phase de groupes ou
     * règle générale du tournoi ; par défaut : différence de buts, buts marqués, moins de cartons jaunes).
     * Chaque place reçoit l'explication de ce qui la sépare de l'équipe suivante.
     */
    private function trierClassement(array $stats, Poule $poule, $fixtures): array
    {
        $t = $poule->tournoi ?? \App\Models\Tournoi::find($poule->tournoi_id);
        $ids = array_map('intval', array_keys($stats));
        $calcul = new \App\Services\Competition\Statistiques($fixtures->values(), $ids, \App\Services\Competition\Regles::bareme($t));
        $criteres = \App\Services\Competition\Regles::pour($t, \App\Services\Competition\Regles::cles($poule->phase, type: 'groupes'))['criteres'];
        $r = (new \App\Services\Competition\Departage($t, $calcul))->classer($ids, $criteres, parPoints: true);
        $noms = \App\Models\Equipe::whereIn('id', $ids)->pluck('nom', 'id');

        // Les points et les colonnes affichées restent ceux du tableau (matchs en cours compris), comme avant
        return array_map(function ($id) use ($stats, $r, $noms) {
            $suivant = $r['ordre'][array_search($id, $r['ordre'], true) + 1] ?? null;
            $raison = null;
            if ($suivant !== null) {
                $raison = isset($r['raisons'][$id.'-'.$suivant])
                    ? 'Devant '.$noms[$suivant].' : '.$r['raisons'][$id.'-'.$suivant]
                    : 'À égalité parfaite avec '.$noms[$suivant];
            }

            return $stats[$id] + ['explication' => $raison ? mb_substr($raison, 0, 255) : null];
        }, $r['ordre']);
    }

    private function sauvegarderClassement(Poule $poule, array $classement): void
    {
        foreach ($classement as $rang => $stats) {
            Classement::updateOrCreate(
                [
                    'poule_id'  => $poule->id,
                    'equipe_id' => $stats['equipe_id'],
                ],
                [
                    'tournoi_id'     => $poule->tournoi_id,
                    'rang'           => $rang + 1,
                    'points'         => $stats['points'],
                    'joue'           => $stats['joue'],
                    'gagne'          => $stats['gagne'],
                    'nul'            => $stats['nul'],
                    'defaite'        => $stats['defaite'],
                    'but_marque'     => $stats['but_marque'],
                    'but_encaisse'   => $stats['but_encaisse'],
                    'difference_but' => $stats['difference_but'],
                    'carton_jaune'   => $stats['carton_jaune'],
                    'carton_rouge'   => $stats['carton_rouge'],
                    'explication'    => $stats['explication'] ?? null,
                ]
            );
        }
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
