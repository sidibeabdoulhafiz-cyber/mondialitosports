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
        Schema::create('joueurs', function (Blueprint $table) {
            $table->id();
             $table->foreignId('equipe_id')->constrained('equipes')->cascadeOnDelete();
            $table->foreignId('poste_id')->nullable()->constrained('postes')->nullOnDelete();
            $table->string('nom');
            $table->string('prenom');
            $table->string('photo')->nullable();
            $table->integer('dorsard')->nullable();
            $table->decimal('poids', 5, 2)->nullable(); // poids en kg
            $table->decimal('taille', 5, 2)->nullable(); // taille en cm
            $table->date('date_naissance')->nullable();
            $table->boolean('est_actif')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('joueurs');
    }
};
