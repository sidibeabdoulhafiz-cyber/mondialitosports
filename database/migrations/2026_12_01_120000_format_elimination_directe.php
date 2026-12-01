<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lot 62 — Format « élimination directe » sans poules (mission §6). Ajouts seulement ; les tournois existants
 * restent au format « poules » (valeur par défaut).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tournois', function (Blueprint $t) {
            $t->string('format_competition', 20)->default('poules');   // poules | elimination
            $t->text('regles_elimination')->nullable();                // règles affichées avant le début
            $t->json('tirage_tableau')->nullable();                    // trace du tirage : qui, quand, ordre, exemptions
        });
        Schema::table('equipes', function (Blueprint $t) {
            $t->unsignedTinyInteger('tete_de_serie')->nullable();      // 1 = meilleure tête de série
        });
    }

    public function down(): void
    {
        Schema::table('equipes', fn (Blueprint $t) => $t->dropColumn('tete_de_serie'));
        Schema::table('tournois', fn (Blueprint $t) => $t->dropColumn(['format_competition', 'regles_elimination', 'tirage_tableau']));
    }
};
