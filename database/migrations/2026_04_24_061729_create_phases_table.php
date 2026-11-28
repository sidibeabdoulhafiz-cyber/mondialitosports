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
        Schema::create('phases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tournoi_id')->constrained('tournois')->cascadeOnDelete();
            $table->string('nom');          // "Phase de groupes", "Quarts de finale"
            $table->string('type');         //groupe,quart
            $table->integer('ordre');        // 1 = première phase
            $table->enum('statut', ['en_attente', 'en_cours', 'termine'])->default('en_attente');
            $table->enum('type_croisement', ['tirage', 'poules','classement', 'libre'])->default('tirage');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('phases');
    }
};
