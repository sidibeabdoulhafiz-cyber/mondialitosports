<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Lot 44 : matchs privés (masqués du site), forfaits, score d'un forfait selon le tournoi. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fixtures', function (Blueprint $table) {
            $table->boolean('est_publie')->default(true);
            $table->string('forfait', 10)->nullable();                 // domicile | exterieur | double
            $table->foreignId('forfait_vainqueur_id')->nullable()->constrained('equipes')->nullOnDelete();
        });
        Schema::table('tournois', function (Blueprint $table) {
            $table->unsignedTinyInteger('score_forfait')->default(3);   // forfait = défaite 3-0
        });
    }

    public function down(): void
    {
        Schema::table('tournois', fn (Blueprint $t) => $t->dropColumn('score_forfait'));
        Schema::table('fixtures', function (Blueprint $t) {
            $t->dropConstrainedForeignId('forfait_vainqueur_id');
            $t->dropColumn(['est_publie', 'forfait']);
        });
    }
};
