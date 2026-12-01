<?php

namespace App\Services\Competition;

use App\Models\Fixture;
use App\Models\JournalCompetition;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Programmation des matchs (date, heure, terrain), en masse ou un par un.
 * En masse : à partir d'une date et d'une heure de début, un créneau toutes les N minutes ; avec plusieurs terrains,
 * plusieurs matchs par créneau ; au-delà de l'heure de fin, on passe au lendemain à l'heure de début.
 * Les matchs déjà commencés ou terminés ne sont jamais déplacés.
 */
class Programmation
{
    /** @return array<int, array{date: Carbon, terrain: ?string}> clé = id du match */
    public function proposer(Collection $matchs, Carbon $debut, int $intervalle, array $terrains, string $finJournee = '22:00'): array
    {
        $intervalle = max(10, min(600, $intervalle));
        $terrains = array_values(array_filter(array_map('trim', $terrains))) ?: [null];
        $heureDebut = $debut->format('H:i');
        $creneau = $debut->copy();
        $plan = [];
        $i = 0;
        foreach ($matchs->values() as $m) {
            if ($i > 0 && $i % count($terrains) === 0) {
                $creneau->addMinutes($intervalle);
                if ($creneau->format('H:i') > $finJournee || $creneau->format('H:i') < $heureDebut) {
                    $creneau = $creneau->copy()->addDay()->setTimeFromTimeString($heureDebut);
                }
            }
            $plan[$m->id] = ['date' => $creneau->copy(), 'terrain' => $terrains[$i % count($terrains)]];
            $i++;
        }

        return $plan;
    }

    /** Applique une programmation (en masse ou d'un seul match). Retourne le nombre de matchs programmés. */
    public function appliquer(array $plan, User $admin): int
    {
        abort_unless($admin->estAdmin(), 403);
        $n = 0;
        DB::transaction(function () use ($plan, $admin, &$n) {
            foreach ($plan as $id => $p) {
                $f = Fixture::whereKey($id)->lockForUpdate()->first();
                if (! $f) {
                    continue;
                }
                if (in_array($f->statut?->value, ['encours', 'termine'], true)) {
                    throw ValidationException::withMessages(['matchs' => 'Le match '.$f->libelleTour().' a commencé : il ne peut pas être reprogrammé.']);
                }
                $f->update(['date_planifie' => $p['date'], 'terrain' => $p['terrain'] ?? $f->terrain]);
                $n++;
            }
            if ($n && ($t = Fixture::find(array_key_first($plan))?->tournoi)) {
                JournalCompetition::noter($t, $admin, 'programmation', $n.' match(s) programmé(s).');
            }
        });

        return $n;
    }
}
