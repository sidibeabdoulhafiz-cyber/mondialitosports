<?php
// database/seeders/DatabaseSeeder.php
namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Données de référence : utiles en local comme en production.
        $this->call([
            PosteSeeder::class,
            VilleSeeder::class,
            TypeTournoiSeeder::class,
        ]);

        // Données de démonstration (mots de passe « password ») : JAMAIS en production.
        if (app()->environment('local', 'testing')) {
            $this->call([
                ArbitreSeeder::class,
                UserSeeder::class,
                TournoiSeeder::class,
                PhaseSeeder::class,
                PouleSeeder::class,
                EquipeSeeder::class,
                JoueurSeeder::class,
                DemoCompetitionSeeder::class, // matchs, classements, phases finales
            ]);
        }
    }
}