<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Le « Tournoi actif » du site : un seul tournoi, choisi dans l'administration. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tournois', function (Blueprint $table) {
            $table->boolean('mis_en_avant')->default(false)->after('parrain');
        });
    }

    public function down(): void
    {
        Schema::table('tournois', function (Blueprint $table) {
            $table->dropColumn('mis_en_avant');
        });
    }
};
