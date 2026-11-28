<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Qualification extends Model
{
    protected $fillable = [
        'tournoi_id',
        'equipe_id',
        'poule_id',
        'rang',
        'type',
    ];

    public function tournoi(): BelongsTo
    {
        return $this->belongsTo(Tournoi::class);
    }

    public function equipe(): BelongsTo
    {
        return $this->belongsTo(Equipe::class);
    }

    public function poule(): BelongsTo
    {
        return $this->belongsTo(Poule::class);
    }
}
