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
       Schema::create('qualifications', function (Blueprint $table) {

    $table->id();

    $table->foreignId('tournoi_id')
        ->constrained()
        ->cascadeOnDelete();

    $table->foreignId('equipe_id')
        ->constrained()
        ->cascadeOnDelete();

    $table->foreignId('poule_id')
        ->nullable()
        ->constrained()
        ->nullOnDelete();

    $table->integer('rang')->nullable();

    $table->string('type');
    /*
        poule
        best4e
        tirage
        wildcard
        admin
    */

    $table->timestamps();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('qualifications');
    }
};
