<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lot 64 — Demandes de contact suivies dans l'administration (mission §10) et journal des e-mails (mission §11).
 * Ajouts seulement.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('demandes_contact', function (Blueprint $t) {
            $t->id();
            $t->string('reference', 20)->unique();          // C-2026-7K3QX : rappelée dans chaque e-mail
            $t->string('type', 20);                          // organisation | communication | autre
            $t->string('statut', 20)->default('nouvelle');   // nouvelle | en_cours | en_attente | traitee | archivee
            $t->string('nom', 80);
            $t->string('email', 120);
            $t->string('telephone', 30)->nullable();
            $t->string('structure', 120)->nullable();        // club, entreprise, mairie…
            $t->string('sujet', 160)->nullable();
            $t->json('details')->nullable();                 // réponses propres au formulaire (ville, équipes, budget…)
            $t->text('message');
            $t->foreignId('assigne_a')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('traitee_at')->nullable();
            $t->timestamps();
            $t->index(['statut', 'created_at']);
        });

        Schema::create('demandes_contact_historique', function (Blueprint $t) {
            $t->id();
            $t->foreignId('demande_contact_id')->constrained('demandes_contact')->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('type', 20);                          // creation | note | reponse | statut | assignation
            $t->text('contenu')->nullable();
            $t->string('piece_jointe')->nullable();          // chemin sur le disque privé (local)
            $t->string('piece_jointe_nom')->nullable();
            $t->timestamps();
        });

        Schema::create('emails_journal', function (Blueprint $t) {
            $t->id();
            $t->string('destinataire', 190);
            $t->string('sujet', 255)->nullable();
            $t->string('modele', 120)->nullable();           // classe de l'e-mail (MessageContact, CodeVerification…)
            $t->string('statut', 20);                        // envoye | echec
            $t->text('erreur')->nullable();                  // message d'erreur, sans secret
            $t->foreignId('demande_contact_id')->nullable()->constrained('demandes_contact')->nullOnDelete();
            $t->timestamps();
            $t->index(['statut', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('emails_journal');
        Schema::dropIfExists('demandes_contact_historique');
        Schema::dropIfExists('demandes_contact');
    }
};
