<?php
// database/seeders/PhaseSeeder.php
namespace Database\Seeders;

use App\Models\Phase;
use Illuminate\Database\Seeder;

class PhaseSeeder extends Seeder
{
    
    public function run(): void
    {
        $phases = [
            ['nom' => 'Phase de groupes', 'type' => 'groupes',      'ordre' => 1],
            ['nom' => 'Quarts de finale', 'type' => 'quart_finale', 'ordre' => 2],
            ['nom' => 'Demi-finales',     'type' => 'demi_finale',  'ordre' => 3],
            ['nom' => 'Finale',           'type' => 'finale',       'ordre' => 4],
        ];

        foreach ($phases as $phase) {
            Phase::create([
                'tournoi_id' => 1,
                'nom'        => $phase['nom'],
                'type'       => $phase['type'],
                'ordre'      => $phase['ordre'],
                'statut'     => 'en_attente',
            ]);
        }
    }
}