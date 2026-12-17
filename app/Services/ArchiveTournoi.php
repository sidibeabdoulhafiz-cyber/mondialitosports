<?php

namespace App\Services;

use App\Models\But;
use App\Models\Carton;
use App\Models\Classement;
use App\Models\Croisement;
use App\Models\DecisionQualification;
use App\Models\Distinction;
use App\Models\Equipe;
use App\Models\Fixture;
use App\Models\Joueur;
use App\Models\JournalCompetition;
use App\Models\Phase;
use App\Models\Poule;
use App\Models\Qualification;
use App\Models\Tirage;
use App\Models\Tournoi;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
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
            'numero_edition' => $d['numero_edition'] ?? null,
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
        if ($poule && ! $e->poule_id) {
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
            if ($type === 'groupes' && ($pouleEquipe = Equipe::whereKey($d['equipe_domicile_id'])->value('poule_id'))) {
                $d['poule_id'] = $pouleEquipe;
            }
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
                // Score inconnu : le match est enregistré (affiche, date) et reste « à compléter »
                'score_domicile' => isset($d['score_domicile']) && $d['score_domicile'] !== '' ? (int) $d['score_domicile'] : null,
                'score_exterieur' => isset($d['score_exterieur']) && $d['score_exterieur'] !== '' ? (int) $d['score_exterieur'] : null,
                'tab_domicile' => $d['tab_domicile'] ?? null, 'tab_exterieur' => $d['tab_exterieur'] ?? null,
                'date_planifie' => $date ?? $f->date_planifie, 'date_reelle' => $date ?? $f->date_reelle,
                'statut' => isset($d['score_domicile'], $d['score_exterieur']) && $d['score_domicile'] !== '' && $d['score_exterieur'] !== '' ? 'termine' : 'planifie',
                'est_publie' => true,
                'num_match' => $f->num_match ?: (string) (Fixture::where('tournoi_id', $t->id)->count() + 1),
            ])->save();

            // Tour à élimination directe : un duel du tableau, pour le dessin de la phase finale
            if ($type !== 'groupes') {
                $c = Croisement::where('fixture_id', $f->id)->first() ?? new Croisement(['tournoi_id' => $t->id, 'phase_id' => $phase->id,
                    'position_croisement' => Croisement::where('phase_id', $phase->id)->count() + 1]);
                // Vainqueur : d'après le score ; sinon celui choisi (score inconnu) ; sinon celui déjà connu
                $equipes = [(int) $f->equipe_domicile_id, (int) $f->equipe_exterieur_id];
                $choisi = in_array((int) ($d['gagnant_id'] ?? 0), $equipes, true) ? (int) $d['gagnant_id'] : null;
                $connu = in_array((int) $c->gagnant_id, $equipes, true) ? (int) $c->gagnant_id : null;
                $c->fill(['fixture_id' => $f->id, 'equipe1_id' => $f->equipe_domicile_id, 'equipe2_id' => $f->equipe_exterieur_id,
                    'gagnant_id' => $f->vainqueurId() ?? $choisi ?? $connu])->save();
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
                // Affiche sans score (programme) : « Lions vs Aigles »
                if (preg_match('/^(.+?)\s+(?:vs\.?|contre|-|–)\s+(.+)$/iu', $match, $v)) {
                    $m = [0 => $match, 1 => $v[1], 2 => '', 3 => '', 4 => $v[2]];
                } else {
                    $rapport['erreurs'][$n + 1] = 'Ligne non comprise : « '.$ligne.' » (attendu : Équipe 1 2-1 Équipe 2, ou Équipe 1 vs Équipe 2).';

                    continue;
                }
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
                'score_domicile' => $m[2] !== '' ? (int) $m[2] : null, 'score_exterieur' => $m[3] !== '' ? (int) $m[3] : null,
                'tab_domicile' => isset($m[5]) && $m[5] !== '' ? (int) $m[5] : null, 'tab_exterieur' => isset($m[6]) && $m[6] !== '' ? (int) $m[6] : null, 'date' => $dateIso]);
            $rapport['matchs']++;
        }
        $rapport['equipes'] = Equipe::where('tournoi_id', $t->id)->count() - $avant;
        $this->finaliser($t);

        return $rapport;
    }

    // ── Lecture d'une affiche de programme (image) ──────────────

    /**
     * Lit une affiche de programme ou de résultats (image) et la traduit en lignes de saisie rapide.
     * Utilise la lecture intelligente d'image si la clé ANTHROPIC_API_KEY est configurée ; sinon null.
     */
    public function lireAffiche(string $dataUrl): ?string
    {
        if (! LectureAffiche::iaDisponible() || ! preg_match('#^data:(image/(?:jpeg|png|webp|gif));base64,(.+)$#', $dataUrl, $m)) {
            return null;
        }
        $consigne = 'Tu lis une affiche de tournoi de football (programme ou résultats). Réponds uniquement par un JSON : '
            .'{"blocs":[{"titre":"Poule A" ou "Quarts de finale"…,"matchs":[{"equipe1":"…","equipe2":"…","score1":null|entier,"score2":null|entier,"date":"JJ/MM/AAAA"|null,"heure":"HH:MM"|null}]}]}. '
            .'Si l’affiche ne dit pas les poules, regroupe les équipes qui se rencontrent entre elles et nomme les groupes Poule A, Poule B… '
            .'Recopie les noms d’équipes exactement. Ne devine aucun score.';
        try {
            $r = Http::timeout(60)->withHeaders(['x-api-key' => config('services.anthropic.key'), 'anthropic-version' => '2023-06-01'])
                ->post('https://api.anthropic.com/v1/messages', ['model' => config('services.anthropic.model'), 'max_tokens' => 4000,
                    'messages' => [['role' => 'user', 'content' => [
                        ['type' => 'image', 'source' => ['type' => 'base64', 'media_type' => $m[1], 'data' => $m[2]]],
                        ['type' => 'text', 'text' => $consigne]]]]]);
            if (! $r->successful() || ! preg_match('/\{.*\}/s', collect($r->json('content'))->where('type', 'text')->pluck('text')->implode(''), $j)) {
                Log::warning('Lecture du programme : réponse '.$r->status());

                return null;
            }
            $d = json_decode($j[0], true);
            $lignes = [];
            foreach ((array) ($d['blocs'] ?? []) as $bloc) {
                $lignes[] = '['.trim((string) ($bloc['titre'] ?? 'Poule A')).']';
                foreach ((array) ($bloc['matchs'] ?? []) as $x) {
                    $score = is_numeric($x['score1'] ?? null) && is_numeric($x['score2'] ?? null) ? ' '.$x['score1'].'-'.$x['score2'].' ' : ' vs ';
                    $quand = trim(($x['date'] ?? '').' '.($x['heure'] ?? ''));
                    $lignes[] = trim((string) $x['equipe1']).$score.trim((string) $x['equipe2']).($quand !== '' && ! empty($x['date']) ? ' | '.$quand : '');
                }
                $lignes[] = '';
            }

            return trim(implode("\n", $lignes)) ?: null;
        } catch (\Throwable $e) {
            Log::warning('Lecture du programme impossible : '.$e->getMessage());

            return null;
        }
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
        // Jamais plus de buteurs que de buts marqués : le score reste la référence du classement
        if ($f->score_domicile !== null && $f->score_exterieur !== null) {
            foreach ([[$f->equipe_domicile_id, (int) $f->score_domicile], [$f->equipe_exterieur_id, (int) $f->score_exterieur]] as [$id, $score]) {
                $n = collect($buts)->filter(fn ($b) => (int) ($b['equipe_id'] ?? 0) === (int) $id && trim((string) ($b['joueur'] ?? '')) !== '')->count();
                if ($n > $score) {
                    throw new \InvalidArgumentException((Equipe::find($id)?->nom ?? 'Une équipe').' : '.$n.' buteur(s) pour '.$score.' but(s) au score. Corrigez le score ou retirez un but.');
                }
            }
        }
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
                    'minute' => ($b['minute'] ?? null) ?: null, 'type' => $type]);
            }
            foreach ($cartons as $c) {
                $equipe = Equipe::find($c['equipe_id']);
                if (! $equipe || trim((string) ($c['joueur'] ?? '')) === '') {
                    continue;
                }
                Carton::create(['fixture_id' => $f->id, 'joueur_id' => $this->joueur($equipe, $c['joueur'])->id, 'equipe_id' => $equipe->id,
                    'minute' => ($c['minute'] ?? null) ?: null, 'type' => $c['type'] ?? 'jaune']);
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
        $this->reparerPoules($t);
        foreach (Poule::where('tournoi_id', $t->id)->get() as $p) {
            // Lignes d'équipes qui ne sont plus dans cette poule : retirées
            Classement::where('poule_id', $p->id)->whereNotIn('equipe_id', Equipe::where('poule_id', $p->id)->select('id'))->delete();
            $r = app(ClassementService::class)->recalculer($p);
            if (! ($r['success'] ?? true)) {
                Log::warning('Classement non recalculé', ['poule' => $p->id, 'message' => $r['message'] ?? null]);
                throw new \RuntimeException($p->nom.' : '.($r['message'] ?? 'classement non recalculé'));
            }
        }
        Phase::where('tournoi_id', $t->id)->update(['statut' => 'termine']);
        $this->qualifies($t);
        $finale = Fixture::where('tournoi_id', $t->id)->whereHas('phase', fn ($q) => $q->where('type', 'finale'))->latest('id')->first();
        $dates = Fixture::where('tournoi_id', $t->id)->whereNotNull('date_planifie');
        $t->forceFill([
            'champion_id' => $finale ? ($finale->vainqueurId() ?? Croisement::where('fixture_id', $finale->id)->value('gagnant_id') ?? $t->champion_id) : $t->champion_id,
            'max_equipe' => max((int) $t->max_equipe, Equipe::where('tournoi_id', $t->id)->count()),
            'date_debut' => $dates->min('date_planifie') ?? $t->date_debut,
            'date_fin' => (clone $dates)->max('date_planifie') ?? $t->date_fin,
        ])->save();
    }

    /**
     * Édition passée : remet chaque équipe dans la poule de ses matchs de poule (une ancienne saisie rapide ou lecture
     * d'image pouvait la déplacer ; ses matchs étaient alors ignorés par le classement), puis chaque match de poule dans
     * la poule commune de ses deux équipes. Retourne le nombre de corrections.
     */
    public function reparerPoules(Tournoi $t): int
    {
        if (! $t->est_archive) {
            return 0;
        }
        $n = 0;
        $matchs = Fixture::where('tournoi_id', $t->id)->whereNotNull('poule_id')->get(['id', 'poule_id', 'equipe_domicile_id', 'equipe_exterieur_id']);
        $parEquipe = [];
        foreach ($matchs as $f) {
            foreach ([$f->equipe_domicile_id, $f->equipe_exterieur_id] as $e) {
                $parEquipe[$e][$f->poule_id] = ($parEquipe[$e][$f->poule_id] ?? 0) + 1;
            }
        }
        foreach ($parEquipe as $equipeId => $poules) {
            arsort($poules);
            $poule = (int) array_key_first($poules);
            $n += Equipe::whereKey($equipeId)->where('tournoi_id', $t->id)->where(fn ($q) => $q->whereNull('poule_id')->orWhere('poule_id', '!=', $poule))
                ->update(['poule_id' => $poule]);
        }
        $poules = Equipe::where('tournoi_id', $t->id)->pluck('poule_id', 'id');
        foreach ($matchs as $f) {
            $commune = $poules[$f->equipe_domicile_id] ?? null;
            if ($commune && $commune === ($poules[$f->equipe_exterieur_id] ?? null) && (int) $f->poule_id !== (int) $commune) {
                Fixture::whereKey($f->id)->update(['poule_id' => $commune]);
                $n++;
            }
        }

        return $n;
    }

    /**
     * Qualifiés de la phase de groupes = équipes du premier tour du tableau final (édition passée). Recalculé à chaque
     * saisie ; le rang est celui du classement de la poule.
     */
    public function qualifies(Tournoi $t): void
    {
        if (! $t->est_archive) {
            return;
        }
        $premier = Phase::where('tournoi_id', $t->id)->whereNotIn('type', ['groupes', 'troisieme_place'])->orderBy('ordre')->first();
        Qualification::where('tournoi_id', $t->id)->delete();
        if (! $premier) {
            return;
        }
        $ids = Fixture::where('phase_id', $premier->id)->get()->flatMap(fn ($f) => [$f->equipe_domicile_id, $f->equipe_exterieur_id])->unique();
        // Le tableau final dit qui s'est qualifié : une qualifiée passe toujours devant une non-qualifiée de sa poule
        // (scores incomplets, départage inconnu…). Entre elles, l'ordre calculé avec les scores est gardé.
        foreach (Poule::where('tournoi_id', $t->id)->pluck('id') as $pouleId) {
            $lignes = Classement::where('poule_id', $pouleId)->orderBy('rang')->get()
                ->sortBy(fn ($c) => [$ids->contains($c->equipe_id) ? 0 : 1, $c->rang])->values();
            foreach ($lignes as $i => $c) {
                if ((int) $c->rang !== $i + 1) {
                    $c->forceFill(['rang' => $i + 1])->saveQuietly();
                }
            }
        }
        foreach (Equipe::whereIn('id', $ids)->whereNotNull('poule_id')->get() as $e) {
            Qualification::create(['tournoi_id' => $t->id, 'equipe_id' => $e->id, 'poule_id' => $e->poule_id,
                'rang' => Classement::where('poule_id', $e->poule_id)->where('equipe_id', $e->id)->value('rang') ?? 1, 'type' => 'direct']);
        }
    }

    /** Supprime définitivement une édition passée et tout ce qu'elle contient (jamais un tournoi « vivant »). */
    public function supprimer(Tournoi $t, User $par): void
    {
        abort_unless($t->est_archive, 403);
        DB::transaction(function () use ($t) {
            $fixtures = Fixture::where('tournoi_id', $t->id)->pluck('id');
            $equipes = Equipe::where('tournoi_id', $t->id)->pluck('id');
            But::whereIn('fixture_id', $fixtures)->delete();
            Carton::whereIn('fixture_id', $fixtures)->delete();
            Croisement::where('tournoi_id', $t->id)->delete();
            Qualification::where('tournoi_id', $t->id)->delete();
            Classement::where('tournoi_id', $t->id)->delete();
            Distinction::where('tournoi_id', $t->id)->delete();
            Tirage::where('tournoi_id', $t->id)->delete();
            DecisionQualification::where('tournoi_id', $t->id)->delete();
            JournalCompetition::where('tournoi_id', $t->id)->delete();
            Fixture::whereIn('id', $fixtures)->delete();
            Joueur::whereIn('equipe_id', $equipes)->delete();
            $t->forceFill(['champion_id' => null])->save();
            Equipe::whereIn('id', $equipes)->delete();
            Poule::where('tournoi_id', $t->id)->delete();
            Phase::where('tournoi_id', $t->id)->delete();
            $t->delete();
        });
        Log::info('Édition passée supprimée', ['tournoi' => $t->id, 'par' => $par->id]);
    }

    /** Buts d'un match par côté (domicile, extérieur), contre son camp compris. @return array{0: int, 1: int} */
    public static function butsParCote(Fixture $f): array
    {
        $dom = 0;
        $ext = 0;
        foreach ($f->relationLoaded('buts') ? $f->buts : $f->buts()->get() as $b) {
            // Parenthèses indispensables : « xor » passe après « ?: » en PHP.
            $pourDomicile = (((int) $b->equipe_id === (int) $f->equipe_domicile_id) xor (($b->type?->value ?? $b->type) === 'csc'));
            $pourDomicile ? $dom++ : $ext++;
        }

        return [$dom, $ext];
    }

    /**
     * Matchs terminés dont les buteurs ne couvrent pas encore le score (forfaits exclus) : [['match', 'manque', 'dom', 'ext'], …].
     * Chaque but doit avoir son buteur (classement des buteurs, carrières) ; l'édition n'est publiée qu'une fois tout attribué.
     */
    public function butsAAttribuer(Tournoi $t): Collection
    {
        return Fixture::with(['equipeDomicile', 'equipeExterieur', 'phase', 'poule', 'buts'])->where('tournoi_id', $t->id)->where('statut', 'termine')
            ->where(fn ($q) => $q->whereNull('forfait')->orWhere('forfait', ''))->whereNotNull('score_domicile')->whereNotNull('score_exterieur')
            ->orderBy('date_planifie')->orderBy('id')->get()
            ->map(function (Fixture $f) {
                [$dom, $ext] = self::butsParCote($f);

                return ['match' => $f, 'dom' => $dom, 'ext' => $ext,
                    'manque' => max(0, (int) $f->score_domicile - $dom) + max(0, (int) $f->score_exterieur - $ext)];
            })
            ->filter(fn ($l) => $l['manque'] > 0)->values();
    }

    /**
     * « Joueur inconnu » d'une équipe : nom « Joueur 1 », prénom = nom de l'équipe. Il porte les buts dont le buteur
     * n'est pas connu (anciennes éditions) : scores, classements et statistiques d'équipe restent justes, et le site
     * public affiche « Buteur inconnu » sans jamais le classer parmi les buteurs. Pas de carrière, pas de licence.
     */
    public function joueurInconnu(Equipe $e): Joueur
    {
        $j = Joueur::where('equipe_id', $e->id)->where('inconnu', true)->first();
        if (! $j) {
            $j = new Joueur;
            $j->forceFill(['equipe_id' => $e->id, 'nom' => 'Joueur 1', 'prenom' => $e->nom, 'inconnu' => true, 'est_actif' => false])->save();
        }

        return $j;
    }

    /**
     * Attribue chaque but sans buteur au « joueur inconnu » de son équipe (contre son camp exclu : un but manquant est
     * compté pour l'équipe qui a marqué). Retourne le nombre de buts attribués. Régularisation ensuite à la main
     * (« Buteurs » d'un match) quand les vrais noms sont connus.
     */
    public function completerButsInconnus(Tournoi $t): int
    {
        abort_unless($t->est_archive, 403);
        $n = 0;
        DB::transaction(function () use ($t, &$n) {
            foreach ($this->butsAAttribuer($t) as $l) {
                $f = $l['match'];
                foreach ([[$f->equipe_domicile_id, (int) $f->score_domicile - $l['dom']], [$f->equipe_exterieur_id, (int) $f->score_exterieur - $l['ext']]] as [$equipeId, $manque]) {
                    if ($manque <= 0 || ! ($e = Equipe::find($equipeId))) {
                        continue;
                    }
                    $j = $this->joueurInconnu($e);
                    for ($i = 0; $i < $manque; $i++) {
                        But::create(['fixture_id' => $f->id, 'joueur_id' => $j->id, 'equipe_id' => $e->id, 'minute' => null, 'type' => 'normal']);
                        $n++;
                    }
                }
            }
        });
        if ($n) {
            $this->finaliser($t);
        }

        return $n;
    }

    /** Rend le tournoi visible (terminé). Aucune alerte ni e-mail : les matchs sont déjà terminés. */
    /**
     * $buteurs : que faire des buts sans buteur (choix de l'administrateur à la publication) —
     * « exiger » (refus tant qu'il en manque), « inconnu » (au joueur inconnu de chaque équipe), « laisser » (publier tel quel :
     * scores et classements complets, buteurs à compléter plus tard).
     */
    public function publier(Tournoi $t, User $par, string $buteurs = 'exiger'): void
    {
        if ($buteurs === 'inconnu') {
            $this->completerButsInconnus($t);
        } elseif ($buteurs === 'exiger' && $t->statut?->value === 'brouillon' && ($manque = $this->butsAAttribuer($t)->sum('manque'))) {
            throw new \InvalidArgumentException($manque.' but(s) sans buteur : attribuez-les avant de publier (étape « Publier »).');
        }
        $this->finaliser($t);
        // Publier suffit : l'édition entre dans l'historique, avec son palmarès tiré des résultats (avant : deux autres
        // écrans à passer, « historique » dans la fiche du tournoi et validation dans Palmarès, sinon rien ne s'affichait)
        $t->forceFill(['statut' => 'termine', 'historique_publie' => true])->save();
        $this->palmares($t->fresh(), $par);
        Log::info('Tournoi passé publié', ['tournoi' => $t->id, 'par' => $par->id]);
    }

    /**
     * Palmarès d'une édition passée, recalculé à chaque publication : champion, finaliste, 3e et meilleur(s) buteur(s)
     * d'après les résultats, validés aussitôt. Les autres distinctions (meilleur joueur, fair-play…) ne sont pas touchées.
     */
    public function palmares(Tournoi $t, User $par): void
    {
        $palmares = app(PalmaresService::class);
        Distinction::where('tournoi_id', $t->id)->whereIn('type', ['champion', 'finaliste', 'troisieme', 'meilleur_buteur'])->delete();
        $palmares->proposer($t);
        Distinction::where('tournoi_id', $t->id)->whereIn('type', ['champion', 'finaliste', 'troisieme', 'meilleur_buteur'])
            ->get()->each(fn ($d) => $palmares->valider($d, $par));
    }
}
