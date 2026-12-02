<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Numéro d'édition d'un tournoi (1re, 2e… 9e édition du Mondialito). Ajout seulement. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tournois', fn (Blueprint $t) => $t->unsignedSmallInteger('numero_edition')->nullable());
    }

    public function down(): void
    {
        Schema::table('tournois', fn (Blueprint $t) => $t->dropColumn('numero_edition'));
    }
};
