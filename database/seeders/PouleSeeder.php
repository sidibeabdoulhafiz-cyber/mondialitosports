<?php

namespace Database\Seeders;

use App\Models\Poule;
use Illuminate\Database\Seeder;

class PouleSeeder extends Seeder
{
    public function run(): void
    {
        $poules = [
            ['nom' => 'Poule A', 'phase_id' => 1],
            ['nom' => 'Poule B', 'phase_id' => 1],
            ['nom' => 'Poule C', 'phase_id' => 1],
            ['nom' => 'Poule D', 'phase_id' => 1],
            ['nom' => 'Poule E', 'phase_id' => 1],
        ];

        foreach ($poules as $poule) {
            Poule::create([
                'tournoi_id' => 1,
                'phase_id'   => 1,
                'nom'        => $poule['nom'],
            ]);
        }
    }
}