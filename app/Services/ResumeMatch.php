<?php

namespace App\Services;

use App\Models\Fixture;
use App\Support\Gd;
use App\Support\PdfImages;
use GdImage;
use Illuminate\Support\Collection;

/**
 * Résumé d'un match, épuré : papier blanc à petits carreaux très légers, informations lisibles d'un coup d'œil.
 * - affiche 1080 × 1350 (réseaux sociaux, statut WhatsApp) : avant le match l'heure, après le score et les buteurs ;
 * - PDF A4 à imprimer : même mise en page, avec cartons, arbitre et lieu.
 */
class ResumeMatch
{
    private const NAVY = [0, 10, 103];

    private const GRIS = [95, 102, 125];

    private const CLAIR = [214, 219, 234];

    /**
     * Affiche pour les réseaux sociaux (1080 × 1350), aux couleurs Mondialito : bleu nuit, bleu, jaune.
     * En arrière-plan, s'il y en a une : la photo du match (joueur phare, image du score) ou l'affiche du tournoi,
     * sous un voile bleu pour que tout reste lisible. Avant le match : l'heure ; après : le score et les buteurs.
     */
    public function afficheReseaux(Fixture $f): GdImage
    {
        $f->loadMissing(['tournoi', 'phase', 'poule', 'equipeDomicile', 'equipeExterieur']);
        [$L, $H] = [1080, 1350];
        $cx = (int) ($L / 2);
        $im = Gd::toile($L, $H);
        Gd::fondMarque($im);
        $fond = Gd::charger($f->photo_vedette) ?? Gd::charger($f->image) ?? Gd::charger($f->tournoi?->photo_couverture);
        if ($fond) {
            Gd::couvrir($im, $fond, 0, 0, $L, $H, 0.3);
            Gd::voile($im, 0, 0, $L, $H, Gd::NAVY, 0.78, 0.96);
        }
        Gd::bandes($im);
        $s = $f->statut?->value ?? $f->statut;
        $joue = in_array($s, ['termine', 'encours'], true) && $f->score_domicile !== null;

        Gd::logo($im, $cx, 50, 84, true);
        $tournoi = trim(($f->tournoi?->nom ?? '').($f->tournoi?->numero_edition ? ' · '.$f->tournoi->numero_edition.'e édition' : ''));
        Gd::texte($im, $tournoi, Gd::ajuster($tournoi, $L - 140, 30, 20, 700), 700, Gd::BLANC, $cx, 190, 'c', 0.92);
        [$phase, $precision] = $f->libellesPhase();
        Gd::pastille($im, mb_strtoupper(trim($phase.($precision ? ' · '.$precision : ''))), 22, 800, Gd::JAUNE, Gd::NAVY, $cx, 214, 'c');

        $buteurs = $joue ? $this->buteurs($f) : [];
        $nb = $joue ? min(6, max(0, ...array_map('count', $buteurs ?: [[]]))) : 0;
        // Bloc équipes (+ buteurs) centré entre l'en-tête et le bandeau jaune
        $bloc = $nb ? 440 + 48 * $nb : 330;
        $cy = 250 + (int) max(0, (($H - 170) - 250 - $bloc) / 2) + 110;
        $d = 200;
        foreach ([[$f->equipeDomicile, 210], [$f->equipeExterieur, $L - 210]] as [$e, $x]) {
            Gd::rond($im, $e?->logo, $e?->nom ?? '?', $x, $cy, $d);
            $nom = $e?->nom ?? 'À déterminer';
            $t = Gd::ajuster($nom, 360, 38, 24, 800);
            foreach (Gd::lignes($nom, $t, 800, 360, 2) as $i => $l) {
                Gd::texte($im, $l, $t, 800, Gd::BLANC, $x, $cy + 160 + (int) ($i * $t * 1.2), 'c');
            }
        }
        if ($joue) {
            Gd::texte($im, $f->score_domicile.' – '.$f->score_exterieur, 118, 800, Gd::JAUNE, $cx, $cy + 42, 'c');
            $sous = $s === 'encours' ? 'EN DIRECT' : ($f->forfait ? $f->texteForfait() : ($f->texteTirsAuBut() ?: 'FIN DU MATCH'));
            $s === 'encours'
                ? Gd::pastille($im, (string) $sous, 22, 800, [220, 38, 38], Gd::BLANC, $cx, $cy + 80, 'c')
                : Gd::texte($im, mb_strtoupper((string) $sous), 22, 800, Gd::BLANC, $cx, $cy + 100, 'c', 0.85);
        } else {
            Gd::texte($im, $f->date_planifie ? $f->date_planifie->format('H\hi') : 'VS', 96, 800, Gd::JAUNE, $cx, $cy + 34, 'c');
        }

        // Buteurs : carte translucide, une colonne par équipe
        if ($nb) {
            $y0 = $cy + 260;
            $h = 70 + $nb * 48;
            Gd::carteTranslucide($im, 60, $y0, $L - 120, $h, 28, Gd::BLANC, 10);
            Gd::pastille($im, 'BUTEURS', 18, 800, Gd::JAUNE, Gd::NAVY, $cx, $y0 - 2, 'c');
            foreach ([[$f->equipe_domicile_id, 100, 'g'], [$f->equipe_exterieur_id, $L - 100, 'd']] as [$id, $x, $ancre]) {
                foreach (array_slice($buteurs[$id] ?? [], 0, 6) as $i => $b) {
                    $yy = $y0 + 70 + $i * 48;
                    $t = Gd::ajuster($b, 400, 28, 18, 700);
                    $bx = $ancre === 'g' ? $x + 8 : $x - 8;
                    imagefilledellipse($im, $bx, $yy - 9, 14, 14, Gd::c($im, Gd::JAUNE));
                    Gd::texte($im, $b, $t, 700, Gd::BLANC, $ancre === 'g' ? $x + 30 : $x - 30, $yy, $ancre);
                }
            }
        }

        // Bandeau jaune : quand et où
        imagefilledrectangle($im, 0, $H - 140, $L, $H, Gd::c($im, Gd::JAUNE));
        $quand = $f->date_planifie ? ucfirst($f->date_planifie->translatedFormat('l j F Y')).($joue ? '' : ' · '.$f->date_planifie->format('H\hi')) : 'Date à venir';
        Gd::texte($im, $quand, Gd::ajuster($quand, $L - 120, 40, 24, 800), 800, Gd::NAVY, $cx, $H - 80, 'c');
        $domaine = preg_replace('/^www\./', '', (string) parse_url((string) config('app.url'), PHP_URL_HOST)) ?: 'mondialitosports.com';
        $lieu = collect([$f->terrain, $f->tournoi?->ville?->nom])->filter()->unique()->implode(' · ');
        Gd::texte($im, \Illuminate\Support\Str::limit(($lieu ? $lieu.'  ·  ' : '').$domaine, 70), 24, 700, Gd::NAVY, $cx, $H - 34, 'c', 0.85);

        return $im;
    }

    /** Affiche carrée-portrait (JPEG binaire). */
    public function affiche(Fixture $f): GdImage
    {
        return $this->dessiner($f, 1080, 1350, false);
    }

    /** PDF A4 portrait d'une page. */
    public function pdf(Fixture $f): ?string
    {
        if (! Gd::disponible()) {
            return null;
        }

        return PdfImages::depuisJpegs([Gd::jpeg($this->dessiner($f, 1654, 2339, true), 92)], titre: 'Résumé - '.$f->equipeDomicile?->nom.' - '.$f->equipeExterieur?->nom);
    }

    /** Buts comptés pour chaque équipe : [domicile => [['nom', 'minutes', 'note'], …], extérieur => …]. */
    public function buteurs(Fixture $f): array
    {
        $f->loadMissing(['buts.joueur']);
        $par = [$f->equipe_domicile_id => collect(), $f->equipe_exterieur_id => collect()];
        foreach ($f->buts->sortBy(fn ($b) => $b->minute ?? 999) as $b) {
            $csc = ($b->type?->value ?? $b->type) === 'csc';
            $pour = $csc ? ((int) $b->equipe_id === (int) $f->equipe_domicile_id ? $f->equipe_exterieur_id : $f->equipe_domicile_id) : $b->equipe_id;
            if (isset($par[$pour])) {
                $par[$pour]->push(['nom' => $b->joueur?->nomPublic() ?? 'Buteur inconnu', 'minute' => $b->minute,
                    'note' => $csc ? 'csc' : (($b->type?->value ?? $b->type) === 'penalty' ? 'pén.' : null)]);
            }
        }

        // Un buteur par ligne : « Koné 12', 40' (pén.) », « Buteur inconnu ×2 »
        return array_map(fn (Collection $buts) => $buts->groupBy(fn ($b) => $b['nom'].'|'.$b['note'])->map(function ($g) {
            $minutes = $g->pluck('minute')->filter(fn ($m) => $m !== null)->map(fn ($m) => $m."'")->implode(', ');
            $texte = $g->first()['nom'];
            if ($minutes !== '') {
                $texte .= ' '.$minutes;
            } elseif ($g->count() > 1) {
                $texte .= ' ×'.$g->count();
            }

            return $texte.($g->first()['note'] ? ' ('.$g->first()['note'].')' : '');
        })->values()->all(), $par);
    }

    private function dessiner(Fixture $f, int $L, int $H, bool $imprime): GdImage
    {
        $f->loadMissing(['tournoi', 'phase', 'poule', 'equipeDomicile', 'equipeExterieur', 'arbitre', 'cartons.joueur']);
        $k = $L / 1080;   // échelle : tout est pensé pour 1080 de large
        $u = fn (float $v) => (int) round($v * $k);
        $im = Gd::toile($L, $H);
        Gd::papier($im, $u(18), 5);
        $cx = (int) ($L / 2);
        $s = $f->statut?->value ?? $f->statut;
        $joue = in_array($s, ['termine', 'encours'], true) && $f->score_domicile !== null;

        // En-tête
        Gd::logoNoir($im, $cx, $u(56), $u(58), true);
        $tournoi = trim(($f->tournoi?->nom ?? '').($f->tournoi?->numero_edition ? ' · '.$f->tournoi->numero_edition.'e édition' : ''));
        Gd::texte($im, $tournoi, Gd::ajuster($tournoi, $L - $u(140), $u(26), $u(18), 700), 700, self::GRIS, $cx, $u(170), 'c');
        [$phase, $precision] = $f->libellesPhase();
        $ligne = mb_strtoupper(trim($phase.($precision ? ' · '.$precision : '')));
        Gd::pastille($im, $ligne, $u(17), 800, [232, 235, 255], self::NAVY, $cx, $u(196), 'c');

        // Bloc central (équipes, score, buteurs, cartons) centré verticalement entre l'en-tête et le pied
        $buteursParEquipe = $joue ? $this->buteurs($f) : [];
        $lignesMax = $imprime ? 12 : 7;
        $nbButeurs = $joue ? min($lignesMax, max(1, ...array_map('count', $buteursParEquipe ?: [[]]))) : 0;
        $nbCartons = $imprime && $joue && $f->cartons->isNotEmpty() ? min(8, $f->cartons->groupBy('equipe_id')->map->count()->max()) : 0;
        $hauteur = $u(400) + ($joue ? $u(90) + $u(44) * $nbButeurs : 0) + ($nbCartons ? $u(80) + $u(40) * $nbCartons : 0);
        $dispo = ($H - $u(160)) - $u(250);
        $haut = $u(250) + (int) max(0, ($dispo - $hauteur) / 2);
        $yLogo = $haut + $u(110);
        $d = $u(180);
        foreach ([[$f->equipeDomicile, $u(220)], [$f->equipeExterieur, $L - $u(220)]] as [$e, $x]) {
            Gd::rond($im, $e?->logo, $e?->nom ?? '?', $x, $yLogo, $d, self::CLAIR);
            $nom = $e?->nom ?? 'À déterminer';
            $t = Gd::ajuster($nom, $u(340), $u(36), $u(24), 800);
            foreach (Gd::lignes($nom, $t, 800, $u(340), 2) as $i => $l) {
                Gd::texte($im, $l, $t, 800, self::NAVY, $x, $yLogo + (int) ($d / 2) + $u(62) + (int) ($i * $t * 1.2), 'c');
            }
        }
        if ($joue) {
            Gd::texte($im, $f->score_domicile.' – '.$f->score_exterieur, $u(112), 800, self::NAVY, $cx, $yLogo + $u(40), 'c');
            $sous = $s === 'encours' ? 'EN DIRECT' : ($f->forfait ? $f->texteForfait() : ($f->texteTirsAuBut() ?: 'Fin du match'));
            Gd::texte($im, (string) $sous, $u(20), 700, $s === 'encours' ? [229, 55, 43] : self::GRIS, $cx, $yLogo + $u(92), 'c');
        } else {
            Gd::texte($im, $f->date_planifie ? $f->date_planifie->format('H\hi') : 'VS', $u(84), 800, self::NAVY, $cx, $yLogo + $u(30), 'c');
            Gd::texte($im, $f->date_planifie ? ucfirst($f->date_planifie->translatedFormat('l j F')) : 'Date à venir', $u(22), 700, self::GRIS, $cx, $yLogo + $u(78), 'c');
        }

        // Buteurs (et cartons sur la version imprimée)
        $y = $yLogo + $u(300);
        if ($joue) {
            imageline($im, $u(90), $y, $L - $u(90), $y, Gd::c($im, self::CLAIR));
            Gd::pastille($im, 'BUTEURS', $u(15), 800, [255, 255, 255], self::GRIS, $cx, $y + $u(8), 'c');
            $y += $u(60);
            $buteurs = $buteursParEquipe;
            foreach ([[$f->equipe_domicile_id, $u(90), 'g'], [$f->equipe_exterieur_id, $L - $u(90), 'd']] as [$id, $x, $ancre]) {
                $yy = $y;
                $liste = $buteurs[$id] ?? [];
                foreach (array_slice($liste, 0, $lignesMax) as $b) {
                    $t = Gd::ajuster($b, $u(430), $u(26), $u(17), 700);
                    Gd::texte($im, $b, $t, 700, [20, 24, 40], $x, $yy, $ancre);
                    $yy += $u(44);
                }
                if (count($liste) > $lignesMax) {
                    Gd::texte($im, '+ '.(count($liste) - $lignesMax).' autre(s)', $u(18), 500, self::GRIS, $x, $yy, $ancre);
                }
            }
            $y += $u(44) * min($lignesMax, max(1, ...array_map('count', $buteurs ?: [[]]))) + $u(30);

            if ($imprime && $f->cartons->isNotEmpty()) {
                imageline($im, $u(90), $y, $L - $u(90), $y, Gd::c($im, self::CLAIR));
                Gd::pastille($im, 'CARTONS', $u(15), 800, [255, 255, 255], self::GRIS, $cx, $y + $u(8), 'c');
                $y += $u(60);
                foreach ([[$f->equipe_domicile_id, $u(90), 'g'], [$f->equipe_exterieur_id, $L - $u(90), 'd']] as [$id, $x, $ancre]) {
                    $yy = $y;
                    foreach ($f->cartons->where('equipe_id', $id)->sortBy('minute')->take(8) as $c) {
                        $type = $c->type?->value ?? $c->type;
                        $couleur = $type === 'jaune' ? [234, 179, 8] : [220, 38, 38];
                        $texte = ($c->joueur?->nomPublic('Joueur inconnu') ?? 'Joueur').($c->minute ? ' '.$c->minute."'" : '').($type === 'jaune_rouge' ? ' (2e jaune)' : '');
                        $lt = Gd::largeur($texte, $u(22), 700);
                        $bx = $ancre === 'g' ? $x : $x - $lt - $u(30);
                        imagefilledrectangle($im, $bx, $yy - $u(22), $bx + $u(16), $yy + $u(2), Gd::c($im, $couleur));
                        Gd::texte($im, $texte, $u(22), 700, [20, 24, 40], $ancre === 'g' ? $x + $u(30) : $x, $yy, $ancre);
                        $yy += $u(40);
                    }
                }
                $y += $u(40) * min(8, max(1, $f->cartons->groupBy('equipe_id')->map->count()->max() ?? 1)) + $u(20);
            }
        }

        // Pied : date, lieu, arbitre, site
        $infos = collect([
            $f->date_planifie ? ucfirst($f->date_planifie->translatedFormat('l j F Y')).($joue ? '' : ' à '.$f->date_planifie->format('H\hi')) : null,
            $f->terrain,
            $imprime && $f->arbitre ? 'Arbitre : '.trim($f->arbitre->prenom.' '.$f->arbitre->nom) : null,
        ])->filter()->implode('  ·  ');
        imageline($im, $u(90), $H - $u(140), $L - $u(90), $H - $u(140), Gd::c($im, self::CLAIR));
        if ($infos !== '') {
            Gd::texte($im, $infos, Gd::ajuster($infos, $L - $u(180), $u(22), $u(15), 500), 500, self::GRIS, $cx, $H - $u(92), 'c');
        }
        $domaine = preg_replace('/^www\./', '', (string) parse_url((string) config('app.url'), PHP_URL_HOST)) ?: 'mondialitosports.com';
        Gd::texte($im, $domaine, $u(18), 800, self::NAVY, $cx, $H - $u(52), 'c');

        return $im;
    }
}
