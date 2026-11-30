<?php

namespace App\Services;

use App\Models\Fixture;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Programmation en masse : les matchs choisis reçoivent une date et une heure,
 * du premier au dernier jour donnés, seulement les jours de match cochés, aux heures indiquées (plusieurs matchs par jour possibles).
 * Une équipe ne joue jamais deux fois le même jour (option), et les matchs gardent leur ordre (journées de poule).
 */
class ProgrammationService
{
    /**
     * @param  array<int, int>  $jours  jours de la semaine (1 = lundi … 7 = dimanche)
     * @param  array<int, string>  $heures  « 15:00 », « 17:30 »…
     * @return array{programmes: int, restants: int}
     */
    public function programmer(Collection $matchs, string $du, string $au, array $jours, array $heures, ?string $terrain = null, bool $unParJour = true): array
    {
        $heures = collect($heures)->map(fn ($h) => trim((string) $h))->filter(fn ($h) => preg_match('/^\d{1,2}[:h]\d{2}$/', $h))
            ->map(fn ($h) => str_replace('h', ':', $h))->unique()->sort()->values();
        if ($heures->isEmpty()) {
            throw ValidationException::withMessages(['heures' => 'Indiquez au moins une heure de match (ex. 15:00).']);
        }
        if (! $jours) {
            throw ValidationException::withMessages(['jours' => 'Cochez au moins un jour de match.']);
        }
        $debut = Carbon::parse($du)->startOfDay();
        $fin = Carbon::parse($au)->endOfDay();
        if ($fin->lt($debut)) {
            throw ValidationException::withMessages(['au' => 'La date de fin doit être après la date de début.']);
        }

        // Créneaux dans l'ordre : chaque jour de match, chaque heure
        $creneaux = [];
        for ($d = $debut->copy(); $d->lte($fin); $d->addDay()) {
            if (in_array($d->isoWeekday(), array_map('intval', $jours), true)) {
                foreach ($heures as $h) {
                    [$hh, $mm] = array_map('intval', explode(':', $h));
                    $creneaux[] = $d->copy()->setTime($hh, $mm);
                }
            }
        }

        $aPlacer = $matchs->sortBy([['date_planifie', 'asc'], ['id', 'asc']])->values();
        $occupe = [];   // [date => [equipe_id => true]]
        $pris = [];     // index des créneaux utilisés
        $programmes = 0;
        foreach ($aPlacer as $m) {
            foreach ($creneaux as $i => $c) {
                if (isset($pris[$i])) {
                    continue;
                }
                $jour = $c->toDateString();
                $equipes = array_filter([(int) $m->equipe_domicile_id, (int) $m->equipe_exterieur_id]);
                if ($unParJour && collect($equipes)->contains(fn ($e) => isset($occupe[$jour][$e]))) {
                    continue;
                }
                $m->update(array_filter(['date_planifie' => $c, 'terrain' => $terrain ?: null], fn ($v) => $v !== null));
                $pris[$i] = true;
                foreach ($equipes as $e) {
                    $occupe[$jour][$e] = true;
                }
                $programmes++;
                continue 2;
            }
        }

        return ['programmes' => $programmes, 'restants' => $aPlacer->count() - $programmes];
    }
}
