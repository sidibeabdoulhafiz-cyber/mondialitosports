<?php

namespace App\Models;

use App\Enums\StatutLicence;
use Illuminate\Database\Eloquent\Model;


class Licence extends Model
{
    use \App\Models\Concerns\NettoieImages;

    /** Images effacées du disque quand on les remplace ou supprime l'élément. */
    protected array $colonnesImages = ['photo'];

    protected $fillable = [
        'joueur_id',
        'equipe_id',
        'tournoi_id',
        'est_gratuit',
        'statut',
        'numero_licence',
        'photo',
        'expire_at',
    ];

    protected $casts = [
        'statut' => StatutLicence::class,
        'expire_at' => 'datetime',
        'est_gratuit' => 'boolean',
    ];

    /** Numéro lisible et non devinable : MS-2026-7K3P9 */
    public static function nouveauNumero(?int $annee = null): string
    {
        do {
            $n = 'MS-'.($annee ?? now()->year).'-'.strtr(strtoupper(\Illuminate\Support\Str::random(5)), ['0' => '7', 'O' => 'P', 'I' => 'K', '1' => '9', 'L' => 'M']);
        } while (static::where('numero_licence', $n)->exists());

        return $n;
    }

    /**
     * Crée les licences manquantes des joueurs actifs des équipes approuvées d'un tournoi.
     * Retourne le nombre de licences créées.
     */
    public static function genererPourTournoi(Tournoi $tournoi): int
    {
        $deja = static::where('tournoi_id', $tournoi->id)->pluck('joueur_id')->flip();
        $joueurs = Joueur::whereHas('equipe', fn ($q) => $q->where('tournoi_id', $tournoi->id)->where('statut', 'approuve'))
            ->where(fn ($q) => $q->where('est_actif', true)->orWhereNull('est_actif'))
            ->get(['id', 'equipe_id']);

        $crees = 0;
        foreach ($joueurs as $j) {
            if ($deja->has($j->id)) {
                continue;
            }
            static::create([
                'joueur_id' => $j->id,
                'equipe_id' => $j->equipe_id,
                'tournoi_id' => $tournoi->id,
                'est_gratuit' => true,
                'statut' => StatutLicence::Active,
                'numero_licence' => static::nouveauNumero($tournoi->date_debut?->year),
                'expire_at' => $tournoi->date_fin?->endOfDay(),
            ]);
            $crees++;
        }

        return $crees;
    }

    /** Photo affichée sur la licence : la sienne, sinon celle du joueur. */
    public function photoAffichee(): ?string
    {
        return $this->photo ?: $this->joueur?->photo;
    }

    //relations
    public function joueur()
    {
        return $this->belongsTo(Joueur::class);
    }

    public function equipe()
    {
        return $this->belongsTo(Equipe::class);
    }

    public function tournoi()
    {
        return $this->belongsTo(Tournoi::class);
    }
}
