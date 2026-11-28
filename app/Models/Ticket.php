<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/** Billet nominatif à QR code. Le « code » est secret : il n'apparaît que dans le QR et dans l'espace du titulaire. */
class Ticket extends Model
{
    protected $fillable = ['commande_billet_id', 'offre_billet_id', 'numero', 'code', 'titulaire'];

    protected $casts = ['utilise_at' => 'datetime'];

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    public static function nouveauNumero(): string
    {
        do {
            $n = 'B-'.strtr(strtoupper(Str::random(6)), ['0' => '7', 'O' => 'P', 'I' => 'K', '1' => '9', 'L' => 'M']);
        } while (static::where('numero', $n)->exists());

        return $n;
    }

    public function commande(): BelongsTo
    {
        return $this->belongsTo(CommandeBillet::class, 'commande_billet_id');
    }

    public function offre(): BelongsTo
    {
        return $this->belongsTo(OffreBillet::class, 'offre_billet_id');
    }

    public function controleur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'controle_par');
    }

    /** Adresse contenue dans le QR code : l'agent la scanne avec l'appareil photo de son téléphone. */
    public function lienControle(): string
    {
        return route('billets.controle', $this->code);
    }

    public function statutLabel(): string
    {
        return ['valide' => 'Valide', 'utilise' => 'Déjà utilisé', 'annule' => 'Annulé'][$this->statut] ?? $this->statut;
    }
}
