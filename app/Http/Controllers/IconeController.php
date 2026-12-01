<?php

namespace App\Http\Controllers;

/**
 * Icônes du site servies par l'application elle-même (resources/icones), et non par un fichier statique du
 * dossier web : un hébergeur dont le dossier web garde une ancienne copie (icône Laravel) ne peut plus les masquer.
 */
class IconeController extends Controller
{
    public const FICHIERS = [
        'onglet-32.png' => 'image/png', 'onglet.ico' => 'image/x-icon', 'iphone-180.png' => 'image/png',
        'application-192.png' => 'image/png', 'application-512.png' => 'image/png',
    ];

    public function __invoke(string $fichier)
    {
        abort_unless(isset(self::FICHIERS[$fichier]), 404);

        return response()->file(resource_path('icones/'.$fichier), [
            'Content-Type' => self::FICHIERS[$fichier],
            'Cache-Control' => 'public, max-age=604800',
        ]);
    }

    /** Icône de l'onglet intégrée à la page (data URI) : aucune requête, aucun cache à vider. */
    public static function ongletEnLigne(): string
    {
        static $uri;

        return $uri ??= 'data:image/png;base64,'.base64_encode((string) file_get_contents(resource_path('icones/onglet-32.png')));
    }
}
