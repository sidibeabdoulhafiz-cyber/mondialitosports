<?php

use App\Support\TextesLegaux;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Lot 41 : pages légales modifiables dans l'administration, remplies avec les textes par défaut. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pages_legales', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 40)->unique();
            $table->string('titre');
            $table->longText('contenu');
            $table->timestamps();
        });
        foreach (TextesLegaux::PAGES as $slug => $titre) {
            DB::table('pages_legales')->insert(['slug' => $slug, 'titre' => $titre, 'contenu' => TextesLegaux::defaut($slug), 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pages_legales');
    }
};
