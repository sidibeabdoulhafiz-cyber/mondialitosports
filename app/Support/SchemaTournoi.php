<?php

namespace App\Support;

use App\Enums\ChoixDerniereEquipe;
use App\Enums\SystemeCroisement;
use App\Models\Tournoi;
use App\Services\SystemesCroisement;
use App\Services\TableauPersonnalise;

/**
 * Données du schéma « Comment se joue le tournoi » : des poules jusqu'au champion, selon les règles du tournoi.
 * Le tableau final est un exemple numéroté (1er A contre 2e B…) : les affiches exactes sont fixées par l'organisation
 * après les poules (tirage au sort ou classement), mais le nombre de places et de tours ne change pas.
 */
class SchemaTournoi
{
    /** $enDirect : vraies poules (équipes, points) dès qu'elles existent, même pendant les poules ou avant le 1er match. */
    public static function pour(Tournoi $t, array $noms = [], bool $enDirect = false): array
    {
        $parQualifies = max(1, (int) ($t->nbr_equipe_qualifie_poule ?: 2));
        $poules = self::poules($t);
        $directs = array_sum(array_map(fn ($p) => min($parQualifies, $p['equipes']), $poules));
        $places = FormatTournoi::placesPour(max(2, $directs));
        $directs = min($directs, $places);
        $libres = $places - $directs;
        $systeme = $t->choix_derniere_equipe ?? ChoixDerniereEquipe::Best4e;

        $graines = self::graines($poules, $parQualifies, $libres, $places);
        $croisement = $t->systeme_croisement ?? SystemeCroisement::Rotation;
        $tours = $croisement === SystemeCroisement::Personnalise && TableauPersonnalise::duels(TableauPersonnalise::config($t)['premier'])
            ? self::toursPersonnalises($t, $noms)
            : self::tours($places, self::premierTour($croisement, $graines));

        // Phase finale lancée ou tournoi terminé : le vrai tableau et les vrais classements remplacent l'exemple « 1er A »
        // (pendant les poules, la page reste l'explication ; les classements ont leur propre page).
        $reel = self::tableauReel($t);
        $fini = $reel || $t->est_archive || $t->statut?->value === 'termine';
        if ($reel) {
            $tours = $reel;
        }

        return [
            'reel' => (bool) $reel,
            'champion' => $t->champion_id ? $t->champion?->nom : null,
            'poulesReelles' => $reelles = ($fini || $enDirect) ? self::poulesReelles($t) : [],
            'etatPoules' => $fini ? 'final' : (collect($reelles)->flatMap(fn ($p) => $p['lignes'])->sum('joue') ? 'en_cours' : 'composition'),
            'poules' => $poules,
            'parQualifies' => $parQualifies,
            'directs' => $directs,
            // Tableau réel : ses vrais tours (16es, 8es, quarts… selon ce qui a été joué), sinon ceux prévus par les règles
            'places' => $reel ? count($reel[0]['matchs']) * 2 : $places,
            'libres' => $libres,
            'systeme' => $systeme,
            'croisement' => $croisement,
            'tours' => $tours,
            'nbMatchsFinale' => $reel ? array_sum(array_map(fn ($tour) => count($tour['matchs']), $reel)) : $places - 1,
            'nbToursFinale' => count($tours),
            'premierTour' => $reel ? $reel[0]['nom'] : FormatTournoi::premierTour($places),
            'equipesMax' => array_sum(array_column($poules, 'equipes')),
        ];
    }

    /** Vrai tableau final (tours publiés, avec équipes, scores et vainqueurs), ou [] s'il n'existe pas encore. */
    public static function tableauReel(Tournoi $t): array
    {
        $phases = \App\Models\Phase::where('tournoi_id', $t->id)->whereNotIn('type', ['groupes', 'troisieme_place'])->orderBy('ordre')->get()
            ->reject(fn ($p) => (bool) ($p->regles['brouillon'] ?? false))->values();
        if ($phases->isEmpty()) {
            return [];
        }
        $croisements = \App\Models\Croisement::with(['equipe1', 'equipe2', 'fixture'])->whereIn('phase_id', $phases->pluck('id'))->orderBy('position_croisement')->get()->groupBy('phase_id');
        if ($croisements->isEmpty()) {
            return [];
        }
        $perso = $t->systeme_croisement === \App\Enums\SystemeCroisement::Personnalise;

        return $phases->map(function ($p) use ($croisements, $perso) {
            $liste = $croisements->get($p->id, collect())->values();
            $n = $liste->count();

            return ['nom' => $p->nom, 'matchs' => $liste->map(function ($c, $i) use ($n, $perso) {
                $f = $c->fixture;
                $joue = $f && $f->score_domicile !== null && $f->score_exterieur !== null;

                return ['numero' => $i + 1, 'libelle' => $perso ? \App\Services\TableauPersonnalise::libelleMatch($n, $i + 1) : self::nomMatch($n, $i + 1),
                    'a' => $c->equipe1?->nom ?? 'À déterminer', 'b' => $c->equipe2?->nom ?? 'À déterminer', 'repecheA' => false, 'repecheB' => false,
                    'scoreA' => $joue ? $f->score_domicile : null, 'scoreB' => $joue ? $f->score_exterieur : null, 'tab' => $f?->texteTirsAuBut(),
                    'gagnant' => $c->gagnant_id ? ($c->gagnant_id === $c->equipe1_id ? 'a' : 'b') : null,
                    'date' => $f?->date_planifie];
            })->all()];
        })->filter(fn ($tour) => $tour['matchs'])->values()->all();
    }

    /**
     * Vraies poules : chaque équipe avec sa ligne de classement (points, différence, matchs joués), dans l'ordre du
     * classement calculé avec les scores ; qualifiées marquées. [] si aucune poule n'a d'équipe.
     */
    public static function poulesReelles(Tournoi $t): array
    {
        $poules = $t->poules()->orderBy('nom')->with(['equipes', 'classements'])->get();
        if ($poules->every(fn ($p) => $p->equipes->isEmpty())) {
            return [];
        }
        $qualifiees = \App\Models\Qualification::where('tournoi_id', $t->id)->pluck('equipe_id')->all();
        if (! $qualifiees && ($premier = \App\Models\Phase::where('tournoi_id', $t->id)->whereNotIn('type', ['groupes', 'troisieme_place'])->orderBy('ordre')->first())
            && ! ($premier->regles['brouillon'] ?? false)) {
            $qualifiees = \App\Models\Croisement::where('phase_id', $premier->id)->get()->flatMap(fn ($c) => [$c->equipe1_id, $c->equipe2_id])->filter()->all();
        }

        return $poules->map(function ($p) use ($qualifiees) {
            $lignes = $p->equipes->map(function ($e) use ($p, $qualifiees) {
                $c = $p->classements->firstWhere('equipe_id', $e->id);

                return ['rang' => $c?->rang, 'nom' => $e->nom, 'joue' => (int) $c?->joue, 'diff' => (int) $c?->difference_but, 'points' => (int) $c?->points,
                    'qualifie' => in_array($e->id, $qualifiees, true)];
            })->sortBy(fn ($l) => [$l['rang'] ?? 99, $l['nom']])->values();

            return ['nom' => $p->nom, 'lignes' => $lignes->map(fn ($l, $i) => ['rang' => $l['rang'] ?? $i + 1] + $l)->all()];
        })->all();
    }

    /** « L'essentiel du règlement » pour l'espace président : 4 ou 5 points, pas plus (le règlement complet existe). */
    public static function essentiel(Tournoi $t): array
    {
        $s = self::pour($t);
        $prix = (int) $t->prix_licence;
        $offertes = $t->licences_gratuites;

        return array_values(array_filter([
            count($s['poules']).' poule'.(count($s['poules']) > 1 ? 's' : '').' : les '.$s['parQualifies'].' premier'.($s['parQualifies'] > 1 ? 's' : '').' de chaque poule passent, tableau final de '.$s['places'].' équipes ('.mb_strtolower($s['premierTour']).').',
            $s['libres'] ? $s['libres'].' place'.($s['libres'] > 1 ? 's' : '').' de repêchage, attribuée'.($s['libres'] > 1 ? 's' : '').' par '.$s['systeme']->court().'.' : null,
            'Victoire 3 points, nul 1 point. Dans le tableau final, un match nul se termine aux tirs au but.',
            'Affrontements après les poules : '.$s['croisement']->court().'.',
            ($offertes !== null ? $offertes.' licence'.($offertes > 1 ? 's' : '').' offerte'.($offertes > 1 ? 's' : '') : 'Licences offertes')
                .($prix > 0 ? ', puis '.number_format($prix, 0, ',', ' ').' F CFA la licence'.($t->licences_supplementaires_max !== null ? ' ('.$t->licences_supplementaires_max.' au plus)' : '') : '')
                .($t->max_joueurs_equipe ? ' ; '.$t->max_joueurs_equipe.' joueurs au plus par équipe' : '').'.',
            'Un joueur ne quitte l’effectif qu’avec l’accord de Mondialito Sports.',
        ]));
    }

    /** Poules réelles si elles existent, sinon celles prévues par le format (max_equipe / max_equipe_poule). */
    private static function poules(Tournoi $t): array
    {
        $reelles = $t->poules()->withCount('equipes')->orderBy('nom')->get();
        if ($reelles->isNotEmpty()) {
            return $reelles->map(fn ($p) => [
                'nom' => $p->nom,
                'lettre' => self::lettre($p->nom),
                'equipes' => max((int) $p->equipes_count, (int) $t->max_equipe_poule ?: 0) ?: 4,
            ])->all();
        }
        $parPoule = max(2, (int) ($t->max_equipe_poule ?: 4));
        $total = max($parPoule, (int) ($t->max_equipe ?: $parPoule));
        $n = (int) ceil($total / $parPoule);
        $liste = [];
        for ($i = 0; $i < $n; $i++) {
            $lettre = chr(65 + $i);
            $liste[] = ['nom' => 'Poule '.$lettre, 'lettre' => $lettre, 'equipes' => min($parPoule, $total - $i * $parPoule)];
        }

        return $liste;
    }

    private static function lettre(string $nom): string
    {
        $l = trim(preg_replace('/^poule\s*/iu', '', $nom));

        return $l !== '' ? $l : $nom;
    }

    public static function ordinal(int $rang): string
    {
        return $rang === 1 ? '1er' : $rang.'e';
    }

    /** Places du tableau : 1ers, puis 2es…, puis les places libres (« Repêché »). */
    private static function graines(array $poules, int $parQualifies, int $libres, int $places): array
    {
        $g = [];
        for ($r = 1; $r <= $parQualifies; $r++) {
            foreach ($poules as $o => $p) {
                if ($r <= $p['equipes']) {
                    $g[] = ['libelle' => self::ordinal($r).' '.$p['lettre'], 'poule' => $p['lettre'], 'ordrePoule' => $o, 'rang' => $r, 'repeche' => false];
                }
            }
        }
        $g = array_slice($g, 0, $places - $libres);
        for ($i = 1; $i <= $libres; $i++) {
            $g[] = ['libelle' => 'Repêché '.$i, 'poule' => null, 'ordrePoule' => 99 + $i, 'rang' => $parQualifies + 1, 'repeche' => true];
        }

        return $g;
    }

    /**
     * Tours du tableau final. Premier tour : la meilleure place contre la moins bonne (1 contre n, 2 contre n-1…),
     * jamais deux équipes de la même poule ; ensuite « Vainqueur 1er quart » contre « Vainqueur 2e quart »…
     */
    /**
     * Duels du premier tour selon le système d'affrontement du tournoi (mêmes règles que l'administration).
     * Système avec tirage ou choix : les adversaires tirés au sort sont indiqués comme tels.
     */
    private static function premierTour(SystemeCroisement $s, array $graines): array
    {
        $vide = fn (string $l) => ['libelle' => $l, 'repeche' => false, 'poule' => null];
        if ($s === SystemeCroisement::Libre) {
            return array_fill(0, intdiv(count($graines), 2), [$vide('Fixé par l’organisation'), $vide('Fixé par l’organisation')]);
        }
        if ($s === SystemeCroisement::Tirage) {
            return array_fill(0, intdiv(count($graines), 2), [$vide('Tiré au sort'), $vide('Tiré au sort')]);
        }
        $places = array_map(fn ($g, $i) => ['id' => $i, 'poule' => $g['poule'], 'ordrePoule' => $g['ordrePoule'], 'rang' => $g['rang'], 'cle' => [0, 0, 0]],
            $graines, array_keys($graines));
        $paires = app(SystemesCroisement::class)->paires($s, $places, 1);
        $duels = array_map(fn ($d) => [$graines[$d[0]], $graines[$d[1]]], $paires);
        if ($s === SystemeCroisement::TetesDeSerie) {
            $duels = array_map(fn ($d) => [$d[0], $vide('Adversaire tiré au sort')], $duels);
        }

        return $duels;
    }

    /** « Finale », « 2e demi-finale », « 3e quart de finale »… selon le nombre de matchs du tour. */
    public static function nomMatch(int $nbMatchs, int $rang): string
    {
        $ord = fn (bool $fem) => $rang === 1 ? ($fem ? '1re' : '1er') : $rang.'e';

        return match (true) {
            $nbMatchs <= 1 => 'Finale',
            $nbMatchs <= 2 => $ord(true).' demi-finale',
            $nbMatchs <= 4 => $ord(false).' quart de finale',
            $nbMatchs <= 8 => $ord(false).' huitième de finale',
            default => $ord(false).' seizième de finale',
        };
    }

    /** Version courte pour « Vainqueur 1er quart », « Vainqueur 2e demie ». */
    private static function nomCourt(int $nbMatchs, int $rang): string
    {
        $ord = fn (bool $fem) => $rang === 1 ? ($fem ? '1re' : '1er') : $rang.'e';

        return match (true) {
            $nbMatchs <= 1 => 'de la finale',
            $nbMatchs <= 2 => $ord(true).' demie',
            $nbMatchs <= 4 => $ord(false).' quart',
            $nbMatchs <= 8 => $ord(false).' huitième',
            default => $ord(false).' seizième',
        };
    }

    /**
     * Tableau défini par l'organisation : QF1 « 1er A – 2e B »…, puis « Vainqueur QF1 » contre « Vainqueur QF3 »…
     * Quand les qualifiés sont connus ($noms : code => nom d'équipe), leurs noms remplacent « 1er A ».
     */
    public static function toursPersonnalises(Tournoi $t, array $noms = []): array
    {
        $T = TableauPersonnalise::class;
        $c = $T::config($t);
        $duels = $T::duels($c['premier']);
        $nomsTours = [16 => 'Seizièmes de finale', 8 => 'Huitièmes de finale', 4 => 'Quarts de finale', 2 => 'Demi-finales', 1 => 'Finale'];
        $tours = [];
        $numero = 0;
        $n = count($duels);
        $matchs = [];
        foreach ($duels as $i => [$a, $b]) {
            $matchs[] = ['numero' => ++$numero, 'libelle' => $T::libelleMatch($n, $i + 1), 'a' => $noms[$a] ?? $T::libellePlace($a), 'b' => $noms[$b] ?? $T::libellePlace($b),
                'repecheA' => str_starts_with($a, 'R'), 'repecheB' => str_starts_with($b, 'R'), 'codeA' => $T::libellePlace($a), 'codeB' => $T::libellePlace($b)];
        }
        $tours[] = ['nom' => $nomsTours[$n] ?? 'Premier tour', 'matchs' => $matchs];
        $k = 0;
        while ($n > 1) {
            $paires = $T::pairesTour($t, $k) ?? array_map(fn ($i) => [2 * $i + 1, 2 * $i + 2], range(0, intdiv($n, 2) - 1));
            $prec = $n;
            $n = count($paires);
            $matchs = [];
            foreach ($paires as $i => [$x, $y]) {
                $matchs[] = ['numero' => ++$numero, 'libelle' => $T::libelleMatch($n, $i + 1), 'a' => 'Vainqueur '.$T::libelleMatch($prec, $x), 'b' => 'Vainqueur '.$T::libelleMatch($prec, $y),
                    'repecheA' => false, 'repecheB' => false];
            }
            $tours[] = ['nom' => $nomsTours[$n] ?? 'Tour', 'matchs' => $matchs];
            $k++;
            if ($n === $prec) {
                break;   // configuration incomplète : on s'arrête
            }
        }

        return $tours;
    }

    private static function tours(int $places, array $duels): array
    {

        $noms = [16 => 'Seizièmes de finale', 8 => 'Huitièmes de finale', 4 => 'Quarts de finale', 2 => 'Demi-finales', 1 => 'Finale'];
        $tours = [];
        $numero = 0;
        $precedents = [];
        $nbMatchs = intdiv($places, 2);
        while ($nbMatchs >= 1) {
            $matchs = [];
            for ($i = 0; $i < $nbMatchs; $i++) {
                $numero++;
                // Nom du match à la place d'un numéro : « 1er quart de finale », « 2e demi-finale », « Finale »
                $libelle = self::nomMatch($nbMatchs, $i + 1);
                if (! $precedents) {
                    [$a, $b] = $duels[$i] ?? [['libelle' => 'À déterminer', 'repeche' => false], ['libelle' => 'À déterminer', 'repeche' => false]];
                    $matchs[] = ['numero' => $numero, 'libelle' => $libelle, 'a' => $a['libelle'], 'b' => $b['libelle'], 'repecheA' => $a['repeche'], 'repecheB' => $b['repeche']];
                } else {
                    $matchs[] = ['numero' => $numero, 'libelle' => $libelle, 'a' => 'Vainqueur '.$precedents[2 * $i], 'b' => 'Vainqueur '.$precedents[2 * $i + 1], 'repecheA' => false, 'repecheB' => false];
                }
            }
            $tours[] = ['nom' => $noms[$nbMatchs] ?? 'Tour', 'matchs' => $matchs];
            $precedents = array_map(fn ($k) => self::nomCourt($nbMatchs, $k), range(1, $nbMatchs));
            $nbMatchs = intdiv($nbMatchs, 2);
        }

        return $tours;
    }
}
