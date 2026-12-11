<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

/**
 * Une diapositive du carrousel de l'accueil d'un tournoi : un match (résultat ou à venir) ou une annonce libre.
 * Sans diapositive réglée, le carrousel se remplit seul avec le match en direct, les derniers résultats et les
 * prochains matchs.
 */
class DiapoTournoi extends Model
{
    use Concerns\NettoieImages;

    protected $table = 'diapos_tournoi';

    /** Images effacées du disque quand on les remplace ou supprime la diapositive. */
    protected array $colonnesImages = ['image'];

    protected $fillable = ['tournoi_id', 'fixture_id', 'titre', 'sous_titre', 'image', 'lien', 'ordre', 'est_actif'];

    protected $casts = ['est_actif' => 'boolean', 'ordre' => 'integer'];

    public function tournoi(): BelongsTo
    {
        return $this->belongsTo(Tournoi::class);
    }

    public function fixture(): BelongsTo
    {
        return $this->belongsTo(Fixture::class);
    }

    /** Diapositives à afficher sur l'accueil du tournoi (réglées, sinon automatiques), au plus 8. */
    public static function pourAccueil(Tournoi $tournoi): Collection
    {
        $avec = ['equipeDomicile', 'equipeExterieur', 'phase', 'poule'];
        $reglees = static::where('tournoi_id', $tournoi->id)->where('est_actif', true)->orderBy('ordre')->orderBy('id')
            ->with(['fixture' => fn ($q) => $q->with($avec)])->get()
            // Un match retiré de la publication ne s'affiche pas, même choisi dans le carrousel
            ->reject(fn (self $d) => $d->fixture && $d->fixture->est_publie === false);

        if ($reglees->isNotEmpty()) {
            return $reglees->take(8)->map(fn (self $d) => static::diapo($tournoi, $d->fixture, $d))->values();
        }

        $base = fn () => Fixture::publics()->with($avec)->where('tournoi_id', $tournoi->id);
        $matchs = $base()->where('statut', 'encours')->orderBy('date_planifie')->limit(2)->get()
            ->concat($base()->where('statut', 'termine')->orderByDesc('date_planifie')->orderByDesc('id')->limit(3)->get())
            ->concat($base()->whereIn('statut', ['planifie', 'reporte'])->orderByRaw('date_planifie is null')->orderBy('date_planifie')->limit(3)->get());

        return $matchs->map(fn (Fixture $m) => static::diapo($tournoi, $m))->values();
    }

    /** Contenu d'une diapositive : ce qui est saisi dans la diapositive l'emporte sur ce qui vient du match. */
    private static function diapo(Tournoi $tournoi, ?Fixture $m, ?self $d = null): array
    {
        $statut = $m?->statut?->value ?? $m?->statut;
        $etiquette = match (true) {
            $m === null => 'À la une',
            $statut === 'encours' => 'En direct',
            $statut === 'termine' => 'Résultat',
            $statut === 'reporte' => 'Reporté',
            default => 'À venir',
        };
        $image = $d?->image ?: $m?->photo_vedette ?: $m?->image ?: $tournoi->photo_couverture;
        $phase = $m ? implode(' · ', array_filter($m->libellesPhase())) : null;

        return [
            'cle' => $d ? 'd'.$d->id : 'm'.$m->id,
            'etiquette' => $etiquette,
            'image' => $image ? asset('storage/'.$image) : null,
            'match' => $m,
            'titre' => $d?->titre ?: ($m ? trim(($m->equipeDomicile?->nom ?? 'À désigner').' – '.($m->equipeExterieur?->nom ?? 'À désigner')) : $tournoi->nom),
            'texte' => $d?->sous_titre ?: $phase,
            'date' => $m?->date_planifie,
            'lien' => $d?->lien ?: ($m ? route('tournois.match', [$tournoi, $m]) : null),
            'bouton' => $m ? ($statut === 'termine' ? 'Voir le résumé' : 'Voir le match') : 'En savoir plus',
        ];
    }
}
