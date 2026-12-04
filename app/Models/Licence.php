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
     * Licences offertes : chaque équipe approuvée reçoit jusqu'à « licences_gratuites » licences gratuites
     * (joueurs actifs, dans l'ordre d'inscription). Les joueurs au-delà doivent être payés par le président.
     * Retourne le nombre de licences créées.
     */
    public static function genererPourTournoi(Tournoi $tournoi): int
    {
        $crees = 0;
        foreach (Equipe::where('tournoi_id', $tournoi->id)->where('statut', 'approuve')->get() as $equipe) {
            $crees += static::offrirAEquipe($equipe, $tournoi);
        }

        return $crees;
    }

    /** Licences gratuites encore disponibles pour une équipe (null = sans limite). */
    public static function gratuitesRestantes(Equipe $equipe, Tournoi $tournoi): ?int
    {
        if ($tournoi->licences_gratuites === null) {
            return null;
        }
        $utilisees = static::where('tournoi_id', $tournoi->id)->where('equipe_id', $equipe->id)->where('est_gratuit', true)->count();

        return max(0, (int) $tournoi->licences_gratuites - $utilisees);
    }

    /**
     * Licences payantes (supplémentaires) encore achetables par l'équipe : plafond « licences_supplementaires_max »
     * moins celles déjà émises et celles d'une commande en cours de paiement. null = pas de plafond.
     */
    public static function payantesRestantes(Equipe $equipe, Tournoi $tournoi): ?int
    {
        if ($tournoi->licences_supplementaires_max === null) {
            return null;
        }
        // Achetées = licences payantes émises, ou payées et encore en réserve (la plus grande des deux)
        $emises = static::where('tournoi_id', $tournoi->id)->where('equipe_id', $equipe->id)->where('est_gratuit', false)->count();
        $achetees = max($emises, static::payees($equipe, $tournoi));
        $enCours = (int) CommandeLicence::ouvertes()->where('equipe_id', $equipe->id)->where('tournoi_id', $tournoi->id)->sum('quantite');

        return max(0, (int) $tournoi->licences_supplementaires_max - $achetees - $enCours);
    }

    /** Licences payantes payées par l'équipe pour ce tournoi (commandes réglées). */
    public static function payees(Equipe $equipe, Tournoi $tournoi): int
    {
        return (int) CommandeLicence::where('equipe_id', $equipe->id)->where('tournoi_id', $tournoi->id)->where('statut', 'payee')->sum('quantite');
    }

    /**
     * Licences achetées d'avance et pas encore attribuées (« en réserve ») : payées moins les licences payantes émises.
     * Une licence retirée ou expirée ne revient pas dans la réserve.
     */
    public static function reserve(Equipe $equipe, Tournoi $tournoi): int
    {
        $emises = static::where('tournoi_id', $tournoi->id)->where('equipe_id', $equipe->id)->where('est_gratuit', false)->count();

        return max(0, static::payees($equipe, $tournoi) - $emises);
    }

    /**
     * Donne une licence à un joueur sans licence : une offerte s'il en reste, sinon une de la réserve (déjà payée).
     * Retourne la licence créée, ou null s'il n'y a plus ni offerte ni réserve.
     */
    public static function attribuer(Equipe $equipe, Tournoi $tournoi, Joueur $joueur): ?self
    {
        abort_unless((int) $joueur->equipe_id === (int) $equipe->id && (int) $equipe->tournoi_id === (int) $tournoi->id, 403);

        return \Illuminate\Support\Facades\DB::transaction(function () use ($equipe, $tournoi, $joueur) {
            Equipe::whereKey($equipe->id)->lockForUpdate()->first();   // deux clics : une seule licence
            if ($l = static::where('tournoi_id', $tournoi->id)->where('joueur_id', $joueur->id)->first()) {
                return $l;
            }
            $gratuite = static::gratuitesRestantes($equipe, $tournoi);
            if ($gratuite === null || $gratuite > 0) {
                $gratuit = true;
            } elseif (static::reserve($equipe, $tournoi) > 0) {
                $gratuit = false;
            } else {
                return null;
            }

            return static::create([
                'joueur_id' => $joueur->id, 'equipe_id' => $equipe->id, 'tournoi_id' => $tournoi->id,
                'est_gratuit' => $gratuit, 'statut' => StatutLicence::Active,
                'numero_licence' => static::nouveauNumero($tournoi->date_debut?->year),
                'expire_at' => $tournoi->date_fin?->endOfDay(),
            ]);
        });
    }

    /**
     * Donne les licences gratuites restantes aux joueurs sans licence (limités à $joueurIds si fourni).
     * $creees reçoit les licences créées (pour l'e-mail des QR codes).
     */
    public static function offrirAEquipe(Equipe $equipe, Tournoi $tournoi, ?array $joueurIds = null, ?\Illuminate\Support\Collection &$creees = null): int
    {
        $restantes = static::gratuitesRestantes($equipe, $tournoi);
        $deja = static::where('tournoi_id', $tournoi->id)->pluck('joueur_id')->all();
        $joueurs = Joueur::where('equipe_id', $equipe->id)
            ->where(fn ($q) => $q->where('est_actif', true)->orWhereNull('est_actif'))
            ->whereNotIn('id', $deja)
            ->when($joueurIds !== null, fn ($q) => $q->whereIn('id', $joueurIds))
            ->orderBy('id')
            ->when($restantes !== null, fn ($q) => $q->limit($restantes))
            ->get(['id']);

        $creees = collect();
        foreach ($joueurs as $j) {
            $creees[] = static::create([
                'joueur_id' => $j->id,
                'equipe_id' => $equipe->id,
                'tournoi_id' => $tournoi->id,
                'est_gratuit' => true,
                'statut' => StatutLicence::Active,
                'numero_licence' => static::nouveauNumero($tournoi->date_debut?->year),
                'expire_at' => $tournoi->date_fin?->endOfDay(),
            ]);
        }

        return $joueurs->count();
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
