<?php

namespace Database\Seeders;

use App\Models\Fixture;
use App\Models\Phase;
use Illuminate\Database\Seeder;
use Carbon\Carbon;

class FixtureSeeder extends Seeder
{
    public function run(): void  // ← tout doit être DANS run()
    {
        // Phases
        // Phase de Poules
        $phase = Phase::firstOrCreate(
            ['tournoi_id' => 1, 'nom' => 'Phase de Groupes'],
            [
                'tournoi_id' => 1,
                'nom'        => 'Phase de Groupes',
                'type'       => 'groupes',      // ← TypePhase::Groupes
                'ordre'      => 1,
                'statut'     => 'en_cours',     // ← StatutPhase::EnCours
            ]
        );

        // Phase Éliminatoire
        $phaseElim = Phase::firstOrCreate(
            ['tournoi_id' => 1, 'nom' => 'Demi-Finales et Finale'],
            [
                'tournoi_id' => 1,
                'nom'        => 'Demi-Finales et Finale',
                'type'       => 'demi_finale',  // ← TypePhase::DemiFin
                'ordre'      => 2,
                'statut'     => 'en_attente',   // ← StatutPhase::EnAttente
            ]
        );

        $matchsPouleA = [
            ['domicile' => 1, 'exterieur' => 2, 'date' => '2026-05-03 15:00', 'num' => 'M01'],
            ['domicile' => 3, 'exterieur' => 4, 'date' => '2026-05-03 17:00', 'num' => 'M02'],
            ['domicile' => 1, 'exterieur' => 3, 'date' => '2026-05-07 15:00', 'num' => 'M03'],
            ['domicile' => 2, 'exterieur' => 4, 'date' => '2026-05-07 17:00', 'num' => 'M04'],
            ['domicile' => 1, 'exterieur' => 4, 'date' => '2026-05-10 15:00', 'num' => 'M05'],
            ['domicile' => 2, 'exterieur' => 3, 'date' => '2026-05-10 17:00', 'num' => 'M06'],
        ];

        $matchsPouleB = [
            ['domicile' => 5, 'exterieur' => 6, 'date' => '2026-05-04 15:00', 'num' => 'M07'],
            ['domicile' => 7, 'exterieur' => 8, 'date' => '2026-05-04 17:00', 'num' => 'M08'],
            ['domicile' => 5, 'exterieur' => 7, 'date' => '2026-05-08 15:00', 'num' => 'M09'],
            ['domicile' => 6, 'exterieur' => 8, 'date' => '2026-05-08 17:00', 'num' => 'M10'],
            ['domicile' => 5, 'exterieur' => 8, 'date' => '2026-05-11 15:00', 'num' => 'M11'],
            ['domicile' => 6, 'exterieur' => 7, 'date' => '2026-05-11 17:00', 'num' => 'M12'],
        ];

        $demisFinales = [
            ['domicile' => null, 'exterieur' => null, 'date' => '2026-05-17 15:00', 'num' => 'DF1'],
            ['domicile' => null, 'exterieur' => null, 'date' => '2026-05-17 17:00', 'num' => 'DF2'],
        ];

        $finale = [
            ['domicile' => null, 'exterieur' => null, 'date' => '2026-05-24 16:00', 'num' => 'FIN'],
        ];

        foreach ($matchsPouleA as $match) {
            Fixture::create([
                'tournoi_id'          => 1,
                'phase_id'            => $phase->id,
                'poule_id'            => null,
                'equipe_domicile_id'  => $match['domicile'],
                'equipe_exterieur_id' => $match['exterieur'],
                'arbitre_id'          => null,
                'terrain'             => 'Terrain de Cocody',
                'date_planifie'       => Carbon::parse($match['date']),
                'score_domicile'      => null,
                'score_exterieur'     => null,
                'statut'              => 'planifie',
                'num_match'           => $match['num'],
            ]);
        }

        foreach ($matchsPouleB as $match) {
            Fixture::create([
                'tournoi_id'          => 1,
                'phase_id'            => $phase->id,
                'poule_id'            => null,
                'equipe_domicile_id'  => $match['domicile'],
                'equipe_exterieur_id' => $match['exterieur'],
                'arbitre_id'          => null,
                'terrain'             => 'Terrain de Yopougon',
                'date_planifie'       => Carbon::parse($match['date']),
                'score_domicile'      => null,
                'score_exterieur'     => null,
                'statut'              => 'planifie',
                'num_match'           => $match['num'],
            ]);
        }

        foreach ($demisFinales as $match) {
            Fixture::create([
                'tournoi_id'          => 1,
                'phase_id'            => $phaseElim->id,
                'poule_id'            => null,
                'equipe_domicile_id'  => null,
                'equipe_exterieur_id' => null,
                'arbitre_id'          => null,
                'terrain'             => 'Terrain principal',
                'date_planifie'       => Carbon::parse($match['date']),
                'score_domicile'      => null,
                'score_exterieur'     => null,
                'statut'              => 'planifie',
                'num_match'           => $match['num'],
            ]);
        }

        foreach ($finale as $match) {
            Fixture::create([
                'tournoi_id'          => 1,
                'phase_id'            => $phaseElim->id,
                'poule_id'            => null,
                'equipe_domicile_id'  => null,
                'equipe_exterieur_id' => null,
                'arbitre_id'          => null,
                'terrain'             => 'Terrain principal',
                'date_planifie'       => Carbon::parse($match['date']),
                'score_domicile'      => null,
                'score_exterieur'     => null,
                'statut'              => 'planifie',
                'num_match'           => $match['num'],
            ]);
        }
    }
}
