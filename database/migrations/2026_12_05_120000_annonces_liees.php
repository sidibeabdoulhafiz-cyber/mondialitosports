<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Actualités et annonces liées à un tournoi ou à un match (ex. : annonce d'un changement de date). */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['actualites', 'annonces'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->foreignId('tournoi_id')->nullable()->constrained('tournois')->nullOnDelete();
                $t->foreignId('fixture_id')->nullable()->constrained('fixtures')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach (['actualites', 'annonces'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->dropConstrainedForeignId('fixture_id');
                $t->dropConstrainedForeignId('tournoi_id');
            });
        }
    }
};
