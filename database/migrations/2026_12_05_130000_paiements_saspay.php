<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Paiement en ligne SasPay : session de paiement, transaction, mode de confirmation. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('paiements', function (Blueprint $t) {
            $t->string('fournisseur', 20)->nullable();          // saspay | wave (justificatif)
            $t->string('saspay_session_id', 64)->nullable()->index();
            $t->string('saspay_transaction_id', 64)->nullable()->index();
            $t->string('checkout_url', 255)->nullable();
            $t->string('reseau', 40)->nullable();               // wave_ci, orange_ci… (renvoyé par SasPay)
            $t->unsignedInteger('montant_net')->nullable();      // reçu par Mondialito, frais déduits
        });
    }

    public function down(): void
    {
        Schema::table('paiements', fn (Blueprint $t) => $t->dropColumn(['fournisseur', 'saspay_session_id', 'saspay_transaction_id', 'checkout_url', 'reseau', 'montant_net']));
    }
};
