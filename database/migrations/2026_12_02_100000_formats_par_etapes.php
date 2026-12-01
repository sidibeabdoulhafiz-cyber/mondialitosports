<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Formats « par étapes » (Challenge et personnalisé) : la suite des étapes du tournoi, enregistrée en base et
 * exécutée par le serveur, et l'option du match pour la 3e place. Ajouts seulement.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tournois', function (Blueprint $t) {
            $t->json('etapes')->nullable();
            $t->boolean('petite_finale')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('tournois', fn (Blueprint $t) => $t->dropColumn(['etapes', 'petite_finale']));
    }
};
