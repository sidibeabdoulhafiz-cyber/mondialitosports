<?php

namespace App\Support;

use App\Models\Parametre;
use GdImage;
use RuntimeException;

/**
 * Icône du site (onglet, résultats Google, écran d'accueil), modifiable dans l'administration.
 *
 * L'image envoyée est recadrée en carré puis déclinée dans toutes les tailles utiles (storage/app/icones).
 * Sans image envoyée, les icônes Mondialito livrées avec le site (resources/icones) sont utilisées.
 * Les icônes sont toujours servies par l'application (/icones/…), avec un numéro de version dans l'adresse :
 * ni une vieille copie du dossier web (icône Laravel) ni le cache d'un navigateur ne peuvent les masquer.
 */
final class IconeSite
{
    /** Fichier => côté en pixels (0 = fichier .ico multi-tailles). */
    public const TAILLES = [
        'onglet-32.png' => 32,
        'onglet-48.png' => 48,
        'iphone-180.png' => 180,
        'application-192.png' => 192,
        'application-512.png' => 512,
        'onglet.ico' => 0,
    ];

    public const TYPES = [
        'onglet-32.png' => 'image/png', 'onglet-48.png' => 'image/png', 'iphone-180.png' => 'image/png',
        'application-192.png' => 'image/png', 'application-512.png' => 'image/png', 'onglet.ico' => 'image/x-icon',
    ];

    public static function dossier(): string
    {
        return storage_path('app/icones');
    }

    public static function personnalisee(): bool
    {
        return is_file(self::dossier().'/onglet-48.png');
    }

    /** Chemin du fichier à servir : l'icône envoyée si elle existe, sinon celle livrée avec le site. */
    public static function chemin(string $fichier): string
    {
        $envoye = self::dossier().'/'.$fichier;
        if (is_file($envoye)) {
            return $envoye;
        }
        // Icône d'origine : onglet-48 n'existe pas dans resources, l'application-192 réduite par le navigateur suffit.
        $origine = resource_path('icones/'.$fichier);

        return is_file($origine) ? $origine : resource_path('icones/application-192.png');
    }

    /** Adresse publique, avec la version : changer d'icône change l'adresse. */
    public static function url(string $fichier): string
    {
        return '/icones/'.$fichier.'?v='.self::version();
    }

    public static function version(): string
    {
        try {
            return (string) (Parametre::find('icone_version')?->valeur ?: '1');
        } catch (\Throwable) {
            return '1';
        }
    }

    /**
     * Fabrique toutes les tailles à partir d'une image (PNG, JPEG, WebP ou GIF), recadrée au centre en carré.
     *
     * @throws RuntimeException si l'image est illisible ou trop petite
     */
    public static function enregistrer(string $source): void
    {
        if (! function_exists('imagecreatefromstring')) {
            throw new RuntimeException('Le serveur ne sait pas traiter les images (extension GD absente).');
        }
        $image = @imagecreatefromstring((string) @file_get_contents($source));
        if (! $image instanceof GdImage) {
            throw new RuntimeException('Image illisible : envoyez un fichier PNG, JPEG ou WebP.');
        }
        $l = imagesx($image);
        $h = imagesy($image);
        $cote = min($l, $h);
        if ($cote < 48) {
            throw new RuntimeException('Image trop petite : 48 × 48 pixels au minimum (512 × 512 conseillé).');
        }
        $x = intdiv($l - $cote, 2);
        $y = intdiv($h - $cote, 2);

        if (! is_dir(self::dossier())) {
            mkdir(self::dossier(), 0755, true);
        }

        $pngs = [];
        foreach ([16, 32, 48, 180, 192, 512] as $taille) {
            $pngs[$taille] = self::png($image, $x, $y, $cote, $taille);
        }
        foreach (self::TAILLES as $fichier => $taille) {
            if ($taille > 0) {
                file_put_contents(self::dossier().'/'.$fichier, $pngs[$taille]);
            }
        }
        file_put_contents(self::dossier().'/onglet.ico', self::ico([16 => $pngs[16], 32 => $pngs[32], 48 => $pngs[48]]));

        self::nouvelleVersion();
        self::recopierDansLeDossierWeb();
    }

    /** Revient à l'icône Mondialito livrée avec le site. */
    public static function reinitialiser(): void
    {
        foreach (array_keys(self::TAILLES) as $fichier) {
            @unlink(self::dossier().'/'.$fichier);
        }
        self::nouvelleVersion();
        self::recopierDansLeDossierWeb();
    }

    /** Icône de l'onglet intégrée à la page (data URI), pour l'administration. */
    public static function ongletEnLigne(): string
    {
        return 'data:image/png;base64,'.base64_encode((string) file_get_contents(self::chemin('onglet-32.png')));
    }

    private static function png(GdImage $image, int $x, int $y, int $cote, int $taille): string
    {
        $toile = imagecreatetruecolor($taille, $taille);
        imagealphablending($toile, false);
        imagesavealpha($toile, true);
        imagefill($toile, 0, 0, imagecolorallocatealpha($toile, 0, 0, 0, 127));
        imagecopyresampled($toile, $image, 0, 0, $x, $y, $taille, $taille, $cote, $cote);
        ob_start();
        imagepng($toile, null, 9);

        return (string) ob_get_clean();
    }

    /** Fichier .ico contenant des images PNG (format accepté par tous les navigateurs actuels et par Google). */
    public static function ico(array $pngs): string
    {
        $entete = pack('vvv', 0, 1, count($pngs));
        $repertoire = '';
        $donnees = '';
        $decalage = 6 + 16 * count($pngs);
        foreach ($pngs as $taille => $png) {
            $repertoire .= pack('CCCCvvVV', $taille >= 256 ? 0 : $taille, $taille >= 256 ? 0 : $taille, 0, 0, 1, 32, strlen($png), $decalage);
            $donnees .= $png;
            $decalage += strlen($png);
        }

        return $entete.$repertoire.$donnees;
    }

    private static function nouvelleVersion(): void
    {
        Parametre::updateOrCreate(['cle' => 'icone_version'], ['valeur' => (string) time()]);
    }

    /**
     * Hébergement en mode « copie » (LWS) : le dossier web contient un vieux favicon.ico que le serveur sert sans
     * passer par l'application. On le remplace directement (le dépôt git, lui, n'est jamais modifié).
     */
    private static function recopierDansLeDossierWeb(): void
    {
        $mode = storage_path('app/.mode-public');
        if (! is_file($mode)) {
            return;
        }
        $valeur = trim((string) file_get_contents($mode));
        if (! str_starts_with($valeur, 'copie:')) {
            return;
        }
        $web = substr($valeur, 6);
        if (is_dir($web) && realpath($web) !== realpath(public_path())) {
            @copy(self::chemin('onglet.ico'), $web.'/favicon.ico');
            @copy(self::chemin('onglet-32.png'), $web.'/favicon-32.png');
            @copy(self::chemin('iphone-180.png'), $web.'/apple-touch-icon.png');
        }
    }
}
