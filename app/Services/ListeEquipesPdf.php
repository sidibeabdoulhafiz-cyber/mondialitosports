<?php

namespace App\Services;

use App\Models\Equipe;
use App\Models\Licence;
use App\Models\Tournoi;
use App\Support\Gd;
use App\Support\PdfImages;
use GdImage;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Liste des équipes inscrites à un tournoi (mission §9), en PDF A4 fond blanc, plusieurs pages si besoin.
 * Aucune donnée privée : ni téléphone, ni e-mail, ni nom de président, ni date de naissance.
 */
class ListeEquipesPdf
{
    private const L = 1654;

    private const H = 2339;

    private const M = 90;

    private const NAVY = [0, 10, 103];

    private const GRIS = [95, 102, 125];

    private const TRAIT = [190, 196, 214];

    private const LIGNE = 64;

    /** @return Collection<int, array> lignes prêtes à afficher */
    public function lignes(Tournoi $t, bool $toutes = false): Collection
    {
        $licences = Licence::where('tournoi_id', $t->id)->where('statut', 'active')->selectRaw('equipe_id, count(*) n')->groupBy('equipe_id')->pluck('n', 'equipe_id');

        return Equipe::with(['ville', 'poule'])->withCount(['joueurs' => fn ($q) => $q->actifs()])
            ->where('tournoi_id', $t->id)
            ->when(! $toutes, fn ($q) => $q->whereIn('statut', ['approuve', 'en_attente']))
            ->orderByRaw("case statut when 'approuve' then 0 when 'en_attente' then 1 else 2 end")->orderBy('nom')->get()
            ->values()->map(fn (Equipe $e, $i) => [
                'n' => $i + 1,
                'nom' => $e->nom,
                'ville' => $e->ville?->nom ?? '',
                'statut' => $e->statut?->label() ?? (string) $e->statut,
                'poule' => $t->estElimination() ? ($e->tete_de_serie ? 'N° '.$e->tete_de_serie : '') : ($e->poule?->nom ?? ''),
                'joueurs' => (int) $e->joueurs_count,
                'licences' => (int) ($licences[$e->id] ?? 0),
                'inscrite' => $e->created_at?->format('d/m/Y') ?? '',
            ]);
    }

    public function pdf(Tournoi $t): ?string
    {
        if (! Gd::disponible()) {
            return null;
        }
        $lignes = $this->lignes($t);
        $parPage = (int) floor((self::H - 420 - 140) / self::LIGNE);
        $paquets = $lignes->chunk(max(1, $parPage))->values();
        if ($paquets->isEmpty()) {
            $paquets = collect([collect()]);
        }
        $pages = [];
        foreach ($paquets as $i => $paquet) {
            $pages[] = Gd::jpeg($this->page($t, $paquet, $i + 1, $paquets->count(), $lignes), 92);
        }

        return PdfImages::depuisJpegs($pages, titre: 'Équipes inscrites - '.$t->nom);
    }

    public function nomFichier(Tournoi $t): string
    {
        return 'equipes-inscrites-'.Str::slug($t->nom);
    }

    private function page(Tournoi $t, Collection $paquet, int $numero, int $total, Collection $toutes): GdImage
    {
        $im = imagecreatetruecolor(self::L, self::H);
        imagefill($im, 0, 0, imagecolorallocate($im, 255, 255, 255));
        imagealphablending($im, true);
        if ($logo = Gd::charger(public_path('images/logo-noir.png'))) {
            $h = 90;
            imagecopyresampled($im, $logo, self::M, 60, 0, 0, (int) (imagesx($logo) * $h / imagesy($logo)), $h, imagesx($logo), imagesy($logo));
        }
        Gd::texte($im, 'ÉQUIPES INSCRITES', 40, 800, self::NAVY, self::L - self::M, 112, 'd');
        imagefilledrectangle($im, self::M, 172, self::L - self::M, 176, Gd::c($im, self::NAVY));
        Gd::texte($im, $t->nom, Gd::ajuster($t->nom, self::L - 2 * self::M, 30, 18, 800), 800, self::NAVY, self::M, 226);
        $approuvees = $toutes->where('statut', \App\Enums\StatutEquipe::Approuve->label())->count();
        $resume = $toutes->count().' équipe(s) : '.$approuvees.' approuvée(s), '.($toutes->count() - $approuvees).' en attente · '
            .($t->date_debut ? 'du '.$t->date_debut->translatedFormat('j F').($t->date_fin ? ' au '.$t->date_fin->translatedFormat('j F Y') : '') : '')
            .($t->ville ? ' · '.$t->ville->nom : '');
        Gd::texte($im, $resume, Gd::ajuster($resume, self::L - 2 * self::M, 20, 14, 500), 500, [20, 24, 40], self::M, 266);

        $cols = [['N°', 0.06], ['Équipe', 0.32], ['Ville', 0.18], ['Statut', 0.13], [$t->estElimination() ? 'Tête de série' : 'Poule', 0.13], ['Joueurs', 0.08], ['Licences', 0.1]];
        $l = self::L - 2 * self::M;
        $y = 320;
        imagefilledrectangle($im, self::M, $y, self::M + $l, $y + 50, Gd::c($im, [235, 238, 247]));
        $xs = [];
        $x = self::M;
        foreach ($cols as [$titre, $part]) {
            $xs[] = [$x, (int) ($l * $part)];
            Gd::texte($im, mb_strtoupper($titre), 15, 800, self::GRIS, $x + 12, $y + 33);
            $x += (int) ($l * $part);
        }
        $y += 50;
        foreach ($paquet->values() as $k => $r) {
            if ($k % 2 === 1) {
                imagefilledrectangle($im, self::M, $y, self::M + $l, $y + self::LIGNE, Gd::c($im, [248, 249, 253]));
            }
            $valeurs = [(string) $r['n'], $r['nom'], $r['ville'], $r['statut'], $r['poule'], (string) $r['joueurs'], (string) $r['licences']];
            foreach ($valeurs as $c => $v) {
                [$cx, $cl] = $xs[$c];
                $g = $c === 1 ? 700 : 500;
                $taille = $c === 1 ? Gd::ajuster($v, $cl - 24, 21, 15, 700) : 18;
                Gd::texte($im, Gd::lignes($v, $taille, $g, $cl - 24, 1)[0] ?? '', $taille, $g, $c === 3 && $r['statut'] !== \App\Enums\StatutEquipe::Approuve->label() ? [180, 83, 9] : [20, 24, 40], $cx + 12, $y + 41);
            }
            imageline($im, self::M, $y + self::LIGNE, self::M + $l, $y + self::LIGNE, Gd::c($im, self::TRAIT));
            $y += self::LIGNE;
        }
        if ($paquet->isEmpty()) {
            Gd::texte($im, 'Aucune équipe inscrite pour l’instant.', 22, 500, self::GRIS, self::M + 12, $y + 60);
        }
        imageline($im, self::M, self::H - 80, self::L - self::M, self::H - 80, Gd::c($im, self::TRAIT));
        Gd::texte($im, 'Mondialito Sports · liste générée le '.now()->translatedFormat('j F Y à H\hi'), 15, 500, self::GRIS, self::M, self::H - 48);
        Gd::texte($im, 'Page '.$numero.' / '.$total, 15, 600, self::GRIS, self::L - self::M, self::H - 48, 'd');

        return $im;
    }
}
