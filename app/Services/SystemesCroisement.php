<?php

namespace App\Services;

use App\Enums\SystemeCroisement;
use App\Models\Classement;
use App\Models\Qualification;
use App\Models\Tournoi;

/**
 * Duels du premier tour du tableau final selon le système d'affrontement du tournoi.
 *
 * Travaille sur des « places » abstraites, pour servir à la fois aux vrais qualifiés (administration)
 * et au schéma du tournoi (« 1er A », « 2e B », « Repêché 1 ») :
 *   ['id' => identifiant, 'poule' => clé de poule ou null, 'ordrePoule' => 0, 1, 2…, 'rang' => rang dans la poule, 'cle' => [points, diff, buts]]
 *
 * Retourne les duels dans l'ordre du tableau : les vainqueurs des duels 1 et 2 se rencontrent au tour suivant, puis 3 et 4…
 * Sauf en mode libre, deux équipes de la même poule ne s'affrontent jamais au premier tour (quand c'est possible).
 */
class SystemesCroisement
{
    /** Qualifiés réels d'un tournoi, avec leurs statistiques de poule (moyenne par match). */
    public function places(Tournoi $t): array
    {
        $qualifs = Qualification::where('tournoi_id', $t->id)->with('poule')->get();
        $stats = Classement::where('tournoi_id', $t->id)->get()->keyBy('equipe_id');
        $ordre = $t->poules()->orderBy('nom')->pluck('id')->flip();

        return $qualifs->map(function ($q) use ($stats, $ordre) {
            $c = $stats->get($q->equipe_id);
            $j = max(1, (int) $c?->joue);

            return [
                'id' => (int) $q->equipe_id,
                'poule' => $q->poule_id,
                'ordrePoule' => (int) ($ordre[$q->poule_id] ?? 99),
                'rang' => (int) ($q->rang ?? 9),
                'cle' => [round(($c?->points ?? 0) / $j, 3), round(($c?->difference_but ?? 0) / $j, 3), round(($c?->but_marque ?? 0) / $j, 3)],
            ];
        })->values()->all();
    }

    /** @return array<int, array{0: mixed, 1: mixed}> duels [id, id] dans l'ordre du tableau */
    public function paires(SystemeCroisement $s, array $places, ?int $graine = null): array
    {
        if (count($places) < 2 || in_array($s, [SystemeCroisement::Libre, SystemeCroisement::Personnalise], true)) {
            return [];
        }
        if ($graine !== null) {
            mt_srand($graine);
        }

        $duels = match ($s) {
            SystemeCroisement::Rotation => $this->parPoules($places, fn (int $i, int $k) => [[$i, ($i + 1) % $k]], false),
            SystemeCroisement::Jumelees => $this->parPoules($places, fn (int $i, int $k) => $i % 2 === 0 && $i + 1 < $k ? [[$i, $i + 1], [$i + 1, $i]] : [], true),
            SystemeCroisement::Miroir => $this->parPoules($places, fn (int $i, int $k) => $i < intdiv($k, 2) ? [[$i, $k - 1 - $i], [$k - 1 - $i, $i]] : [], true),
            SystemeCroisement::Classement => $this->extremes($this->trierGeneral($places)),
            SystemeCroisement::Protege => $this->protege($this->trierTetes($places)),
            SystemeCroisement::TetesDeSerie => $this->tetesDeSerie($places),
            SystemeCroisement::Tirage => $this->tirage($places),
        };
        if ($graine !== null) {
            mt_srand();
        }

        return array_map(fn ($d) => [$d[0]['id'], $d[1]['id']], $this->separerPoules($duels));
    }

    // ── Classements ────────────────────────────────────────────

    /** Tous ensemble : points, différence, buts (moyennes), puis rang dans la poule. */
    private function trierGeneral(array $p): array
    {
        usort($p, fn ($a, $b) => [$b['cle'], $a['rang'], $a['ordrePoule']] <=> [$a['cle'], $b['rang'], $b['ordrePoule']]);

        return $p;
    }

    /** Têtes de série : d'abord le rang dans la poule (les 1ers), puis les statistiques. */
    private function trierTetes(array $p): array
    {
        usort($p, fn ($a, $b) => [$a['rang'], $b['cle'], $a['ordrePoule']] <=> [$b['rang'], $a['cle'], $b['ordrePoule']]);

        return $p;
    }

    /** Le meilleur contre le moins bon, le 2e contre l'avant-dernier… */
    private function extremes(array $tries): array
    {
        $n = count($tries);
        $d = [];
        for ($i = 0; $i < intdiv($n, 2); $i++) {
            $d[] = [$tries[$i], $tries[$n - 1 - $i]];
        }

        return $d;
    }

    /** Ordre des têtes de série dans un tableau de n places (1, n, n/2, n/2+1…) : 1 et 2 ne se croisent qu'en finale. */
    public static function ordreProtege(int $n): array
    {
        $ordre = [1];
        while (count($ordre) < $n) {
            $taille = 2 * count($ordre);
            $suivant = [];
            foreach ($ordre as $x) {
                $suivant[] = $x;
                $suivant[] = $taille + 1 - $x;
            }
            $ordre = $suivant;
        }

        return $ordre;
    }

    private function protege(array $tries): array
    {
        $n = count($tries);
        $taille = 1;
        while ($taille < $n) {
            $taille *= 2;
        }
        $positions = array_values(array_filter(self::ordreProtege($taille), fn ($x) => $x <= $n));
        $d = [];
        for ($i = 0; $i + 1 < count($positions); $i += 2) {
            $d[] = [$tries[$positions[$i] - 1], $tries[$positions[$i + 1] - 1]];
        }

        return $d;
    }

    // ── Systèmes par poules ────────────────────────────────────

    /**
     * $regle(i, k) donne pour la poule i les couples [poule du 1er, poule du 2e].
     * $moities : les duels « retour » (1er B contre 2e A) vont dans l'autre moitié du tableau.
     * Les places non appariées (repêchés, poule sans partenaire, 3es…) sont ajoutées : les mieux classées contre les moins bien classées.
     */
    private function parPoules(array $p, callable $regle, bool $moities): array
    {
        $poules = collect($p)->whereNotNull('poule')->sortBy('ordrePoule')->pluck('poule')->unique()->values()->all();
        $k = count($poules);
        $chercher = fn ($poule, $rang) => collect($p)->first(fn ($x) => $x['poule'] === $poule && $x['rang'] === $rang);

        $aller = $retour = [];
        $pris = [];
        if ($k >= 2) {
            for ($i = 0; $i < $k; $i++) {
                foreach ($regle($i, $k) as $n => [$pi, $pj]) {
                    $a = $chercher($poules[$pi], 1);
                    $b = $chercher($poules[$pj], 2);
                    if (! $a || ! $b || isset($pris[$this->cle($a)]) || isset($pris[$this->cle($b)])) {
                        continue;
                    }
                    $pris[$this->cle($a)] = $pris[$this->cle($b)] = true;
                    if ($moities && $n === 1) {
                        $retour[] = [$a, $b];
                    } else {
                        $aller[] = [$a, $b];
                    }
                }
            }
        }
        $reste = array_values(array_filter($p, fn ($x) => ! isset($pris[$this->cle($x)])));
        $restants = $this->extremes($this->trierTetes($reste));

        // Équilibrer : les duels restants complètent la moitié la plus courte
        foreach ($restants as $d) {
            if ($moities && count($retour) < count($aller)) {
                $retour[] = $d;
            } else {
                $aller[] = $d;
            }
        }

        return array_merge($aller, $retour);
    }

    // ── Tirages ────────────────────────────────────────────────

    private function melanger(array $x): array
    {
        for ($i = count($x) - 1; $i > 0; $i--) {
            $j = mt_rand(0, $i);
            [$x[$i], $x[$j]] = [$x[$j], $x[$i]];
        }

        return $x;
    }

    private function tirage(array $p): array
    {
        $m = $this->melanger($p);
        $d = [];
        for ($i = 0; $i + 1 < count($m); $i += 2) {
            $d[] = [$m[$i], $m[$i + 1]];
        }

        return $d;
    }

    private function tetesDeSerie(array $p): array
    {
        $tries = $this->trierTetes($p);
        $moitie = intdiv(count($tries), 2);
        $tetes = array_slice($tries, 0, $moitie);   // les 1ers de poule d'abord
        $autres = $this->melanger(array_slice($tries, $moitie));

        $d = [];
        foreach ($tetes as $t) {
            $idx = array_key_first(array_filter($autres, fn ($a) => $a['poule'] === null || $a['poule'] !== $t['poule'])) ?? array_key_first($autres);
            $d[] = [$t, $autres[$idx]];
            unset($autres[$idx]);
        }

        // Têtes de série placées comme dans un tableau protégé
        $positions = array_values(array_filter(self::ordreProtege(2 * count($d)), fn ($x) => $x <= count($d)));

        return array_map(fn ($pos) => $d[$pos - 1], $positions);
    }

    // ── Jamais la même poule au premier tour ───────────────────

    private function cle(array $x): string
    {
        return (string) $x['id'];
    }

    private function memePoule(array $a, array $b): bool
    {
        return $a['poule'] !== null && $a['poule'] === $b['poule'];
    }

    /** Échange l'adversaire avec le duel le plus proche possible quand deux équipes de la même poule se retrouvent. */
    private function separerPoules(array $d): array
    {
        $n = count($d);
        for ($i = 0; $i < $n; $i++) {
            if (! $this->memePoule($d[$i][0], $d[$i][1])) {
                continue;
            }
            $voisins = range(0, $n - 1);
            usort($voisins, fn ($x, $y) => abs($x - $i) <=> abs($y - $i));
            foreach ($voisins as $k) {
                if ($k === $i) {
                    continue;
                }
                [$a, $b] = $d[$i];
                [$c, $e] = $d[$k];
                if (! $this->memePoule($a, $e) && ! $this->memePoule($c, $b)) {
                    [$d[$i][1], $d[$k][1]] = [$e, $b];
                    break;
                }
            }
        }

        return $d;
    }
}
