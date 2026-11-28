<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TypeTournoi extends Model
{
    protected $fillable = [
        'nom',        // ex: "Petit Poteaux", "Grand Poteaux", "Basketball"
        'format',
        'description',
    ];

    // Un type de tournoi peut concerner plusieurs tournois
    public function tournois(): HasMany
    {
        return $this->hasMany(Tournoi::class);
    }
}