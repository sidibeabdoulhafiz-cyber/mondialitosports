<?php

namespace App\Http\Controllers;

use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Photos et documents envoyés (disque « public ») : /storage/actualites/xxx.jpg…
 * Normalement servis directement par le serveur web grâce au lien public/storage. Certains hébergements
 * (LWS) ne suivent pas ce lien : la demande arrive alors ici et le fichier est servi par l'application.
 */
class FichierPublicController extends Controller
{
    private const TYPES = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg', 'avif', 'pdf', 'mp4', 'webm'];

    public function __invoke(string $chemin): BinaryFileResponse
    {
        $base = realpath(\App\Support\Fichiers::chemin());
        $fichier = $base ? realpath($base.DIRECTORY_SEPARATOR.$chemin) : false;

        abort_unless(
            $fichier && str_starts_with($fichier, $base.DIRECTORY_SEPARATOR) && is_file($fichier)
            && ! str_contains($chemin, '/.') && ! str_starts_with($chemin, '.')
            && in_array(strtolower(pathinfo($fichier, PATHINFO_EXTENSION)), self::TYPES, true),
            404
        );

        return response()->file($fichier, [
            'Cache-Control' => 'public, max-age=2592000',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
