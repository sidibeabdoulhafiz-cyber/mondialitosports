<?php

namespace App\Models;

use App\Concerns\changerStatut;
use App\Enums\StatutFixture;
use Illuminate\Database\Eloquent\Model;

class Fixture extends Model
{
    use \App\Models\Concerns\NettoieImages;

    /** Images effacées du disque quand on les remplace ou supprime l'élément. */
    protected array $colonnesImages = ['image'];

    /**
     * Le classement de la poule suit toujours les résultats : il est recalculé dès qu'un match de poule
     * change de statut ou de score (y compris un 0-0 passé à « terminé »), ou est supprimé.
     */
    protected static function booted(): void
    {
        $recalculer = function (Fixture $f) {
            if ($f->poule_id && ($poule = Poule::find($f->poule_id))) {
                (new \App\Services\ClassementService())->recalculer($poule);
            }
        };
        static::saved(function (Fixture $f) use ($recalculer) {
            if ($f->wasChanged(['statut', 'score_domicile', 'score_exterieur', 'poule_id']) || $f->wasRecentlyCreated) {
                $recalculer($f);
            }
        });
        static::deleted($recalculer);

        // Alertes : coup d'envoi et score final
        static::saved(function (Fixture $f) {
            if (! $f->wasChanged('statut')) {
                return;
            }
            match ($f->statut?->value) {
                'encours' => \App\Events\MatchCommence::dispatch($f),
                'termine' => \App\Events\MatchTermine::dispatch($f),
                default => null,
            };
        });
    }

    use changerStatut;
    protected $fillable = [
        'tournoi_id',
        'image',
        'phase_id',
        'poule_id',
        'equipe_domicile_id',
        'equipe_exterieur_id',
        'arbitre_id',
        'terrain',
        'date_planifie',
        'date_reelle',
        'score_domicile',
        'score_exterieur',
        'statut',
        'num_match',
    ];
    protected $casts = [

        'date_planifie' => 'datetime',
        'date_reelle' => 'datetime',
        'statut' => StatutFixture::class,
    ];


    public function validerStatut($statut): void
    {
        if (! in_array($statut, array_column(StatutFixture::cases(), 'value'))) {
            throw new \Exception("Statut invalide");
        }
    }



    //relation avec arbitre
    public function arbitre()
    {
        return $this->belongsTo(Arbitre::class);
    }
    //relation avec tournoi
    public function tournoi()
    {
        return $this->belongsTo(Tournoi::class);
    }
    public function offresBillets()
    {
        return $this->hasMany(OffreBillet::class);
    }
    //relation avec phase
    public function phase()
    {
        return $this->belongsTo(Phase::class);
    }
    public function poule()
    {
        return $this->belongsTo(Poule::class);
    }

    public function equipeDomicile()
    {
        return $this->belongsTo(Equipe::class, 'equipe_domicile_id');
    }

    public function equipeExterieur()
    {
        return $this->belongsTo(Equipe::class, 'equipe_exterieur_id');
    }

    //relation avec but
    public function buts()
    {
        return $this->hasMany(But::class, 'fixture_id');
    }
    //relation avec cartons
    public function cartons()
    {
        return $this->hasMany(Carton::class);
    }

    //relation avec fueille de match
    public function feuilleMatch()
    {
        return $this->hasOne(FeuilleMatch::class);
    }
}
