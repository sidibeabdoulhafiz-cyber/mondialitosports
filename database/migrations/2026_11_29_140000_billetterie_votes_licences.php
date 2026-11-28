<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Étape 6 : billetterie (offres, commandes, billets à QR code), votes (gratuits ou payants)
 * et rôle « contrôleur » pour les agents qui scannent les billets à l'entrée.
 * L'ancienne table « tickets » n'a jamais été utilisée : elle est remplacée.
 */
return new class extends Migration
{
    public function up(): void
    {
        // admin | president | spectateur | controleur
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('spectateur')->change();
        });

        Schema::dropIfExists('tickets');

        Schema::create('offres_billets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tournoi_id')->constrained('tournois')->cascadeOnDelete();
            $table->foreignId('fixture_id')->nullable()->constrained('fixtures')->nullOnDelete(); // billet d'un match précis
            $table->string('libelle');                       // « Pass tribune — finale »
            $table->string('description', 500)->nullable();
            $table->unsignedInteger('prix');                 // F CFA ; 0 = entrée gratuite sur réservation
            $table->unsignedInteger('quota')->nullable();    // nombre de places ; vide = sans limite
            $table->unsignedTinyInteger('max_par_commande')->default(10);
            $table->timestamp('vente_fin_at')->nullable();
            $table->boolean('est_active')->default(true);
            $table->timestamps();
        });

        Schema::create('commandes_billets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('offre_billet_id')->constrained('offres_billets')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('quantite');
            $table->unsignedInteger('montant');
            $table->string('titulaire', 120);
            $table->string('statut', 20)->default('en_attente'); // en_attente | payee | annulee
            $table->timestamps();
        });

        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('commande_billet_id')->constrained('commandes_billets')->cascadeOnDelete();
            $table->foreignId('offre_billet_id')->constrained('offres_billets')->cascadeOnDelete();
            $table->string('numero', 20)->unique();          // lisible : B-7K3P9Q
            $table->string('code', 48)->unique();            // secret, contenu dans le QR code
            $table->string('titulaire', 120);
            $table->string('statut', 20)->default('valide'); // valide | utilise | annule
            $table->timestamp('utilise_at')->nullable();
            $table->foreignId('controle_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('votes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tournoi_id')->nullable()->constrained('tournois')->nullOnDelete();
            $table->string('titre');                          // « Meilleur joueur — Mondialito 2026 »
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->unsignedInteger('prix_voix')->default(0); // 0 = vote gratuit (une voix par compte)
            $table->unsignedSmallInteger('max_voix_par_achat')->default(50);
            $table->timestamp('debut_at')->nullable();
            $table->timestamp('fin_at')->nullable();
            $table->boolean('est_publie')->default(false);
            $table->boolean('resultats_publics')->default(true);
            $table->timestamps();
        });

        Schema::create('vote_candidats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vote_id')->constrained('votes')->cascadeOnDelete();
            $table->string('nom');
            $table->string('precision')->nullable();          // équipe, poste…
            $table->string('photo')->nullable();
            $table->unsignedSmallInteger('ordre')->default(0);
            $table->timestamps();
        });

        Schema::create('vote_participations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vote_id')->constrained('votes')->cascadeOnDelete();
            $table->foreignId('vote_candidat_id')->constrained('vote_candidats')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('voix')->default(1);
            $table->string('statut', 20)->default('en_attente'); // en_attente | comptee | annulee
            $table->string('cle_gratuite', 40)->nullable()->unique(); // « vote:user » : une seule voix gratuite par compte
            $table->timestamps();
            $table->index(['vote_id', 'statut']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vote_participations');
        Schema::dropIfExists('vote_candidats');
        Schema::dropIfExists('votes');
        Schema::dropIfExists('tickets');
        Schema::dropIfExists('commandes_billets');
        Schema::dropIfExists('offres_billets');
    }
};
