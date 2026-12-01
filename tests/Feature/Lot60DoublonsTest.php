<?php

use App\Models\Poste;
use App\Models\Tournoi;
use App\Models\TypeTournoi;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

test('relancer le remplissage des listes ne crée aucun doublon (disciplines, postes)', function () {
    $this->seed();
    $this->seed(\Database\Seeders\TypeTournoiSeeder::class);
    $this->seed(\Database\Seeders\PosteSeeder::class);
    expect(TypeTournoi::where('nom', 'Basketball')->count())->toBe(1)
        ->and(Poste::where('nom', 'Gardien de but')->count())->toBe(1);
});

test('la migration fusionne les doublons existants et garde les tournois rattachés', function () {
    $this->seed();
    $migration = require database_path('migrations/2026_12_01_100000_fusionner_doublons_disciplines_postes.php');
    $migration->down();   // situation de la production : pas d'index unique
    $basket = TypeTournoi::where('nom', 'Basketball')->value('id');
    $copie1 = DB::table('type_tournois')->insertGetId(['nom' => 'Basketball', 'format' => '5 contre 5', 'created_at' => now(), 'updated_at' => now()]);
    $copie2 = DB::table('type_tournois')->insertGetId(['nom' => 'Basketball', 'format' => '5 contre 5', 'created_at' => now(), 'updated_at' => now()]);
    $t = Tournoi::firstOrFail();
    $t->forceFill(['type_tournoi_id' => $copie2])->saveQuietly();

    $migration->up();

    expect(TypeTournoi::where('nom', 'Basketball')->pluck('id')->all())->toBe([$basket])
        ->and($t->fresh()->type_tournoi_id)->toBe($basket)
        ->and(collect(Schema::getIndexes('type_tournois'))->pluck('name'))->toContain('type_tournois_nom_unique');
    expect(fn () => DB::table('type_tournois')->insert(['nom' => 'Basketball', 'format' => 'x']))->toThrow(\Illuminate\Database\QueryException::class);
});
