<?php

namespace Database\Seeders;

use App\Models\Poste;
use Illuminate\Database\Seeder;

class PosteSeeder extends Seeder
{
    public function run(): void
    {
        $postes = [
            'Gardien de but',
            'Défenseur central',
            'Défenseur latéral droit',
            'Défenseur latéral gauche',
            'Milieu défensif',
            'Milieu central',
            'Milieu offensif',
            'Ailier droit',
            'Ailier gauche',
            'Attaquant de pointe',
        ];

        foreach ($postes as $poste) {
            Poste::firstOrCreate(['nom' => $poste]);   // relancer le remplissage ne crée pas de doublon
        }
    }
}