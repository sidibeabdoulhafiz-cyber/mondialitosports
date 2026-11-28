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
        Schema::create('fixtures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tournoi_id')->constrained('tournois')->cascadeOnDelete();
            $table->foreignId('phase_id')->constrained('phases')->cascadeOnDelete();
            $table->foreignId('poule_id')->nullable()->constrained('poules')->nullOnDelete();

            // Les deux équipes (RG1 de ton schéma : FK directes dans Match)
            $table->foreignId('equipe_domicile_id')->nullable()->constrained('equipes')->nullOnDelete();
            $table->foreignId('equipe_exterieur_id')->nullable()->constrained('equipes')->nullOnDelete();

            $table->foreignId('arbitre_id')->nullable()->constrained('arbitres')->nullOnDelete();

            $table->string('terrain')->nullable();       // Terrain
            $table->dateTime('date_planifie')->nullable(); // Date/heure planifiée
            $table->dateTime('date_reelle')->nullable();    // Date/heure réelle

            // Scores
            $table->integer('score_domicile')->nullable();
            $table->integer('score_exterieur')->nullable();

            $table->enum('statut', ['planifie', 'encours', 'termine', 'reporte', 'annule'])
                ->default('planifie');

            // Pour le tirage KO : numéro de match dans la phase
            $table->string('num_match')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fixtures');
    }
};
