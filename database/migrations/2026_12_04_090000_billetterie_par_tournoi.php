<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Lot 43 : une offre de billets reste dans la billetterie de son tournoi, sauf exception décidée par l'admin. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('offres_billets', function (Blueprint $table) {
            $table->boolean('visible_autres_tournois')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('offres_billets', fn (Blueprint $t) => $t->dropColumn('visible_autres_tournois'));
    }
};
