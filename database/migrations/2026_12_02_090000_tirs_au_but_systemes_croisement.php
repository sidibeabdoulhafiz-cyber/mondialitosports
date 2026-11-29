<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Lot 36 : tirs au but des matchs à élimination directe, système d'affrontement après les poules. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fixtures', function (Blueprint $table) {
            $table->unsignedTinyInteger('tab_domicile')->nullable();
            $table->unsignedTinyInteger('tab_exterieur')->nullable();
        });
        Schema::table('tournois', function (Blueprint $table) {
            $table->string('systeme_croisement', 30)->default('rotation');
        });
    }

    public function down(): void
    {
        Schema::table('tournois', fn (Blueprint $t) => $t->dropColumn('systeme_croisement'));
        Schema::table('fixtures', fn (Blueprint $t) => $t->dropColumn(['tab_domicile', 'tab_exterieur']));
    }
};
