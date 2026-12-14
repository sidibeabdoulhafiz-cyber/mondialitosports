<?php

namespace App\Services;

use App\Enums\StatutEquipe;
use App\Enums\StatutLicence;
use App\Models\Equipe;
use App\Models\Joueur;
use App\Models\Licence;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Effectif d'une équipe : le président (comme l'administrateur) voit, ajoute et corrige ses joueurs ;
 * un joueur n'est retiré qu'avec l'accord de l'administration.
 *
 * Règles du tournoi appliquées ici :
 *  - plafond de joueurs par équipe (tournois.max_joueurs_equipe) ;
 *  - un joueur déjà inscrit dans une autre équipe encore en lice est refusé ; il est accepté (« mercenaire »)
 *    si cette équipe est disqualifiée, refusée ou éliminée, ou s'il vient d'ailleurs (inconnu du tournoi).
 */
class EffectifService
{
    /** Âge minimum d'un joueur (date de naissance facultative, mais jamais invraisemblable). */
    public const AGE_MINIMUM = 7;

    /** Date de naissance renseignée : au moins AGE_MINIMUM ans et au plus 70 ans. */
    public static function verifierAge(?string $date): void
    {
        if (blank($date)) {
            return;
        }
        $d = \Illuminate\Support\Carbon::parse($date)->startOfDay();
        if ($d->gt(now()->subYears(self::AGE_MINIMUM)->startOfDay())) {
            throw ValidationException::withMessages(['date_naissance' => 'Un joueur doit avoir au moins '.self::AGE_MINIMUM.' ans : vérifiez la date de naissance.']);
        }
        if ($d->lt(now()->subYears(70))) {
            throw ValidationException::withMessages(['date_naissance' => 'Date de naissance invraisemblable : vérifiez l’année.']);
        }
    }

    /** Règles affichées au président, en clair, sur la page de son effectif. */
    public static function regles(Equipe $equipe): array
    {
        $t = $equipe->tournoi;
        $max = $t?->max_joueurs_equipe;
        $offertes = $t?->licences_gratuites;
        $prix = (int) ($t?->prix_licence ?? 0);
        $sup = $t?->licences_supplementaires_max;

        return array_values(array_filter([
            'Vous voyez, ajoutez et corrigez vous-même les joueurs de votre équipe (nom, prénom, poste, maillot…).',
            'Vous ne pouvez pas supprimer un joueur : vous demandez son retrait en expliquant pourquoi, et Mondialito Sports accepte ou refuse. Un joueur qui a déjà joué (but ou carton) reste dans l’historique : il est seulement désactivé.',
            $max ? 'Votre effectif compte au plus '.$max.' joueurs.' : null,
            $offertes !== null ? 'Le tournoi offre '.$offertes.' licence'.($offertes > 1 ? 's' : '').' par équipe : elles sont données en premier.' : 'Le tournoi offre les licences de vos joueurs.',
            $prix > 0
                ? 'Au-delà, chaque licence coûte '.number_format($prix, 0, ',', ' ').' F CFA'.($sup !== null ? ', dans la limite de '.$sup.' licence'.($sup > 1 ? 's' : '').' supplémentaire'.($sup > 1 ? 's' : '').' par équipe' : '').'.'
                : 'Les licences supplémentaires ne sont pas en vente pour ce tournoi.',
            'Un joueur déjà inscrit dans une autre équipe encore en lice est refusé. Il peut vous rejoindre (« mercenaire ») si son équipe est disqualifiée ou éliminée, ou s’il vient d’ailleurs.',
        ]));
    }

    public function peutGerer(?User $u, ?Equipe $equipe): bool
    {
        return $u && $equipe && ($u->estAdmin() || ($u->estPresident() && (int) $equipe->president_id === (int) $u->id));
    }

    /**
     * L'effectif peut-il être modifié ? L'équipe doit être inscrite ou en attente, et le tournoi ouvert ou en cours.
     * Tournoi fermé : seule l'administration modifie, ou le président pendant une autorisation exceptionnelle.
     */
    public function peutModifierEffectif(Equipe $equipe, ?User $par = null): bool
    {
        $par ??= auth()->user();
        if (! in_array($equipe->statut, [StatutEquipe::Approuve, StatutEquipe::EnAttente], true)) {
            return false;
        }

        return ! $equipe->estVerrouillee() || (bool) $par?->estAdmin();
    }

    /** Message montré au président quand le tournoi est fermé. */
    public static function messageVerrou(Equipe $equipe): string
    {
        return 'Le tournoi « '.($equipe->tournoi?->nom ?? '').' » est fermé : les joueurs et les licences ne peuvent plus être modifiés. '
            .'Pour un changement indispensable, faites une demande exceptionnelle : l’équipe de modération l’étudiera.';
    }

    /** Le président demande une modification exceptionnelle (tournoi fermé). */
    public function demanderDeverrouillage(User $par, Equipe $equipe, string $motif): void
    {
        abort_unless($this->peutGerer($par, $equipe), 403);
        $motif = trim($motif);
        if (mb_strlen($motif) < 10) {
            throw ValidationException::withMessages(['motifDeverrouillage' => 'Expliquez en une phrase ce que vous devez modifier et pourquoi.']);
        }
        if ($equipe->deverrouillage_demande_at) {
            throw ValidationException::withMessages(['motifDeverrouillage' => 'Une demande est déjà en cours d’étude.']);
        }
        $equipe->forceFill(['deverrouillage_demande_at' => now(), 'deverrouillage_motif' => $motif, 'deverrouillage_reponse' => null])->save();
    }

    /** L'administration accorde la modification pour quelques jours. */
    public function accorderDeverrouillage(Equipe $equipe, int $jours): void
    {
        $equipe->forceFill(['deverrouillage_demande_at' => null, 'deverrouille_jusqu_au' => now()->addDays(max(1, $jours))->endOfDay(),
            'deverrouillage_reponse' => 'Accordée'])->save();
    }

    public function refuserDeverrouillage(Equipe $equipe, ?string $reponse): void
    {
        $equipe->forceFill(['deverrouillage_demande_at' => null, 'deverrouille_jusqu_au' => null,
            'deverrouillage_reponse' => trim((string) $reponse) ?: 'Refusée'])->save();
    }

    /** Nombre maximum de joueurs (null = sans limite). */
    public function plafond(Equipe $equipe): ?int
    {
        $max = $equipe->tournoi?->max_joueurs_equipe;

        return $max ? (int) $max : null;
    }

    public function nombreActifs(Equipe $equipe): int
    {
        return Joueur::where('equipe_id', $equipe->id)->actifs()->count();
    }

    public function placesRestantes(Equipe $equipe): ?int
    {
        $max = $this->plafond($equipe);

        return $max === null ? null : max(0, $max - $this->nombreActifs($equipe));
    }

    /** Nom ou prénom comparé sans accents, majuscules ni espaces en trop. */
    public static function normaliser(?string $v): string
    {
        return Str::of((string) $v)->ascii()->lower()->replaceMatches('/[^a-z0-9]+/', ' ')->trim()->toString();
    }

    /**
     * Le même joueur (nom + prénom, et date de naissance quand elle est connue des deux côtés) figure-t-il déjà
     * dans une autre équipe du tournoi qui est encore en lice ? Retourne cette équipe, sinon null.
     */
    public function equipeEnLiceDeCeJoueur(Equipe $equipe, string $nom, string $prenom, $naissance = null, ?int $sauf = null): ?Equipe
    {
        $n = self::normaliser($nom);
        $p = self::normaliser($prenom);
        $dn = $naissance ? Carbon::parse($naissance)->toDateString() : null;

        $autres = Joueur::with('equipe')->whereHas('equipe', fn ($q) => $q->where('tournoi_id', $equipe->tournoi_id)->whereKeyNot($equipe->id))
            ->actifs()->when($sauf, fn ($q) => $q->whereKeyNot($sauf))->get();

        foreach ($autres as $j) {
            if (self::normaliser($j->nom) !== $n || self::normaliser($j->prenom) !== $p) {
                continue;
            }
            $dj = $j->date_naissance?->toDateString();
            if ($dn !== null && $dj !== null && $dn !== $dj) {
                continue;   // deux personnes différentes qui portent le même nom
            }
            if ($j->equipe && $j->equipe->estEnLice()) {
                return $j->equipe;
            }
        }

        return null;
    }

    private function verifierAutorisation(User $par, Equipe $equipe): void
    {
        abort_unless($this->peutGerer($par, $equipe), 403);
        if (! $this->peutModifierEffectif($equipe, $par)) {
            throw ValidationException::withMessages(['nom' => $equipe->estVerrouillee() ? self::messageVerrou($equipe)
                : 'L’effectif de cette équipe ne peut plus être modifié (équipe refusée ou disqualifiée).']);
        }
    }

    /**
     * Photo d'un joueur : réenregistrée en JPEG carré 600 × 600 (recadrée au centre). Le fichier envoyé n'est jamais
     * gardé tel quel : ce qui pourrait s'y cacher (script, position GPS des métadonnées) disparaît.
     */
    public function enregistrerPhoto(\Illuminate\Http\UploadedFile $fichier): string
    {
        $im = @imagecreatefromstring((string) file_get_contents($fichier->getRealPath()));
        if (! $im) {
            throw ValidationException::withMessages(['photo' => 'Cette image est illisible. Essayez une autre photo.']);
        }
        if (! imageistruecolor($im)) {
            imagepalettetotruecolor($im);
        }
        // Carré de 480 px en JPEG 82 % (≈ 30 à 60 Ko) : assez net pour la licence imprimée, léger pour le disque
        // (la photo arrive déjà recadrée par le navigateur ; sinon, recadrage automatique un peu vers le haut).
        $carre = imagecreatetruecolor(480, 480);
        imagefill($carre, 0, 0, imagecolorallocate($carre, 255, 255, 255));
        \App\Support\Gd::couvrir($carre, $im, 0, 0, 480, 480, 0.3);
        $chemin = 'joueurs/'.\Illuminate\Support\Str::random(24).'.jpg';
        \Illuminate\Support\Facades\Storage::disk('public')->put($chemin, \App\Support\Gd::jpeg($carre, 82));

        return $chemin;
    }

    /** Supprime une ancienne photo de joueur si plus rien ne l'utilise (autre fiche, carrière, licence). */
    public function supprimerPhotoOrpheline(?string $chemin): void
    {
        if (! $chemin || ! str_starts_with($chemin, 'joueurs/') || str_contains($chemin, '..')) {
            return;
        }
        $utilisee = Joueur::where('photo', $chemin)->exists() || \App\Models\Sportif::where('photo', $chemin)->exists()
            || \App\Models\Licence::where('photo', $chemin)->exists();
        if (! $utilisee) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($chemin);
        }
    }

    /** Même joueur deux fois dans l'équipe, ou numéro de maillot déjà porté : refusé. */
    private function verifierDoublonEquipe(Equipe $equipe, array $d, ?int $sauf = null): void
    {
        $n = self::normaliser($d['nom'] ?? '');
        $p = self::normaliser($d['prenom'] ?? '');
        $dn = filled($d['date_naissance'] ?? null) ? Carbon::parse($d['date_naissance'])->toDateString() : null;
        foreach (Joueur::where('equipe_id', $equipe->id)->actifs()->when($sauf, fn ($q) => $q->whereKeyNot($sauf))->get() as $j) {
            $memeNom = self::normaliser($j->nom) === $n && self::normaliser($j->prenom) === $p;
            $dj = $j->date_naissance?->toDateString();
            if ($memeNom && ($dn === null || $dj === null || $dn === $dj)) {
                throw ValidationException::withMessages(['nom' => trim($j->prenom.' '.$j->nom).' figure déjà dans l’effectif. S’il s’agit d’un homonyme, indiquez les dates de naissance des deux joueurs.']);
            }
            if (filled($d['dorsard'] ?? null) && $j->dorsard !== null && (int) $j->dorsard === (int) $d['dorsard']) {
                throw ValidationException::withMessages(['dorsard' => 'Le numéro '.$d['dorsard'].' est déjà porté par '.trim($j->prenom.' '.$j->nom).'.']);
            }
        }
    }

    private function verifierMercenaire(Equipe $equipe, array $d, ?int $sauf = null): void
    {
        $this->verifierDoublonEquipe($equipe, $d, $sauf);
        if ($autre = $this->equipeEnLiceDeCeJoueur($equipe, $d['nom'], $d['prenom'], $d['date_naissance'] ?? null, $sauf)) {
            throw ValidationException::withMessages(['nom' => 'Ce joueur est déjà inscrit dans l’équipe « '.$autre->nom.' », encore en lice dans ce tournoi. Il ne pourra rejoindre une autre équipe que si la sienne est disqualifiée ou éliminée.']);
        }
    }

    /** Ajoute un joueur à l'équipe. */
    public function ajouter(User $par, Equipe $equipe, array $d): Joueur
    {
        $this->verifierAutorisation($par, $equipe);
        $d = $this->nettoyer($d);
        self::verifierAge($d['date_naissance'] ?? null);

        $restantes = $this->placesRestantes($equipe);
        if ($restantes !== null && $restantes <= 0) {
            throw ValidationException::withMessages(['nom' => 'Votre équipe a atteint le maximum de '.$this->plafond($equipe).' joueurs fixé par le tournoi.']);
        }
        $this->verifierMercenaire($equipe, $d);

        return Joueur::create(array_merge($d, ['equipe_id' => $equipe->id, 'est_actif' => true]));
    }

    /** Corrige un joueur (nom, prénom, poste…). */
    public function corriger(User $par, Joueur $joueur, array $d): Joueur
    {
        $equipe = $joueur->equipe;
        $this->verifierAutorisation($par, $equipe);
        $d = $this->nettoyer($d);
        self::verifierAge($d['date_naissance'] ?? null);
        $this->verifierMercenaire($equipe, $d, $joueur->id);
        $joueur->update($d);

        return $joueur;
    }

    private function nettoyer(array $d): array
    {
        $d['nom'] = trim((string) ($d['nom'] ?? ''));
        $d['prenom'] = trim((string) ($d['prenom'] ?? ''));

        return collect($d)->only(['nom', 'prenom', 'poste_id', 'dorsard', 'date_naissance', 'taille', 'poids', 'photo'])
            ->map(fn ($v) => $v === '' ? null : $v)->all();
    }

    /** Le président demande le retrait d'un joueur : l'administration décide. */
    public function demanderRetrait(User $par, Joueur $joueur, string $motif): void
    {
        abort_unless($this->peutGerer($par, $joueur->equipe), 403);
        $motif = trim($motif);
        if (mb_strlen($motif) < 5) {
            throw ValidationException::withMessages(['motif' => 'Expliquez en quelques mots pourquoi ce joueur doit être retiré.']);
        }
        if ($joueur->retrait_demande_at) {
            throw ValidationException::withMessages(['motif' => 'Une demande de retrait est déjà en attente pour ce joueur.']);
        }
        $joueur->forceFill(['retrait_demande_at' => now(), 'retrait_motif' => $motif, 'retrait_reponse' => null])->save();
    }

    public function annulerDemande(User $par, Joueur $joueur): void
    {
        abort_unless($this->peutGerer($par, $joueur->equipe), 403);
        $joueur->forceFill(['retrait_demande_at' => null, 'retrait_motif' => null])->save();
    }

    /**
     * Retrait accepté (ou décidé par l'administration) : un joueur qui a un historique est désactivé et sa licence suspendue,
     * sinon il est supprimé avec sa licence. Retourne « desactive » ou « supprime ».
     */
    public function retirer(Joueur $joueur): string
    {
        return DB::transaction(function () use ($joueur) {
            if ($joueur->aUnHistorique()) {
                Licence::where('joueur_id', $joueur->id)->update(['statut' => StatutLicence::Suspendus->value]);
                $joueur->forceFill(['est_actif' => false, 'retrait_demande_at' => null, 'retrait_motif' => null, 'retrait_reponse' => 'Retrait accepté.'])->save();

                return 'desactive';
            }
            Licence::where('joueur_id', $joueur->id)->get()->each->delete();
            $joueur->delete();

            return 'supprime';
        });
    }

    public function refuserRetrait(Joueur $joueur, ?string $reponse = null): void
    {
        $joueur->forceFill(['retrait_demande_at' => null, 'retrait_motif' => null, 'retrait_reponse' => $reponse ?: 'Demande refusée par Mondialito Sports.'])->save();
    }
}
