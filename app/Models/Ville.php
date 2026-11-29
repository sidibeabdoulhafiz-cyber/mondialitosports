<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Ville ou village. Le nom est rangé (espaces, majuscule) et une « clé » sans accents ni majuscules empêche
 * les doublons : « toumodi », « Toumodi » et « TOUMODI » désignent la même ville.
 */
class Ville extends Model
{
    protected $fillable = ['nom'];

    protected static function booted(): void
    {
        static::saving(function (Ville $v) {
            $v->nom = static::nettoyer($v->nom);
            $v->cle = static::cle($v->nom);
        });
    }

    public static function nettoyer(?string $nom): string
    {
        $nom = trim(preg_replace('/\s+/u', ' ', (string) $nom));

        return $nom === '' ? '' : mb_strtoupper(mb_substr($nom, 0, 1)).mb_substr($nom, 1);
    }

    public static function cle(?string $nom): string
    {
        return Str::of((string) $nom)->ascii()->lower()->replaceMatches('/[^a-z0-9]+/', ' ')->trim()->value();
    }

    /** Retrouve la ville déjà enregistrée sous ce nom (quelle que soit l'écriture) ou la crée. */
    public static function trouverOuCreer(string $nom): self
    {
        return static::firstWhere('cle', static::cle($nom)) ?? static::create(['nom' => $nom]);
    }

    /** Liste pour les menus : la ville du siège (Toumodi) d'abord, puis l'ordre alphabétique. */
    public static function options(): array
    {
        $siege = static::cle(strtok((string) config('mondialito.ville'), ','));

        return static::query()->orderByRaw('cle = ? desc', [$siege])->orderBy('nom')->pluck('nom', 'id')->all();
    }

    public function tournois(): HasMany
    {
        return $this->hasMany(Tournoi::class);
    }

    public function equipes(): HasMany
    {
        return $this->hasMany(Equipe::class);
    }

    public function joueurs(): HasMany
    {
        return $this->hasMany(Joueur::class);
    }
}
