<?php
namespace Database\Seeders;

use App\Models\Ville;
use Illuminate\Database\Seeder;

class VilleSeeder extends Seeder
{
    public function run(): void
    {
        $villes = [
            'Abidjan', 'Bouaké', 'Daloa',
            'Yamoussoukro', 'San-Pédro', 'Korhogo',
            'Man', 'Gagnoa', 'Abengourou', 'Divo',
        ];

        foreach ($villes as $ville) {
            Ville::create(['nom' => $ville]);
        }
    }
}