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
        Schema::create('croisements', function (Blueprint $table) {
    $table->id();

    $table->foreignId('tournoi_id')
          ->constrained('tournois')
          ->cascadeOnDelete();

    $table->foreignId('phase_id')
          ->constrained('phases')
          ->cascadeOnDelete();

    $table->foreignId('fixture_id')
          ->nullable()
          ->constrained('fixtures')
          ->nullOnDelete();  // Si le match est supprimé, on remet NULL

    // Les 3 FK ambiguës vers equipes — nullable car remplies progressivement
    $table->foreignId('equipe1_id')
          ->nullable()
          ->constrained('equipes')
          ->nullOnDelete();

    $table->foreignId('equipe2_id')
          ->nullable()
          ->constrained('equipes')
          ->nullOnDelete();

    $table->foreignId('gagnant_id')
          ->nullable()
          ->constrained('equipes')
          ->nullOnDelete();

    // Position dans le tableau KO (1, 2, 3...)
    $table->integer('position_croisement');


    $table->timestamps();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('croisements');
    }
};
