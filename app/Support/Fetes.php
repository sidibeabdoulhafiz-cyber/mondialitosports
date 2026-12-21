<?php

namespace App\Support;

/**
 * Décors de fête de la page d'accueil (comme CotaTrans), réglés dans Administration › Paramètres :
 * « auto » (aux dates habituelles), « oui » (toujours) ou « non » (jamais).
 */
final class Fetes
{
    public const MODES = ['auto', 'oui', 'non'];

    /** « auto », « oui » ou « non ». */
    public static function mode(string $cle): string
    {
        $v = (string) Parametres::valeur($cle);

        return in_array($v, ['oui', 'non'], true) ? $v : 'auto';
    }

    /** Décor à afficher maintenant : « nouvel-an », « noel » ou aucun. Le Nouvel An passe avant Noël. */
    public static function enCours(): ?string
    {
        // Feuille de style absente du dossier web (recopie oubliée) : sans elle, les dessins s'étaleraient dans la page
        if (! is_file(public_path('css/fetes.css'))) {
            return null;
        }
        $jour = (int) now()->format('md');

        return match (true) {
            self::affiche('decor_nouvel_an', $jour >= 101 && $jour <= 107) => 'nouvel-an',
            self::affiche('decor_noel', $jour >= 1215 && $jour <= 1231) => 'noel',
            default => null,
        };
    }

    /** Année à souhaiter : l'année suivante si le décor est activé en fin d'année. */
    public static function annee(): int
    {
        return now()->year + (now()->month >= 7 ? 1 : 0);
    }

    private static function affiche(string $cle, bool $dansLesDates): bool
    {
        return match (self::mode($cle)) {
            'oui' => true,
            'non' => false,
            default => $dansLesDates,
        };
    }
}
