<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\Storage;

/**
 * Efface du disque l'ancienne image quand on la remplace ou la retire, et toutes les images
 * quand l'élément est supprimé. Le modèle déclare ses colonnes dans $colonnesImages.
 */
trait NettoieImages
{
    public static function bootNettoieImages(): void
    {
        static::updated(function ($modele) {
            foreach ($modele->colonnesImages as $colonne) {
                $ancienne = $modele->getOriginal($colonne);
                if ($modele->wasChanged($colonne) && filled($ancienne)) {
                    static::effacerImage($ancienne);
                }
            }
        });

        static::deleted(function ($modele) {
            foreach ($modele->colonnesImages as $colonne) {
                if (filled($modele->{$colonne})) {
                    static::effacerImage($modele->{$colonne});
                }
            }
        });
    }

    private static function effacerImage(string $chemin): void
    {
        // Seulement les fichiers envoyés dans le dossier public du site (jamais une adresse externe ou une image du thème)
        if (! str_contains($chemin, '://') && ! str_starts_with($chemin, '/') && ! str_contains($chemin, '..')) {
            Storage::disk('public')->delete($chemin);
        }
    }
}
