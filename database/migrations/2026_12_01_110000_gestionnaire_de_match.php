<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lot 61 — Gestionnaire de match (mission §7). Uniquement des ajouts :
 * - fixtures : gestionnaire attitré, opérateur qui a la main et fin de son verrou ;
 * - buts / cartons : identifiant unique d'événement (anti-doublon), auteur, annulation motivée (jamais d'effacement) ;
 * - evenements_match : journal de tout ce qui se passe et de qui l'a fait (début, fin, remplacements, incidents,
 *   corrections, prise de main, validation) ;
 * - feuille_matchs : qui a validé la feuille.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fixtures', function (Blueprint $t) {
            $t->foreignId('gestionnaire_id')->nullable()->after('arbitre_id')->constrained('users')->nullOnDelete();
            $t->foreignId('operateur_id')->nullable()->after('gestionnaire_id')->constrained('users')->nullOnDelete();
            $t->timestamp('operateur_jusqua')->nullable()->after('operateur_id');
        });

        foreach (['buts', 'cartons'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->uuid('uuid')->nullable()->unique();
                $t->foreignId('auteur_id')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamp('annule_at')->nullable();
                $t->foreignId('annule_par')->nullable()->constrained('users')->nullOnDelete();
                $t->string('motif_annulation', 255)->nullable();
            });
        }

        Schema::create('evenements_match', function (Blueprint $t) {
            $t->id();
            $t->uuid('uuid')->unique();
            $t->foreignId('fixture_id')->constrained('fixtures')->cascadeOnDelete();
            $t->string('type', 30);                 // debut, fin, but, carton, remplacement, incident, correction, main, validation…
            $t->foreignId('equipe_id')->nullable()->constrained('equipes')->nullOnDelete();
            $t->foreignId('joueur_id')->nullable()->constrained('joueurs')->nullOnDelete();
            $t->foreignId('joueur_entrant_id')->nullable()->constrained('joueurs')->nullOnDelete();
            $t->unsignedSmallInteger('minute')->nullable();
            $t->string('details', 500)->nullable();
            $t->string('motif', 255)->nullable();   // obligatoire pour une correction
            $t->nullableMorphs('cible');            // but / carton concerné
            $t->foreignId('auteur_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['fixture_id', 'created_at']);
        });

        Schema::table('feuille_matchs', function (Blueprint $t) {
            $t->foreignId('valide_par')->nullable()->after('validated_at')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('feuille_matchs', fn (Blueprint $t) => $t->dropConstrainedForeignId('valide_par'));
        Schema::dropIfExists('evenements_match');
        foreach (['buts', 'cartons'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->dropConstrainedForeignId('annule_par');
                $t->dropConstrainedForeignId('auteur_id');
                $t->dropUnique(['uuid']);
                $t->dropColumn(['uuid', 'annule_at', 'motif_annulation']);
            });
        }
        Schema::table('fixtures', function (Blueprint $t) {
            $t->dropConstrainedForeignId('operateur_id');
            $t->dropConstrainedForeignId('gestionnaire_id');
            $t->dropColumn('operateur_jusqua');
        });
    }
};
