<?php
// database/seeders/DatabaseSeeder.php
namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            PosteSeeder::class,        // 1. Postes (pas de dépendances)
            VilleSeeder::class,        // 2. Villes
            TypeTournoiSeeder::class,  // 3. Types de tournoi
            ArbitreSeeder::class,      // 4. Arbitres
            UserSeeder::class,         // 5. Users (admin + présidents)
            TournoiSeeder::class,      // 6. Tournoi (dépend ville + type)
            PhaseSeeder::class,        // 7. Phases (dépend tournoi)
            PouleSeeder::class,        // 8. Poules (dépend phase)
            EquipeSeeder::class,       // 9. Équipes (dépend tournoi + user)
            JoueurSeeder::class,       // 10. Joueurs (dépend équipe + poste)
        ]);
    }
}