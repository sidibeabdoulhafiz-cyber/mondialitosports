<?php

namespace App\Services;

use App\Models\Fixture;
use Illuminate\Validation\ValidationException;

/**
 * Forfait d'une équipe (ou des deux), selon le règlement du tournoi :
 *  - forfait d'une équipe : elle perd sur le score du forfait (3-0 par défaut, tournois.score_forfait), l'autre gagne ;
 *  - double forfait : 0-0, les deux équipes perdent (0 point) ; l'organisation peut quand même désigner un vainqueur
 *    (facultatif en poule, obligatoire pour un match qui exige un vainqueur : tableau final ou barrage).
 * Le match passe « terminé » : classement, qualification et tableau final sont mis à jour comme pour un vrai résultat.
 */
class ForfaitService
{
    public function declarer(Fixture $f, string $qui, ?int $vainqueurId = null): void
    {
        if (! in_array($qui, ['domicile', 'exterieur', 'double'], true)) {
            throw ValidationException::withMessages(['qui' => 'Choisissez l’équipe qui déclare forfait.']);
        }
        $ids = [(int) $f->equipe_domicile_id, (int) $f->equipe_exterieur_id];
        if ($vainqueurId !== null && ! in_array($vainqueurId, $ids, true)) {
            throw ValidationException::withMessages(['vainqueur' => 'Le vainqueur doit être l’une des deux équipes du match.']);
        }
        if ($qui === 'double' && ! $vainqueurId && $f->exigeVainqueur()) {
            throw ValidationException::withMessages(['vainqueur' => 'Ce match doit avoir un vainqueur : désignez l’équipe qui se qualifie.']);
        }

        $n = max(1, (int) ($f->tournoi?->score_forfait ?? 3));
        [$dom, $ext] = match ($qui) {
            'domicile' => [0, $n],
            'exterieur' => [$n, 0],
            default => [0, 0],
        };
        $f->update([
            'forfait' => $qui,
            'forfait_vainqueur_id' => $qui === 'double' ? $vainqueurId : null,
            'score_domicile' => $dom, 'score_exterieur' => $ext,
            'tab_domicile' => null, 'tab_exterieur' => null,
            'statut' => 'termine',
        ]);
        // Le classement de poule tient compte du double forfait (voir ClassementService)
        if ($f->poule_id && ! $f->wasChanged(['statut', 'score_domicile', 'score_exterieur'])) {
            (new ClassementService)->recalculer($f->poule);
        }
    }

    public function annuler(Fixture $f): void
    {
        $f->update(['forfait' => null, 'forfait_vainqueur_id' => null, 'score_domicile' => null, 'score_exterieur' => null, 'statut' => 'planifie']);
    }
}
