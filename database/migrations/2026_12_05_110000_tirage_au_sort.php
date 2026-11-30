<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Tirage au sort du tournoi : date, lieu, informations, rappel par e-mail la veille. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tournois', function (Blueprint $table) {
            $table->dateTime('tirage_at')->nullable();
            $table->string('tirage_lieu', 150)->nullable();
            $table->string('tirage_infos', 300)->nullable();
            $table->boolean('tirage_rappel_auto')->default(true);
            $table->dateTime('tirage_rappel_envoye_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('tournois', fn (Blueprint $t) => $t->dropColumn(['tirage_at', 'tirage_lieu', 'tirage_infos', 'tirage_rappel_auto', 'tirage_rappel_envoye_at']));
    }
};
