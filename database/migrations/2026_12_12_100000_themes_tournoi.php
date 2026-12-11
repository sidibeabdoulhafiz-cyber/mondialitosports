<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Thème graphique d'une édition (8e, 9e, 10e…) : cadre autour des écussons, symbole à la place de « VS », élément
 * tournant de l'annonce, décors d'angle. Un thème se réutilise d'un tournoi à l'autre.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('themes_tournoi', function (Blueprint $table) {
            $table->id();
            $table->string('nom');
            $table->string('cadre_logo')->nullable();
            $table->unsignedSmallInteger('cadre_marge')->default(18);   // en %, débord du cadre autour de l'écusson
            $table->string('symbole_vs')->nullable();
            $table->string('element_tournant')->nullable();
            $table->string('decor_gauche')->nullable();
            $table->string('decor_droite')->nullable();
            $table->timestamps();
        });

        Schema::table('tournois', function (Blueprint $table) {
            $table->foreignId('theme_tournoi_id')->nullable()->after('ville_id')->constrained('themes_tournoi')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tournois', function (Blueprint $table) {
            $table->dropConstrainedForeignId('theme_tournoi_id');
        });
        Schema::dropIfExists('themes_tournoi');
    }
};
