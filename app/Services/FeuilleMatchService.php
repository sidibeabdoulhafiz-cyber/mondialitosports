<?php

namespace App\Services;

use App\Models\But;
use App\Models\Carton;
use App\Models\Fixture;
use App\Models\Joueur;
use Illuminate\Validation\ValidationException;

/**
 * Feuille de match : buts et cartons. Le score se recalcule à partir des buts (un « contre son camp » compte pour l'adversaire),
 * et le classement de la poule suit automatiquement (voir Fixture::booted).
 */
class FeuilleMatchService
{
    /** Seuls les joueurs des deux équipes du match peuvent marquer ou être sanctionnés. */
    public function joueurDuMatch(Fixture $match, int $joueurId): Joueur
    {
        $joueur = Joueur::whereIn('equipe_id', array_filter([$match->equipe_domicile_id, $match->equipe_exterieur_id]))->find($joueurId);
        if (! $joueur) {
            throw ValidationException::withMessages(['joueur_id' => 'Ce joueur ne fait partie d’aucune des deux équipes du match.']);
        }

        return $joueur;
    }

    public function ajouterBut(Fixture $match, int $joueurId, ?int $minute, string $type = 'normal'): But
    {
        $joueur = $this->joueurDuMatch($match, $joueurId);
        $but = But::create(['fixture_id' => $match->id, 'joueur_id' => $joueur->id, 'equipe_id' => $joueur->equipe_id, 'minute' => $minute, 'type' => $type]);
        $this->recalculerScore($match);
        \App\Events\ButMarque::dispatch($but);   // après le nouveau score (alerte « suivre le tournoi »)

        return $but;
    }

    public function supprimerBut(Fixture $match, int $butId): void
    {
        But::where('fixture_id', $match->id)->whereKey($butId)->delete();
        $this->recalculerScore($match);
    }

    public function ajouterCarton(Fixture $match, int $joueurId, ?int $minute, string $type, ?string $raison = null): Carton
    {
        $joueur = $this->joueurDuMatch($match, $joueurId);
        $carton = Carton::create(['fixture_id' => $match->id, 'joueur_id' => $joueur->id, 'equipe_id' => $joueur->equipe_id, 'minute' => $minute, 'type' => $type, 'raison' => $raison]);
        $this->recalculerClassement($match);
        \App\Events\CartonDonne::dispatch($carton);

        return $carton;
    }

    public function supprimerCarton(Fixture $match, int $cartonId): void
    {
        Carton::where('fixture_id', $match->id)->whereKey($cartonId)->delete();
        $this->recalculerClassement($match);
    }

    public function recalculerScore(Fixture $match): void
    {
        $dom = 0;
        $ext = 0;
        foreach (But::where('fixture_id', $match->id)->get() as $b) {
            // Parenthèses indispensables : « = » passe avant « xor » en PHP.
            $pourDomicile = (($b->equipe_id == $match->equipe_domicile_id) xor (($b->type?->value ?? $b->type) === 'csc'));
            $pourDomicile ? $dom++ : $ext++;
        }
        $match->update(['score_domicile' => $dom, 'score_exterieur' => $ext]);   // déclenche le recalcul du classement
    }

    private function recalculerClassement(Fixture $match): void
    {
        if ($match->poule_id && ($poule = $match->poule)) {
            (new ClassementService)->recalculer($poule);
        }
    }

    /** Buts à afficher du côté d'une équipe (y compris les « contre son camp » de l'adversaire). */
    public static function butsPour(Fixture $match, ?int $equipeId)
    {
        return $match->buts->filter(fn ($b) => ($b->equipe_id == $equipeId) xor (($b->type?->value ?? $b->type) === 'csc'));
    }
}
