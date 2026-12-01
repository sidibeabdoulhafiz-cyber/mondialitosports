<?php

namespace App\Services;

use App\Models\But;
use App\Models\Carton;
use App\Models\EvenementMatch;
use App\Models\FeuilleMatch;
use App\Models\Fixture;
use App\Models\Joueur;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Feuille de match (mission §7) : seule porte d'entrée pour les buts, cartons, remplacements, incidents et le statut.
 *
 * - Droits : l'administration, ou le gestionnaire attitré du match (FixturePolicy « gerer »).
 * - Un seul opérateur à la fois : celui qui agit prend « la main » pour VERROU_MINUTES (renouvelée à chaque action) ;
 *   un autre ne peut rien saisir tant qu'elle n'est pas rendue ou expirée. L'administration peut la reprendre (transfert).
 * - Pas de doublon : chaque saisie porte un identifiant unique (uuid). Renvoyer la même saisie (double clic, réseau
 *   qui renvoie) rend l'événement déjà enregistré ; deux vrais buts ont deux identifiants et restent deux buts.
 *   Tout se fait dans une transaction, la ligne du match verrouillée (lockForUpdate).
 * - Traçabilité : tout est écrit dans le journal (evenements_match) avec son auteur. Un but ou un carton n'est jamais
 *   effacé : il est annulé avec un motif.
 * - Validation officielle : une fois la feuille validée, seule l'administration peut corriger, motif obligatoire.
 *
 * Le score se recalcule à partir des buts (un « contre son camp » compte pour l'adversaire), et le classement de la
 * poule suit automatiquement (voir Fixture::booted). Sans utilisateur (console, tâches), aucun contrôle de droits.
 */
class FeuilleMatchService
{
    public const VERROU_MINUTES = 10;

    // ---------------------------------------------------------------- droits et verrou

    public function peutGerer(?User $u, Fixture $match): bool
    {
        return $u !== null && ($u->estAdmin() || ($u->estGestionnaire() && (int) $match->gestionnaire_id === (int) $u->id));
    }

    public function feuilleValidee(Fixture $match): bool
    {
        return FeuilleMatch::where('fixture_id', $match->id)->whereNotNull('validated_at')->exists();
    }

    /** Qui a la main en ce moment (null si personne ou verrou expiré). */
    public function operateurActif(Fixture $match): ?User
    {
        $match->refresh();

        return $match->operateur_id && $match->operateur_jusqua?->isFuture() ? $match->operateur : null;
    }

    /**
     * Prend la main. Refusé si quelqu'un d'autre l'a ; $transfert = reprise par l'administration (journalisée).
     */
    public function prendreLaMain(Fixture $match, User $u, bool $transfert = false): void
    {
        $this->autoriser($match, $u);
        DB::transaction(function () use ($match, $u, $transfert) {
            $f = Fixture::whereKey($match->id)->lockForUpdate()->firstOrFail();
            $autre = $f->operateur_id && (int) $f->operateur_id !== (int) $u->id && $f->operateur_jusqua?->isFuture();
            if ($autre && ! ($transfert && $u->estAdmin())) {
                throw ValidationException::withMessages(['main' => $this->messageOccupe($f)]);
            }
            $nouveau = (int) $f->operateur_id !== (int) $u->id || ! $f->operateur_jusqua?->isFuture();
            $ancien = $autre ? User::find($f->operateur_id)?->name : null;
            $f->forceFill(['operateur_id' => $u->id, 'operateur_jusqua' => now()->addMinutes(self::VERROU_MINUTES)])->saveQuietly();
            if ($nouveau) {
                $this->journal($f, $autre ? 'transfert' : 'main', $u, details: $autre ? 'Main reprise à '.($ancien ?? 'un autre opérateur') : null);
            }
        });
        $match->refresh();
    }

    public function rendreLaMain(Fixture $match, User $u): void
    {
        $f = Fixture::whereKey($match->id)->firstOrFail();
        if ((int) $f->operateur_id === (int) $u->id) {
            $f->forceFill(['operateur_id' => null, 'operateur_jusqua' => null])->saveQuietly();
            $this->journal($f, 'liberation', $u);
        }
        $match->refresh();
    }

    private function messageOccupe(Fixture $f): string
    {
        $nom = User::find($f->operateur_id)?->name ?? 'Un autre opérateur';

        return $nom.' tient la feuille de ce match jusqu’à '.$f->operateur_jusqua->format('H\hi').'. Demandez-lui de rendre la main, ou à l’administration de la reprendre.';
    }

    private function autoriser(Fixture $match, User $u): void
    {
        if (! $this->peutGerer($u, $match)) {
            abort(403, 'Ce match ne vous est pas confié.');
        }
    }

    /**
     * Avant toute saisie : droits, main (prise ou renouvelée automatiquement si libre), feuille non validée
     * (sauf correction par l'administration avec motif). Retourne l'auteur (null = système).
     */
    private function garde(Fixture $match, ?User $auteur, bool $correction = false, ?string $motif = null): ?User
    {
        $auteur ??= auth()->user();
        if (! $auteur) {
            return null;
        }
        $this->autoriser($match, $auteur);
        if ($this->feuilleValidee($match)) {
            if (! $auteur->estAdmin()) {
                throw ValidationException::withMessages(['feuille' => 'La feuille de ce match est validée : seule l’administration peut la corriger.']);
            }
            if (! $correction || blank($motif)) {
                throw ValidationException::withMessages(['motif' => 'Feuille validée : indiquez le motif de la correction.']);
            }
        }
        $this->prendreLaMain($match, $auteur);

        return $auteur;
    }

    // ---------------------------------------------------------------- saisies

    /** Seuls les joueurs des deux équipes du match peuvent marquer ou être sanctionnés. */
    public function joueurDuMatch(Fixture $match, int $joueurId): Joueur
    {
        $joueur = Joueur::whereIn('equipe_id', array_filter([$match->equipe_domicile_id, $match->equipe_exterieur_id]))->find($joueurId);
        if (! $joueur) {
            throw ValidationException::withMessages(['joueur_id' => 'Ce joueur ne fait partie d’aucune des deux équipes du match.']);
        }

        return $joueur;
    }

    public function ajouterBut(Fixture $match, int $joueurId, ?int $minute, string $type = 'normal', ?string $uuid = null, ?User $auteur = null): But
    {
        $auteur = $this->garde($match, $auteur);
        $joueur = $this->joueurDuMatch($match, $joueurId);
        $uuid = $this->uuid($uuid);
        $nouveau = false;
        $but = DB::transaction(function () use ($match, $joueur, $minute, $type, $uuid, $auteur, &$nouveau) {
            Fixture::whereKey($match->id)->lockForUpdate()->first();
            if ($deja = But::withoutGlobalScopes()->where('uuid', $uuid)->first()) {
                return $deja;   // même saisie reçue deux fois : rien de plus
            }
            $nouveau = true;
            $but = But::create(['fixture_id' => $match->id, 'joueur_id' => $joueur->id, 'equipe_id' => $joueur->equipe_id,
                'minute' => $minute, 'type' => $type, 'uuid' => $uuid, 'auteur_id' => $auteur?->id]);
            $this->journal($match, 'but', $auteur, $joueur->equipe_id, $joueur->id, minute: $minute, details: $type !== 'normal' ? $type : null, cible: $but, uuid: $uuid);
            $this->recalculerScore($match);

            return $but;
        });
        if ($nouveau) {
            \App\Events\ButMarque::dispatch($but);   // après le nouveau score (alerte « suivre le tournoi »)
        }
        $match->refresh();

        return $but;
    }

    public function ajouterCarton(Fixture $match, int $joueurId, ?int $minute, string $type, ?string $raison = null, ?string $uuid = null, ?User $auteur = null): Carton
    {
        $auteur = $this->garde($match, $auteur);
        $joueur = $this->joueurDuMatch($match, $joueurId);
        $uuid = $this->uuid($uuid);
        $nouveau = false;
        $carton = DB::transaction(function () use ($match, $joueur, $minute, $type, $raison, $uuid, $auteur, &$nouveau) {
            Fixture::whereKey($match->id)->lockForUpdate()->first();
            if ($deja = Carton::withoutGlobalScopes()->where('uuid', $uuid)->first()) {
                return $deja;
            }
            $nouveau = true;
            $carton = Carton::create(['fixture_id' => $match->id, 'joueur_id' => $joueur->id, 'equipe_id' => $joueur->equipe_id,
                'minute' => $minute, 'type' => $type, 'raison' => $raison, 'uuid' => $uuid, 'auteur_id' => $auteur?->id]);
            $this->journal($match, 'carton', $auteur, $joueur->equipe_id, $joueur->id, minute: $minute, details: $type.($raison ? ' · '.$raison : ''), cible: $carton, uuid: $uuid);

            return $carton;
        });
        if ($nouveau) {
            $this->recalculerClassement($match);
            \App\Events\CartonDonne::dispatch($carton);
        }

        return $carton;
    }

    /** Annule un but (jamais d'effacement) : le motif est obligatoire une fois le match terminé. */
    public function supprimerBut(Fixture $match, int $butId, ?string $motif = null, ?User $auteur = null): void
    {
        $this->annuler($match, But::class, $butId, $motif, $auteur);
        $this->recalculerScore($match);
        $match->refresh();
    }

    public function supprimerCarton(Fixture $match, int $cartonId, ?string $motif = null, ?User $auteur = null): void
    {
        $this->annuler($match, Carton::class, $cartonId, $motif, $auteur);
        $this->recalculerClassement($match);
    }

    private function annuler(Fixture $match, string $classe, int $id, ?string $motif, ?User $auteur): void
    {
        $motif = filled($motif) ? Str::limit(trim($motif), 250, '') : null;
        $termine = ($match->statut?->value ?? $match->statut) === 'termine';
        if ($termine && ! $motif && ($auteur ?? auth()->user())) {
            throw ValidationException::withMessages(['motif' => 'Match terminé : indiquez le motif de la correction.']);
        }
        $auteur = $this->garde($match, $auteur, correction: true, motif: $motif);
        DB::transaction(function () use ($match, $classe, $id, $motif, $auteur) {
            Fixture::whereKey($match->id)->lockForUpdate()->first();
            $e = $classe::where('fixture_id', $match->id)->whereKey($id)->lockForUpdate()->first();
            if (! $e) {
                return;   // déjà annulé (double clic) ou inconnu
            }
            $motif ??= 'Erreur de saisie';
            $e->forceFill(['annule_at' => now(), 'annule_par' => $auteur?->id, 'motif_annulation' => $motif])->save();
            $this->journal($match, 'correction', $auteur, $e->equipe_id, $e->joueur_id, minute: $e->minute,
                details: ($classe === But::class ? 'But' : 'Carton').' annulé', motif: $motif, cible: $e);
        });
    }

    /** Remplacement : deux joueurs de la même équipe. */
    public function remplacement(Fixture $match, int $sortantId, int $entrantId, ?int $minute, ?string $uuid = null, ?User $auteur = null): EvenementMatch
    {
        $auteur = $this->garde($match, $auteur);
        $sortant = $this->joueurDuMatch($match, $sortantId);
        $entrant = $this->joueurDuMatch($match, $entrantId);
        if ($sortant->equipe_id !== $entrant->equipe_id || $sortant->id === $entrant->id) {
            throw ValidationException::withMessages(['joueur_entrant_id' => 'Le joueur qui entre doit être un autre joueur de la même équipe.']);
        }

        return $this->journalUnique($match, 'remplacement', $auteur, $this->uuid($uuid), $sortant->equipe_id, $sortant->id, $entrant->id, $minute);
    }

    public function incident(Fixture $match, string $details, ?int $minute, ?int $equipeId = null, ?string $uuid = null, ?User $auteur = null): EvenementMatch
    {
        $auteur = $this->garde($match, $auteur);
        $details = trim($details);
        if ($details === '') {
            throw ValidationException::withMessages(['details' => 'Décrivez l’incident.']);
        }
        if ($equipeId && ! in_array($equipeId, [$match->equipe_domicile_id, $match->equipe_exterieur_id], true)) {
            $equipeId = null;
        }

        return $this->journalUnique($match, 'incident', $auteur, $this->uuid($uuid), $equipeId, null, null, $minute, Str::limit($details, 500, ''));
    }

    /** Statut du match : début, fin (avec tirs au but éventuels), réouverture. */
    public function changerStatut(Fixture $match, string $statut, ?User $auteur = null, array $extra = [], ?string $motif = null): void
    {
        $reouverture = ($match->statut?->value ?? $match->statut) === 'termine' && $statut !== 'termine';
        $auteur = $this->garde($match, $auteur, correction: $reouverture, motif: $motif);
        DB::transaction(function () use ($match, $statut, $auteur, $extra, $reouverture, $motif) {
            Fixture::whereKey($match->id)->lockForUpdate()->first();
            $match->update(['statut' => $statut] + $extra);
            $type = match (true) {
                $reouverture => 'reouverture',
                $statut === 'encours' => 'debut',
                $statut === 'termine' => 'fin',
                default => 'statut',
            };
            $this->journal($match, $type, $auteur, details: $statut === 'termine' ? $match->score_domicile.' – '.$match->score_exterieur : null, motif: $motif);
            if ($reouverture) {
                FeuilleMatch::where('fixture_id', $match->id)->update(['validated_at' => null, 'valide_par' => null]);
            }
        });
    }

    /** Validation officielle (administration) : le match doit être terminé ; la feuille est ensuite verrouillée. */
    public function valider(Fixture $match, User $admin, ?string $rapport = null): void
    {
        abort_unless($admin->estAdmin(), 403, 'Seule l’administration valide une feuille de match.');
        if (($match->statut?->value ?? $match->statut) !== 'termine') {
            throw ValidationException::withMessages(['statut' => 'Le match doit être terminé avant la validation de la feuille.']);
        }
        DB::transaction(function () use ($match, $admin, $rapport) {
            $feuille = FeuilleMatch::firstOrNew(['fixture_id' => $match->id]);
            $feuille->forceFill(['validated_at' => now(), 'valide_par' => $admin->id]
                + (filled($rapport) ? ['observations' => Str::limit(trim($rapport), 5000, '')] : []))->save();
            $match->forceFill(['operateur_id' => null, 'operateur_jusqua' => null])->saveQuietly();
            $this->journal($match, 'validation', $admin, details: $match->score_domicile.' – '.$match->score_exterieur);
        });
    }

    /** Rapport du gestionnaire (observations), possible tant que la feuille n'est pas validée. */
    public function rapport(Fixture $match, string $texte, ?User $auteur = null): void
    {
        $auteur = $this->garde($match, $auteur);
        $feuille = FeuilleMatch::firstOrNew(['fixture_id' => $match->id]);
        $feuille->forceFill(['observations' => Str::limit(trim($texte), 5000, '')])->save();
        $this->journal($match, 'rapport', $auteur);
    }

    // ---------------------------------------------------------------- outils

    private function uuid(?string $uuid): string
    {
        return $uuid && Str::isUuid($uuid) ? strtolower($uuid) : (string) Str::uuid();
    }

    private function journalUnique(Fixture $match, string $type, ?User $auteur, string $uuid, ?int $equipeId, ?int $joueurId, ?int $entrantId, ?int $minute, ?string $details = null): EvenementMatch
    {
        return DB::transaction(function () use ($match, $type, $auteur, $uuid, $equipeId, $joueurId, $entrantId, $minute, $details) {
            Fixture::whereKey($match->id)->lockForUpdate()->first();

            return EvenementMatch::where('uuid', $uuid)->first()
                ?? $this->journal($match, $type, $auteur, $equipeId, $joueurId, $entrantId, $minute, $details, uuid: $uuid);
        });
    }

    private function journal(Fixture $match, string $type, ?User $auteur, ?int $equipeId = null, ?int $joueurId = null, ?int $entrantId = null,
        ?int $minute = null, ?string $details = null, ?string $motif = null, $cible = null, ?string $uuid = null): EvenementMatch
    {
        // L'uuid d'un but / carton est aussi celui de sa ligne de journal ; les autres lignes ont le leur.
        return EvenementMatch::create([
            'uuid' => $uuid && ! EvenementMatch::where('uuid', $uuid)->exists() ? $uuid : (string) Str::uuid(),
            'fixture_id' => $match->id, 'type' => $type, 'equipe_id' => $equipeId, 'joueur_id' => $joueurId,
            'joueur_entrant_id' => $entrantId, 'minute' => $minute, 'details' => $details, 'motif' => $motif,
            'cible_type' => $cible?->getMorphClass(), 'cible_id' => $cible?->getKey(), 'auteur_id' => $auteur?->id,
        ]);
    }

    public function recalculerScore(Fixture $match): void
    {
        $dom = 0;
        $ext = 0;
        foreach (But::where('fixture_id', $match->id)->get() as $b) {
            // Parenthèses indispensables : « = » passe avant « xor » en PHP.
            $pourDomicile = (($b->equipe_id == $match->equipe_domicile_id) xor (($b->type?->value ?? $b->type) === 'csc'));
            $pourDomicile ? $dom++ : $ext++;
        }
        $match->update(['score_domicile' => $dom, 'score_exterieur' => $ext]);   // déclenche le recalcul du classement
    }

    private function recalculerClassement(Fixture $match): void
    {
        if ($match->poule_id && ($poule = $match->poule)) {
            (new ClassementService)->recalculer($poule);
        }
    }

    /** Buts à afficher du côté d'une équipe (y compris les « contre son camp » de l'adversaire). */
    public static function butsPour(Fixture $match, ?int $equipeId)
    {
        return $match->buts->filter(fn ($b) => ($b->equipe_id == $equipeId) xor (($b->type?->value ?? $b->type) === 'csc'));
    }
}
