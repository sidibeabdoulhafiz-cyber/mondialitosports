<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Historique : chaque notification envoyée (à la main ou automatiquement) et son résultat. */
class NotificationPush extends Model
{
    protected $table = 'notifications_push';

    public const CIBLES = [
        'tous' => 'Tous les abonnés',
        'theme' => 'Abonnés à un sujet',
        'utilisateur' => 'Un compte',
        'tournoi' => 'Qui suit un tournoi',
        'abonnement' => 'Un navigateur',
    ];

    public const DECLENCHEURS = [
        'manuel' => 'Envoi manuel',
        'actualite_publiee' => 'Article publié',
        'match_commence' => 'Coup d’envoi',
        'match_termine' => 'Score final',
        'inscriptions_ouvertes' => 'Inscriptions ouvertes',
    ];

    public const STATUTS = [
        'en_attente' => 'En cours d’envoi',
        'envoyee' => 'Envoyée',
        'partielle' => 'Envoyée en partie',
        'echec' => 'Échec',
        'sans_destinataire' => 'Aucun destinataire',
    ];

    protected $fillable = [
        'titre', 'corps', 'url', 'image', 'cible', 'theme', 'cible_user_id', 'cible_abonnement_id', 'cible_tournoi_id',
        'declencheur', 'source_type', 'source_id', 'envoye_par',
    ];

    protected $casts = ['envoyee_at' => 'datetime'];

    public function source(): MorphTo
    {
        return $this->morphTo();
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'envoye_par');
    }

    public function cibleUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cible_user_id');
    }

    public function cibleAbonnement(): BelongsTo
    {
        return $this->belongsTo(AbonnementPush::class, 'cible_abonnement_id');
    }

    /**
     * Alertes visibles sur le site par un visiteur (centre d'alertes) : les alertes publiques (tous, sujet,
     * tournoi) et, pour un compte connecté, celles qui lui sont adressées. Jamais celles d'un autre compte.
     */
    public function scopeVisiblesPour(Builder $q, ?User $u): Builder
    {
        return $q->whereNotIn('statut', ['en_attente', 'echec'])->whereNotNull('envoyee_at')
            ->where(fn ($w) => $w->whereIn('cible', ['tous', 'theme', 'tournoi'])
                ->when($u, fn ($w) => $w->orWhere(fn ($x) => $x->where('cible', 'utilisateur')->where('cible_user_id', $u->id))));
    }

    /** Abonnements visés par cette notification. */
    public function destinataires(): Builder
    {
        return match ($this->cible) {
            'theme' => AbonnementPush::query()->surTheme((string) $this->theme),
            'utilisateur' => AbonnementPush::where('user_id', $this->cible_user_id),
            'abonnement' => AbonnementPush::whereKey($this->cible_abonnement_id),
            // Personnes qui suivent le tournoi, plus les abonnés du sujet s'il y en a un (ex. « matchs »).
            'tournoi' => AbonnementPush::query()->where(fn ($q) => $q
                ->whereHas('tournoisSuivis', fn ($t) => $t->whereKey($this->cible_tournoi_id))
                ->when($this->theme, fn ($q) => $q->orWhereJsonContains('themes', $this->theme))),
            default => AbonnementPush::query(),
        };
    }

    public function libelleCible(): string
    {
        return match ($this->cible) {
            'theme' => 'Sujet : '.(AbonnementPush::THEMES[$this->theme] ?? $this->theme),
            'utilisateur' => 'Compte : '.($this->cibleUser?->name ?? 'supprimé'),
            'abonnement' => 'Navigateur n° '.$this->cible_abonnement_id,
            'tournoi' => 'Suivi du tournoi'.($this->theme ? ' et sujet « '.(AbonnementPush::THEMES[$this->theme] ?? $this->theme).' »' : ''),
            default => 'Tous les abonnés',
        };
    }

    /**
     * Durée pendant laquelle le service d'alertes (Google, Apple, Mozilla) garde l'alerte pour un téléphone éteint ou
     * hors connexion, et priorité. L'alerte s'affiche dès que l'appareil se reconnecte, sans ouvrir le site.
     * Direct (coup d'envoi, but, carton) : 3 h, au-delà elle n'a plus de sens. Score final : 2 jours. Le reste : 4 semaines.
     */
    public function optionsEnvoi(): array
    {
        return match ($this->declencheur) {
            'match_commence', 'but', 'carton' => ['TTL' => 3 * 3600, 'urgency' => 'high'],
            'match_termine' => ['TTL' => 2 * 86400, 'urgency' => 'high'],
            default => ['TTL' => 28 * 86400, 'urgency' => 'high'],
        };
    }

    /** Contenu reçu par le service worker. */
    public function chargeUtile(): array
    {
        return array_filter([
            'titre' => $this->titre,
            'corps' => $this->corps,
            'url' => $this->url ?: url('/'),
            'image' => $this->image ? (str_starts_with($this->image, 'http') ? $this->image : asset('storage/'.$this->image)) : null,
            'icone' => asset('images/icone-notification.png'),
            'badge' => asset('images/badge-notification.png'),
            'tag' => 'ms-'.$this->id,
        ]);
    }
}
