<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * - tournois.tableau_final : tableau final défini par l'organisation (premier tour « 1A-2B… », tours suivants « 1-3, 2-4 »).
 * - tournois.est_archive : tournoi déjà joué, saisi après coup (aucune alerte, aucun e-mail, saisie sans contrainte).
 * Ajouts seulement.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tournois', function (Blueprint $t) {
            $t->json('tableau_final')->nullable();
            $t->boolean('est_archive')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('tournois', function (Blueprint $t) {
            $t->dropColumn(['tableau_final', 'est_archive']);
        });
    }
};
