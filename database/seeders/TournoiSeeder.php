<?php
// database/seeders/TournoiSeeder.php
namespace Database\Seeders;

use App\Models\Tournoi;
use Illuminate\Database\Seeder;

class TournoiSeeder extends Seeder
{
    public function run(): void
    {
        Tournoi::create([
            'ville_id'           => 1, // Abidjan
            'type_tournoi_id'    => 1, // Grand Poteaux
            'nom'                => 'Mondialito Abidjan 2026',
            'slug'               => 'mondialito-abidjan-2026',
            'description'        => 'Le grand tournoi de football inter-quartiers d\'Abidjan',
            'logo'               => null,
            'date_debut'         => '2026-05-01',
            'date_fin'           => '2026-05-31',
            'max_equipe'         => 8,
            'max_equipe_poule'   => 4,
            'nbr_equipe_qualifie_poule' => 2,
            'licences_gratuites'    => 10,
            'montant_inscription'=> 50000,
            'statut'             => 'ouvert',
        ]);
    }
}