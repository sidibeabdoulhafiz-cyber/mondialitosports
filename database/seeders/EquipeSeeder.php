<?php

namespace Database\Seeders;

use App\Models\Equipe;
use Illuminate\Database\Seeder;

class EquipeSeeder extends Seeder
{
    public function run(): void
    {
        // Villes : 1=Abidjan, 2=Bouaké, 3=Daloa, 4=Yamoussoukro
        // Présidents : IDs 2 à 21 (UserSeeder)

        $equipes = [
            // Poule A (poule_id=1) · 4 équipes
            ['nom' => 'Lions de Cocody',      'ville_id' => 1, 'president_id' => 2,  'poule_id' => 1],
            ['nom' => 'FC Yopougon',          'ville_id' => 1, 'president_id' => 3,  'poule_id' => 1],
            ['nom' => 'Étoile du Sud',        'ville_id' => 1, 'president_id' => 4,  'poule_id' => 1],
            ['nom' => 'AS Marcory',           'ville_id' => 1, 'president_id' => 5,  'poule_id' => 1],

            // Poule B (poule_id=2) · 4 équipes
            ['nom' => 'Djibril FC',           'ville_id' => 1, 'president_id' => 6,  'poule_id' => 2],
            ['nom' => 'Racing Abobo',         'ville_id' => 1, 'president_id' => 7,  'poule_id' => 2],
            ['nom' => 'Black Stars Adjamé',   'ville_id' => 1, 'president_id' => 8,  'poule_id' => 2],
            ['nom' => 'Royal Treichville',    'ville_id' => 1, 'president_id' => 9,  'poule_id' => 2],

            // Poule C (poule_id=3) · 4 équipes
            ['nom' => 'Espoir Koumassi',      'ville_id' => 2, 'president_id' => 10, 'poule_id' => 3],
            ['nom' => 'Jeunesse Bingerville', 'ville_id' => 2, 'president_id' => 11, 'poule_id' => 3],
            ['nom' => 'Stade Plateau',        'ville_id' => 2, 'president_id' => 12, 'poule_id' => 3],
            ['nom' => 'Académie Port-Bouët',  'ville_id' => 2, 'president_id' => 13, 'poule_id' => 3],

            // Poule D (poule_id=4) · 4 équipes
            ['nom' => 'Tigers Anyama',        'ville_id' => 2, 'president_id' => 14, 'poule_id' => 4],
            ['nom' => 'Union Koumassi',       'ville_id' => 3, 'president_id' => 15, 'poule_id' => 4],
            ['nom' => 'Phoenix Songon',       'ville_id' => 3, 'president_id' => 16, 'poule_id' => 4],
            ['nom' => 'Dragons Attécoubé',    'ville_id' => 3, 'president_id' => 17, 'poule_id' => 4],

            // Poule E (poule_id=5) · 4 équipes
            ['nom' => 'Élan Plateau',         'ville_id' => 3, 'president_id' => 18, 'poule_id' => 5],
            ['nom' => 'AS Cocody Nord',       'ville_id' => 4, 'president_id' => 19, 'poule_id' => 5],
            ['nom' => 'Jeunesse Treichville', 'ville_id' => 4, 'president_id' => 20, 'poule_id' => 5],
            ['nom' => 'Étoile Abidjan',       'ville_id' => 4, 'president_id' => 21, 'poule_id' => 5],
        ];

        foreach ($equipes as $equipe) {
            Equipe::create([
                'tournoi_id'   => 1,
                'ville_id'     => $equipe['ville_id'],
                'president_id' => $equipe['president_id'],
                'poule_id'     => $equipe['poule_id'],
                'nom'          => $equipe['nom'],
                'statut'       => 'approuve',
            ]);
        }
    }
}
