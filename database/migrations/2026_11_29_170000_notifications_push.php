<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Notifications Web Push (standard VAPID, sans Firebase).
 * La colonne « canal » prépare un éventuel passage à Firebase (jeton FCM) sans changer de table.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('abonnements_push', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();  // vide = visiteur sans compte
            $table->string('canal', 20)->default('webpush');                       // webpush | fcm (plus tard)
            $table->text('endpoint');                                              // adresse du service push du navigateur (ou jeton FCM)
            $table->char('endpoint_hash', 64)->unique();                           // sha256 de l'endpoint : unicité et recherche
            $table->string('cle_p256dh')->nullable();
            $table->string('cle_auth')->nullable();
            $table->string('encodage', 20)->default('aes128gcm');
            $table->json('themes');                                                // actualites, matchs, tournois, annonces
            $table->string('navigateur', 120)->nullable();
            $table->unsignedSmallInteger('echecs')->default(0);
            $table->timestamp('dernier_envoi_at')->nullable();
            $table->timestamps();
        });

        Schema::create('notifications_push', function (Blueprint $table) {
            $table->id();
            $table->string('titre', 120);
            $table->string('corps', 300);
            $table->string('url', 500)->nullable();
            $table->string('image')->nullable();
            $table->string('cible', 20);                          // tous | theme | utilisateur | abonnement
            $table->string('theme', 20)->nullable();
            $table->foreignId('cible_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('cible_abonnement_id')->nullable()->constrained('abonnements_push')->nullOnDelete();
            $table->string('declencheur', 40)->default('manuel'); // manuel | actualite_publiee | match_commence | match_termine | inscriptions_ouvertes
            $table->nullableMorphs('source');                     // article, match ou tournoi à l'origine d'un envoi automatique
            $table->foreignId('envoye_par')->nullable()->constrained('users')->nullOnDelete();
            $table->string('statut', 20)->default('en_attente'); // en_attente | envoyee | partielle | echec | sans_destinataire
            $table->unsignedInteger('nb_cibles')->default(0);
            $table->unsignedInteger('nb_succes')->default(0);
            $table->unsignedInteger('nb_echecs')->default(0);
            $table->unsignedInteger('nb_expires')->default(0);
            $table->timestamp('envoyee_at')->nullable();
            $table->timestamps();
            $table->index(['declencheur', 'source_type', 'source_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications_push');
        Schema::dropIfExists('abonnements_push');
    }
};
