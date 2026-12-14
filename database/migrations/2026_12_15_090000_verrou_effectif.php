<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tournoi fermé (ni « inscriptions ouvertes » ni « en cours ») : l'effectif et les licences sont verrouillés.
 * Le président peut demander une modification exceptionnelle ; l'administration l'autorise pour une durée limitée.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('equipes', function (Blueprint $table) {
            $table->timestamp('deverrouillage_demande_at')->nullable();
            $table->text('deverrouillage_motif')->nullable();
            $table->string('deverrouillage_reponse')->nullable();
            $table->timestamp('deverrouille_jusqu_au')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('equipes', function (Blueprint $table) {
            $table->dropColumn(['deverrouillage_demande_at', 'deverrouillage_motif', 'deverrouillage_reponse', 'deverrouille_jusqu_au']);
        });
    }
};
