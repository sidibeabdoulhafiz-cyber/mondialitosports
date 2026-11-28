<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Vente de licences : chaque équipe reçoit « licences_gratuites » licences offertes ;
 * au-delà, le président paie les licences de ses joueurs (Wave), une par une ou pour toute l'équipe.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tournois', function (Blueprint $t) {
            $t->unsignedInteger('prix_licence')->default(0)->after('licences_gratuites');   // F CFA ; 0 = pas de vente
        });

        Schema::create('commandes_licences', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tournoi_id')->constrained('tournois')->cascadeOnDelete();
            $t->foreignId('equipe_id')->constrained('equipes')->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->json('joueurs');                          // identifiants des joueurs concernés
            $t->unsignedSmallInteger('quantite');
            $t->unsignedInteger('montant');
            $t->string('statut', 20)->default('en_attente');   // en_attente | payee | annulee
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commandes_licences');
        Schema::table('tournois', fn (Blueprint $t) => $t->dropColumn('prix_licence'));
    }
};
