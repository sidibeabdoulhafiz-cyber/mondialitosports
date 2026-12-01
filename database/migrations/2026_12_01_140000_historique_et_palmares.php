<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lot 67 — Historique des compétitions (mission §14) et palmarès (mission §15). Ajouts seulement.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tournois', function (Blueprint $t) {
            $t->boolean('historique_publie')->default(false);   // publication contrôlée par l'administration
            $t->text('bilan')->nullable();                      // quelques lignes sur l'édition
        });

        Schema::create('distinctions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tournoi_id')->constrained('tournois')->cascadeOnDelete();
            $t->string('type', 30);              // champion, finaliste, troisieme, meilleur_buteur, meilleur_joueur, meilleur_gardien, fair_play, autre
            $t->string('libelle', 120)->nullable();   // pour « autre » ou un intitulé particulier
            $t->foreignId('equipe_id')->nullable()->constrained('equipes')->nullOnDelete();
            $t->foreignId('joueur_id')->nullable()->constrained('joueurs')->nullOnDelete();
            $t->string('valeur', 60)->nullable();     // « 7 buts »
            $t->string('statut', 20)->default('proposee');   // proposee | validee
            $t->foreignId('valide_par')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('valide_at')->nullable();
            $t->unsignedSmallInteger('ordre')->default(0);
            $t->timestamps();
            $t->index(['tournoi_id', 'statut']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('distinctions');
        Schema::table('tournois', fn (Blueprint $t) => $t->dropColumn(['historique_publie', 'bilan']));
    }
};
