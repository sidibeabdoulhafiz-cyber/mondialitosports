<?php
// database/seeders/TypeTournoiSeeder.php
namespace Database\Seeders;

use App\Models\TypeTournoi;
use Illuminate\Database\Seeder;

class TypeTournoiSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            ['nom' => 'Grand Poteaux', 'format' => '11 contre 11'],
            ['nom' => 'Petit Poteaux', 'format' => '7 contre 7'],
            ['nom' => 'Maracana',      'format' => '5 contre 5'],
            ['nom' => 'Basketball',    'format' => '5 contre 5'],
        ];

        foreach ($types as $type) {
            TypeTournoi::firstOrCreate(['nom' => $type['nom']], $type);   // relancer le remplissage ne crée pas de doublon
        }
    }
}