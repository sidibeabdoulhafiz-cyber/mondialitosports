<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Module « moteur de compétition » : règles de classement et de départage configurables (générales et par phase),
 * élimination « tour par tour » (24 → 12 → 6 → 3…), tirages préparés puis publiés, décisions de qualification
 * expliquées, journal d'audit. Ajouts seulement : les tournois existants gardent leur fonctionnement.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tournois', function (Blueprint $t) {
            $t->string('mode_elimination', 20)->default('tableau');            // tableau (puissance de 2) | tour_par_tour
            $t->string('regle_impair', 30)->default('exemption_tirage');      // exemption_tirage | exemption_criteres | repechage
            $t->string('regle_nul', 30)->default('tirs_au_but');              // tirs_au_but | prolongations_tab | criteres
            $t->json('criteres')->nullable();                                 // règle générale : critères ordonnés
            $t->json('bareme_fair_play')->nullable();                         // {jaune, jaune_rouge, rouge}
            $t->json('regles_phases')->nullable();                            // règles particulières par phase
            $t->json('ordre_tirage')->nullable();                             // critère « tirage au sort » : ordre tiré une fois, gardé
        });
        Schema::table('phases', function (Blueprint $t) {
            $t->unsignedTinyInteger('numero_tour')->nullable();
            $t->json('regles')->nullable();      // copie des règles appliquées à cette phase (traçabilité)
        });
        Schema::table('classements', function (Blueprint $t) {
            $t->string('explication', 255)->nullable();   // « devant X : meilleure attaque (7 contre 5) »
        });

        Schema::create('tirages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tournoi_id')->constrained('tournois')->cascadeOnDelete();
            $t->foreignId('phase_id')->nullable()->constrained('phases')->nullOnDelete();
            $t->unsignedTinyInteger('numero_tour');
            $t->string('statut', 20)->default('brouillon');   // brouillon | publie | remplace | abandonne
            $t->string('methode', 160);
            $t->json('resultat');                             // duels, exemptions, repêchages et leurs raisons
            $t->foreignId('prepare_par')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('publie_par')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('publie_at')->nullable();
            $t->string('motif', 255)->nullable();             // motif d'une modification après publication
            $t->foreignId('remplace_id')->nullable()->constrained('tirages')->nullOnDelete();
            $t->timestamps();
            $t->index(['tournoi_id', 'numero_tour', 'statut']);
        });

        Schema::create('decisions_qualification', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tournoi_id')->constrained('tournois')->cascadeOnDelete();
            $t->foreignId('phase_id')->constrained('phases')->cascadeOnDelete();
            $t->foreignId('equipe_id')->constrained('equipes')->cascadeOnDelete();
            $t->string('decision', 20);           // qualifiee | eliminee | exemptee | repechee | champion
            $t->string('explication', 255);
            $t->timestamps();
            $t->unique(['phase_id', 'equipe_id']);   // une seule décision par équipe et par phase
        });

        Schema::create('journal_competition', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tournoi_id')->constrained('tournois')->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('action', 40);
            $t->text('details')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journal_competition');
        Schema::dropIfExists('decisions_qualification');
        Schema::dropIfExists('tirages');
        Schema::table('classements', fn (Blueprint $t) => $t->dropColumn('explication'));
        Schema::table('phases', fn (Blueprint $t) => $t->dropColumn(['numero_tour', 'regles']));
        Schema::table('tournois', fn (Blueprint $t) => $t->dropColumn(['mode_elimination', 'regle_impair', 'regle_nul', 'criteres', 'bareme_fair_play', 'regles_phases', 'ordre_tirage']));
    }
};
