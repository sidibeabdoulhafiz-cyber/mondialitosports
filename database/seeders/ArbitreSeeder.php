<?php
namespace Database\Seeders;

use App\Models\Arbitre;
use Illuminate\Database\Seeder;

class ArbitreSeeder extends Seeder
{
    public function run(): void
    {
        $arbitres = [
            ['nom' => 'Yao',     'prenom' => 'Kouassi Emmanuel',  'telephone' => '0101000001'],
            ['nom' => 'Gbagbo',  'prenom' => 'Hervé Patrick',     'telephone' => '0101000002'],
            ['nom' => 'Ouattara','prenom' => 'Moussa Dramane',    'telephone' => '0101000003'],
            ['nom' => 'Konan',   'prenom' => 'N\'Guessan Albert', 'telephone' => '0101000004'],
            ['nom' => 'Dié',     'prenom' => 'Franck Junior',     'telephone' => '0101000005'],
        ];

        foreach ($arbitres as $arbitre) {
            Arbitre::create([
                'nom'       => $arbitre['nom'],
                'prenom'    => $arbitre['prenom'],
                'telephone' => $arbitre['telephone'],
                'photo'     => 'arbitres/default.jpg',
                'est_actif' => true,
            ]);
        }
    }
}