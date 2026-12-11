<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Carrousel de l'accueil d'un tournoi : résultats, matchs à venir ou annonces choisis dans l'administration. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('diapos_tournoi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tournoi_id')->constrained('tournois')->cascadeOnDelete();
            $table->foreignId('fixture_id')->nullable()->constrained('fixtures')->nullOnDelete();
            $table->string('titre')->nullable();
            $table->string('sous_titre')->nullable();
            $table->string('image')->nullable();
            $table->string('lien')->nullable();
            $table->integer('ordre')->default(0);
            $table->boolean('est_actif')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('diapos_tournoi');
    }
};
