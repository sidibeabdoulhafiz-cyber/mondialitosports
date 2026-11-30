<?php

namespace App\Support;

use Carbon\CarbonInterface;

/** Texte d'un changement de date (match ou tournoi) : reporté, avancé, horaire modifié, nouvelle date à venir. */
final class ChangementDate
{
    public static function decrire(CarbonInterface $initiale, ?CarbonInterface $nouvelle, ?string $motif, bool $avecHeure, ?CarbonInterface $finInitiale = null): array
    {
        $jour = fn (CarbonInterface $d) => $d->translatedFormat('l j F').($d->year !== now()->year ? ' '.$d->year : '');
        $complet = fn (CarbonInterface $d) => $jour($d).($avecHeure ? ' à '.$d->format('H\hi') : '');
        $initialement = 'Initialement prévu le '.$complet($initiale);
        if (! $avecHeure && $finInitiale && ! $finInitiale->isSameDay($initiale)) {
            $initialement = 'Initialement prévu du '.$initiale->translatedFormat('j F').' au '.$jour($finInitiale);
        }

        [$type, $titre, $texte] = match (true) {
            $nouvelle === null => ['sans_date', 'Reporté', 'Reporté : nouvelle date à venir'],
            $avecHeure && $nouvelle->isSameDay($initiale) => ['horaire', 'Horaire modifié', 'Nouvel horaire : '.$nouvelle->format('H\hi')],
            $nouvelle->greaterThan($initiale) => ['reporte', 'Reporté', 'Reporté au '.$complet($nouvelle)],
            default => ['avance', 'Avancé', 'Avancé au '.$complet($nouvelle)],
        };

        return [
            'type' => $type,
            'titre' => $titre,
            'texte' => $texte,
            'initialement' => $initialement,
            'motif' => filled($motif) ? trim($motif) : null,
        ];
    }
}
