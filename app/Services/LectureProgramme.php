<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Traduit le texte d'une affiche de programme ou de résultats (lu par OCR ou extrait d'un PDF, dans le navigateur)
 * en lignes de « saisie rapide » : titres entre crochets, puis « Équipe 1 2-1 Équipe 2 » ou « Équipe 1 vs Équipe 2 ».
 *
 * Aucun service d'IA : de simples règles. L'administrateur relit toujours le résultat avant d'enregistrer.
 * - Titres reconnus : Poule / Groupe A…, Huitièmes, Quarts, Demi-finales, 3e place / petite finale, Finale, Barrage.
 * - Matchs : « A 2-1 B », « A 2 : 1 B », « A vs B », « A contre B », « A - B », « A x B ».
 * - Dates (12/05/2025, samedi 12 mai…) et heures (16h, 16h30, 16:30) reprises sur les matchs qui suivent.
 * - Poule qui liste seulement ses équipes : tous les matchs de la poule sont proposés (chacun contre chacun).
 */
class LectureProgramme
{
    private const MOIS = ['janvier' => 1, 'janv' => 1, 'fevrier' => 2, 'fevr' => 2, 'fev' => 2, 'mars' => 3, 'avril' => 4, 'avr' => 4,
        'mai' => 5, 'juin' => 6, 'juillet' => 7, 'juil' => 7, 'aout' => 8, 'septembre' => 9, 'sept' => 9, 'octobre' => 10, 'oct' => 10,
        'novembre' => 11, 'nov' => 11, 'decembre' => 12, 'dec' => 12];

    private const PHASES = [
        '/seizi/' => 'Seizièmes de finale', '/huiti|8e de finale|8emes?/' => 'Huitièmes de finale', '/quart/' => 'Quarts de finale',
        '/demi|1\/2/' => 'Demi-finales', '/petite finale|3e place|3eme place|troisieme place|match de classement/' => '3e place',
        '/barrage/' => 'Barrage', '/finale/' => 'Finale',
    ];

    /** Mots qui ne sont jamais des noms d'équipes (en-têtes d'affiche, lieux, horaires). */
    private const BRUIT = ['programme', 'resultats', 'resultat', 'calendrier', 'stade', 'terrain', 'entree', 'heure', 'date', 'match', 'matchs',
        'journee', 'tournoi', 'equipes', 'equipe', 'pts', 'points', 'classement', 'contact', 'infos', 'organise', 'presente'];

    /** Mots qui, n'importe où dans un « nom », montrent que ce n'est pas une équipe (prix, contact…). */
    private const INTERDITS = ['entree', 'contact', 'tel', 'prix', 'fcfa', 'cfa', 'inscription', 'inscriptions', 'heure', 'billet', 'billets', 'www', 'com'];

    /** Petits mots laissés en minuscules dans un nom remis en forme. */
    private const PARTICULES = ['de', 'du', 'des', 'la', 'le', 'les', 'et', 'd', 'l'];

    /** @param  int|null  $annee  année à retenir quand l'affiche donne une date sans année */
    public function versSaisie(string $texte, ?int $annee = null): string
    {
        $annee ??= (int) now()->year;
        $blocs = [];           // [titre, matchs[], equipes[]]
        $courant = null;
        $jour = null;          // Y-m-d
        $heure = null;         // H:i

        foreach (preg_split('/\R/u', $texte) as $brute) {
            $ligne = $this->nettoyer($brute);
            if ($ligne === '') {
                continue;
            }
            $plat = Str::lower(Str::ascii($ligne));

            // Date seule ou en tête de ligne (« Samedi 12 avril 2025 », « 12/04/2025 »)
            if ($d = $this->date($plat, $annee)) {
                $jour = $d;
                $heure = null;
            }
            $h = $this->heure($plat);

            // Titre de poule (éventuellement suivi de la liste de ses équipes)
            if (preg_match('/^(?:poule|groupe|group)\s*[:\-]?\s*([a-h]|[1-8])\b\s*[:\-]?\s*(.*)$/iu', $ligne, $m)) {
                $courant = $this->bloc($blocs, 'Poule '.mb_strtoupper($m[1]));
                foreach ($this->listeEquipes($m[2]) as $e) {
                    $blocs[$courant]['equipes'][] = $e;
                }

                continue;
            }
            $match = $this->match($ligne);

            // Titre de phase finale (ligne courte, sans match)
            if (! $match && mb_strlen($ligne) <= 40 && ($phase = $this->phase($plat))) {
                $courant = $this->bloc($blocs, $phase);

                continue;
            }

            if ($match) {
                $courant ??= $this->bloc($blocs, 'Poule A');
                $quand = $jour ? Carbon::parse($jour)->format('d/m/Y').(($h ?? $heure) ? ' '.($h ?? $heure) : '') : null;
                $blocs[$courant]['matchs'][] = $match.($quand ? ' | '.$quand : '');

                continue;
            }
            if ($h && ! $this->date($plat, $annee) && mb_strlen($ligne) <= 12) {
                $heure = $h;   // heure seule sur sa ligne : vaut pour le match suivant

                continue;
            }

            // Ligne simple dans une poule : un nom d'équipe (liste de la poule)
            if ($courant !== null && str_starts_with($blocs[$courant]['titre'], 'Poule')) {
                foreach ($this->listeEquipes($ligne) as $e) {
                    $blocs[$courant]['equipes'][] = $e;
                }
            }
        }

        $lignes = [];
        foreach ($blocs as $b) {
            $matchs = $b['matchs'];
            $equipes = array_values(array_unique($b['equipes']));
            if (! $matchs && count($equipes) >= 2 && count($equipes) <= 8) {
                // Poule donnée par sa liste d'équipes : chacun contre chacun
                foreach ($equipes as $i => $a) {
                    foreach (array_slice($equipes, $i + 1) as $c) {
                        $matchs[] = $a.' vs '.$c;
                    }
                }
            }
            if ($matchs) {
                $lignes[] = '['.$b['titre'].']';
                array_push($lignes, ...$matchs);
                $lignes[] = '';
            }
        }

        return trim(implode("\n", $lignes));
    }

    private function bloc(array &$blocs, string $titre): int
    {
        foreach ($blocs as $i => $b) {
            if ($b['titre'] === $titre) {
                return $i;
            }
        }
        $blocs[] = ['titre' => $titre, 'matchs' => [], 'equipes' => []];

        return array_key_last($blocs);
    }

    /** Corrige les confusions fréquentes de l'OCR et uniformise les séparateurs. */
    private function nettoyer(string $l): string
    {
        $l = str_replace(["\u{2013}", "\u{2014}", "\u{2212}", '|', '•', '·', '»', '«', '“', '”'], ['-', '-', '-', ' ', ' ', ' ', ' ', ' ', ' ', ' '], $l);
        $l = preg_replace('/\s+/u', ' ', $l);

        return trim($l, " \t.,;*_~=#");
    }

    private function phase(string $plat): ?string
    {
        foreach (self::PHASES as $re => $titre) {
            if (preg_match($re, $plat)) {
                return $titre;
            }
        }

        return null;
    }

    /** « A 2-1 B » ou « A vs B » (normalisé), ou null si la ligne n'est pas un match. */
    private function match(string $ligne): ?string
    {
        // Heure en début ou en fin de ligne : retirée du match (elle est lue à part)
        $l = trim(preg_replace('/^\d{1,2}\s*[hH:]\s*\d{0,2}\s*[-:]?\s+|\s+\d{1,2}\s*[hH:]\s*\d{0,2}$/u', '', $ligne));
        // Score mal lu par l'OCR autour du tiret : « 1 - O0 », « l-0 » → « 1 - 00 », « 1-0 » (O → 0, l / I → 1)
        $l = preg_replace_callback('/(?<=\s)([0-9OoIl]{1,2})(\s*[-:]\s*)([0-9OoIl]{1,2})(?=\s)/u', function ($m) {
            $chiffres = fn ($s) => strtr($s, ['O' => '0', 'o' => '0', 'I' => '1', 'l' => '1']);

            return preg_match('/\d/', $m[1].$m[3]) ? $chiffres($m[1]).$m[2].$chiffres($m[3]) : $m[0];
        }, ' '.$l.' ');
        $l = trim($l);
        $tab = '';
        if (preg_match('/\(?\s*(\d{1,2})\s*[-:]\s*(\d{1,2})\s*(?:tab|t\.a\.b\.?|pen\w*|tirs au but)\s*\)?\s*$/iu', $l, $t)) {
            $tab = ' ('.$t[1].'-'.$t[2].' tab)';
            $l = trim(substr($l, 0, -strlen($t[0])));
        }
        // Score : « Lions 2-1 Aigles », « Lions 2 : 1 Aigles », « Lions (2) - (1) Aigles »
        if (preg_match('/^(.+?)\s*\(?\s*\b(\d{1,2})\s*\)?\s*[-:]\s*\(?\s*(\d{1,2})\b\s*\)?\s*(.+)$/u', $l, $m)
            && ($a = $this->equipe($m[1])) && ($b = $this->equipe($m[4]))) {
            return $a.' '.(int) $m[2].'-'.(int) $m[3].' '.$b.$tab;
        }
        // Programme : « Lions vs Aigles », « Lions contre Aigles », « Lions - Aigles », « Lions x Aigles »
        if (preg_match('/^(.+?)\s+(?:vs\.?|v\/s|versus|contre|x|-)\s+(.+)$/iu', $l, $m) && ($a = $this->equipe($m[1])) && ($b = $this->equipe($m[2]))) {
            return $a.' vs '.$b;
        }

        return null;
    }

    /** Nom d'équipe propre, ou null si ce n'en est pas un. */
    private function equipe(string $nom): ?string
    {
        $nom = preg_replace('/^\s*(?:\d{1,2}\s*[.)\-]\s+|[\-–•*]\s*)/u', '', $nom);   // numérotation « 1. », puce
        $nom = trim(preg_replace('/[^\p{L}\p{N}\s\'’&.\-]/u', '', $nom), " .-'’");
        $nom = preg_replace('/\s+/u', ' ', $nom);
        if (mb_strlen($nom) < 2 || mb_strlen($nom) > 40 || ! preg_match('/\p{L}.*\p{L}/u', $nom) || preg_match('/^\d/u', $nom)) {
            return null;
        }
        $plat = Str::lower(Str::ascii($nom));
        if (in_array($plat, self::BRUIT, true) || $this->phase($plat) || array_intersect(preg_split('/[^a-z0-9]+/', $plat), self::INTERDITS)
            || preg_match('/\d\s*f\b/', $plat)) {
            return null;
        }
        // Tout en capitales (fréquent sur les affiches) : « LIONS DE COCODY » devient « Lions de Cocody », « AS » et « FC » restent
        if ($nom === mb_strtoupper($nom) && mb_strlen($nom) > 3) {
            $nom = collect(explode(' ', $nom))->map(function ($mot, $i) {
                $bas = mb_strtolower($mot);
                if ($i > 0 && in_array(Str::ascii($bas), self::PARTICULES, true)) {
                    return $bas;
                }

                return mb_strlen($mot) <= 3 ? $mot : mb_convert_case($bas, MB_CASE_TITLE);
            })->implode(' ');
        }

        return $nom;
    }

    /** @return array<int, string> */
    private function listeEquipes(string $texte): array
    {
        return collect(preg_split('/\s*[,;\/]\s*/u', $texte))->map(fn ($e) => $this->equipe($e))->filter()->values()->all();
    }

    private function date(string $plat, int $annee): ?string
    {
        try {
            if (preg_match('/\b(\d{1,2})[\/.\-](\d{1,2})(?:[\/.\-](\d{2,4}))?\b/', $plat, $m) && (int) $m[2] >= 1 && (int) $m[2] <= 12 && (int) $m[1] <= 31
                && ! preg_match('/\b\d{1,2}\s*[-:]\s*\d{1,2}\s+\p{L}/u', $plat)) {   // pas un score « 2-1 Lions »
                $a = isset($m[3]) ? ((int) $m[3] < 100 ? 2000 + (int) $m[3] : (int) $m[3]) : $annee;

                return checkdate((int) $m[2], (int) $m[1], $a) ? Carbon::create($a, (int) $m[2], (int) $m[1])->toDateString() : null;
            }
            if (preg_match('/\b(\d{1,2})(?:er)?\s+('.implode('|', array_keys(self::MOIS)).')\.?\b(?:\s+(\d{4}))?/', $plat, $m)) {
                $a = isset($m[3]) ? (int) $m[3] : $annee;

                return checkdate(self::MOIS[$m[2]], (int) $m[1], $a) ? Carbon::create($a, self::MOIS[$m[2]], (int) $m[1])->toDateString() : null;
            }
        } catch (\Throwable) {
        }

        return null;
    }

    private function heure(string $plat): ?string
    {
        if (preg_match('/\b([01]?\d|2[0-3])\s*(?:h|:)\s*([0-5]\d)?\b/', $plat, $m) && ! preg_match('/\b\d{1,2}\s*:\s*\d{1,2}\s+\p{L}/u', $plat)) {
            return sprintf('%02d:%02d', (int) $m[1], (int) ($m[2] ?? 0));
        }

        return null;
    }
}
