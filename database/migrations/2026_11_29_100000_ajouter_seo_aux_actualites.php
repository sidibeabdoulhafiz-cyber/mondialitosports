<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Référencement des actualités : résumé (description Google) et mots-clés (pages « sujet »). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('actualites', function (Blueprint $table) {
            $table->string('resume', 300)->nullable()->after('titre');
            $table->string('mots_cles', 255)->nullable()->after('categorie');
        });
    }

    public function down(): void
    {
        Schema::table('actualites', function (Blueprint $table) {
            $table->dropColumn(['resume', 'mots_cles']);
        });
    }
};
