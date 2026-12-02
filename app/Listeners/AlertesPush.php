<?php

namespace App\Listeners;

use App\Events\ActualitePubliee;
use App\Events\ButMarque;
use App\Events\CartonDonne;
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
            route('tournois.match', [$f->tournoi, $f]), $f->image, $f->tournoi_id);
    }

    /** But saisi pendant le match : alerte aux personnes qui suivent le tournoi. La minute n'est citée que si elle a été saisie. */
    public function handleButMarque(ButMarque $e): void
    {
        $b = $e->but->loadMissing(['joueur', 'equipe']);
        $f = $this->matchPublic($b->fixture()->first());
        if (! $f || $f->statut?->value !== 'encours' || ! $this->actif('suivi')) {
            return;
        }
        $f->refresh();
        $buteur = trim(($b->joueur?->prenom ?? '').' '.($b->joueur?->nom ?? ''));
        $precision = match ($b->type?->value ?? $b->type) {
            'csc' => ' (contre son camp)',
            'penalty' => ' (penalty)',
            default => '',
        };
        $this->notificateur->automatique('but', $b, null,
            'But ! '.$f->equipeDomicile->nom.' '.(int) $f->score_domicile.' – '.(int) $f->score_exterieur.' '.$f->equipeExterieur->nom,
            ($buteur ?: 'But').$precision.($b->equipe ? ' · '.$b->equipe->nom : '').($b->minute ? ' · '.$b->minute.'e minute' : ''),
            route('tournois.match', [$f->tournoi, $f]), null, $f->tournoi_id);
    }

    public function handleCartonDonne(CartonDonne $e): void
    {
        $c = $e->carton->loadMissing(['joueur', 'equipe']);
        $f = $this->matchPublic($c->fixture()->first());
        if (! $f || $f->statut?->value !== 'encours' || ! $this->actif('suivi')) {
            return;
        }
        $type = $c->type?->value ?? $c->type;
        $libelle = ['jaune' => 'Carton jaune', 'rouge' => 'Carton rouge', 'jaune_rouge' => 'Deuxième jaune : carton rouge'][$type] ?? 'Carton';
        $joueur = trim(($c->joueur?->prenom ?? '').' '.($c->joueur?->nom ?? ''));
        $this->notificateur->automatique('carton', $c, null,
            $libelle.' · '.$f->equipeDomicile->nom.' – '.$f->equipeExterieur->nom,
            ($joueur ?: 'Joueur').($c->equipe ? ' ('.$c->equipe->nom.')' : '').($c->minute ? ' · '.$c->minute.'e minute' : ''),
            route('tournois.match', [$f->tournoi, $f]), null, $f->tournoi_id);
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
            route('tournois.match', [$f->tournoi, $f]), $f->image, $f->tournoi_id);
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
    private function matchPublic(?Fixture $f): ?Fixture
    {
        if (! $f) {
            return null;
        }
        $f->loadMissing(['tournoi', 'equipeDomicile', 'equipeExterieur']);

        // Tournoi passé saisi après coup : jamais d'alerte
        return $f->tournoi?->estPublic() && ! $f->tournoi->est_archive && $f->equipeDomicile && $f->equipeExterieur ? $f : null;
    }
}
