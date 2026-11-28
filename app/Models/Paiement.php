<?php

namespace App\Models;

use App\Enums\MoyenPaiement;
use App\Enums\StatutPaiement;
use Illuminate\Database\Eloquent\Model;

class Paiement extends Model
{
    //
    protected $fillable = [
        'user_id',
        'payable_type',
        'payable_id',
        'prix',
        'moyen_paiement',
        'reference',
        'statut',
        'numero_mobile',
        'reponse_operateur',
        'paye_at',
    ];

    protected $casts = [
        'reponse_operateur' => 'array',
        'paye_at' => 'datetime',
        'statut' => StatutPaiement::class,
        'moyen_paiement' => MoyenPaiement::class,
    ];

    // Relation polymorphique : ticket OU licence
    public function payable()
    {
        return $this->morphTo();
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
