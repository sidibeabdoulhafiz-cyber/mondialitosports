<?php

namespace App\Listeners;

use App\Events\ActualitePubliee;
use App\Events\InscriptionsOuvertes;
use App\Events\MatchCommence;
use App\Events\MatchTermine;
use App\Models\Fixture;
use App\Services\Push\Notificateur;
use Illuminate\Support\Str;

/**
 * Alertes automatiques envoyées aux abonnés du sujet concerné.
 * Chaque événement n'est notifié qu'une fois ; chaque type peut être coupé dans Admin → Paramètres.
 */
class AlertesPush
{
    public function __construct(private Notificateur $notificateur) {}

    private function actif(string $type): bool
    {
        return $this->notificateur->estPret() && (bool) config("mondialito.push.auto.$type", true);
    }

    public function handleActualitePubliee(ActualitePubliee $e): void
    {
        $a = $e->actualite;
        if (! $this->actif('actualites') || ! $a->est_publie || ($a->published_at && $a->published_at->isFuture())) {
            return;
        }
        $this->notificateur->automatique('actualite_publiee', $a, 'actualites',
            $a->categorie ? Str::limit($a->categorie, 40).' · Mondialito Sports' : 'Nouvel article',
            Str::limit($a->titre, 200), route('actualites.show', $a->slug), $a->image);
    }

    public function handleMatchCommence(MatchCommence $e): void
    {
        $f = $this->matchPublic($e->match);
        if (! $f || ! $this->actif('matchs')) {
            return;
        }
        $this->notificateur->automatique('match_commence', $f, 'matchs',
            'Coup d’envoi : '.$f->equipeDomicile->nom.' – '.$f->equipeExterieur->nom,
            $f->tournoi->nom.($f->terrain ? ' · '.$f->terrain : '').'. Suivez le score en direct.',
            route('tournois.match', [$f->tournoi, $f]), $f->image);
    }

    public function handleMatchTermine(MatchTermine $e): void
    {
        $f = $this->matchPublic($e->match);
        if (! $f || ! $this->actif('matchs')) {
            return;
        }
        $this->notificateur->automatique('match_termine', $f, 'matchs',
            'Score final : '.$f->equipeDomicile->nom.' '.(int) $f->score_domicile.' – '.(int) $f->score_exterieur.' '.$f->equipeExterieur->nom,
            $f->tournoi->nom.' : résultats et classement à jour.',
            route('tournois.match', [$f->tournoi, $f]), $f->image);
    }

    public function handleInscriptionsOuvertes(InscriptionsOuvertes $e): void
    {
        $t = $e->tournoi;
        if (! $this->actif('tournois') || ! $t->estPublic()) {
            return;
        }
        $this->notificateur->automatique('inscriptions_ouvertes', $t, 'tournois',
            'Inscriptions ouvertes : '.$t->nom,
            'Inscrivez votre équipe'.($t->date_debut ? ' avant le '.$t->date_debut->translatedFormat('j F') : '').' sur Mondialito Sports.',
            route('tournois.show', $t), $t->photo_couverture ?: $t->logo);
    }

    /** Seuls les matchs d'un tournoi public, avec deux équipes connues, sont annoncés. */
    private function matchPublic(Fixture $f): ?Fixture
    {
        $f->loadMissing(['tournoi', 'equipeDomicile', 'equipeExterieur']);

        return $f->tournoi?->estPublic() && $f->equipeDomicile && $f->equipeExterieur ? $f : null;
    }
}
