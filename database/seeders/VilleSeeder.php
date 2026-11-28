<?php
namespace Database\Seeders;

use App\Models\Ville;
use Illuminate\Database\Seeder;

class VilleSeeder extends Seeder
{
    public function run(): void
    {
        // Les 4 premières gardent leur numéro (1=Abidjan, 2=Bouaké, 3=Daloa, 4=Yamoussoukro) : les données de démonstration en dépendent.
        foreach (\App\Support\Localites::GRANDES_VILLES as $ville) {
            Ville::firstOrCreate(['nom' => $ville]);
        }
        foreach (\App\Support\Localites::toutes() as $ville) {
            Ville::firstOrCreate(['nom' => $ville]);
        }
    }
}