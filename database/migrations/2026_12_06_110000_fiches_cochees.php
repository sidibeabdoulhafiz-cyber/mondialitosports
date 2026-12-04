<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fiche de match à cocher (A4 paysage) : chaque impression garde la position de chaque case (layout), pour relire
 * la photo de la fiche remplie et la comparer aux buts et cartons enregistrés.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fiches_cochees', function (Blueprint $t) {
            $t->id();
            $t->foreignId('fixture_id')->constrained('fixtures')->cascadeOnDelete();
            $t->string('code', 16)->unique();
            $t->json('layout');
            $t->foreignId('cree_par')->nullable()->constrained('users')->nullOnDelete();
            $t->json('resultat')->nullable();
            $t->string('photo')->nullable();
            $t->timestamp('verifiee_at')->nullable();
            $t->foreignId('verifiee_par')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['fixture_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fiches_cochees');
    }
};
