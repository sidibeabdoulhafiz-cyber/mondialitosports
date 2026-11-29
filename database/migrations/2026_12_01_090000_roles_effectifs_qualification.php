<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lot 32 : demande de présidence, plafonds de joueurs et de licences, retrait de joueurs sur accord,
 * équipe disqualifiée, systèmes de qualification supplémentaires, barrages.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('demande_president')->default(false);
        });

        Schema::table('tournois', function (Blueprint $table) {
            $table->unsignedSmallInteger('max_joueurs_equipe')->nullable();
            $table->unsignedSmallInteger('licences_supplementaires_max')->nullable();
        });

        Schema::table('joueurs', function (Blueprint $table) {
            $table->timestamp('retrait_demande_at')->nullable();
            $table->text('retrait_motif')->nullable();
            $table->string('retrait_reponse')->nullable();
        });

        // Barrage pour la dernière place : matchs repérés par ce champ (null = match ordinaire)
        Schema::table('fixtures', function (Blueprint $table) {
            $table->boolean('est_barrage')->default(false);
        });

        // Les listes fermées (ENUM) deviennent du texte pour accepter les nouveaux statuts et systèmes
        Schema::table('equipes', function (Blueprint $table) {
            $table->string('statut', 30)->default('en_attente')->change();
        });
        Schema::table('tournois', function (Blueprint $table) {
            $table->string('choix_derniere_equipe', 30)->default('best4e')->change();
        });
    }

    public function down(): void
    {
        Schema::table('fixtures', fn (Blueprint $t) => $t->dropColumn('est_barrage'));
        Schema::table('joueurs', fn (Blueprint $t) => $t->dropColumn(['retrait_demande_at', 'retrait_motif', 'retrait_reponse']));
        Schema::table('tournois', fn (Blueprint $t) => $t->dropColumn(['max_joueurs_equipe', 'licences_supplementaires_max']));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('demande_president'));
    }
};
