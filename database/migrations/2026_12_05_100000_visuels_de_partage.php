<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Visuel à partager d'un match : photo des adversaires ou d'un joueur phare, et sa légende. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fixtures', function (Blueprint $table) {
            $table->string('photo_vedette')->nullable();
            $table->string('legende_vedette', 60)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('fixtures', fn (Blueprint $t) => $t->dropColumn(['photo_vedette', 'legende_vedette']));
    }
};
