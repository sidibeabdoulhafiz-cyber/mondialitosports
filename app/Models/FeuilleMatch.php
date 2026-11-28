<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FeuilleMatch extends Model
{
    protected $fillable = [
        'fixture_id',
        'observations',
        'est_active',
        'validated_at',
    ];

    protected $casts = [
        'validated_at' => 'datetime'
    ];

    //relations
    public function fixture()
    {
        return $this->belongsTo(Fixture::class);
    }
}
