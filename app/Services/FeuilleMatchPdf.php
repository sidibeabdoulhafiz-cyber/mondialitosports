<?php

namespace App\Services;

use App\Models\Equipe;
use App\Models\EvenementMatch;
use App\Models\Fixture;
use App\Models\Joueur;
use App\Models\Licence;
use App\Support\Gd;
use App\Support\PdfImages;
use App\Support\QrPng;
use GdImage;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Feuille de match imprimable (mission §8) : fond blanc, A4, 3 pages, uniquement des données réelles.
 *
 *  1. Feuille de match : les deux équipes en colonnes (jusqu'à 20 joueurs chacune) avec numéro, nom, numéro de
 *     licence et QR code de la licence (lu par « Contrôle à l'entrée », il affiche la licence et sa validité) ; score ; signatures.
 *  2. Contrôle des joueurs : statut de chaque licence, cases « présent » et « identité vérifiée ».
 *  3. Rapport des officiels : buts, cartons, remplacements, incidents (déjà saisis s'il y en a, sinon lignes vides),
 *     rapport de l'arbitre, rapport du commissaire, signatures.
 *
 * Aucune donnée privée : ni téléphone, ni e-mail, ni date de naissance.
 */
class FeuilleMatchPdf
{
    public const L = 1654;   // A4 à 200 points par pouce : QR codes nets à l'impression

    public const H = 2339;

    public const MAX_JOUEURS = 20;

    private const M = 90;           // marge

    private const NAVY = [0, 10, 103];

    private const GRIS = [95, 102, 125];

    private const TRAIT = [190, 196, 214];

    public function pdf(Fixture $f): ?string
    {
        if (! Gd::disponible()) {
            return null;
        }
        $f->loadMissing(['tournoi', 'phase', 'poule', 'equipeDomicile', 'equipeExterieur', 'arbitre', 'gestionnaire']);
        $pages = array_map(fn (GdImage $im) => Gd::jpeg($im, 95), [$this->pageFeuille($f), $this->pageControle($f), $this->pageRapport($f)]);

        return PdfImages::depuisJpegs($pages, titre: 'Feuille de match - '.$this->affiche($f));
    }

    public function nomFichier(Fixture $f): string
    {
        return 'feuille-de-match-'.($f->num_match ? $f->num_match.'-' : '').Str::slug($this->affiche($f));
    }

    private function affiche(Fixture $f): string
    {
        return ($f->equipeDomicile?->nom ?? 'À déterminer').' - '.($f->equipeExterieur?->nom ?? 'À déterminer');
    }

    /** @return Collection<int, array{joueur: Joueur, licence: ?Licence}> */
    public function joueurs(Fixture $f, ?Equipe $e): Collection
    {
        if (! $e) {
            return collect();
        }
        $licences = Licence::where('tournoi_id', $f->tournoi_id)->where('equipe_id', $e->id)->get()->keyBy('joueur_id');

        return Joueur::where('equipe_id', $e->id)->actifs()->orderByRaw('dorsard is null')->orderBy('dorsard')->orderBy('nom')->get()
            ->map(fn (Joueur $j) => ['joueur' => $j, 'licence' => $licences->get($j->id)]);
    }

    // ------------------------------------------------------------------ pages

    private function pageFeuille(Fixture $f): GdImage
    {
        $im = $this->page($f, 'FEUILLE DE MATCH', 1);
        $y = $this->entete($im, $f);

        // Score
        $termine = ($f->statut?->value ?? $f->statut) === 'termine';
        $this->cadre($im, self::M, $y, self::L - 2 * self::M, 110);
        Gd::texte($im, 'SCORE FINAL', 20, 800, self::GRIS, self::M + 24, $y + 44);
        $score = $termine ? $f->score_domicile.'  –  '.$f->score_exterieur : '____  –  ____';
        Gd::texte($im, $score, 44, 800, self::NAVY, (int) (self::L / 2), $y + 76, 'c');
        Gd::texte($im, $termine && $f->texteTirsAuBut() ? $f->texteTirsAuBut() : 'Tirs au but : ____ – ____', 20, 500, self::GRIS, self::L - self::M - 24, $y + 66, 'd');
        $y += 140;

        // Deux colonnes d'équipes
        $largeur = (int) ((self::L - 2 * self::M - 40) / 2);
        foreach ([[$f->equipeDomicile, self::M, 'DOMICILE'], [$f->equipeExterieur, self::M + $largeur + 40, 'EXTÉRIEUR']] as [$e, $x, $cote]) {
            $this->colonneEquipe($im, $f, $e, $cote, $x, $y, $largeur);
        }

        // Signatures
        $this->signatures($im, self::H - 300, ['Président / capitaine (domicile)', 'Arbitre principal', 'Président / capitaine (extérieur)']);

        return $im;
    }

    private function colonneEquipe(GdImage $im, Fixture $f, ?Equipe $e, string $cote, int $x, int $y, int $largeur): void
    {
        // Domicile à gauche, extérieur à droite : le nom de l'équipe suffit, sans étiquette au-dessus
        $nom = $e?->nom ?? 'À déterminer';
        Gd::texte($im, $nom, Gd::ajuster($nom, $largeur, 36, 20, 800), 800, self::NAVY, $x, $y + 60);
        $y += 86;
        imagefilledrectangle($im, $x, $y, $x + $largeur, $y + 4, Gd::c($im, self::NAVY));
        $y += 4;
        // En-tête du tableau
        $cN = $x + 8;
        $cNom = $x + 70;
        $cLic = $x + $largeur - 330;
        $cQr = $x + $largeur - 86;
        Gd::texte($im, 'N°', 17, 800, self::GRIS, $cN, $y + 34);
        Gd::texte($im, 'JOUEUR', 17, 800, self::GRIS, $cNom, $y + 34);
        Gd::texte($im, 'LICENCE', 17, 800, self::GRIS, $cLic, $y + 34);
        Gd::texte($im, 'QR', 17, 800, self::GRIS, $cQr + 20, $y + 34);
        $y += 48;

        $joueurs = $this->joueurs($f, $e);
        $plusLong = max($this->joueurs($f, $f->equipeDomicile)->count(), $this->joueurs($f, $f->equipeExterieur)->count(), 1);
        $h = (int) max(66, min(120, floor((self::H - 340 - $y) / min(self::MAX_JOUEURS, $plusLong))));
        foreach ($joueurs->take(self::MAX_JOUEURS) as $i => ['joueur' => $j, 'licence' => $l]) {
            if ($i % 2 === 0) {
                imagefilledrectangle($im, $x, $y, $x + $largeur, $y + $h, Gd::c($im, [245, 247, 252]));
            }
            $cy = $y + (int) ($h / 2);
            Gd::texte($im, $j->dorsard !== null ? (string) $j->dorsard : '–', 24, 800, self::NAVY, $cN + 18, $cy + 9, 'c');
            $nomJ = trim(mb_strtoupper((string) $j->nom).' '.$j->prenom);
            $place = $cLic - $cNom - 16;
            $t = Gd::ajuster($nomJ, $place, 23, 15, 600);
            Gd::texte($im, Gd::lignes($nomJ, $t, 600, $place, 1)[0] ?? $nomJ, $t, 600, [20, 24, 40], $cNom, $cy + 9);
            if ($l) {
                Gd::texte($im, (string) $l->numero_licence, Gd::ajuster((string) $l->numero_licence, 230, 19, 13, 600), 600, [20, 24, 40], $cLic, $cy + 2);
                $statut = $l->statut?->label() ?? '';
                Gd::texte($im, $statut, 14, 600, ($l->statut?->value ?? '') === 'active' ? [21, 128, 61] : [185, 28, 28], $cLic, $cy + 26);
                $this->qr($im, (string) $l->numero_licence, $cQr - 4, $y + (int) (($h - 75) / 2));
            } else {
                Gd::texte($im, 'Sans licence', 17, 500, self::GRIS, $cLic, $cy + 8);
            }
            imageline($im, $x, $y + $h, $x + $largeur, $y + $h, Gd::c($im, self::TRAIT));
            $y += $h;
        }
        if ($joueurs->isEmpty()) {
            Gd::texte($im, $e ? 'Aucun joueur dans l’effectif.' : 'Équipe pas encore connue.', 20, 500, self::GRIS, $x + 8, $y + 40);
        } elseif ($joueurs->count() > self::MAX_JOUEURS) {
            Gd::texte($im, '+ '.($joueurs->count() - self::MAX_JOUEURS).' autre(s) joueur(s) : voir la page « Contrôle des joueurs ».', 16, 500, self::GRIS, $x + 8, $y + 30);
        }
    }

    private function pageControle(Fixture $f): GdImage
    {
        $im = $this->page($f, 'CONTRÔLE DES JOUEURS', 2);
        $y = $this->entete($im, $f);
        Gd::texte($im, 'À remplir par l’arbitre ou le commissaire avant le coup d’envoi : chaque joueur présente sa licence (QR code) et une pièce d’identité.', 18, 500, self::GRIS, self::M, $y + 8);
        $y += 40;
        $largeur = (int) ((self::L - 2 * self::M - 40) / 2);
        foreach ([[$f->equipeDomicile, self::M], [$f->equipeExterieur, self::M + $largeur + 40]] as [$e, $x]) {
            $yy = $y;
            Gd::texte($im, $e?->nom ?? 'À déterminer', Gd::ajuster($e?->nom ?? 'À déterminer', $largeur, 28, 18, 800), 800, self::NAVY, $x, $yy + 36);
            $yy += 52;
            imagefilledrectangle($im, $x, $yy, $x + $largeur, $yy + 3, Gd::c($im, self::NAVY));
            $yy += 3;
            $cP = $x + $largeur - 190;
            $cI = $x + $largeur - 90;
            foreach ([['N°', $x + 8], ['JOUEUR', $x + 64], ['LICENCE', $x + 380], ['PRÉSENT', $cP], ['IDENTITÉ', $cI]] as [$t, $cx]) {
                Gd::texte($im, $t, 14, 800, self::GRIS, $cx, $yy + 28);
            }
            $yy += 40;
            foreach ($this->joueurs($f, $e)->take(30) as $i => ['joueur' => $j, 'licence' => $l]) {
                $h = 52;
                if ($i % 2 === 0) {
                    imagefilledrectangle($im, $x, $yy, $x + $largeur, $yy + $h, Gd::c($im, [245, 247, 252]));
                }
                Gd::texte($im, $j->dorsard !== null ? (string) $j->dorsard : '–', 19, 800, self::NAVY, $x + 24, $yy + 34, 'c');
                $nomJ = trim(mb_strtoupper((string) $j->nom).' '.$j->prenom);
                Gd::texte($im, Gd::lignes($nomJ, 18, 600, 300, 1)[0] ?? $nomJ, 18, 600, [20, 24, 40], $x + 64, $yy + 34);
                $lic = $l ? $l->numero_licence.' · '.($l->statut?->label() ?? '') : 'Sans licence';
                Gd::texte($im, Gd::lignes($lic, 15, 500, $cP - $x - 400, 1)[0] ?? $lic, 15, 500, $l && ($l->statut?->value ?? '') === 'active' ? [20, 24, 40] : [185, 28, 28], $x + 380, $yy + 33);
                foreach ([$cP + 22, $cI + 22] as $cx) {
                    imagerectangle($im, $cx, $yy + 12, $cx + 28, $yy + 40, Gd::c($im, self::NAVY));
                }
                imageline($im, $x, $yy + $h, $x + $largeur, $yy + $h, Gd::c($im, self::TRAIT));
                $yy += $h;
            }
        }
        $this->signatures($im, self::H - 300, ['Arbitre principal', 'Commissaire du match', 'Délégué Mondialito Sports']);

        return $im;
    }

    private function pageRapport(Fixture $f): GdImage
    {
        $im = $this->page($f, 'RAPPORT DES OFFICIELS', 3);
        $y = $this->entete($im, $f);
        $f->load(['buts.joueur', 'buts.equipe', 'cartons.joueur', 'cartons.equipe']);
        $journal = EvenementMatch::with(['joueur', 'joueurEntrant', 'equipe'])->where('fixture_id', $f->id)->whereIn('type', ['remplacement', 'incident'])->orderBy('created_at')->get();
        $nomJ = fn (?Joueur $j) => $j ? trim($j->prenom.' '.$j->nom).($j->dorsard !== null ? ' (n°'.$j->dorsard.')' : '') : '';
        $l = self::L - 2 * self::M;

        $buts = $f->buts->sortBy('minute')->map(fn ($b) => [$b->minute !== null ? $b->minute."'" : '', $b->equipe?->nom ?? '', $nomJ($b->joueur), ['normal' => 'But', 'penalty' => 'Penalty', 'csc' => 'Contre son camp'][$b->type?->value ?? $b->type] ?? 'But']);
        $y = $this->tableau($im, $y, 'BUTS', ['Minute', 'Équipe', 'Joueur', 'Type'], [0.12, 0.3, 0.4, 0.18], $buts->values()->all(), 7);
        $cartons = $f->cartons->sortBy('minute')->map(fn ($c) => [$c->minute !== null ? $c->minute."'" : '', $c->equipe?->nom ?? '', $nomJ($c->joueur), ['jaune' => 'Jaune', 'jaune_rouge' => '2e jaune', 'rouge' => 'Rouge'][$c->type?->value ?? $c->type] ?? '', (string) $c->raison]);
        $y = $this->tableau($im, $y, 'CARTONS', ['Minute', 'Équipe', 'Joueur', 'Carton', 'Motif'], [0.1, 0.24, 0.3, 0.12, 0.24], $cartons->values()->all(), 6);
        $remp = $journal->where('type', 'remplacement')->map(fn ($e) => [$e->minute !== null ? $e->minute."'" : '', $e->equipe?->nom ?? '', $nomJ($e->joueur), $nomJ($e->joueurEntrant)]);
        $y = $this->tableau($im, $y, 'REMPLACEMENTS', ['Minute', 'Équipe', 'Sort', 'Entre'], [0.12, 0.28, 0.3, 0.3], $remp->values()->all(), 5);

        // Incidents (saisis) puis rapports manuscrits
        $incidents = $journal->where('type', 'incident')->map(fn ($e) => ($e->minute !== null ? $e->minute."' · " : '').($e->equipe ? $e->equipe->nom.' · ' : '').$e->details)->values();
        $y = $this->zoneTexte($im, $y, 'INCIDENTS', $incidents->all(), 3);
        $observations = $f->feuilleMatch?->observations;
        $y = $this->zoneTexte($im, $y, 'RAPPORT DE L’ARBITRE', [], 4);
        $this->zoneTexte($im, $y, 'RAPPORT DU COMMISSAIRE'.($observations ? ' (observations saisies en ligne)' : ''), $observations ? [Str::limit($observations, 400)] : [], 3);

        $this->signatures($im, self::H - 300, ['Arbitre principal', 'Commissaire du match', 'Président (domicile)', 'Président (extérieur)']);

        return $im;
    }

    // ------------------------------------------------------------------ éléments communs

    private function page(Fixture $f, string $titre, int $numero): GdImage
    {
        $im = imagecreatetruecolor(self::L, self::H);
        imagefill($im, 0, 0, imagecolorallocate($im, 255, 255, 255));
        imagealphablending($im, true);
        if ($logo = Gd::charger(public_path('images/logo-noir.png'))) {
            $h = 90;
            $l = (int) (imagesx($logo) * $h / imagesy($logo));
            imagecopyresampled($im, $logo, self::M, 60, 0, 0, $l, $h, imagesx($logo), imagesy($logo));
        }
        Gd::texte($im, $titre, 40, 800, self::NAVY, self::L - self::M, 112, 'd');
        Gd::texte($im, 'Match n° '.($f->num_match ?: $f->id), 20, 600, self::GRIS, self::L - self::M, 146, 'd');
        imagefilledrectangle($im, self::M, 172, self::L - self::M, 176, Gd::c($im, self::NAVY));
        // Pied de page
        imageline($im, self::M, self::H - 80, self::L - self::M, self::H - 80, Gd::c($im, self::TRAIT));
        Gd::texte($im, 'Mondialito Sports · document officiel généré le '.now()->translatedFormat('j F Y à H\hi'), 15, 500, self::GRIS, self::M, self::H - 48);
        Gd::texte($im, 'Page '.$numero.' / 3', 15, 600, self::GRIS, self::L - self::M, self::H - 48, 'd');

        return $im;
    }

    /** Tournoi, phase, date, lieu, arbitre, affiche. Retourne le y suivant. */
    private function entete(GdImage $im, Fixture $f): int
    {
        $y = 220;
        Gd::texte($im, $f->tournoi?->nom ?? '', Gd::ajuster($f->tournoi?->nom ?? '', self::L - 2 * self::M, 30, 18, 800), 800, self::NAVY, self::M, $y);
        $y += 40;
        $infos = collect([
            $f->poule?->nom ?? $f->libelleTour(),
            $f->date_planifie ? ucfirst($f->date_planifie->translatedFormat('l j F Y')).' à '.$f->date_planifie->format('H\hi') : 'Date à fixer',
            $f->terrain,
            $f->arbitre ? 'Arbitre : '.trim($f->arbitre->prenom.' '.$f->arbitre->nom) : 'Arbitre : ________________',
        ])->filter()->implode('   ·   ');
        Gd::texte($im, $infos, Gd::ajuster($infos, self::L - 2 * self::M, 20, 14, 500), 500, [20, 24, 40], self::M, $y);

        return $y + 40;
    }

    private function cadre(GdImage $im, int $x, int $y, int $l, int $h): void
    {
        Gd::rectArrondi($im, $x, $y, $l, $h, 16, Gd::c($im, self::TRAIT));
        Gd::rectArrondi($im, $x + 2, $y + 2, $l - 4, $h - 4, 14, Gd::c($im, [255, 255, 255]));
    }

    /**
     * QR code du numéro de licence (« MS-2026-XXXXX » : le plus petit QR code, 21 × 21 modules), lu par la page
     * « Contrôle à l'entrée » du site. Dessiné au pixel près (3 px par module à 200 ppp, soit 0,38 mm) sans flou.
     */
    private function qr(GdImage $im, string $texte, int $x, int $y): void
    {
        $png = QrPng::donnees($texte, 75);   // 21 modules + 2 de marge de chaque côté = 25 × 3 px
        $qr = $png ? @imagecreatefromstring($png) : null;
        if ($qr) {
            imagecopy($im, $qr, $x, $y, 0, 0, imagesx($qr), imagesy($qr));
        }
    }

    /** Tableau à lignes : les lignes réelles, complétées par des lignes vides à remplir à la main. */
    private function tableau(GdImage $im, int $y, string $titre, array $entetes, array $parts, array $lignes, int $minimum): int
    {
        $l = self::L - 2 * self::M;
        Gd::texte($im, $titre, 22, 800, self::NAVY, self::M, $y + 28);
        $y += 40;
        $xs = [];
        $cx = self::M;
        foreach ($parts as $p) {
            $xs[] = $cx;
            $cx += (int) ($l * $p);
        }
        imagefilledrectangle($im, self::M, $y, self::M + $l, $y + 38, Gd::c($im, [235, 238, 247]));
        foreach ($entetes as $i => $t) {
            Gd::texte($im, $t, 15, 800, self::GRIS, $xs[$i] + 10, $y + 26);
        }
        $y += 38;
        $n = max($minimum, count($lignes));
        for ($k = 0; $k < $n; $k++) {
            foreach ($lignes[$k] ?? [] as $i => $v) {
                $place = (int) ($l * $parts[$i]) - 20;
                Gd::texte($im, Gd::lignes((string) $v, 16, 500, $place, 1)[0] ?? '', 16, 500, [20, 24, 40], $xs[$i] + 10, $y + 30);
            }
            imageline($im, self::M, $y + 44, self::M + $l, $y + 44, Gd::c($im, self::TRAIT));
            $y += 44;
        }
        foreach (array_slice($xs, 1) as $x) {
            imageline($im, $x, $y - 44 * $n - 38, $x, $y, Gd::c($im, self::TRAIT));
        }

        return $y + 26;
    }

    private function zoneTexte(GdImage $im, int $y, string $titre, array $textes, int $lignesVides): int
    {
        $l = self::L - 2 * self::M;
        Gd::texte($im, $titre, 22, 800, self::NAVY, self::M, $y + 28);
        $y += 46;
        $lignes = [];
        foreach ($textes as $t) {
            foreach (Gd::lignes((string) $t, 17, 500, $l - 20, 4) as $ligne) {
                $lignes[] = $ligne;
            }
        }
        $n = max($lignesVides, count($lignes));
        for ($k = 0; $k < $n; $k++) {
            if (isset($lignes[$k])) {
                Gd::texte($im, $lignes[$k], 17, 500, [20, 24, 40], self::M + 10, $y + 30);
            }
            imageline($im, self::M, $y + 42, self::M + $l, $y + 42, Gd::c($im, self::TRAIT));
            $y += 42;
        }

        return $y + 20;
    }

    private function signatures(GdImage $im, int $y, array $roles): void
    {
        $n = count($roles);
        $gap = 30;
        $l = (int) ((self::L - 2 * self::M - ($n - 1) * $gap) / $n);
        foreach ($roles as $i => $role) {
            $x = self::M + $i * ($l + $gap);
            $this->cadre($im, $x, $y, $l, 190);
            Gd::texte($im, $role, Gd::ajuster($role, $l - 30, 17, 12, 700), 700, self::GRIS, $x + 16, $y + 34);
            Gd::texte($im, 'Nom et signature', 13, 500, self::TRAIT, $x + 16, $y + 172);
        }
    }
}
