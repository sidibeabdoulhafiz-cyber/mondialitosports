<?php

namespace App\Services;

use App\Models\Fixture;
use App\Models\Poule;
use App\Models\Tournoi;
use App\Support\Gd;
use App\Support\PdfImages;
use GdImage;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Affiche « Calendrier des matchs de poules » aux couleurs Mondialito, format A4 (1240 × 1754),
 * en une ou plusieurs pages selon le nombre de matchs. Téléchargeable en image (JPEG) et en PDF.
 */
class AfficheCalendrier
{
    public const L = 1240;

    public const H = 1754;

    private const VERSION = 1;

    private const HAUT_CORPS = 350;

    private const BAS_CORPS = 1630;

    private const H_POULE = 74;

    private const H_LIGNE = 84;

    /** Matchs de poule publiés, groupés par poule (ordre alphabétique), triés par date. */
    public function matchs(Tournoi $t, ?Poule $poule = null): Collection
    {
        return Fixture::publics()->with(['equipeDomicile', 'equipeExterieur', 'poule'])
            ->where('tournoi_id', $t->id)->whereNotNull('poule_id')
            ->when($poule, fn ($q) => $q->where('poule_id', $poule->id))
            ->orderByRaw('date_planifie is null')->orderBy('date_planifie')->orderBy('id')->get()
            ->groupBy(fn (Fixture $f) => $f->poule?->nom ?? 'Poule')->sortKeys();
    }

    /** Chemins des pages JPEG (créées au besoin). */
    public function pages(Tournoi $t, ?Poule $poule = null): array
    {
        $groupes = $this->matchs($t, $poule);
        $empreinte = substr(md5(self::VERSION.'|'.$t->nom.'|'.$t->updated_at.'|'.$groupes->flatten()->map(fn ($f) => $f->id.':'.$f->updated_at.':'.$f->equipeDomicile?->nom.':'.$f->equipeExterieur?->nom.':'.$f->equipeDomicile?->logo.':'.$f->equipeExterieur?->logo)->implode(',')), 0, 12);
        $dossier = \App\Support\Fichiers::chemin('visuels');
        $prefixe = 'calendrier-'.$t->id.'-'.($poule?->id ?? 'tout').'-';
        $existants = glob($dossier.'/'.$prefixe.$empreinte.'-*.jpg') ?: [];
        if ($existants) {
            natsort($existants);

            return array_values($existants);
        }
        if (! Gd::disponible()) {
            return [];
        }
        File::ensureDirectoryExists($dossier);
        foreach (glob($dossier.'/'.$prefixe.'*') ?: [] as $ancien) {
            @unlink($ancien);
        }
        $chemins = [];
        foreach ($this->dessiner($t, $poule, $groupes) as $i => $im) {
            $chemins[] = $chemin = $dossier.'/'.$prefixe.$empreinte.'-'.($i + 1).'.jpg';
            file_put_contents($chemin, Gd::jpeg($im, 86));
        }

        return $chemins;
    }

    public function pdf(Tournoi $t, ?Poule $poule = null): ?string
    {
        $pages = $this->pages($t, $poule);

        return $pages ? PdfImages::depuisJpegs(array_map('file_get_contents', $pages), titre: 'Calendrier des poules - '.$t->nom) : null;
    }

    public function nomFichier(Tournoi $t, ?Poule $poule = null): string
    {
        return 'calendrier-'.Str::slug($t->nom).($poule ? '-'.Str::slug($poule->nom) : '');
    }

    /** @return array<int, GdImage> */
    private function dessiner(Tournoi $t, ?Poule $poule, Collection $groupes): array
    {
        $pages = [];
        $im = null;
        $y = 0;
        $nouvellePage = function () use (&$pages, &$im, &$y, $t, $poule) {
            $im = $this->page($t, $poule, count($pages) + 1);
            $pages[] = $im;
            $y = self::HAUT_CORPS;
        };
        $nouvellePage();

        if ($groupes->isEmpty()) {
            Gd::texte($im, 'Le calendrier sera publié très bientôt.', 36, 700, Gd::NAVY, (int) (self::L / 2), 800, 'c');
        }
        foreach ($groupes as $nom => $matchs) {
            // Une poule ne commence pas en bas de page : il faut sa ligne de titre et au moins 2 matchs
            if ($y + self::H_POULE + 2 * self::H_LIGNE > self::BAS_CORPS) {
                $nouvellePage();
            }
            $this->titrePoule($im, $nom, $y);
            $y += self::H_POULE;
            foreach ($matchs as $i => $f) {
                if ($y + self::H_LIGNE > self::BAS_CORPS) {
                    $nouvellePage();
                    $this->titrePoule($im, $nom.' (suite)', $y);
                    $y += self::H_POULE;
                }
                $this->ligne($im, $f, $y, $i % 2 === 0);
                $y += self::H_LIGNE;
            }
            $y += 22;
        }
        if (count($pages) > 1) {
            foreach ($pages as $i => $p) {
                Gd::texte($p, 'Page '.($i + 1).' / '.count($pages), 20, 700, Gd::BLANC, self::L - 70, self::H - 44, 'd', 0.8);
            }
        }

        return $pages;
    }

    private function page(Tournoi $t, ?Poule $poule, int $numero): GdImage
    {
        $im = Gd::toile(self::L, self::H);
        imagefilledrectangle($im, 0, 0, self::L, self::H, Gd::c($im, Gd::BLANC));

        // En-tête bleu Mondialito
        $haut = Gd::toile(self::L, 310);
        Gd::fondMarque($haut);
        imagecopy($im, $haut, 0, 0, 0, 0, self::L, 310);
        Gd::logo($im, 70, 44, 78);
        Gd::pastille($im, $poule ? 'CALENDRIER · '.mb_strtoupper($poule->nom) : 'CALENDRIER DES MATCHS DE POULES', 20, 800, Gd::JAUNE, Gd::NAVY, self::L - 70, 58, 'd');
        $tNom = Gd::ajuster($t->nom, self::L - 140, 64, 36, 800);
        Gd::texte($im, $t->nom, $tNom, 800, Gd::BLANC, 70, 212);
        $dates = $t->date_debut ? 'Du '.$t->date_debut->translatedFormat('j F').($t->date_fin ? ' au '.$t->date_fin->translatedFormat('j F Y') : '') : null;
        Gd::texte($im, collect([$dates, $t->ville?->nom])->filter()->implode('  ·  '), 28, 700, Gd::JAUNE, 70, 264);
        imagefilledrectangle($im, 0, 310, self::L, 318, Gd::c($im, Gd::JAUNE));

        // Pied de page
        imagefilledrectangle($im, 0, self::H - 90, self::L, self::H, Gd::c($im, Gd::NAVY));
        $domaine = preg_replace('/^www\./', '', (string) parse_url((string) config('app.url'), PHP_URL_HOST)) ?: 'mondialitosports.com';
        Gd::texte($im, 'Scores, classements et changements d’horaire en direct sur', 22, 500, Gd::BLANC, 70, self::H - 54, 'g', 0.85);
        Gd::texte($im, $domaine, 26, 800, Gd::JAUNE, 70, self::H - 20);

        return $im;
    }

    private function titrePoule(GdImage $im, string $nom, int $y): void
    {
        Gd::pastille($im, mb_strtoupper($nom), 24, 800, Gd::NAVY, Gd::JAUNE, 70, $y + 8);
        imagefilledrectangle($im, 70, $y + 64, self::L - 70, $y + 65, Gd::c($im, [220, 225, 240]));
    }

    private function ligne(GdImage $im, Fixture $f, int $y, bool $fonce): void
    {
        $cy = $y + (int) (self::H_LIGNE / 2) - 4;
        if ($fonce) {
            Gd::rectArrondi($im, 60, $y + 2, self::L - 120, self::H_LIGNE - 8, 18, Gd::c($im, [243, 245, 252]));
        }
        // Quand
        if ($f->date_planifie) {
            $jour = mb_strtoupper(str_replace('.', '', $f->date_planifie->translatedFormat('D j M')));
            Gd::texte($im, $jour, 20, 800, Gd::NAVY, 86, $cy - 4);
            Gd::texte($im, $f->date_planifie->format('H\hi'), 26, 800, Gd::BLEU, 86, $cy + 28);
        } else {
            Gd::texte($im, 'DATE', 20, 800, [110, 116, 140], 86, $cy - 4);
            Gd::texte($im, 'à venir', 24, 700, [110, 116, 140], 86, $cy + 26);
        }
        if ($chg = $f->changementDate()) {
            Gd::texte($im, mb_strtoupper($chg['titre']), 14, 800, [180, 83, 9], 200, $cy - 4);
        }
        // Qui : domicile à droite du centre-gauche, extérieur à gauche du centre-droit
        $centre = 700;
        $dom = $f->equipeDomicile;
        $ext = $f->equipeExterieur;
        Gd::rond($im, $dom?->logo, $dom?->nom ?? '?', $centre - 70, $cy, 46);
        Gd::rond($im, $ext?->logo, $ext?->nom ?? '?', $centre + 70, $cy, 46);
        $s = $f->statut?->value ?? $f->statut;
        $milieu = $s === 'termine' && $f->score_domicile !== null ? $f->score_domicile.'-'.$f->score_exterieur : 'VS';
        Gd::texte($im, $milieu, $milieu === 'VS' ? 20 : 26, 800, $milieu === 'VS' ? [110, 116, 140] : Gd::NAVY, $centre, $cy + 9, 'c');
        foreach ([[$dom, $centre - 110, 'd', $centre - 110 - 300], [$ext, $centre + 110, 'g', self::L - 86 - ($centre + 110)]] as [$e, $x, $ancre, $largeur]) {
            $nom = $e?->nom ?? 'À déterminer';
            $taille = Gd::ajuster($nom, $largeur, 28, 18, 700);
            $nom = Gd::lignes($nom, $taille, 700, $largeur, 1)[0] ?? $nom;
            Gd::texte($im, $nom, $taille, 700, $e ? Gd::NAVY : [110, 116, 140], $x, $cy + 10, $ancre);
        }
        if ($f->terrain) {
            Gd::texte($im, Str::limit($f->terrain, 34), 15, 500, [110, 116, 140], $centre + 110, $cy + 34);
        }
    }
}
