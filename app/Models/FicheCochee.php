<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Une impression de la fiche de match à cocher : position des cases, puis résultat de la vérification par photo. */
class FicheCochee extends Model
{
    protected $table = 'fiches_cochees';

    protected $guarded = ['*'];

    protected $casts = ['layout' => 'array', 'resultat' => 'array', 'verifiee_at' => 'datetime'];

    public function fixture(): BelongsTo
    {
        return $this->belongsTo(Fixture::class);
    }

    public function verificateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verifiee_par');
    }
}
