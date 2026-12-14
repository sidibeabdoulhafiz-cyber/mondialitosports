<?php

namespace App\Services;

use App\Models\Actualite;
use App\Models\Fixture;
use App\Support\Gd;
use GdImage;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Visuels de partage aux couleurs Mondialito, générés automatiquement :
 * - « lien »    1200 × 630  : miniature affichée par Facebook, WhatsApp, X… quand on partage la page ;
 * - « affiche » 1080 × 1350 : visuel prêt à publier (Facebook, Instagram, statut WhatsApp), à télécharger.
 * Mis en cache sur le disque et régénérés dès que le match (score, date, équipes…) ou l'actualité change.
 */
class VisuelPartage
{
    public const FORMATS = ['lien' => [1200, 630], 'affiche' => [1080, 1350]];

    private const VERSION = 6;   // 6 : affiches allégées, étiquettes en casse normale

    /** Chemin du fichier JPEG du visuel (créé au besoin), ou null si GD n'est pas disponible. */
    public function match(Fixture $f, string $format = 'lien'): ?string
    {
        return $this->fichier('match', $f->id, $format, $this->empreinteMatch($f), fn () => $format === 'affiche' ? app(ResumeMatch::class)->afficheReseaux($f) : $this->lienMatch($f));
    }

    public function actualite(Actualite $a, string $format = 'lien'): ?string
    {
        $empreinte = md5(implode('|', [self::VERSION, $a->titre, $a->categorie, $a->image, $a->cadrage, $a->published_at, $a->updated_at]));

        return $this->fichier('actualite', $a->id, $format, $empreinte, fn () => $format === 'affiche' ? $this->afficheActualite($a) : $this->lienActualite($a));
    }

    /**
     * Image par défaut d'une annonce (1200 × 630, JPEG binaire) : fond Mondialito et logo, sans texte,
     * pour rester lisible en en-tête d'article (le titre s'affiche par-dessus) comme en vignette.
     */
    public function imageMarque(): string
    {
        [$L, $H] = self::FORMATS['lien'];
        $im = Gd::toile($L, $H);
        Gd::fondMarque($im);
        Gd::logo($im, 820, 70, 150, true);
        imagefilledrectangle($im, 0, $H - 12, $L, $H, Gd::c($im, Gd::JAUNE));

        return Gd::jpeg($im);
    }

    public function empreinteMatch(Fixture $f): string
    {
        $f->loadMissing(['equipeDomicile', 'equipeExterieur', 'tournoi', 'phase', 'poule']);

        return md5(implode('|', [self::VERSION, $f->updated_at, $f->score_domicile, $f->score_exterieur, $f->tab_domicile, $f->tab_exterieur,
            $f->statut?->value ?? $f->statut, $f->date_planifie, $f->forfait, $f->photo_vedette, $f->legende_vedette, $f->image, $f->terrain,
            $f->equipeDomicile?->nom, $f->equipeDomicile?->logo, $f->equipeExterieur?->nom, $f->equipeExterieur?->logo, $f->tournoi?->nom,
            \App\Models\But::where('fixture_id', $f->id)->count(), \App\Models\But::where('fixture_id', $f->id)->max('id'), \App\Models\But::where('fixture_id', $f->id)->max('updated_at')]));
    }

    private function fichier(string $type, int $id, string $format, string $empreinte, \Closure $dessiner): ?string
    {
        abort_unless(isset(self::FORMATS[$format]), 404);
        if (! Gd::disponible()) {
            return null;
        }
        $dossier = \App\Support\Fichiers::chemin('visuels');
        $chemin = $dossier.'/'.$type.'-'.$id.'-'.$format.'-'.substr($empreinte, 0, 12).'.jpg';
        if (! is_file($chemin)) {
            File::ensureDirectoryExists($dossier);
            foreach (glob($dossier.'/'.$type.'-'.$id.'-'.$format.'-*.jpg') ?: [] as $ancien) {
                @unlink($ancien);
            }
            $im = $dessiner();
            file_put_contents($chemin, Gd::jpeg($im));
        }

        return $chemin;
    }

    private function domaine(): string
    {
        return preg_replace('/^www\./', '', (string) parse_url((string) config('app.url'), PHP_URL_HOST)) ?: 'mondialitosports.com';
    }

    /** Ce qui s'affiche au centre : score (match joué) ou heure (match à venir). */
    private function centre(Fixture $f): array
    {
        $s = $f->statut?->value ?? $f->statut;
        $joue = in_array($s, ['termine', 'encours'], true) && $f->score_domicile !== null;
        if ($joue) {
            $sous = $s === 'encours' ? 'EN DIRECT' : ($f->forfait ? $f->texteForfait() : 'Fin du match'.($f->texteTirsAuBut() ? ' · '.$f->texteTirsAuBut() : ''));

            return ['grand' => $f->score_domicile.' – '.$f->score_exterieur, 'petit' => $sous, 'direct' => $s === 'encours'];
        }
        if ($f->date_planifie) {
            return ['grand' => $f->date_planifie->format('H\hi'), 'petit' => ucfirst($f->date_planifie->translatedFormat('l j F')), 'direct' => false];
        }

        return ['grand' => 'VS', 'petit' => 'Date à venir', 'direct' => false];
    }

    /** Cadrage choisi pour la photo de l'actualité : 0 = haut (visages), 0.5 = centre, 1 = bas. */
    private function hautBas(Actualite $a): float
    {
        return ['haut' => 0.15, 'centre' => 0.5, 'bas' => 0.85][$a->cadrage ?? 'haut'] ?? 0.15;
    }

    private function phase(Fixture $f): string
    {
        [$phase, $precision] = $f->libellesPhase();

        return trim($phase.($precision ? ' · '.$precision : ''));
    }

    private function nomEquipe(GdImage $im, string $nom, int $cx, int $y, int $largeur, int $max, int $min): void
    {
        $t = Gd::ajuster($nom, $largeur, $max, $min, 800);
        $lignes = Gd::lignes($nom, $t, 800, $largeur, 2);
        foreach ($lignes as $i => $l) {
            Gd::texte($im, $l, $t, 800, Gd::BLANC, $cx, $y + (int) ($i * $t * 1.2), 'c');
        }
    }

    private function lienMatch(Fixture $f): GdImage
    {
        [$L, $H] = self::FORMATS['lien'];
        $im = Gd::toile($L, $H);
        Gd::fondMarque($im);
        if ($photo = Gd::charger($f->image)) {
            Gd::couvrir($im, $photo, 0, 0, $L, $H);
            Gd::voile($im, 0, 0, $L, $H, Gd::NAVY, 0.72, 0.93);
        }
        $dom = $f->equipeDomicile;
        $ext = $f->equipeExterieur;

        Gd::logo($im, 48, 34, 74);
        Gd::texte($im, Str::limit($f->tournoi?->nom ?? '', 40), 24, 700, Gd::BLANC, $L - 48, 82, 'd', 0.85);
        Gd::pastille($im, $this->phase($f), 22, 800, Gd::JAUNE, Gd::NAVY, (int) ($L / 2), 132, 'c');

        Gd::rond($im, $dom?->logo, $dom?->nom ?? '?', 265, 318, 176);
        Gd::rond($im, $ext?->logo, $ext?->nom ?? '?', $L - 265, 318, 176);
        $this->nomEquipe($im, $dom?->nom ?? 'À déterminer', 265, 462, 380, 38, 24);
        $this->nomEquipe($im, $ext?->nom ?? 'À déterminer', $L - 265, 462, 380, 38, 24);

        $c = $this->centre($f);
        $t = Gd::ajuster($c['grand'], 330, 112, 60, 800);
        Gd::texte($im, $c['grand'], $t, 800, Gd::JAUNE, (int) ($L / 2), 350, 'c');
        if ($c['direct']) {
            Gd::pastille($im, $c['petit'], 20, 800, [220, 38, 38], Gd::BLANC, (int) ($L / 2), 380, 'c');
        } else {
            Gd::texte($im, $c['petit'], Gd::ajuster($c['petit'], 330, 28, 18, 700), 700, Gd::BLANC, (int) ($L / 2), 405, 'c', 0.9);
        }
        if ($chg = $f->changementDate()) {
            Gd::pastille($im, $chg['titre'], 20, 800, Gd::AMBRE, Gd::NAVY, (int) ($L / 2), 428, 'c');
        }

        imagefilledrectangle($im, 0, $H - 66, $L, $H, Gd::c($im, Gd::NAVY, 0.85));
        imagefilledrectangle($im, 0, $H - 66, $L, $H - 63, Gd::c($im, Gd::JAUNE));
        $lieu = collect([$f->terrain, $f->tournoi?->ville?->nom])->filter()->unique()->implode(' · ');
        Gd::texte($im, Str::limit($lieu ?: 'Mondialito Sports', 60), 22, 500, Gd::BLANC, 48, $H - 24, 'g', 0.9);
        Gd::texte($im, $this->domaine(), 22, 800, Gd::JAUNE, $L - 48, $H - 24, 'd');

        return $im;
    }

    private function afficheMatch(Fixture $f): GdImage
    {
        [$L, $H] = self::FORMATS['affiche'];
        $im = Gd::toile($L, $H);
        Gd::fondMarque($im);
        $dom = $f->equipeDomicile;
        $ext = $f->equipeExterieur;
        $vedette = Gd::charger($f->photo_vedette);
        $c = $this->centre($f);

        if ($vedette) {
            // Joueur phare ou photo des adversaires : grande image au cœur de l'affiche
            Gd::couvrir($im, $vedette, 0, 0, $L, 890, 0.3);
            Gd::voile($im, 0, 0, $L, 420, Gd::NAVY, 0.96, 0.1);
            Gd::voile($im, 0, 560, $L, 300, Gd::NAVY, 0, 1);
            imagefilledrectangle($im, 0, 858, $L, 892, Gd::c($im, Gd::NAVY));
            imagefilledrectangle($im, 0, 890, $L, $H, Gd::c($im, Gd::NAVY));
            if (filled($f->legende_vedette)) {
                Gd::pastille($im, Str::limit($f->legende_vedette, 42), 26, 800, Gd::JAUNE, Gd::NAVY, (int) ($L / 2), 812, 'c');
            }
            $cy = 1000;
            $d = 170;
            $yNom = 1130;
        } else {
            $cy = 690;
            $d = 230;
            $yNom = 880;
        }

        Gd::logo($im, (int) ($L / 2), 48, 96, true);
        Gd::texte($im, Str::limit($f->tournoi?->nom ?? '', 44), 30, 700, Gd::BLANC, (int) ($L / 2), 200, 'c', 0.9);
        Gd::pastille($im, $this->phase($f), 24, 800, Gd::JAUNE, Gd::NAVY, (int) ($L / 2), 222, 'c');

        $xg = $vedette ? 200 : 220;
        Gd::rond($im, $dom?->logo, $dom?->nom ?? '?', $xg, $cy, $d);
        Gd::rond($im, $ext?->logo, $ext?->nom ?? '?', $L - $xg, $cy, $d);
        $this->nomEquipe($im, $dom?->nom ?? 'À déterminer', $xg, $yNom, 2 * $xg - 50, 42, 24);
        $this->nomEquipe($im, $ext?->nom ?? 'À déterminer', $L - $xg, $yNom, 2 * $xg - 50, 42, 24);

        $t = Gd::ajuster($c['grand'], 300, $vedette ? 104 : 130, 56, 800);
        Gd::texte($im, $c['grand'], $t, 800, Gd::JAUNE, (int) ($L / 2), $cy + (int) ($t * 0.36), 'c');
        if ($c['direct']) {
            Gd::pastille($im, $c['petit'], 22, 800, [220, 38, 38], Gd::BLANC, (int) ($L / 2), $cy + (int) ($t * 0.36) + 24, 'c');
        } elseif ($c['grand'] !== 'VS' && in_array($f->statut?->value ?? $f->statut, ['termine'], true)) {
            Gd::texte($im, $c['petit'], Gd::ajuster($c['petit'], 300, 30, 18, 700), 700, Gd::BLANC, (int) ($L / 2), $cy + (int) ($t * 0.36) + 50, 'c', 0.9);
        }

        // Bandeau jaune : quand et où
        imagefilledrectangle($im, 0, $H - 150, $L, $H, Gd::c($im, Gd::JAUNE));
        $quand = $f->date_planifie ? ucfirst($f->date_planifie->translatedFormat('l j F')).' · '.$f->date_planifie->format('H\hi') : 'Date à venir';
        if ($chg = $f->changementDate()) {
            $quand = $chg['titre'].' · '.$quand;
        }
        Gd::texte($im, $quand, Gd::ajuster($quand, $L - 120, 46, 26, 800), 800, Gd::NAVY, (int) ($L / 2), $H - 88, 'c');
        $lieu = collect([$f->terrain, $f->tournoi?->ville?->nom])->filter()->unique()->implode(' · ');
        Gd::texte($im, Str::limit(($lieu ? $lieu.'  ·  ' : '').$this->domaine(), 70), 26, 700, Gd::NAVY, (int) ($L / 2), $H - 38, 'c', 0.85);

        return $im;
    }

    /** Titre sur plusieurs lignes : la plus grande taille qui tient en $maxLignes. */
    private function titre(GdImage $im, string $titre, int $x, int $y, int $largeur, array $tailles, int $maxLignes): int
    {
        foreach ($tailles as $t) {
            $lignes = Gd::lignes($titre, $t, 800, $largeur, 99);
            if (count($lignes) <= $maxLignes) {
                break;
            }
        }
        $lignes = Gd::lignes($titre, $t, 800, $largeur, $maxLignes);
        foreach ($lignes as $i => $l) {
            Gd::texte($im, $l, $t, 800, Gd::BLANC, $x, $y + (int) ($i * $t * 1.15));
        }

        return $y + (int) ((count($lignes) - 1) * $t * 1.15);
    }

    private function lienActualite(Actualite $a): GdImage
    {
        [$L, $H] = self::FORMATS['lien'];
        $im = Gd::toile($L, $H);
        Gd::fondMarque($im);
        if ($photo = Gd::charger($a->image)) {
            Gd::couvrir($im, $photo, 520, 0, $L - 520, $H, $this->hautBas($a));
            Gd::voileH($im, 520, 0, 260, $H, Gd::NAVY, 1, 0);
            Gd::voile($im, 520, $H - 160, $L - 520, 160, Gd::NAVY, 0, 0.7);
            imagefilledrectangle($im, 1192, 0, $L, $H, Gd::c($im, Gd::JAUNE));
        }
        Gd::logo($im, 56, 40, 64);
        Gd::pastille($im, ($a->categorie ?: 'Actualité'), 20, 800, Gd::JAUNE, Gd::NAVY, 56, 150);
        $this->titre($im, $a->titre, 56, 262, Gd::charger($a->image) ? 640 : 1000, [58, 52, 46, 40, 36], 4);
        Gd::texte($im, ($a->published_at ?? $a->created_at)?->translatedFormat('j F Y') ?? '', 24, 700, Gd::BLANC, 56, $H - 46, 'g', 0.85);
        Gd::texte($im, $this->domaine(), 22, 800, Gd::JAUNE, $L - 48, $H - 46, 'd');

        return $im;
    }

    private function afficheActualite(Actualite $a): GdImage
    {
        [$L, $H] = self::FORMATS['affiche'];
        $im = Gd::toile($L, $H);
        Gd::fondMarque($im);
        $haut = 0;
        if ($photo = Gd::charger($a->image)) {
            Gd::couvrir($im, $photo, 0, 0, $L, 760, $this->hautBas($a));
            Gd::voile($im, 0, 0, $L, 200, Gd::NAVY, 0.7, 0);
            Gd::voile($im, 0, 520, $L, 240, Gd::NAVY, 0, 1);
            $haut = 640;
        } else {
            $haut = 420;
        }
        Gd::logo($im, 60, 50, 80);
        Gd::pastille($im, ($a->categorie ?: 'Actualité'), 24, 800, Gd::JAUNE, Gd::NAVY, 60, $haut + 40);
        $fin = $this->titre($im, $a->titre, 60, $haut + 190, $L - 120, [72, 64, 56, 50, 44], 5);
        Gd::texte($im, ($a->published_at ?? $a->created_at)?->translatedFormat('j F Y') ?? '', 28, 700, Gd::BLANC, 60, min($H - 130, $fin + 90), 'g', 0.85);
        imagefilledrectangle($im, 0, $H - 70, $L, $H, Gd::c($im, Gd::JAUNE));
        Gd::texte($im, 'Lire l’article sur '.$this->domaine(), 26, 800, Gd::NAVY, (int) ($L / 2), $H - 25, 'c');

        return $im;
    }
}
