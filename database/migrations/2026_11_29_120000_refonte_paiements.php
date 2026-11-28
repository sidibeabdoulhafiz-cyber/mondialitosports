<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Paiements par justificatif (même logique que CotaTrans) :
 * le client paie avec le lien Wave (montant exact pré-rempli), puis envoie le numéro de transaction
 * et la capture du reçu ; un administrateur vérifie et valide. Aucune donnée n'existait dans l'ancienne table.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('paiements');

        Schema::create('paiements', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();                 // ex. MS-7K3P9Q, communiquée au client
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->morphs('payable');                                  // Equipe (inscription), billets, vote…
            $table->string('objet', 20);                                // inscription | ticket | vote
            $table->unsignedInteger('montant_attendu');
            $table->unsignedInteger('montant_declare')->nullable();
            $table->string('moyen', 20)->default('wave');
            $table->string('transaction_id', 64)->nullable()->unique();
            $table->string('telephone', 25)->nullable();
            $table->string('capture_path')->nullable();                 // disque privé « local »
            $table->string('capture_hash', 64)->nullable()->index();
            $table->enum('statut', ['en_attente', 'en_verification', 'valide', 'refuse', 'annule'])->default('en_attente');
            $table->string('motif_refus')->nullable();
            $table->foreignId('verifie_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('soumis_at')->nullable();
            $table->timestamp('verifie_at')->nullable();
            $table->timestamps();
            $table->index(['statut', 'soumis_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('paiements');
    }
};
