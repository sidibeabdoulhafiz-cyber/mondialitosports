<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mondialito Sports organise ses propres tournois (Mondialito Toumodi, KO Mondialito, Veteran League…)
 * et accompagne ceux d'autres organisateurs (ex. un challenge appartenant à un partenaire).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tournois', function (Blueprint $table) {
            $table->boolean('est_mondialito')->default(true)->after('description');   // tournoi de Mondialito Sports
            $table->string('organisateur', 120)->nullable()->after('est_mondialito'); // propriétaire si ce n'est pas Mondialito
            $table->string('parrain', 120)->nullable()->after('organisateur');
        });
    }

    public function down(): void
    {
        Schema::table('tournois', function (Blueprint $table) {
            $table->dropColumn(['est_mondialito', 'organisateur', 'parrain']);
        });
    }
};
