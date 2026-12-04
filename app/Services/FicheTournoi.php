<?php

namespace App\Services;

use App\Models\Equipe;
use App\Models\Fixture;
use App\Models\Tournoi;
use App\Models\Ville;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * « Fiche tournoi » : un document texte (modèle dans resources/fiches) qui résume une édition entière — tournoi, poules,
 * équipes, effectifs, matchs, buteurs, cartons — et que le back-office importe d'un coup.
 *
 * 1. analyser() lit la fiche sans rien enregistrer : tout ce qui est compris, les erreurs (qui bloquent l'import, avec
 *    leur numéro de ligne), les avertissements et les questions de la section « À VÉRIFIER ».
 * 2. importer() crée (ou complète) l'édition avec les mêmes briques que la saisie à la main (ArchiveTournoi) : les
 *    classements, qualifiés, tableau final et champion sont recalculés exactement de la même façon.
 *
 * Réimporter la même fiche met à jour sans doublon (équipes, joueurs et matchs sont retrouvés par leur nom).
 */
class FicheTournoi
{
    public const SECTIONS = ['tournoi' => 'tournoi', 'equipes' => 'equipes', 'joueurs' => 'joueurs', 'matchs' => 'matchs', 'a verifier' => 'questions'];

    public const TITRES = ['groupes' => 'Poule', 'barrage' => 'Barrages', 'seizieme_finale' => 'Seizièmes de finale', 'huitieme_finale' => 'Huitièmes de finale',
        'quart_finale' => 'Quarts de finale', 'demi_finale' => 'Demi-finales', 'troisieme_place' => '3e place', 'finale' => 'Finale'];

    public function __construct(private ArchiveTournoi $archive) {}

    public static function modele(): string
    {
        return (string) file_get_contents(resource_path('fiches/modele-fiche-tournoi.txt'));
    }

    public static function prompt(): string
    {
        return str_replace('{{MODELE}}', self::modele(), (string) file_get_contents(resource_path('fiches/prompt-ia-fiche-tournoi.txt')));
    }

    // ── Analyse ─────────────────────────────────────────────────

    /**
     * @return array{tournoi: array, poules: array<string, array<int, string>>, sansPoule: array<int, string>,
     *   joueurs: array<string, array<int, array{nom: string, numero: ?int}>>, blocs: array<int, array>, questions: array<int, string>,
     *   erreurs: array<int, string>, avertissements: array<int, string>, stats: array}
     */
    public function analyser(string $texte): array
    {
        $r = ['tournoi' => [], 'poules' => [], 'sansPoule' => [], 'joueurs' => [], 'blocs' => [], 'questions' => [],
            'erreurs' => [], 'avertissements' => [], 'stats' => []];
        $section = null;
        $bloc = null;      // index du bloc de matchs courant
        $match = null;     // index du match courant dans le bloc
        $lignes = preg_split('/\R/u', str_replace("\u{FEFF}", '', $texte));

        foreach ($lignes as $i => $brute) {
            $n = $i + 1;
            $ligne = trim(str_replace(["\u{2013}", "\u{2014}", "\u{2019}", "\u{00A0}"], ['-', '-', "'", ' '], $brute));
            if ($ligne === '' || str_starts_with($ligne, '#') || $ligne === '```' || str_starts_with($ligne, '```')) {
                continue;
            }
            if (preg_match('/^={2,}\s*(.+?)\s*={2,}$/u', $ligne, $m)) {
                $cle = trim(Str::lower(Str::ascii($m[1])));
                $section = self::SECTIONS[$cle] ?? null;
                if (! $section) {
                    $this->erreur($r, $n, 'Section inconnue « '.$m[1].' » (attendu : TOURNOI, ÉQUIPES, JOUEURS, MATCHS, À VÉRIFIER).');
                }

                continue;
            }

            match ($section) {
                'tournoi' => $this->lireTournoi($r, $n, $ligne),
                'equipes' => $this->lireEquipes($r, $n, $ligne),
                'joueurs' => $this->lireJoueurs($r, $n, $ligne),
                'questions' => $r['questions'][] = ltrim($ligne, "-•* \t"),
                'matchs' => $this->lireMatchs($r, $n, $ligne, $bloc, $match),
                default => $this->erreur($r, $n, 'Ligne hors section : ajoutez d’abord un titre comme « === MATCHS === »'),
            };
        }

        $this->verifier($r);

        return $r;
    }

    private function lireTournoi(array &$r, int $n, string $ligne): void
    {
        if (! preg_match('/^([^:]+?)\s*:\s*(.*)$/u', $ligne, $m)) {
            $this->erreur($r, $n, 'Attendu « Nom : valeur ».');

            return;
        }
        $cle = Str::lower(Str::ascii(trim($m[1])));
        $v = trim($m[2]);
        if ($v === '' || $v === '?') {
            return;
        }
        switch (true) {
            case $cle === 'nom': $r['tournoi']['nom'] = Str::limit($v, 150, '');
                break;
            case str_starts_with($cle, 'edition'):
                ctype_digit($v) && (int) $v < 200 ? $r['tournoi']['numero_edition'] = (int) $v : $this->erreur($r, $n, 'Édition : un nombre (ex. 8).');
                break;
            case str_starts_with($cle, 'organisa') || str_starts_with($cle, 'promoteur'): $r['tournoi']['organisateur'] = Str::limit($v, 120, '');
                break;
            case $cle === 'ville': $r['tournoi']['ville'] = Str::limit($v, 80, '');
                break;
            case $cle === 'debut' || $cle === 'date de debut':
                ($d = $this->date($v)) ? $r['tournoi']['date_debut'] = $d : $this->erreur($r, $n, 'Début : date au format JJ/MM/AAAA.');
                break;
            case $cle === 'fin' || $cle === 'date de fin':
                ($d = $this->date($v)) ? $r['tournoi']['date_fin'] = $d : $this->erreur($r, $n, 'Fin : date au format JJ/MM/AAAA.');
                break;
            case $cle === 'format':
                $f = Str::lower(Str::ascii($v));
                str_starts_with($f, 'elim') ? $r['tournoi']['format_competition'] = 'elimination'
                    : (str_starts_with($f, 'poule') ? $r['tournoi']['format_competition'] = 'poules' : $this->erreur($r, $n, 'Format : « poules » ou « elimination ».'));
                break;
            case str_starts_with($cle, 'qualifi'):
                ctype_digit($v) && (int) $v >= 1 && (int) $v <= 8 ? $r['tournoi']['nbr_equipe_qualifie_poule'] = (int) $v : $this->erreur($r, $n, 'Qualifiés par poule : un nombre de 1 à 8.');
                break;
            default: $r['avertissements'][$n] = 'Information ignorée : « '.trim($m[1]).' ».';
        }
    }

    private function lireEquipes(array &$r, int $n, string $ligne): void
    {
        if (! preg_match('/^(.+?)\s*:\s*(.*)$/u', $ligne, $m)) {
            $this->erreur($r, $n, 'Attendu « Poule A : Équipe 1, Équipe 2, … ».');

            return;
        }
        $titre = Str::lower(Str::ascii(trim($m[1])));
        $equipes = $this->liste($m[2]);
        if (preg_match('/^(?:poule|groupe)\s+(\S+)$/', $titre, $p)) {
            $cle = 'Poule '.mb_strtoupper($p[1]);
            foreach ($equipes as $e) {
                if (($ailleurs = $this->pouleDe($r, $e)) && $ailleurs !== $cle) {
                    $this->erreur($r, $n, '« '.$e.' » est déjà dans la '.$ailleurs.'.');
                } elseif (! in_array($e, $r['poules'][$cle] ?? [], true)) {
                    $r['poules'][$cle][] = $e;
                }
            }
        } elseif (str_contains($titre, 'finale') || str_contains($titre, 'sans poule')) {
            $r['sansPoule'] = array_values(array_unique(array_merge($r['sansPoule'], $equipes)));
        } else {
            $this->erreur($r, $n, 'Titre inconnu « '.trim($m[1]).' » : « Poule A » ou « Phase finale seulement ».');
        }
    }

    private function lireJoueurs(array &$r, int $n, string $ligne): void
    {
        if (! preg_match('/^(.+?)\s*:\s*(.*)$/u', $ligne, $m)) {
            $this->erreur($r, $n, 'Attendu « Équipe : Joueur 1, Joueur 2 (10), … ».');

            return;
        }
        foreach ($this->liste($m[2]) as $j) {
            preg_match('/^(.+?)\s*\((\d{1,2})\)$/u', $j, $num);
            $r['joueurs'][$this->nom($m[1])][] = ['nom' => $num ? trim($num[1]) : $j, 'numero' => $num ? (int) $num[2] : null, 'ligne' => $n];
        }
    }

    private function lireMatchs(array &$r, int $n, string $ligne, ?int &$bloc, ?int &$match): void
    {
        // Titre de bloc : [Poule A], [Quarts de finale]…
        if (preg_match('/^\[(.+)\]$/u', $ligne, $m)) {
            $titre = trim($m[1]);
            $plat = Str::lower(Str::ascii($titre));
            if (preg_match('/^(?:poule|groupe)\s+(\S+)$/', $plat, $p)) {
                $r['blocs'][] = ['titre' => 'Poule '.mb_strtoupper($p[1]), 'type' => 'groupes', 'poule' => 'Poule '.mb_strtoupper($p[1]), 'matchs' => []];
            } elseif ($type = collect(ArchiveTournoi::PHASES)->search(fn ($re) => preg_match($re, $plat))) {
                $r['blocs'][] = ['titre' => self::TITRES[$type], 'type' => $type, 'poule' => null, 'matchs' => []];
            } else {
                $this->erreur($r, $n, 'Titre inconnu « '.$titre.' » (Poule A, Barrages, Huitièmes, Quarts, Demi-finales, 3e place, Finale).');
                $r['blocs'][] = ['titre' => $titre, 'type' => null, 'poule' => null, 'matchs' => []];
            }
            $bloc = array_key_last($r['blocs']);
            $match = null;

            return;
        }

        // Buts / cartons d'un match
        if (preg_match('/^(buts?|cartons?)\s+(.+?)\s*:\s*(.*)$/iu', $ligne, $m)) {
            if ($bloc === null || $match === null) {
                $this->erreur($r, $n, 'Buts ou cartons sans match au-dessus.');

                return;
            }
            $this->lireEvenements($r, $n, $bloc, $match, Str::lower(Str::ascii($m[1])), $this->nom($m[2]), $m[3]);

            return;
        }

        // Match
        if ($bloc === null) {
            $r['blocs'][] = ['titre' => 'Poule A', 'type' => 'groupes', 'poule' => 'Poule A', 'matchs' => []];
            $bloc = array_key_last($r['blocs']);
            $r['avertissements'][$n] = 'Match sans titre au-dessus : rangé en « Poule A ».';
        }
        [$affiche, $quand] = array_pad(array_map('trim', explode('|', $ligne, 2)), 2, null);
        $re = '/^(.+?)\s+(\d{1,2}|\?)\s*-\s*(\d{1,2}|\?)\s+(.+?)(?:\s*\((.+)\))?$/u';
        if (! preg_match($re, $affiche, $m)) {
            $this->erreur($r, $n, 'Match non compris : attendu « Équipe 1 2-1 Équipe 2 | 12/08/2025 16:00 ».');
            $match = null;

            return;
        }
        $x = ['ligne' => $n, 'a' => $this->nom($m[1]), 'b' => $this->nom($m[4]),
            'sd' => $m[2] === '?' ? null : (int) $m[2], 'se' => $m[3] === '?' ? null : (int) $m[3],
            'td' => null, 'te' => null, 'forfait' => null, 'date' => null, 'buts' => null, 'cartons' => null];
        if (($m[2] === '?') !== ($m[3] === '?')) {
            $this->erreur($r, $n, 'Score à moitié connu : écrivez les deux buts, ou « ?-? ».');
        }
        if ($x['a'] === $x['b']) {
            $this->erreur($r, $n, 'Une équipe ne peut pas jouer contre elle-même.');
        }
        if (! empty($m[5])) {
            $note = trim($m[5]);
            if (preg_match('/^(\d{1,2})\s*-\s*(\d{1,2})\s*(?:tab|t\.a\.b\.?|pen\w*|tirs au but)$/iu', $note, $t)) {
                [$x['td'], $x['te']] = [(int) $t[1], (int) $t[2]];
                if ($x['sd'] !== $x['se'] || $x['td'] === $x['te']) {
                    $this->erreur($r, $n, 'Tirs au but : seulement après un match nul, et avec un vainqueur.');
                }
            } elseif (preg_match('/^forfait\s+(.+)$/iu', $note, $f)) {
                $qui = $this->nom($f[1]);
                $x['forfait'] = $this->cle($qui) === $this->cle($x['a']) ? 'domicile' : ($this->cle($qui) === $this->cle($x['b']) ? 'exterieur' : null);
                if (! $x['forfait']) {
                    $this->erreur($r, $n, 'Forfait : « (forfait '.$x['a'].') » ou « (forfait '.$x['b'].') ».');
                }
            } else {
                $this->erreur($r, $n, 'Parenthèse non comprise « ('.$note.') » : « (4-3 tab) » ou « (forfait Équipe) ».');
            }
        }
        if ($quand) {
            ($d = $this->dateHeure($quand)) ? $x['date'] = $d : $this->erreur($r, $n, 'Date non comprise « '.$quand.' » : JJ/MM/AAAA HH:MM.');
        }
        $r['blocs'][$bloc]['matchs'][] = $x;
        $match = array_key_last($r['blocs'][$bloc]['matchs']);
    }

    private function lireEvenements(array &$r, int $n, int $bloc, int $match, string $quoi, string $equipe, string $liste): void
    {
        $x = &$r['blocs'][$bloc]['matchs'][$match];
        $cote = $this->cle($equipe) === $this->cle($x['a']) ? 'a' : ($this->cle($equipe) === $this->cle($x['b']) ? 'b' : null);
        if (! $cote) {
            $this->erreur($r, $n, '« '.$equipe.' » ne joue pas ce match ('.$x['a'].' - '.$x['b'].').');

            return;
        }
        $cle = str_starts_with($quoi, 'but') ? 'buts' : 'cartons';
        $x[$cle] ??= [];
        $x[$cle.'Inconnus'][$cote] = false;
        foreach ($this->liste($liste, false) as $item) {
            if ($item === '?') {
                $x[$cle.'Inconnus'][$cote] = true;

                continue;
            }
            $type = 'normal';
            if (preg_match('/\((csc|contre son camp)\)|\bcsc\b/iu', $item)) {
                $type = 'csc';
            } elseif (preg_match('/\((?:penalty|pen|sp|penalt\w*)\)|\bpenalty\b/iu', $item)) {
                $type = 'penalty';
            }
            $carton = null;
            if ($cle === 'cartons') {
                $plat = Str::lower(Str::ascii($item));
                $carton = str_contains($plat, '2e jaune') || str_contains($plat, 'jaune_rouge') || str_contains($plat, 'deuxieme jaune') ? 'jaune_rouge'
                    : (str_contains($plat, 'rouge') ? 'rouge' : (str_contains($plat, 'jaune') ? 'jaune' : null));
                if (! $carton) {
                    $this->erreur($r, $n, 'Carton de « '.$item.' » : précisez jaune, 2e jaune ou rouge.');

                    continue;
                }
            }
            preg_match_all("/\b(\d{1,3})\s*(?:'|’|e\b|min\b|mn\b)/u", $item, $minutes);
            $fois = preg_match('/\bx\s*(\d)\b|\((\d)\)/iu', $item, $mult) ? (int) ($mult[1] ?: $mult[2]) : 1;
            $nomJoueur = trim(preg_replace([
                '/\((?:csc|contre son camp|penalty|pen|sp|penalt\w*|\d)\)/iu', "/\b\d{1,3}\s*(?:'|’|e\b|min\b|mn\b)/u", '/\bx\s*\d\b/iu',
                '/\b(?:2e jaune|deuxieme jaune|deuxième jaune|jaune_rouge|jaune|rouge)\b/iu', '/\b(?:csc|penalty)\b/iu', '/\s+/u',
            ], ['', '', '', '', '', ' '], $item), " ,-'");
            if ($nomJoueur === '' || ! preg_match('/\p{L}{2}/u', $nomJoueur)) {
                $this->erreur($r, $n, 'Nom de joueur manquant dans « '.$item.' ».');

                continue;
            }
            $mins = array_map('intval', $minutes[1]);
            $total = max($fois, count($mins));
            for ($k = 0; $k < $total; $k++) {
                $minute = $mins[$k] ?? null;
                if ($minute !== null && ($minute < 1 || $minute > 150)) {
                    $this->erreur($r, $n, 'Minute impossible : '.$minute.'.');
                    $minute = null;
                }
                $x[$cle][] = ['cote' => $cote, 'joueur' => $nomJoueur, 'minute' => $minute, 'type' => $cle === 'buts' ? $type : $carton, 'ligne' => $n];
            }
        }
    }

    /** Contrôles d'ensemble : buts / score, équipes connues, poules cohérentes. */
    private function verifier(array &$r): void
    {
        $declarees = collect($r['poules'])->flatten()->merge($r['sansPoule'])->map(fn ($e) => $this->cle($e));
        $vues = [];
        $nbMatchs = 0;
        $complets = 0;
        $aCompleter = 0;
        foreach ($r['blocs'] as $b) {
            if ($b['poule'] && $r['poules'] && ! isset($r['poules'][$b['poule']])) {
                $r['avertissements'][$b['matchs'][0]['ligne'] ?? 0] = $b['poule'].' : absente de la section ÉQUIPES (elle sera créée).';
            }
            foreach ($b['matchs'] as $x) {
                $nbMatchs++;
                foreach (['a', 'b'] as $c) {
                    $vues[$this->cle($x[$c])] = $x[$c];
                    if ($b['poule'] && ($p = $this->pouleDe($r, $x[$c])) && $p !== $b['poule']) {
                        $this->erreur($r, $x['ligne'], '« '.$x[$c].' » est dans la '.$p.', pas dans la '.$b['poule'].'.');
                    }
                }
                if ($x['sd'] === null) {
                    continue;
                }
                if ($b['type'] && $b['type'] !== 'groupes' && $x['sd'] === $x['se'] && $x['td'] === null && ! $x['forfait']) {
                    $r['avertissements'][$x['ligne']] = 'Match nul en '.$b['titre'].' sans tirs au but : vainqueur inconnu.';
                }
                if ($x['forfait']) {
                    $complets++;

                    continue;
                }
                $pour = ['a' => 0, 'b' => 0];
                foreach ($x['buts'] ?? [] as $but) {
                    $pour[$but['cote']]++;
                }
                foreach (['a' => 'sd', 'b' => 'se'] as $c => $s) {
                    if ($pour[$c] > $x[$s]) {
                        $this->erreur($r, $x['ligne'], $x[$c].' : '.$pour[$c].' buteur(s) pour '.$x[$s].' but(s) marqué(s).');
                    }
                }
                $pour['a'] === $x['sd'] && $pour['b'] === $x['se'] ? $complets++ : $aCompleter++;
            }
        }
        if ($declarees->isNotEmpty()) {
            foreach ($vues as $cle => $nom) {
                if (! $declarees->contains($cle)) {
                    $r['avertissements'][] = '« '.$nom.' » joue un match mais n’est pas dans la section ÉQUIPES : vérifiez l’orthographe (elle sera créée).';
                }
            }
        }
        foreach ($r['joueurs'] as $equipe => $liste) {
            if (! isset($vues[$this->cle($equipe)]) && ! $declarees->contains($this->cle($equipe))) {
                $this->erreur($r, $liste[0]['ligne'], 'Effectif de « '.$equipe.' » : cette équipe n’existe pas dans la fiche.');
            }
        }
        if (empty($r['tournoi']['nom'])) {
            $r['manque'][] = 'nom';
        }
        if (empty($r['tournoi']['date_debut'])) {
            $r['manque'][] = 'date_debut';
        }
        ksort($r['erreurs']);
        $r['stats'] = ['poules' => count($r['poules']), 'equipes' => collect($r['poules'])->flatten()->merge($r['sansPoule'])->merge(array_values($vues))->map(fn ($e) => $this->cle($e))->unique()->count(),
            'joueurs' => collect($r['joueurs'])->flatten(1)->count(), 'matchs' => $nbMatchs, 'complets' => $complets, 'aCompleter' => $aCompleter,
            'buts' => collect($r['blocs'])->flatMap(fn ($b) => $b['matchs'])->sum(fn ($x) => count($x['buts'] ?? [])),
            'sansScore' => collect($r['blocs'])->flatMap(fn ($b) => $b['matchs'])->whereNull('sd')->count()];
    }

    // ── Import ──────────────────────────────────────────────────

    /**
     * Crée l'édition (ou complète $t) à partir d'une analyse sans erreur. Retourne l'édition.
     *
     * @throws \InvalidArgumentException si l'analyse contient des erreurs, ou s'il manque le nom ou la date d'une nouvelle édition
     */
    public function importer(array $a, ?Tournoi $t = null): Tournoi
    {
        if ($a['erreurs']) {
            throw new \InvalidArgumentException('La fiche contient '.count($a['erreurs']).' erreur(s) à corriger avant l’import.');
        }
        if (! $t && ! empty($a['manque'])) {
            throw new \InvalidArgumentException('Pour créer une édition, la fiche doit donner son nom et sa date de début (section TOURNOI).');
        }
        abort_if($t && ! $t->est_archive, 403);

        return DB::transaction(function () use ($a, $t) {
            $info = $a['tournoi'];
            $ville = ! empty($info['ville']) ? Ville::firstOrCreate(['cle' => Ville::cle($info['ville'])], ['nom' => $info['ville']]) : null;
            $mondialito = empty($info['organisateur']) || Str::contains(Str::lower(Str::ascii($info['organisateur'])), 'mondialito');
            if (! $t) {
                $t = $this->archive->creer(['nom' => $info['nom'], 'date_debut' => $info['date_debut'], 'date_fin' => $info['date_fin'] ?? $info['date_debut'],
                    'ville_id' => $ville?->id, 'numero_edition' => $info['numero_edition'] ?? null, 'format_competition' => $info['format_competition'] ?? 'poules']);
            }
            $t->forceFill(array_filter([
                'nom' => $info['nom'] ?? null, 'numero_edition' => $info['numero_edition'] ?? null, 'ville_id' => $ville?->id,
                'date_debut' => $info['date_debut'] ?? null, 'date_fin' => $info['date_fin'] ?? null,
                'format_competition' => $info['format_competition'] ?? null, 'nbr_equipe_qualifie_poule' => $info['nbr_equipe_qualifie_poule'] ?? null,
            ], fn ($v) => $v !== null) + ['est_mondialito' => $mondialito, 'organisateur' => $mondialito ? null : $info['organisateur']])->save();

            foreach ($a['poules'] as $poule => $equipes) {
                $p = $this->archive->poule($t, $poule);
                foreach ($equipes as $e) {
                    $this->archive->equipe($t, $e, $p);
                }
            }
            foreach ($a['sansPoule'] as $e) {
                $this->archive->equipe($t, $e);
            }
            foreach ($a['joueurs'] as $equipe => $liste) {
                $eq = $this->archive->equipe($t, $equipe);
                foreach ($liste as $j) {
                    $joueur = $this->archive->joueur($eq, $j['nom']);
                    if ($j['numero'] !== null && (int) $joueur->dorsard !== $j['numero']) {
                        $joueur->forceFill(['dorsard' => $j['numero']])->save();
                    }
                }
            }
            foreach ($a['blocs'] as $b) {
                $poule = $b['poule'] ? $this->archive->poule($t, $b['poule']) : null;
                foreach ($b['matchs'] as $x) {
                    $ea = $this->archive->equipe($t, $x['a'], $poule);
                    $eb = $this->archive->equipe($t, $x['b'], $poule);
                    $f = $this->archive->match($t, ['phase' => $b['type'], 'poule_id' => $poule?->id, 'equipe_domicile_id' => $ea->id, 'equipe_exterieur_id' => $eb->id,
                        'score_domicile' => $x['sd'], 'score_exterieur' => $x['se'], 'tab_domicile' => $x['td'], 'tab_exterieur' => $x['te'], 'date' => $x['date']]);
                    // Le match existant peut avoir été enregistré dans l'autre sens : les côtés suivent la base
                    $inverse = (int) $f->equipe_domicile_id === (int) $eb->id;
                    $equipeDe = fn (string $cote) => ($cote === 'a') !== $inverse ? $f->equipe_domicile_id : $f->equipe_exterieur_id;
                    if ($x['forfait']) {
                        $qui = ($x['forfait'] === 'domicile') !== $inverse ? 'domicile' : 'exterieur';
                        Fixture::whereKey($f->id)->update(['forfait' => $qui]);
                    }
                    // Buts et cartons : seulement s'ils sont dans la fiche (sinon ceux déjà saisis à la main sont gardés)
                    if ($x['buts'] !== null || $x['cartons'] !== null) {
                        $buts = collect($x['buts'] ?? [])->map(fn ($v) => ['equipe_id' => $equipeDe($v['cote']), 'joueur' => $v['joueur'], 'minute' => $v['minute'], 'type' => $v['type']])->all();
                        $cartons = collect($x['cartons'] ?? [])->map(fn ($v) => ['equipe_id' => $equipeDe($v['cote']), 'joueur' => $v['joueur'], 'minute' => $v['minute'], 'type' => $v['type']])->all();
                        if ($x['buts'] === null) {
                            $buts = $f->buts()->with('joueur')->get()->map(fn ($v) => ['equipe_id' => ($v->type?->value ?? $v->type) === 'csc'
                                ? ($v->equipe_id === $f->equipe_domicile_id ? $f->equipe_exterieur_id : $f->equipe_domicile_id) : $v->equipe_id,
                                'joueur' => trim($v->joueur?->prenom.' '.$v->joueur?->nom), 'minute' => $v->minute, 'type' => $v->type?->value ?? $v->type])->all();
                        }
                        if ($x['cartons'] === null) {
                            $cartons = $f->cartons()->with('joueur')->get()->map(fn ($v) => ['equipe_id' => $v->equipe_id, 'joueur' => trim($v->joueur?->prenom.' '.$v->joueur?->nom),
                                'minute' => $v->minute, 'type' => $v->type?->value ?? $v->type])->all();
                        }
                        $this->archive->evenements($f, $buts, $cartons);
                    }
                }
            }
            $this->archive->finaliser($t);

            return $t->fresh();
        });
    }

    // ── Export ──────────────────────────────────────────────────

    /**
     * Écrit la fiche d'une édition existante, au même format : à télécharger, compléter (ou faire compléter par une IA)
     * puis réimporter. Les informations manquantes sont listées dans « À VÉRIFIER ».
     */
    public function exporter(Tournoi $t): string
    {
        $t->loadMissing('ville');
        $jour = fn ($d) => $d?->format('d/m/Y');
        $o = ['# Fiche tournoi exportée de Mondialito Sports le '.now()->format('d/m/Y à H:i').' — modèle version 1', '',
            '=== TOURNOI ===',
            'Nom : '.$t->nom,
            'Édition : '.($t->numero_edition ?: '?'),
            'Organisateur : '.$t->organise_par,
            'Ville : '.($t->ville?->nom ?? '?'),
            'Début : '.($jour($t->date_debut) ?? '?'),
            'Fin : '.($jour($t->date_fin) ?? '?'),
            'Format : '.($t->format_competition === 'elimination' ? 'elimination' : 'poules'),
            'Qualifiés par poule : '.($t->nbr_equipe_qualifie_poule ?: '?'), '', '=== ÉQUIPES ==='];
        $equipes = Equipe::where('tournoi_id', $t->id)->with(['poule', 'joueurs' => fn ($q) => $q->orderBy('nom')])->orderBy('nom')->get();
        foreach ($equipes->whereNotNull('poule_id')->groupBy(fn ($e) => $e->poule?->nom)->sortKeys() as $poule => $liste) {
            $o[] = $poule.' : '.$liste->pluck('nom')->implode(', ');
        }
        if (($sans = $equipes->whereNull('poule_id'))->isNotEmpty()) {
            $o[] = 'Phase finale seulement : '.$sans->pluck('nom')->implode(', ');
        }
        $o[] = '';
        $o[] = '=== JOUEURS ===';
        foreach ($equipes->filter(fn ($e) => $e->joueurs->isNotEmpty()) as $e) {
            $o[] = $e->nom.' : '.$e->joueurs->map(fn ($j) => trim($j->prenom.' '.$j->nom).($j->dorsard ? ' ('.$j->dorsard.')' : ''))->implode(', ');
        }
        $o[] = '';
        $o[] = '=== MATCHS ===';
        $questions = [];
        $matchs = Fixture::with(['equipeDomicile', 'equipeExterieur', 'phase', 'poule', 'buts.joueur', 'cartons.joueur'])->where('tournoi_id', $t->id)->get();
        $groupes = $matchs->sortBy(fn ($f) => [$f->phase?->ordre ?? 0, $f->poule?->nom ?? '', $f->date_planifie?->timestamp ?? PHP_INT_MAX, $f->id])
            ->groupBy(fn ($f) => $f->poule?->nom ?? (self::TITRES[$f->phase?->type?->value ?? $f->phase?->type] ?? $f->phase?->nom ?? 'Poule A'));
        foreach ($groupes as $titre => $liste) {
            $o[] = '';
            $o[] = '['.$titre.']';
            foreach ($liste as $f) {
                $a = $f->equipeDomicile?->nom;
                $b = $f->equipeExterieur?->nom;
                if (! $a || ! $b) {
                    $questions[] = $titre.' : un match dont les équipes ne sont pas encore connues n’est pas exporté.';

                    continue;
                }
                $connu = $f->score_domicile !== null && $f->score_exterieur !== null;
                $note = $f->forfait && in_array($f->forfait, ['domicile', 'exterieur'], true) ? ' (forfait '.($f->forfait === 'domicile' ? $a : $b).')'
                    : ($f->tab_domicile !== null && $f->tab_exterieur !== null ? ' ('.$f->tab_domicile.'-'.$f->tab_exterieur.' tab)' : '');
                $date = $f->date_planifie ? ' | '.$f->date_planifie->format('d/m/Y').($f->date_planifie->format('H:i') !== '00:00' ? ' '.$f->date_planifie->format('H:i') : '') : '';
                $o[] = $a.' '.($connu ? $f->score_domicile.'-'.$f->score_exterieur : '?-?').' '.$b.$note.$date;
                if (! $connu) {
                    $questions[] = 'Score de '.$a.' - '.$b.' ('.$titre.') inconnu.';

                    continue;
                }
                foreach ([[$f->equipe_domicile_id, $a, (int) $f->score_domicile], [$f->equipe_exterieur_id, $b, (int) $f->score_exterieur]] as [$id, $nom, $score]) {
                    // Buts comptés pour cette équipe (contre son camp : marqué par un joueur adverse)
                    $buts = $f->buts->filter(fn ($x) => (((int) $x->equipe_id === (int) $id) xor (($x->type?->value ?? $x->type) === 'csc')));
                    $items = $buts->sortBy('minute')->map(fn ($x) => trim($x->joueur?->prenom.' '.$x->joueur?->nom)
                        .(($x->type?->value ?? $x->type) === 'csc' ? ' (csc)' : '').($x->minute ? ' '.$x->minute."'" : '')
                        .(($x->type?->value ?? $x->type) === 'penalty' ? ' (penalty)' : ''))->values();
                    if (! $f->forfait && $buts->count() < $score) {
                        $items->push('?');
                        $questions[] = $nom.' : '.($score - $buts->count()).' buteur(s) inconnu(s) contre '.($nom === $a ? $b : $a).' ('.$titre.').';
                    }
                    if ($items->isNotEmpty()) {
                        $o[] = '    Buts '.$nom.' : '.$items->implode(', ');
                    }
                    $cartons = $f->cartons->where('equipe_id', $id)->sortBy('minute');
                    if ($cartons->isNotEmpty()) {
                        $o[] = '    Cartons '.$nom.' : '.$cartons->map(fn ($c) => trim($c->joueur?->prenom.' '.$c->joueur?->nom).' '
                            .['jaune' => 'jaune', 'jaune_rouge' => '2e jaune', 'rouge' => 'rouge'][$c->type?->value ?? $c->type] .($c->minute ? ' '.$c->minute."'" : ''))->implode(', ');
                    }
                }
            }
        }
        $o[] = '';
        $o[] = '=== À VÉRIFIER ===';
        foreach ($questions as $q) {
            $o[] = '- '.$q;
        }
        if (! $questions) {
            $o[] = '# Rien à vérifier : la fiche est complète.';
        }

        return implode("\n", $o)."\n";
    }

    // ── Outils ──────────────────────────────────────────────────

    /** Ajoute une erreur à la ligne $n (plusieurs erreurs sur une même ligne sont gardées). */
    private function erreur(array &$r, int $n, string $message): void
    {
        $r['erreurs'][$n] = isset($r['erreurs'][$n]) && ! str_contains($r['erreurs'][$n], $message) ? $r['erreurs'][$n].' · '.$message : $message;
    }

    /** @return array<int, string> */
    private function liste(string $texte, bool $noms = true): array
    {
        return collect(preg_split('/\s*[,;]\s*/u', trim($texte)))->map(fn ($e) => $noms ? $this->nom($e) : trim($e))->filter(fn ($e) => $e !== '')->values()->all();
    }

    private function nom(string $nom): string
    {
        return Str::limit(trim(preg_replace('/\s+/u', ' ', $nom), " .\t"), 80, '');
    }

    private function cle(string $nom): string
    {
        return EffectifService::normaliser($nom);
    }

    private function pouleDe(array $r, string $equipe): ?string
    {
        foreach ($r['poules'] as $p => $liste) {
            if (in_array($this->cle($equipe), array_map(fn ($e) => $this->cle($e), $liste), true)) {
                return $p;
            }
        }

        return null;
    }

    private function date(string $v): ?string
    {
        if (! preg_match('/^(\d{1,2})[\/.\-](\d{1,2})[\/.\-](\d{4})$/', trim($v), $m) || ! checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
            return null;
        }

        return Carbon::create((int) $m[3], (int) $m[2], (int) $m[1])->toDateString();
    }

    private function dateHeure(string $v): ?string
    {
        if (! preg_match('/^(\d{1,2}[\/.\-]\d{1,2}[\/.\-]\d{4})(?:\s+(?:à\s+)?([01]?\d|2[0-3])\s*[:hH]\s*([0-5]\d)?)?$/u', trim($v), $m) || ! ($d = $this->date($m[1]))) {
            return null;
        }

        return isset($m[2]) && $m[2] !== '' ? $d.' '.sprintf('%02d:%02d', (int) $m[2], (int) ($m[3] ?? 0)).':00' : $d;
    }
}
