<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Le champion est une équipe : la clé est ajoutée après la création de la table equipes
 * (tournois ↔ equipes se référencent mutuellement).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tournois', function (Blueprint $table) {
            $table->foreignId('champion_id')->nullable()->after('montant_inscription')
                ->constrained('equipes')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tournois', function (Blueprint $table) {
            $table->dropConstrainedForeignId('champion_id');
        });
    }
};
