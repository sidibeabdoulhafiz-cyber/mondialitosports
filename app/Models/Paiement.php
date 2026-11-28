<?php

namespace App\Models;

use App\Enums\StatutPaiement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Str;

class Paiement extends Model
{
    /** Rien n'est « fillable » côté client : les statuts ne changent que par PaiementService. */
    protected $guarded = ['*'];

    protected $casts = [
        'statut' => StatutPaiement::class,
        'soumis_at' => 'datetime',
        'verifie_at' => 'datetime',
    ];

    public const OBJETS = ['inscription' => 'Inscription', 'ticket' => 'Billetterie', 'vote' => 'Vote', 'licence' => 'Licences'];

    public static function nouvelleReference(): string
    {
        do {
            $ref = 'MS-'.strtoupper(Str::random(6));
            $ref = strtr($ref, ['0' => '7', 'O' => 'P', 'I' => 'K', '1' => '9', 'L' => 'M']); // lisible au téléphone
        } while (static::where('reference', $ref)->exists());

        return $ref;
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
    }

    public function payable(): MorphTo
    {
        return $this->morphTo();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function verificateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verifie_par');
    }

    public function peutRecevoirJustificatif(): bool
    {
        return in_array($this->statut, [StatutPaiement::EnAttente, StatutPaiement::Refuse], true);
    }

    public function montantFormate(?int $m = null): string
    {
        return number_format($m ?? $this->montant_attendu, 0, ',', ' ').' F CFA';
    }
}
