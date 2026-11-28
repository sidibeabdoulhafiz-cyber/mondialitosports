<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Annonces : encarts promotionnels (autres tournois, événements sportifs, partenaires)
 * affichés discrètement sur le site, distincts des actualités.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('annonces', function (Blueprint $table) {
            $table->id();
            $table->string('titre', 90);
            $table->string('texte', 220)->nullable();
            $table->string('image')->nullable();
            $table->string('lien')->nullable();
            $table->string('libelle_bouton', 30)->nullable();
            $table->string('annonceur', 80)->nullable();   // ex. « Ligue de Yamoussoukro », « Partenaire »
            $table->json('emplacements');                   // accueil, actualites, tournoi
            $table->date('debut_at')->nullable();
            $table->date('fin_at')->nullable();
            $table->unsignedSmallInteger('ordre')->default(0);
            $table->boolean('est_active')->default(true);
            $table->unsignedInteger('clics')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('annonces');
    }
};
