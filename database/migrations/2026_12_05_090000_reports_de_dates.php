<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Matchs et tournois dont la date a changé : date d'origine, motif facultatif, moment du changement. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fixtures', function (Blueprint $table) {
            $table->dateTime('date_initiale')->nullable();
            $table->string('motif_report', 255)->nullable();
            $table->dateTime('date_changee_at')->nullable();
        });
        Schema::table('tournois', function (Blueprint $table) {
            $table->date('date_debut_initiale')->nullable();
            $table->date('date_fin_initiale')->nullable();
            $table->string('motif_report', 255)->nullable();
            $table->dateTime('date_changee_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('fixtures', fn (Blueprint $t) => $t->dropColumn(['date_initiale', 'motif_report', 'date_changee_at']));
        Schema::table('tournois', fn (Blueprint $t) => $t->dropColumn(['date_debut_initiale', 'date_fin_initiale', 'motif_report', 'date_changee_at']));
    }
};
