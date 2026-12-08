<?php

namespace App\Http\Controllers;

use App\Support\IconeSite;

/**
 * Icônes du site servies par l'application elle-même (icône envoyée dans l'administration, sinon resources/icones),
 * et non par un fichier statique du dossier web : un hébergeur dont le dossier web garde une ancienne copie
 * (icône Laravel) ne peut plus les masquer.
 */
class IconeController extends Controller
{
    public const FICHIERS = IconeSite::TYPES;

    public function __invoke(string $fichier)
    {
        abort_unless(isset(self::FICHIERS[$fichier]), 404);

        return response()->file(IconeSite::chemin($fichier), [
            'Content-Type' => self::FICHIERS[$fichier],
            // L'adresse change à chaque nouvelle icône (?v=…) : un long cache est sans risque.
            'Cache-Control' => request()->has('v') ? 'public, max-age=31536000, immutable' : 'public, max-age=86400',
        ]);
    }

    /** Icône de l'onglet intégrée à la page (data URI) : aucune requête, aucun cache à vider. */
    public static function ongletEnLigne(): string
    {
        return IconeSite::ongletEnLigne();
    }
}
