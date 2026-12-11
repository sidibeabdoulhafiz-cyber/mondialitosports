<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Thème graphique d'une édition : fichiers PNG ou SVG déposés dans l'administration et posés par le site
 * (cadre autour des écussons, symbole entre les équipes, élément tournant, décors d'angle). Sans fichier,
 * l'affichage par défaut reste (écusson simple, « VS »).
 */
class ThemeTournoi extends Model
{
    use Concerns\NettoieImages;

    protected $table = 'themes_tournoi';

    protected array $colonnesImages = ['cadre_logo', 'symbole_vs', 'element_tournant', 'decor_gauche', 'decor_droite'];

    protected $fillable = ['nom', 'cadre_logo', 'cadre_marge', 'symbole_vs', 'element_tournant', 'decor_gauche', 'decor_droite'];

    protected $casts = ['cadre_marge' => 'integer'];

    /** Thèmes déjà lus pendant la requête (un écusson par équipe affichée : pas une requête chacun). */
    private static array $memoire = [];

    public function tournois(): HasMany
    {
        return $this->hasMany(Tournoi::class);
    }

    /** Thème du tournoi (ou null), lu une seule fois par requête. */
    public static function pourTournoi(?int $tournoiId): ?self
    {
        if (! $tournoiId) {
            return null;
        }
        if (! array_key_exists($tournoiId, static::$memoire)) {
            $id = Tournoi::whereKey($tournoiId)->value('theme_tournoi_id');
            static::$memoire[$tournoiId] = $id ? static::find($id) : null;
        }

        return static::$memoire[$tournoiId];
    }

    public static function oublier(): void
    {
        static::$memoire = [];
    }

    public function url(string $colonne): ?string
    {
        return $this->{$colonne} ? asset('storage/'.$this->{$colonne}) : null;
    }
}
