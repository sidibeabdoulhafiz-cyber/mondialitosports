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
        Schema::create('tournois', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ville_id')->nullable()->constrained('villes')->nullOnDelete();
            $table->foreignId('type_tournoi_id')->nullable()->constrained('type_tournois')->nullOnDelete();

            $table->string('nom');
            $table->string('slug')->unique();
            $table->string('logo')->nullable();
            $table->string('photo1')->nullable();
            $table->string('photo2')->nullable();
            $table->string('photo_couverture')->nullable();
            $table->text('description')->nullable();

            $table->date('date_debut');
            $table->date('date_fin');
            $table->integer('max_equipe')->default(16);
            $table->integer('max_equipe_poule')->default(4);
            $table->integer('nbr_equipe_qualifie_poule')->default(3);
            $table->enum('choix_derniere_equipe', ['best4e', 'tirage'])
                ->default('best4e');
            $table->integer('licences_gratuites')->default(10);

            $table->decimal('montant_inscription', 10, 2)->default(0);
            $table->timestamps();
            
            $table->enum('statut', ['brouillon', 'ouvert', 'en_cours', 'termine'])
                ->default('brouillon');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tournois');
    }
};
