<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('classements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tournoi_id')->constrained('tournois')->cascadeOnDelete();
            $table->foreignId('poule_id')->constrained('poules')->cascadeOnDelete();
            $table->foreignId('equipe_id')->constrained('equipes')->cascadeOnDelete();

            // Stats de classement (recalculées automatiquement)
            $table->integer('rang')->default(0);
            $table->integer('points')->default(0);
            $table->integer('joue')->default(0);     // matchsjoue
            $table->integer('gagne')->default(0);       // victoire
            $table->integer('nul')->default(0);      // nul
            $table->integer('defaite')->default(0);     // defaite
            $table->integer('but_marque')->default(0);  // but_marque
            $table->integer('but_encaisse')->default(0); // butencaisse
            $table->integer('difference_but')->default(0);  // differencebut
            $table->integer('carton_jaune')->default(0);
            $table->integer('carton_rouge')->default(0);

            // Une seule ligne par équipe par groupe
            $table->unique(['tournoi_id', 'poule_id', 'equipe_id']);


            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('classements');
    }
};
