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
        Schema::create('equipes', function (Blueprint $table) {
            $table->id();
             $table->foreignId('tournoi_id')->constrained()->cascadeOnDelete();
             $table->foreignId('ville_id')->nullable()->constrained('villes')->nullOnDelete();
            $table->foreignId('poule_id')->nullable()->constrained('poules')->nullOnDelete();
            // Le président est un utilisateur Laravel
            $table->foreignId('president_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nom');          // Nom de l'équipe
            $table->string('logo')->nullable();
            $table->enum('statut', ['en_attente', 'approuve', 'rejete'])->default('en_attente');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('equipes');
    }
};
