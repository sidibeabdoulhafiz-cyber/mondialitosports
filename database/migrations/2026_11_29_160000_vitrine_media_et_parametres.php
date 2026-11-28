<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Lot 12 :
 * - tournois : statut « annulé » ; « compétition Mondialito » épinglée (toujours affichée sur la page Tournois) ;
 * - matchs : image (affiche, photo du match) ;
 * - actualités : « à la une » (le carrousel de l'accueil ne prend que celles choisies par l'administration) ;
 * - paramètres du site modifiables dans l'administration (lien Wave, réseaux sociaux, contacts) ;
 * - villes et villages du département de Toumodi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tournois', function (Blueprint $table) {
            $table->string('statut', 20)->default('brouillon')->change();   // + « annule »
            $table->boolean('est_epingle')->default(false)->after('mis_en_avant');
            $table->unsignedSmallInteger('ordre_epingle')->default(0)->after('est_epingle');
        });

        Schema::table('fixtures', function (Blueprint $table) {
            $table->string('image')->nullable()->after('terrain');
        });

        Schema::table('actualites', function (Blueprint $table) {
            $table->boolean('a_la_une')->default(false)->after('est_publie');
        });

        Schema::create('parametres', function (Blueprint $table) {
            $table->string('cle', 60)->primary();
            $table->text('valeur')->nullable();
            $table->timestamps();
        });

        $maintenant = now();
        foreach (\App\Support\Localites::toutes() as $nom) {
            if (! DB::table('villes')->where('nom', $nom)->exists()) {
                DB::table('villes')->insert(['nom' => $nom, 'created_at' => $maintenant, 'updated_at' => $maintenant]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('parametres');
        Schema::table('actualites', fn (Blueprint $t) => $t->dropColumn('a_la_une'));
        Schema::table('fixtures', fn (Blueprint $t) => $t->dropColumn('image'));
        Schema::table('tournois', fn (Blueprint $t) => $t->dropColumn(['est_epingle', 'ordre_epingle']));
    }
};
