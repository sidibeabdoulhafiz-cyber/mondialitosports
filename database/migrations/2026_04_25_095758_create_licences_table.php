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
        Schema::create('licences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('joueur_id')->constrained('joueurs')->cascadeOnDelete();
            $table->foreignId('equipe_id')->constrained('equipes')->cascadeOnDelete();
            $table->foreignId('tournoi_id')->constrained('tournois')->cascadeOnDelete();
            $table->boolean('est_gratuit')->default(true);  // gratuit ou payant
            $table->enum('statut', ['active', 'suspendu', 'expire'])->default('active');
            $table->string('numero_licence')->unique(); // Numéro de licence unique
            $table->date('expire_at')->nullable();
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('licences');
    }
};
