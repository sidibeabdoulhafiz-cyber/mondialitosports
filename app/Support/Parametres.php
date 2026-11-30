<?php

namespace App\Support;

use App\Models\Parametre;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Réglages du site saisis dans l'administration (Paramètres) : ils remplacent les valeurs du .env.
 * Ainsi le lien Wave, les réseaux sociaux et les contacts se changent sans toucher au serveur.
 */
final class Parametres
{
    /** Clé du réglage => clé de configuration qu'il remplace. */
    public const CHAMPS = [
        'wave_link' => 'mondialito.wave_link',
        'telephone' => 'mondialito.telephone',
        'whatsapp' => 'mondialito.whatsapp',
        'email' => 'mondialito.email',
        'ville' => 'mondialito.ville',
        'reseau_facebook' => 'mondialito.reseaux.Facebook',
        'reseau_instagram' => 'mondialito.reseaux.Instagram',
        'reseau_tiktok' => 'mondialito.reseaux.TikTok',
        'reseau_youtube' => 'mondialito.reseaux.YouTube',
        'reseau_x' => 'mondialito.reseaux.X',
        'push_auto_actualites' => 'mondialito.push.auto.actualites',
        'push_auto_matchs' => 'mondialito.push.auto.matchs',
        'push_auto_tournois' => 'mondialito.push.auto.tournois',
        'push_auto_suivi' => 'mondialito.push.auto.suivi',
    ];

    private const CACHE = 'mondialito.parametres';

    public static function tous(): array
    {
        // Base pas encore prête (première installation : « php artisan migrate » démarre avant que les tables
        // « parametres » et « cache » existent) : on garde les valeurs du .env, sans rien mettre en cache.
        try {
            if ($valeurs = Cache::get(self::CACHE)) {
                return $valeurs;
            }
            if (! Schema::hasTable('parametres')) {
                return [];
            }
            $valeurs = Parametre::pluck('valeur', 'cle')->all();
            Cache::forever(self::CACHE, $valeurs);

            return $valeurs;
        } catch (\Throwable) {
            return [];
        }
    }

    /** Applique les réglages enregistrés par-dessus la configuration (appelé au démarrage). */
    public static function appliquer(): void
    {
        foreach (self::tous() as $cle => $valeur) {
            // Un réseau vidé dans l'administration est masqué (il ne reprend pas la valeur du .env).
            if (isset(self::CHAMPS[$cle]) && (filled($valeur) || str_starts_with($cle, 'reseau_'))) {
                config([self::CHAMPS[$cle] => $valeur]);
            }
        }
    }

    public static function enregistrer(array $valeurs): void
    {
        foreach ($valeurs as $cle => $valeur) {
            if (! isset(self::CHAMPS[$cle])) {
                continue;
            }
            $valeur = is_bool($valeur) ? ($valeur ? '1' : '0') : (is_string($valeur) ? trim($valeur) : $valeur);
            Parametre::updateOrCreate(['cle' => $cle], ['valeur' => $valeur === '' ? null : $valeur]);
        }
        Cache::forget(self::CACHE);
        self::appliquer();
    }

    /** Valeur actuelle (réglage enregistré, sinon .env). */
    public static function valeur(string $cle): ?string
    {
        $tous = self::tous();
        $v = $tous[$cle] ?? null;

        if (filled($v) || (str_starts_with($cle, 'reseau_') && array_key_exists($cle, $tous))) {
            return filled($v) ? $v : null;
        }
        $config = (string) (config(self::CHAMPS[$cle]) ?? '');

        return $config !== '' ? $config : null;
    }
}
