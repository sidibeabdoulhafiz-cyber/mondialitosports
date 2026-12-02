<?php

namespace App\Services;

use App\Models\But;
use App\Models\Carton;
use App\Models\Croisement;
use App\Models\Equipe;
use App\Models\Fixture;
use App\Models\Joueur;
use App\Models\Phase;
use App\Models\Poule;
use App\Models\Tournoi;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Saisie d'un tournoi déjà joué (avant la plateforme), du premier match à la finale, sans les contraintes d'un tournoi
 * en direct : pas d'inscription, pas de paiement, pas de tirage, aucune alerte ni e-mail. Le tournoi reste en brouillon
 * (invisible) jusqu'à « Publier ce tournoi ».
 *
 * Saisie rapide (une ligne par match, sous un titre de phase) :
 *
 *   [Poule A]
 *   Lions 2-1 Aigles | 12/05/2025 16:00
 *   [Quarts de finale]
 *   Lions 1-1 Éléphants (4-3 tab)
 *   [Finale]
 *   Lions 2-0 Panthères
 *
 * Les équipes inconnues sont créées (et placées dans la poule du titre). Ressaisir le même match le met à jour.
 */
class ArchiveTournoi
{
    public const PHASES = [
        'seizieme_finale' => '/seizi/u', 'huitieme_finale' => '/huiti/u', 'quart_finale' => '/quart/u',
        'demi_finale' => '/demi/u', 'troisieme_place' => '/(3e|3ème|troisi|petite)/u', 'finale' => '/finale/u', 'barrage' => '/barrage/u',
    ];

    private const ORDRE = ['groupes' => 1, 'barrage' => 2, 'trente_deuxieme_finale' => 2, 'seizieme_finale' => 3, 'huitieme_finale' => 4,
        'quart_finale' => 5, 'demi_finale' => 6, 'troisieme_place' => 7, 'finale' => 8];

    public function creer(array $d): Tournoi
    {
        $t = new Tournoi;
        $t->forceFill([
            'nom' => $d['nom'], 'description' => $d['description'] ?? ('Édition '.Carbon::parse($d['date_debut'])->year.'.'),
            'date_debut' => $d['date_debut'], 'date_fin' => $d['date_fin'] ?? $d['date_debut'], 'ville_id' => $d['ville_id'] ?? null,
            'type_tournoi_id' => $d['type_tournoi_id'] ?? null, 'logo' => $d['logo'] ?? null,
            'max_equipe' => 0, 'max_equipe_poule' => 4, 'nbr_equipe_qualifie_poule' => 2,
            'statut' => 'brouillon', 'est_archive' => true, 'format_competition' => $d['format_competition'] ?? 'poules',
        ])->save();

        return $t;
    }

    // ── Équipes et poules ───────────────────────────────────────

    public function equipe(Tournoi $t, string $nom, ?Poule $poule = null): Equipe
    {
        $nom = trim(preg_replace('/\s+/u', ' ', $nom));
        $cle = EffectifService::normaliser($nom);
        $e = Equipe::where('tournoi_id', $t->id)->get()->first(fn ($x) => EffectifService::normaliser($x->nom) === $cle);
        if (! $e) {
            $e = new Equipe;
            $e->forceFill(['tournoi_id' => $t->id, 'nom' => $nom, 'statut' => 'approuve', 'ville_id' => $t->ville_id])->save();
        }
        if ($poule && $e->poule_id !== $poule->id) {
            $e->forceFill(['poule_id' => $poule->id])->save();
        }

        return $e;
    }

    public function phase(Tournoi $t, string $type, ?string $nom = null): Phase
    {
        return Phase::firstOrCreate(['tournoi_id' => $t->id, 'type' => $type],
            ['nom' => $nom ?? (PhaseFinaleService::NOMS[$type] ?? ($type === 'groupes' ? 'Phase de groupes' : 'Barrages')), 'ordre' => self::ORDRE[$type] ?? 5,
                'type_croisement' => 'libre', 'statut' => 'termine']);
    }

    public function poule(Tournoi $t, string $nom): Poule
    {
        $nom = trim($nom);
        $nom = preg_match('/^(poule|groupe)\b/iu', $nom) ? $nom : 'Poule '.$nom;

        return Poule::firstOrCreate(['tournoi_id' => $t->id, 'nom' => mb_convert_case(mb_strtolower($nom), MB_CASE_TITLE)],
            ['phase_id' => $this->phase($t, 'groupes')->id]);
    }

    // ── Matchs ──────────────────────────────────────────────────

    /**
     * Enregistre (ou met à jour) un match terminé. $d : phase ('groupes', 'quart_finale'…), poule_id, equipe_domicile_id,
     * equipe_exterieur_id, score_domicile, score_exterieur, tab_domicile, tab_exterieur, date (facultative).
     */
    public function match(Tournoi $t, array $d): Fixture
    {
        return DB::transaction(function () use ($t, $d) {
            $type = $d['phase'] ?? 'groupes';
            $phase = $this->phase($t, $type);
            $date = ! empty($d['date']) ? Carbon::parse($d['date']) : null;
            $f = (! empty($d['id']) ? Fixture::where('tournoi_id', $t->id)->find($d['id']) : null)
                ?? Fixture::where('tournoi_id', $t->id)->where('phase_id', $phase->id)
                    ->where(fn ($q) => $q->where(fn ($w) => $w->where('equipe_domicile_id', $d['equipe_domicile_id'])->where('equipe_exterieur_id', $d['equipe_exterieur_id']))
                        ->orWhere(fn ($w) => $w->where('equipe_domicile_id', $d['equipe_exterieur_id'])->where('equipe_exterieur_id', $d['equipe_domicile_id'])))
                    ->first()
                ?? new Fixture;
            $f->forceFill([
                'tournoi_id' => $t->id, 'phase_id' => $phase->id, 'poule_id' => $type === 'groupes' ? ($d['poule_id'] ?? null) : null,
                'equipe_domicile_id' => $d['equipe_domicile_id'], 'equipe_exterieur_id' => $d['equipe_exterieur_id'],
                'score_domicile' => (int) $d['score_domicile'], 'score_exterieur' => (int) $d['score_exterieur'],
                'tab_domicile' => $d['tab_domicile'] ?? null, 'tab_exterieur' => $d['tab_exterieur'] ?? null,
                'date_planifie' => $date ?? $f->date_planifie, 'date_reelle' => $date ?? $f->date_reelle,
                'statut' => 'termine', 'est_publie' => true,
                'num_match' => $f->num_match ?: (string) (Fixture::where('tournoi_id', $t->id)->count() + 1),
            ])->save();

            // Tour à élimination directe : un duel du tableau, pour le dessin de la phase finale
            if ($type !== 'groupes') {
                $c = Croisement::where('fixture_id', $f->id)->first() ?? new Croisement(['tournoi_id' => $t->id, 'phase_id' => $phase->id,
                    'position_croisement' => Croisement::where('phase_id', $phase->id)->count() + 1]);
                $c->fill(['fixture_id' => $f->id, 'equipe1_id' => $f->equipe_domicile_id, 'equipe2_id' => $f->equipe_exterieur_id,
                    'gagnant_id' => $f->vainqueurId()])->save();
            }

            return $f->fresh();
        });
    }

    /**
     * Saisie rapide. Retourne ['matchs' => n, 'equipes' => n créées, 'erreurs' => [ligne => message]].
     */
    public function importer(Tournoi $t, string $texte): array
    {
        $rapport = ['matchs' => 0, 'equipes' => 0, 'erreurs' => []];
        $avant = Equipe::where('tournoi_id', $t->id)->count();
        $type = 'groupes';
        $poule = null;
        foreach (preg_split('/\R/u', $texte) as $n => $ligne) {
            $ligne = trim($ligne);
            if ($ligne === '' || str_starts_with($ligne, '#')) {
                continue;
            }
            if (preg_match('/^\[(.+)\]$/u', $ligne, $m) || preg_match('/^(poule|groupe)\s+\S+$/iu', $ligne) && ($m = [1 => $ligne])) {
                $titre = trim($m[1]);
                if (preg_match('/^(poule|groupe)\b/iu', $titre)) {
                    $type = 'groupes';
                    $poule = $this->poule($t, $titre);
                } else {
                    $type = collect(self::PHASES)->search(fn ($re) => preg_match($re, mb_strtolower($titre)));
                    $poule = null;
                    if (! $type) {
                        $rapport['erreurs'][$n + 1] = 'Titre non reconnu : « '.$titre.' » (Poule A, Huitièmes, Quarts, Demi-finales, 3e place, Finale, Barrage).';
                        $type = 'groupes';
                    }
                }

                continue;
            }
            [$match, $date] = array_pad(array_map('trim', explode('|', $ligne, 2)), 2, null);
            if (! preg_match('/^(.+?)\s+(\d+)\s*[-–:]\s*(\d+)\s+(.+?)(?:\s*\((\d+)\s*[-–:]\s*(\d+)\s*(?:tab|t\.a\.b\.?|pen\w*)\))?$/iu', $match, $m)) {
                $rapport['erreurs'][$n + 1] = 'Ligne non comprise : « '.$ligne.' » (attendu : Équipe 1 2-1 Équipe 2).';

                continue;
            }
            try {
                $dateIso = $date ? Carbon::createFromFormat(str_contains($date, ':') ? 'd/m/Y H:i' : 'd/m/Y', $date)->toDateTimeString() : null;
            } catch (\Throwable) {
                $rapport['erreurs'][$n + 1] = 'Date non comprise : « '.$date.' » (attendu : 12/05/2025 ou 12/05/2025 16:00). Match enregistré sans date.';
                $dateIso = null;
            }
            if ($type === 'groupes' && ! $poule) {
                $poule = $this->poule($t, 'A');
            }
            $a = $this->equipe($t, $m[1], $type === 'groupes' ? $poule : null);
            $b = $this->equipe($t, $m[4], $type === 'groupes' ? $poule : null);
            $this->match($t, ['phase' => $type, 'poule_id' => $poule?->id, 'equipe_domicile_id' => $a->id, 'equipe_exterieur_id' => $b->id,
                'score_domicile' => (int) $m[2], 'score_exterieur' => (int) $m[3],
                'tab_domicile' => isset($m[5]) && $m[5] !== '' ? (int) $m[5] : null, 'tab_exterieur' => isset($m[6]) && $m[6] !== '' ? (int) $m[6] : null, 'date' => $dateIso]);
            $rapport['matchs']++;
        }
        $rapport['equipes'] = Equipe::where('tournoi_id', $t->id)->count() - $avant;
        $this->finaliser($t);

        return $rapport;
    }

    // ── Buts et cartons d'un match ─────────────────────────────

    /** Joueur d'une équipe retrouvé par son nom (« Koffi Yao »), créé s'il n'existe pas : sa carrière est rattachée. */
    public function joueur(Equipe $e, string $nomComplet): Joueur
    {
        $nomComplet = trim(preg_replace('/\s+/u', ' ', $nomComplet));
        $cle = EffectifService::normaliser($nomComplet);
        $j = Joueur::where('equipe_id', $e->id)->get()->first(fn ($x) => EffectifService::normaliser(trim($x->prenom.' '.$x->nom)) === $cle
            || EffectifService::normaliser(trim($x->nom.' '.$x->prenom)) === $cle);
        if ($j) {
            return $j;
        }
        $parties = explode(' ', $nomComplet, 2);

        return Joueur::create(['equipe_id' => $e->id, 'prenom' => count($parties) > 1 ? $parties[0] : '', 'nom' => $parties[1] ?? $parties[0], 'est_actif' => true]);
    }

    /**
     * Remplace les buts (et cartons) d'un match saisi. $buts : [['equipe_id', 'joueur', 'minute', 'type'], …] ;
     * $cartons : [['equipe_id', 'joueur', 'minute', 'type'], …].
     */
    public function evenements(Fixture $f, array $buts, array $cartons = []): void
    {
        DB::transaction(function () use ($f, $buts, $cartons) {
            But::where('fixture_id', $f->id)->delete();
            Carton::where('fixture_id', $f->id)->delete();
            foreach ($buts as $b) {
                $equipe = Equipe::find($b['equipe_id']);
                if (! $equipe || trim((string) ($b['joueur'] ?? '')) === '') {
                    continue;
                }
                // Contre son camp : le but compte pour l'adversaire, mais il est marqué par un joueur de l'autre équipe
                $type = $b['type'] ?? 'normal';
                $equipeJoueur = $type === 'csc' ? Equipe::find($equipe->id === $f->equipe_domicile_id ? $f->equipe_exterieur_id : $f->equipe_domicile_id) : $equipe;
                $j = $this->joueur($equipeJoueur, $b['joueur']);
                But::create(['fixture_id' => $f->id, 'joueur_id' => $j->id, 'equipe_id' => $type === 'csc' ? $equipeJoueur->id : $equipe->id,
                    'minute' => $b['minute'] ?: null, 'type' => $type]);
            }
            foreach ($cartons as $c) {
                $equipe = Equipe::find($c['equipe_id']);
                if (! $equipe || trim((string) ($c['joueur'] ?? '')) === '') {
                    continue;
                }
                Carton::create(['fixture_id' => $f->id, 'joueur_id' => $this->joueur($equipe, $c['joueur'])->id, 'equipe_id' => $equipe->id,
                    'minute' => $c['minute'] ?: null, 'type' => $c['type'] ?? 'jaune']);
            }
        });
        if ($f->poule_id && ($p = Poule::find($f->poule_id))) {
            app(ClassementService::class)->recalculer($p);
        }
    }

    // ── Fin de saisie ───────────────────────────────────────────

    /** Classements recalculés, phases terminées, champion = vainqueur de la finale, dates du tournoi d'après les matchs. */
    public function finaliser(Tournoi $t): void
    {
        foreach (Poule::where('tournoi_id', $t->id)->get() as $p) {
            app(ClassementService::class)->recalculer($p);
        }
        Phase::where('tournoi_id', $t->id)->update(['statut' => 'termine']);
        $finale = Fixture::where('tournoi_id', $t->id)->whereHas('phase', fn ($q) => $q->where('type', 'finale'))->latest('id')->first();
        $dates = Fixture::where('tournoi_id', $t->id)->whereNotNull('date_planifie');
        $t->forceFill([
            'champion_id' => $finale?->vainqueurId() ?? $t->champion_id,
            'max_equipe' => max((int) $t->max_equipe, Equipe::where('tournoi_id', $t->id)->count()),
            'date_debut' => $dates->min('date_planifie') ?? $t->date_debut,
            'date_fin' => (clone $dates)->max('date_planifie') ?? $t->date_fin,
        ])->save();
    }

    /** Rend le tournoi visible (terminé). Aucune alerte ni e-mail : les matchs sont déjà terminés. */
    public function publier(Tournoi $t, User $par): void
    {
        $this->finaliser($t);
        $t->forceFill(['statut' => 'termine'])->save();
        Log::info('Tournoi passé publié', ['tournoi' => $t->id, 'par' => $par->id]);
    }
}
