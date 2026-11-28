<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Images : visuel d'un vote, affiche d'une offre de billets, photo propre à une licence. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('votes', fn (Blueprint $t) => $t->string('image')->nullable()->after('description'));
        Schema::table('offres_billets', fn (Blueprint $t) => $t->string('image')->nullable()->after('description'));
        Schema::table('licences', fn (Blueprint $t) => $t->string('photo')->nullable()->after('numero_licence'));
    }

    public function down(): void
    {
        Schema::table('votes', fn (Blueprint $t) => $t->dropColumn('image'));
        Schema::table('offres_billets', fn (Blueprint $t) => $t->dropColumn('image'));
        Schema::table('licences', fn (Blueprint $t) => $t->dropColumn('photo'));
    }
};
