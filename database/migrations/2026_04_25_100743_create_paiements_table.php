<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('paiements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // Polymorphique : peut être pour un ticket ou une licence
            $table->morphs('payable'); // payable_type + payable_id

            $table->decimal('prix', 10, 2);
            $table->enum('moyen_paiement', ['wave', 'orange_money', 'mtn_money', 'moov_money', 'cash']);
            $table->string('reference')->unique(); // Référence de transaction
            $table->enum('statut', ['en_attente', 'confirme', 'echoue', 'rembourse'])->default('en_attente');
            $table->string('numero_mobile')->nullable(); // Numéro mobile money
            $table->json('reponse_operateur')->nullable(); // Réponse brute de l'API
            $table->timestamp('paye_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('paiements');
    }
};
