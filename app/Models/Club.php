<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Un club garde son identité d'un tournoi à l'autre : chaque inscription (Equipe) lui est rattachée. */
class Club extends Model
{
    protected $fillable = ['nom', 'slug', 'cle', 'logo', 'ville_id', 'president_id'];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function equipes(): HasMany
    {
        return $this->hasMany(Equipe::class);
    }

    public function president(): BelongsTo
    {
        return $this->belongsTo(User::class, 'president_id');
    }

    public function ville(): BelongsTo
    {
        return $this->belongsTo(Ville::class);
    }
}
