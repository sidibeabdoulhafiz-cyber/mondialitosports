<?php

namespace App\Services;

use App\Support\Gd;
use App\Support\Guide;
use App\Support\PdfImages;
use GdImage;
use Illuminate\Support\Facades\File;

/** Guide d'utilisation en PDF (A4), aux couleurs Mondialito : couverture puis chapitres en étapes numérotées. */
class GuidePdf
{
    private const VERSION = 2;

    private const L = 1240;

    private const H = 1754;

    private const M = 90;

    private const BAS = 1640;

    public function pdf(): ?string
    {
        if (! Gd::disponible()) {
            return null;
        }
        $chemin = \App\Support\Fichiers::chemin('visuels/guide-'.self::VERSION.'-'.Guide::empreinte().'.pdf');
        if (! is_file($chemin)) {
            File::ensureDirectoryExists(dirname($chemin));
            foreach (glob(dirname($chemin).'/guide-*.pdf') ?: [] as $ancien) {
                @unlink($ancien);
            }
            $pages = array_map(fn (GdImage $p) => Gd::jpeg($p, 84), $this->pages());
            file_put_contents($chemin, PdfImages::depuisJpegs($pages, titre: 'Guide d’utilisation Mondialito Sports'));
        }

        return (string) file_get_contents($chemin);
    }

    /** @return array<int, GdImage> */
    private function pages(): array
    {
        $pages = [$this->couverture()];
        $im = null;
        $y = 0;
        $nouvelle = function () use (&$pages, &$im, &$y) {
            $im = $this->page(count($pages) + 1);
            $pages[] = $im;
            $y = 150;
        };
        $nouvelle();
        foreach (Guide::chapitres() as $n => $c) {
            $hauteur = $this->hauteurChapitre($c);
            if ($y + min($hauteur, 420) > self::BAS) {
                $nouvelle();
            }
            $y = $this->chapitre($im, $c, $n + 1, $y, $nouvelle);
            $y += 40;
        }

        return $pages;
    }

    private function couverture(): GdImage
    {
        $im = Gd::toile(self::L, self::H);
        Gd::fondMarque($im);
        Gd::logo($im, (int) (self::L / 2), 300, 200, true);
        Gd::texte($im, 'Guide d’utilisation', 96, 800, Gd::BLANC, (int) (self::L / 2), 760, 'c');
        Gd::texte($im, 'Tout pour profiter de Mondialito Sports', 40, 700, Gd::JAUNE, (int) (self::L / 2), 840, 'c');
        $y = 1000;
        foreach (['Suivre les matchs en direct', 'Acheter vos billets', 'Voter pour vos favoris', 'Gérer votre équipe (présidents)'] as $l) {
            Gd::rectArrondi($im, 300, $y - 44, 640, 64, 32, Gd::c($im, Gd::BLANC, 0.12));
            imagefilledellipse($im, 348, $y - 12, 22, 22, Gd::c($im, Gd::JAUNE));
            Gd::texte($im, $l, 30, 700, Gd::BLANC, 390, $y);
            $y += 86;
        }
        $domaine = preg_replace('/^www\./', '', (string) parse_url((string) config('app.url'), PHP_URL_HOST)) ?: 'mondialitosports.com';
        Gd::texte($im, $domaine, 34, 800, Gd::JAUNE, (int) (self::L / 2), self::H - 90, 'c');

        return $im;
    }

    private function page(int $numero): GdImage
    {
        $im = Gd::toile(self::L, self::H);
        imagefilledrectangle($im, 0, 0, self::L, self::H, Gd::c($im, Gd::BLANC));
        imagefilledrectangle($im, 0, 0, self::L, 90, Gd::c($im, Gd::NAVY));
        imagefilledrectangle($im, 0, 90, self::L, 96, Gd::c($im, Gd::JAUNE));
        Gd::logo($im, self::M, 18, 54);
        Gd::texte($im, 'Guide d’utilisation', 24, 700, Gd::BLANC, self::L - self::M, 58, 'd', 0.85);
        Gd::texte($im, (string) $numero, 22, 800, [110, 116, 140], (int) (self::L / 2), self::H - 50, 'c');

        return $im;
    }

    private function hauteurChapitre(array $c): int
    {
        $h = 120 + count(Gd::lignes($c['intro'], 26, 500, self::L - 2 * self::M, 9)) * 38;
        foreach ($c['etapes'] as [$t, $d]) {
            $h += 50 + count(Gd::lignes($d, 24, 500, self::L - 2 * self::M - 90, 9)) * 34;
        }

        return $h + ($c['astuce'] ? 110 : 0);
    }

    private function chapitre(GdImage &$im, array $c, int $n, int $y, \Closure $nouvelle): int
    {
        $largeur = self::L - 2 * self::M;
        $pour = ['president' => 'POUR LES PRÉSIDENTS', 'spectateur' => 'POUR LES SUPPORTERS', 'tous' => 'POUR TOUS'][$c['pour']];
        Gd::pastille($im, $pour, 16, 800, $c['pour'] === 'president' ? Gd::NAVY : [232, 235, 255], $c['pour'] === 'president' ? Gd::JAUNE : Gd::NAVY, self::M, $y);
        $y += 96;
        Gd::texte($im, $n.'. '.$c['titre'], Gd::ajuster($n.'. '.$c['titre'], $largeur, 48, 32, 800), 800, Gd::NAVY, self::M, $y);
        $y += 50;
        foreach (Gd::lignes($c['intro'], 26, 500, $largeur, 9) as $l) {
            Gd::texte($im, $l, 26, 500, [70, 76, 100], self::M, $y);
            $y += 38;
        }
        $y += 14;
        foreach ($c['etapes'] as $i => [$titre, $detail]) {
            $lignes = Gd::lignes($detail, 24, 500, $largeur - 90, 9);
            if ($y + 50 + count($lignes) * 34 > self::BAS) {
                $nouvelle();
                $y = 150;
            }
            imagefilledellipse($im, self::M + 26, $y + 18, 52, 52, Gd::c($im, Gd::JAUNE));
            Gd::texte($im, (string) ($i + 1), 24, 800, Gd::NAVY, self::M + 26, $y + 27, 'c');
            Gd::texte($im, $titre, 28, 800, Gd::NAVY, self::M + 76, $y + 28);
            $y += 64;
            foreach ($lignes as $l) {
                Gd::texte($im, $l, 24, 500, [70, 76, 100], self::M + 76, $y);
                $y += 34;
            }
            $y += 10;
        }
        if ($c['astuce']) {
            $lignes = Gd::lignes('Astuce : '.$c['astuce'], 24, 700, $largeur - 60, 4);
            $h = 30 + count($lignes) * 34;
            if ($y + $h > self::BAS) {
                $nouvelle();
                $y = 150;
            }
            Gd::rectArrondi($im, self::M, $y, $largeur, $h + 10, 20, Gd::c($im, [236, 244, 255]));
            foreach ($lignes as $k => $l) {
                Gd::texte($im, $l, 24, 700, Gd::BLEU, self::M + 30, $y + 44 + $k * 34);
            }
            $y += $h + 10;
        }

        return $y;
    }
}
