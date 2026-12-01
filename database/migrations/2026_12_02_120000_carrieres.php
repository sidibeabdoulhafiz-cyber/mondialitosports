<?php

use App\Services\Carrieres;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Carrières : un sportif, un club et un entraîneur gardent leur identité d'un tournoi à l'autre.
 * Ajouts seulement (aucune donnée supprimée). Les joueurs et équipes existants sont rattachés ensuite par
 * App\Services\Carrieres::rattacherTout() (lancé à la fin de la migration).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clubs', function (Blueprint $t) {
            $t->id();
            $t->string('nom');
            $t->string('slug')->unique();
            $t->string('cle')->index();
            $t->string('logo')->nullable();
            $t->foreignId('ville_id')->nullable()->constrained('villes')->nullOnDelete();
            $t->foreignId('president_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
        Schema::create('sportifs', function (Blueprint $t) {
            $t->id();
            $t->string('slug')->unique();
            $t->string('prenom');
            $t->string('nom');
            $t->string('cle')->index();
            $t->date('date_naissance')->nullable();
            $t->string('photo')->nullable();
            $t->timestamps();
        });
        Schema::create('entraineurs', function (Blueprint $t) {
            $t->id();
            $t->string('slug')->unique();
            $t->string('prenom');
            $t->string('nom');
            $t->string('cle')->index();
            $t->foreignId('ajoute_par')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
        Schema::table('equipes', function (Blueprint $t) {
            $t->foreignId('club_id')->nullable()->after('tournoi_id')->constrained('clubs')->nullOnDelete();
            $t->foreignId('entraineur_id')->nullable()->after('president_id')->constrained('entraineurs')->nullOnDelete();
        });
        Schema::table('joueurs', function (Blueprint $t) {
            $t->foreignId('sportif_id')->nullable()->after('equipe_id')->constrained('sportifs')->nullOnDelete();
        });
        Schema::table('users', function (Blueprint $t) {
            $t->timestamp('alertes_vues_at')->nullable();
        });

        // Rattachement des données existantes : une erreur ici ne doit pas bloquer la migration
        // (la commande « php artisan carrieres:rattacher » peut le relancer à tout moment, sans doublon).
        try {
            app(Carrieres::class)->rattacherTout();
        } catch (Throwable $e) {
            Log::error('Carrières : rattachement initial incomplet', ['erreur' => $e->getMessage()]);
        }
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('alertes_vues_at'));
        Schema::table('joueurs', fn (Blueprint $t) => $t->dropConstrainedForeignId('sportif_id'));
        Schema::table('equipes', function (Blueprint $t) {
            $t->dropConstrainedForeignId('club_id');
            $t->dropConstrainedForeignId('entraineur_id');
        });
        Schema::dropIfExists('entraineurs');
        Schema::dropIfExists('sportifs');
        Schema::dropIfExists('clubs');
    }
};
