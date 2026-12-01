<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Demande reçue par le formulaire de contact, suivie dans l'administration (mission §10). */
class DemandeContact extends Model
{
    protected $table = 'demandes_contact';

    protected $fillable = ['type', 'nom', 'email', 'telephone', 'structure', 'sujet', 'details', 'message'];

    protected $casts = ['details' => 'array', 'traitee_at' => 'datetime'];

    public const TYPES = [
        'organisation' => 'Organisation de tournoi',
        'communication' => 'Communication, publicité, couverture médiatique',
        'autre' => 'Autre demande',
    ];

    public const STATUTS = [
        'nouvelle' => 'Nouvelle',
        'en_cours' => 'En cours',
        'en_attente' => 'En attente du demandeur',
        'traitee' => 'Traitée',
        'archivee' => 'Archivée',
    ];

    protected static function booted(): void
    {
        static::creating(function (DemandeContact $d) {
            if (! $d->reference) {
                do {
                    $ref = 'C-'.now()->format('Y').'-'.Str::upper(Str::random(5));
                } while (static::where('reference', $ref)->exists());
                $d->reference = $ref;
            }
        });
    }

    public function libelleType(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function libelleStatut(): string
    {
        return self::STATUTS[$this->statut] ?? $this->statut;
    }

    public function historique()
    {
        return $this->hasMany(HistoriqueDemande::class, 'demande_contact_id')->latest('id');
    }

    public function emails()
    {
        return $this->hasMany(EmailJournal::class, 'demande_contact_id')->latest('id');
    }

    public function assigne()
    {
        return $this->belongsTo(User::class, 'assigne_a');
    }
}
