<?php
namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Admin principal
        User::forceCreate([
            'name'      => 'Administrateur Mondialito',
            'email'     => 'admin@mondialito.ci',
            'telephone' => '0707000001',
            'password'  => Hash::make('password'),
            'role'      => 'admin',
            'email_verified_at' => now(),
        ]);

        // Présidents d'équipes (IDs 2 à 21)
        $presidents = [
            ['name' => 'Koné Ibrahim',       'email' => 'kone@mondialito.ci',       'telephone' => '0707000002'],
            ['name' => 'Coulibaly Mamadou',  'email' => 'coulibaly@mondialito.ci',  'telephone' => '0707000003'],
            ['name' => 'Bamba Seydou',       'email' => 'bamba@mondialito.ci',      'telephone' => '0707000004'],
            ['name' => 'Traoré Adama',       'email' => 'traore@mondialito.ci',     'telephone' => '0707000005'],
            ['name' => 'Diallo Oumar',       'email' => 'diallo@mondialito.ci',     'telephone' => '0707000006'],
            ['name' => 'Touré Issouf',       'email' => 'toure@mondialito.ci',      'telephone' => '0707000007'],
            ['name' => 'Sanogo Lacina',      'email' => 'sanogo@mondialito.ci',     'telephone' => '0707000008'],
            ['name' => 'Doumbia Souleymane', 'email' => 'doumbia@mondialito.ci',    'telephone' => '0707000009'],
            ['name' => 'Kouadio Patrice',    'email' => 'kouadio@mondialito.ci',    'telephone' => '0707000010'],
            ['name' => 'Yao Martial',        'email' => 'yao@mondialito.ci',        'telephone' => '0707000011'],
            ['name' => 'N\'Guessan Hervé',   'email' => 'nguessan@mondialito.ci',   'telephone' => '0707000012'],
            ['name' => 'Ahoua Clément',      'email' => 'ahoua@mondialito.ci',      'telephone' => '0707000013'],
            ['name' => 'Kouakou Jean',       'email' => 'kouakou@mondialito.ci',    'telephone' => '0707000014'],
            ['name' => 'Ehouman Serge',      'email' => 'ehouman@mondialito.ci',    'telephone' => '0707000015'],
            ['name' => 'Koffi Daniel',       'email' => 'koffi@mondialito.ci',      'telephone' => '0707000016'],
            ['name' => 'Gnoleba Armand',     'email' => 'gnoleba@mondialito.ci',    'telephone' => '0707000017'],
            ['name' => 'Ouattara Karim',     'email' => 'ouattara@mondialito.ci',   'telephone' => '0707000018'],
            ['name' => 'Soro Bakary',        'email' => 'soro@mondialito.ci',       'telephone' => '0707000019'],
            ['name' => 'Kouassi Franck',     'email' => 'kouassi@mondialito.ci',    'telephone' => '0707000020'],
            ['name' => 'N\'Dri Alain',       'email' => 'ndri@mondialito.ci',       'telephone' => '0707000021'],
        ];

        foreach ($presidents as $president) {
            User::forceCreate([
                'name'      => $president['name'],
                'email'     => $president['email'],
                'telephone' => $president['telephone'],
                'password'  => Hash::make('password'),
                'role'      => 'president',
                'email_verified_at' => now(),
            ]);
        }
    }
}
