<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * « Joueur inconnu » d'une équipe (anciennes éditions) : il porte les buts dont le buteur n'est pas connu, pour que
 * scores, classements et statistiques d'équipe soient justes. Jamais affiché par son nom sur le site public.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('joueurs', function (Blueprint $table) {
            $table->boolean('inconnu')->default(false)->after('est_actif')->index();
        });
    }

    public function down(): void
    {
        Schema::table('joueurs', function (Blueprint $table) {
            $table->dropIndex(['inconnu']);
            $table->dropColumn('inconnu');
        });
    }
};
