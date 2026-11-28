<?php

namespace App\Filament\Support;

use Filament\Forms\Components\FileUpload;

/**
 * Champ d'image du back-office, réglé une fois pour toutes :
 * - aucune contrainte de format à l'envoi (avant : « validation.dimensions » si l'image n'avait pas le bon rapport) ;
 * - recadrage proposé dans l'éditeur, facultatif ;
 * - formats JPG, PNG, WebP, GIF, AVIF et BMP, 3 Mo au plus, réduits dans le navigateur avant l'envoi ;
 * - remplacer une image : la croix retire l'ancienne, on dépose la nouvelle ; l'ancien fichier est effacé
 *   du serveur à l'enregistrement (trait App\Models\Concerns\NettoieImages).
 */
final class ChampImage
{
    public const TAILLE_MAX_KO = 3072;

    public const TYPES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/avif', 'image/bmp'];

    /** Même règle pour les envois du site public (logo d'équipe, justificatif). */
    public const REGLE = 'mimes:jpg,jpeg,png,webp,gif,avif,bmp';

    /** Photo ou affiche : rapport libre, réduite à 1920 px au plus. */
    public static function paysage(string $nom, string $dossier): FileUpload
    {
        return self::base($nom, $dossier)
            ->imageEditorAspectRatioOptions(['16:9', '4:3', '1:1', null])
            ->automaticallyResizeImagesMode('contain')
            ->automaticallyResizeImagesToWidth('1920')
            ->automaticallyResizeImagesToHeight('1920');
    }

    /** Logo ou portrait : affiché en rond, mis au carré (600 px) dans le navigateur. */
    public static function carre(string $nom, string $dossier): FileUpload
    {
        return self::base($nom, $dossier)
            ->avatar()
            ->imageAspectRatio(null)                 // retire le contrôle strict du rapport ajouté par avatar()
            ->imageEditorAspectRatioOptions(['1:1', null])
            ->automaticallyResizeImagesToWidth('600')
            ->automaticallyResizeImagesToHeight('600');
    }

    private static function base(string $nom, string $dossier): FileUpload
    {
        return FileUpload::make($nom)
            ->image()
            ->acceptedFileTypes(self::TYPES)
            ->disk('public')->directory($dossier)->visibility('public')
            ->maxSize(self::TAILLE_MAX_KO)
            ->imageEditor()
            ->automaticallyUpscaleImagesWhenResizing(false)
            ->helperText('JPG, PNG, WebP, GIF, AVIF ou BMP, 3 Mo au plus. Pour changer d’image : la croix retire l’actuelle, puis déposez la nouvelle. Le crayon permet de recadrer.');
    }
}
