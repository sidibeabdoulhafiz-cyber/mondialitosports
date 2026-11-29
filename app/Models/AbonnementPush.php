<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Un navigateur abonné aux notifications (visiteur anonyme ou compte connecté). */
class AbonnementPush extends Model
{
    protected $table = 'abonnements_push';

    /** Sujets que le visiteur peut choisir. */
    public const THEMES = [
        'actualites' => 'Nouveaux articles',
        'matchs' => 'Matchs : coup d’envoi et score final',
        'tournois' => 'Tournois : inscriptions ouvertes',
        'annonces' => 'Annonces de Mondialito Sports',
    ];

    protected $fillable = ['user_id', 'canal', 'endpoint', 'endpoint_hash', 'cle_p256dh', 'cle_auth', 'encodage', 'themes', 'navigateur'];

    protected $casts = ['themes' => 'array', 'dernier_envoi_at' => 'datetime', 'echecs' => 'integer'];

    protected $hidden = ['endpoint', 'cle_p256dh', 'cle_auth'];

    public static function hacher(string $endpoint): string
    {
        return hash('sha256', $endpoint);
    }

    public static function parEndpoint(string $endpoint): ?self
    {
        return static::where('endpoint_hash', static::hacher($endpoint))->first();
    }

    /** Tournois suivis : buts, cartons, coup d'envoi et fin des matchs. */
    public function tournoisSuivis(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Tournoi::class, 'suivis_tournois')->withTimestamps();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeSurTheme(Builder $q, string $theme): Builder
    {
        return $q->whereJsonContains('themes', $theme);
    }

    /** Nom lisible du navigateur à partir de l'en-tête User-Agent. */
    public static function decrireNavigateur(?string $ua): string
    {
        $ua = (string) $ua;
        $nav = match (true) {
            str_contains($ua, 'Edg/') => 'Edge',
            str_contains($ua, 'OPR/') => 'Opera',
            str_contains($ua, 'SamsungBrowser') => 'Samsung Internet',
            str_contains($ua, 'Firefox/') => 'Firefox',
            str_contains($ua, 'Chrome/') => 'Chrome',
            str_contains($ua, 'Safari/') => 'Safari',
            default => 'Navigateur',
        };
        $os = match (true) {
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'iPhone') || str_contains($ua, 'iPad') => 'iPhone/iPad',
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Mac OS') => 'Mac',
            str_contains($ua, 'Linux') => 'Linux',
            default => null,
        };

        return $os ? $nav.' · '.$os : $nav;
    }
}
