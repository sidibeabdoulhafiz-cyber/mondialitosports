<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Éléments qu'un utilisateur a cachés de son espace (paiements, billets, licences). Rien n'est supprimé. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('elements_masques')) {
            return;
        }
        Schema::create('elements_masques', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);                 // paiement | billet | licence
            $table->unsignedBigInteger('element_id');
            $table->timestamps();
            $table->unique(['user_id', 'type', 'element_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('elements_masques');
    }
};
