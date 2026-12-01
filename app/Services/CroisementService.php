<?php

namespace App\Services;

use App\Enums\TypeCroisementEliminatoire;
use App\Enums\TypePhase;
use App\Models\Classement;
use App\Models\Croisement;
use App\Models\Phase;
use App\Models\Qualification;
use App\Models\Tournoi;
use App\Services\TypeCroisementService;
use Illuminate\Support\Collection;

class CroisementService
{
    //generation de des croisements
    /**
     * $pairesImposees : les duels ont déjà été calculés (systèmes d'affrontement du lot 36, App\Services\SystemesCroisement)
     * et sont enregistrés tels quels, dans cet ordre ; $typeCroisement ne sert alors qu'à mémoriser la famille de méthode.
     */
    public function genererCroisements(Tournoi $tournoi, TypeCroisementEliminatoire $typeCroisement, ?array $equipesCroisementLibre = [], bool $pairesImposees = false)
    {
        //recuperation de la phase propice
        $resultat = $this->trouverPhasePropice($tournoi);
        if ($resultat['success'] == false) {
            return $resultat;
        }

        //ici tout est OK on passe au type de croisement
        //on recupere la phase propice et le nombre d'equipe
        $phase = $resultat['phase'] ?? null;
        //randomisation
        $equipesTirage = $resultat['equipes']->shuffle()->values();
        $nombrequipes = $resultat['nbrEquipe'] ?? 0;
        $position_croisement = 1;
        //creation de la phase
        $phaseExiste = Phase::where('tournoi_id', $tournoi->id)
            ->where('type', $phase)
            ->first();

        if ($phaseExiste) {

            // Si c'est une phase de groupes encore active
            if (
                $phaseExiste->type->value === 'groupes'
                && in_array(
                    $phaseExiste->statut->value,
                    ['en_attente', 'en_cours']
                )
            ) {
                return [
                    'success' => false,
                    'titre' => 'Phase en cours',
                    'message' => 'Les matchs de poules sont incomplets'
                ];
            }

            // Sinon, une phase existe déjà
            return [
                'success' => false,
                'titre' => 'Phase existe',
                'message' => 'Cette phase existe déjà'
            ];
        } else {
            $nomPhase = $this->TrouveNomPhase($phase);
            $ordre = $this->ordrePhase($phase);

            $phaseCree = Phase::create([
                'tournoi_id' => $tournoi->id,
                'type' => $phase,
                'nom' => $nomPhase,
                'ordre' => $ordre,
                'type_croisement' => $typeCroisement->value,
            ]);
        }

        if ($pairesImposees) {
            if (count($equipesCroisementLibre ?? []) * 2 !== (int) $nombrequipes) {
                $phaseCree->delete();

                return ['success' => false, 'titre' => 'Duels incomplets', 'message' => 'Les duels calculés ne couvrent pas tous les qualifiés.'];
            }

            return (new TypeCroisementService)->croisementLibre($tournoi, $equipesCroisementLibre, $position_croisement, $phaseCree, $nomPhase);
        }

        if ($typeCroisement === TypeCroisementEliminatoire::Libre) {
            // En mode libre on ne vérifie pas la puissance de 2
            // On utilise directement les paires fournies par l'admin
            $nombrePaires = count($equipesCroisementLibre);
            if ($nombrePaires === 0) {
                return [
                    'success' => false,
                    'titre'   => 'Aucune paire',
                    'message' => 'Aucun croisement défini.',
                ];
            }
        }
        switch ($typeCroisement) {
            case TypeCroisementEliminatoire::Tirage:
                $action = (new TypeCroisementService)->croisementParTirage($tournoi, $equipesTirage, $nombrequipes, $position_croisement, $phaseCree, $nomPhase);
                return $action;
            case TypeCroisementEliminatoire::Libre:
                $action = (new TypeCroisementService)->croisementLibre(
                    $tournoi,                 // 1
                    $equipesCroisementLibre,  // 2 · les paires
                    $position_croisement,     // 3
                    $phaseCree,               // 4
                    $nomPhase                 // 5
                );
                return $action;
            case TypeCroisementEliminatoire::Classement:
                // Trier les équipes par points DESC puis difference_but DESC
                $equipesClassees = $this->classerEquipes($tournoi, $equipesTirage);

                $action = (new TypeCroisementService)->croisementParClassement(
                    $tournoi,
                    $equipesClassees,
                    $position_croisement,
                    $phaseCree,
                    $nomPhase
                );
                return $action;

            case TypeCroisementEliminatoire::Poule:
                $action = (new TypeCroisementService)->croisementParPoule(
                    $tournoi,
                    $equipesTirage, // équipes avec poule_id
                    $position_croisement,
                    $phaseCree,
                    $nomPhase
                );
                return $action;
            default:
                return [
                    'success' => false,
                    'titre' => 'Type iconnu',
                    'message' => 'Type iconnu'
                ];
        }
    }
    private function nomCroisement(TypeCroisementEliminatoire $typeCroisement): string
    {
        return $typeCroisement->label();
    }

    private function TrouveNomPhase(TypePhase $typePhase): string
    {
        return match ($typePhase) {
            TypePhase::Groupes           => 'Phase de groupes',
            TypePhase::TrenteDeuziemeFin => 'Trente-deuxième de finale',
            TypePhase::SeiziemeFin       => 'Seizième de finale',
            TypePhase::HuitiemeFin       => 'Huitième de finale',
            TypePhase::QuartFin          => 'Quart de finale',
            TypePhase::DemiFin           => 'Demi-finale',
            TypePhase::TroisiemePlace    => 'Match pour la 3e place',
            TypePhase::Finale            => 'Finale',
            TypePhase::Tour              => 'Tour',
            TypePhase::Barrage           => 'Barrage',
        };
    }

    private function ordrePhase(TypePhase $typePhase): int
    {
        return match ($typePhase) {
            TypePhase::Groupes           => 1,
            TypePhase::TrenteDeuziemeFin => 2,
            TypePhase::SeiziemeFin       => 3,
            TypePhase::HuitiemeFin       => 4,
            TypePhase::QuartFin          => 5,
            TypePhase::DemiFin           => 6,
            TypePhase::TroisiemePlace    => 7,
            TypePhase::Finale            => 8,
            TypePhase::Tour, TypePhase::Barrage => 20,
        };
    }

    private function peutParticiperPhaseEliminatoire(int $nbr): bool
    {
        return in_array(
            $nbr,
            [2, 4, 8, 16, 32],
            true
        );
    }

    private function nombreEquipePourEliminatoire(Tournoi $tournoi): array
    {
        // Vérifier s'il existe une phase de groupes
        $hasGroupes = $tournoi->phases()->where('type', TypePhase::Groupes->value)->exists();

        if ($hasGroupes) {
            // Récupère les qualifications et le nombre d'equipes
            $qualifies = Qualification::where('tournoi_id', $tournoi->id)
                ->with(['equipe', 'poule'])
                ->get();

            return [
                'nombre' => $qualifies->count(),
                'equipes' => $qualifies
            ];
        }

        // Pas de poules : on récupère les équipes du tournoi
        $equipes = $tournoi->equipes()->get();
        return [
            'nombre'  => $equipes->count(),
            'equipes' => $equipes,
        ];
    }
    //proposition de phase
    private function trouverPhasePropice(Tournoi $tournoi): array
    {
        // Appel une seule fois la méthode et récupère les deux valeurs
        $result = $this->nombreEquipePourEliminatoire($tournoi);
        $nbrEquipe   = $result['nombre'] ?? 0;
        $equipesPretes = $result['equipes'] ?? collect();

        // Vérifie que le nombre respecte les normes pour une phase éliminatoire
        $peutParticiper = $this->peutParticiperPhaseEliminatoire($nbrEquipe);

        if ($peutParticiper) {
            $phase = match ($nbrEquipe) {
                2  => TypePhase::Finale,
                4  => TypePhase::DemiFin,
                8  => TypePhase::QuartFin,
                16 => TypePhase::HuitiemeFin,
                32 => TypePhase::SeiziemeFin,
                default => 'Type de croisement inconnu.',
            };

            return [
                'success'  => true,
                'titre'    => 'Phase trouvée',
                'message'  => "Votre éliminatoire est généré !",
                'phase'    => $phase,
                'nbrEquipe' => $nbrEquipe,
                'equipes'  => $equipesPretes,

            ];
        }

        return [
            'success' => false,
            'titre'   => 'Nombre invalide',
            'message' => "Impossible d'avoir une phase éliminatoire avec $nbrEquipe équipe(s).",
        ];
    }
    public function getEquipesPourPhase(Tournoi $tournoi): array
    {
        $resultat = $this->trouverPhasePropice($tournoi);
        if (!$resultat['success']) {
            return [];
        }
        return $resultat['equipes']->toArray(); // collection d’équipes prêtes
    }

    private function classerEquipes(Tournoi $tournoi, $equipes): Collection
    {
        // Si phase de groupes existe → trier par classement
        $hasGroupes = $tournoi->phases()
            ->where('type', TypePhase::Groupes->value)
            ->exists();

        if ($hasGroupes) {
            // Récupérer les classements et trier
            return Classement::where('tournoi_id', $tournoi->id)
                ->with('equipe')
                ->orderByDesc('points')
                ->orderByDesc('difference_but')
                ->orderByDesc('but_marque')
                ->orderBy('carton_jaune')
                ->get()
                ->map(fn($c) => $c->equipe) // retourner les objets Equipe
                ->filter()
                ->values();
        }

        // Pas de groupes → retourner les équipes telles quelles
        return collect($equipes);
    }
}
