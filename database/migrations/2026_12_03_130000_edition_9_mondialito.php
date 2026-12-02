<?php

use App\Support\Editions\Edition9;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Log;

/**
 * Données : 9e édition du Tournoi Mondialito (août 2026), en brouillon dans « Éditions passées » (invisible sur le site
 * jusqu'à sa publication). Ne fait rien si elle existe déjà ; jamais lancée pendant les tests.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (app()->environment('testing')) {
            return;
        }
        try {
            Edition9::creer();
        } catch (Throwable $e) {
            Log::error('Édition 9 non créée', ['erreur' => $e->getMessage()]);
        }
    }

    public function down(): void
    {
        // Données saisies par l'administration ensuite : on ne supprime rien.
    }
};
