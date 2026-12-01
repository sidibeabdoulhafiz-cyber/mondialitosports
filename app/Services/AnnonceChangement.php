<?php

namespace App\Services;

use App\Models\Actualite;
use App\Models\Annonce;
use App\Models\Fixture;
use App\Models\Tournoi;
use App\Models\Ville;
use App\Support\Gd;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Après la modification d'un tournoi ou d'un match : prépare l'annonce (titre, texte, dates) et la publie
 * en actualité ou en annonce, liée au tournoi / match, avec une image par défaut si l'admin n'en met pas.
 */
class AnnonceChangement
{
    /** Champs suivis : leur modification propose une annonce. */
    public const CHAMPS_MATCH = ['date_planifie', 'terrain', 'equipe_domicile_id', 'equipe_exterieur_id', 'statut', 'est_publie'];

    public const CHAMPS_TOURNOI = ['date_debut', 'date_fin', 'ville_id', 'nom', 'statut', 'montant_inscription', 'tirage_at', 'tirage_lieu'];

    /**
     * Ce qui a changé, prêt pour le formulaire d'annonce, ou null si rien d'intéressant pour le public.
     *
     * @param  array<string, mixed>  $avant  valeurs avant l'enregistrement
     */
    public function preparer(Model $cible, array $avant): ?array
    {
        $champs = $cible instanceof Fixture ? self::CHAMPS_MATCH : self::CHAMPS_TOURNOI;
        $changes = array_values(array_filter($champs, fn ($c) => array_key_exists($c, $avant) && $this->valeur($avant[$c]) !== $this->valeur($cible->getAttribute($c))));
        if (! $changes) {
            return null;
        }

        return $cible instanceof Fixture ? $this->pourMatch($cible, $avant, $changes) : $this->pourTournoi($cible, $avant, $changes);
    }

    private function valeur(mixed $v): ?string
    {
        return match (true) {
            $v === null || $v === '' => null,
            $v instanceof CarbonInterface => $v->format('Y-m-d H:i'),
            $v instanceof \BackedEnum => (string) $v->value,
            is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}/', $v) => Carbon::parse($v)->format('Y-m-d H:i'),
            is_bool($v) => $v ? '1' : '0',
            default => (string) $v,
        };
    }

    private function date(mixed $v): ?Carbon
    {
        return $v ? Carbon::parse($v instanceof CarbonInterface ? $v->toDateTimeString() : $v) : null;
    }

    private function pourMatch(Fixture $f, array $avant, array $changes): array
    {
        $f->loadMissing(['equipeDomicile', 'equipeExterieur', 'tournoi']);
        $phase = $f->poule?->nom ?? $f->libelleTour();
        $affiche = $f->equipeDomicile || $f->equipeExterieur
            ? ($f->equipeDomicile?->nom ?? 'À déterminer').' – '.($f->equipeExterieur?->nom ?? 'À déterminer')
            : $phase;
        $ancienne = $this->date($avant['date_planifie'] ?? null);
        $nouvelle = $f->date_planifie;
        $complet = fn (?CarbonInterface $d) => $d ? $d->translatedFormat('l j F').' à '.$d->format('H\hi') : 'une date à venir';
        $lieu = $f->terrain ? ' au '.$f->terrain : '';
        $contexte = $affiche === $phase ? 'Le match « '.$phase.' » ('.$f->tournoi?->nom.')' : 'Le match '.$affiche.' ('.$phase.', '.$f->tournoi?->nom.')';

        if (in_array('date_planifie', $changes, true)) {
            $memeJour = $ancienne && $nouvelle && $ancienne->isSameDay($nouvelle);
            [$sujet, $texte] = match (true) {
                ! $nouvelle => ['Match reporté', $contexte.' initialement prévu le '.$complet($ancienne).' est reporté. La nouvelle date sera annoncée très bientôt.'],
                ! $ancienne => ['Match programmé', $contexte.' se jouera le '.$complet($nouvelle).$lieu.'.'],
                $memeJour => ['Changement d’horaire', $contexte.' du '.$nouvelle->translatedFormat('l j F').' se jouera à '.$nouvelle->format('H\hi').' au lieu de '.$ancienne->format('H\hi').$lieu.'.'],
                $nouvelle->greaterThan($ancienne) => ['Changement de date', $contexte.' initialement prévu le '.$complet($ancienne).' est reporté au '.$complet($nouvelle).$lieu.'.'],
                default => ['Changement de date', $contexte.' initialement prévu le '.$complet($ancienne).' est avancé au '.$complet($nouvelle).$lieu.'.'],
            };
        } elseif (in_array('terrain', $changes, true)) {
            [$sujet, $texte] = ['Changement de lieu', $contexte.($nouvelle ? ' du '.$complet($nouvelle) : '').' se jouera au '.($f->terrain ?: 'lieu qui sera communiqué').(filled($avant['terrain'] ?? null) ? ' et non plus au '.$avant['terrain'] : '').'.'];
        } else {
            [$sujet, $texte] = ['Information', $contexte.' a été mis à jour. Retrouvez tous les détails sur Mondialito Sports.'];
        }
        if (filled($f->motif_report) && in_array('date_planifie', $changes, true)) {
            $texte .= ' Motif : '.rtrim($f->motif_report, '.').'.';
        }

        return [
            'sujet' => $sujet,
            'titre' => Str::limit($sujet.' – '.$affiche, 120, ''),
            'texte' => $texte.' Merci de prendre note.',
            'ancienne' => $ancienne ? $complet($ancienne) : null,
            'nouvelle' => in_array('date_planifie', $changes, true) ? $complet($nouvelle) : null,
            'lien' => route('tournois.match', [$f->tournoi, $f->id]),
            'cible' => 'Match '.$affiche.' · '.$f->tournoi?->nom,
            'changes' => $changes,
        ];
    }

    private function pourTournoi(Tournoi $t, array $avant, array $changes): array
    {
        $debutAvant = $this->date($avant['date_debut'] ?? null);
        $finAvant = $this->date($avant['date_fin'] ?? null);
        $periode = fn (?CarbonInterface $d, ?CarbonInterface $f) => $d ? 'du '.$d->translatedFormat('j F').($f && ! $f->isSameDay($d) ? ' au '.$f->translatedFormat('j F Y') : ' '.$d->year) : 'à une date à venir';
        $ville = $t->ville?->nom;
        $nom = 'Le tournoi '.$t->nom;
        $datesChangent = array_intersect(['date_debut', 'date_fin'], $changes);

        if ($datesChangent) {
            $sens = $t->date_debut && $debutAvant && $t->date_debut->lessThan($debutAvant) ? 'avancé' : 'reporté';
            [$sujet, $texte] = ['Changement de date', $nom.' initialement prévu '.$periode($debutAvant, $finAvant).' est '.$sens.' '.$periode($t->date_debut, $t->date_fin).($ville ? ' à '.$ville : '').'.'];
        } elseif (in_array('ville_id', $changes, true)) {
            $ancienne = Ville::find($avant['ville_id'] ?? null)?->nom;
            [$sujet, $texte] = ['Changement de lieu', $nom.' ('.$periode($t->date_debut, $t->date_fin).') se jouera à '.($ville ?: 'un lieu qui sera communiqué').($ancienne ? ' et non plus à '.$ancienne : '').'.'];
        } elseif (array_intersect(['tirage_at', 'tirage_lieu'], $changes) && $t->tirage_at) {
            [$sujet, $texte] = ['Tirage au sort', 'Le tirage au sort de '.$t->nom.' aura lieu le '.$t->tirage_at->translatedFormat('l j F').' à '.$t->tirage_at->format('H\hi').($t->tirage_lieu ? ', '.$t->tirage_lieu : '').'.'];
        } else {
            [$sujet, $texte] = ['Information', 'Des informations ont changé pour '.$t->nom.'. Retrouvez tous les détails sur Mondialito Sports.'];
        }
        if (filled($t->motif_report) && $datesChangent) {
            $texte .= ' Motif : '.rtrim($t->motif_report, '.').'.';
        }

        return [
            'sujet' => $sujet,
            'titre' => Str::limit($sujet.' – '.$t->nom, 120, ''),
            'texte' => $texte.' Merci de prendre note.',
            'ancienne' => $datesChangent ? $periode($debutAvant, $finAvant) : null,
            'nouvelle' => $datesChangent ? $periode($t->date_debut, $t->date_fin) : null,
            'lien' => route('tournois.show', $t),
            'cible' => 'Tournoi '.$t->nom,
            'changes' => $changes,
        ];
    }

    /**
     * Crée l'actualité ou l'annonce. $data : type (actualite|annonce), titre, texte, image (facultative), statut (publie|brouillon).
     */
    public function creer(Model $cible, array $data, array $prepa): Actualite|Annonce
    {
        $fixture = $cible instanceof Fixture ? $cible : null;
        $tournoi = $fixture ? $fixture->tournoi : $cible;
        $publie = ($data['statut'] ?? 'publie') === 'publie';
        $image = filled($data['image'] ?? null) ? $data['image'] : $this->imageParDefaut($cible, $data['type'] ?? 'actualite', $prepa);
        $liens = ['tournoi_id' => $tournoi?->id, 'fixture_id' => $fixture?->id];

        if (($data['type'] ?? 'actualite') === 'annonce') {
            $date = $fixture?->date_planifie ?? $tournoi?->date_fin;

            return Annonce::create($liens + [
                'titre' => Str::limit($data['titre'], 120, ''),
                'texte' => Str::limit($data['texte'], 300),
                'image' => $image,
                'lien' => $prepa['lien'],
                'libelle_bouton' => $fixture ? 'Voir le match' : 'Voir le tournoi',
                'annonceur' => 'Mondialito Sports',
                'emplacements' => ['tournoi', 'accueil'],
                'debut_at' => today(),
                'fin_at' => $date && $date->isFuture() ? $date->copy()->addDay() : today()->addDays(14),
                'ordre' => 0,
                'est_active' => $publie,
            ]);
        }

        return Actualite::create($liens + [
            'user_id' => auth()->id(),
            'titre' => $data['titre'],
            // Chapeau court (le texte complet suit) : « Changement de date : désormais vendredi 11 décembre à 17h30. »
            'resume' => Str::limit(($prepa['nouvelle'] ?? null) ? $prepa['sujet'].' : désormais '.$prepa['nouvelle'].'.' : $prepa['sujet'].' – '.$prepa['cible'].'.', 290),
            'categorie' => 'Communiqués',
            'mots_cles' => $tournoi?->nom,
            'image' => $image,
            'contenu' => $data['texte']."\n\n[".($fixture ? 'Voir le match' : 'Voir le tournoi').']('.$prepa['lien'].')',
            'est_publie' => $publie,
            'published_at' => $publie ? now() : null,
        ]);
    }

    /** Image par défaut aux couleurs Mondialito : le sujet (« Changement de date »), le tournoi / match, la nouvelle date. */
    public function imageParDefaut(Model $cible, string $type, array $prepa): ?string
    {
        $dossier = $type === 'annonce' ? 'annonces' : 'actualites';
        $chemin = $dossier.'/info-'.Str::random(10).'.jpg';
        if (Gd::disponible()) {
            File::ensureDirectoryExists(\App\Support\Fichiers::chemin($dossier));
            file_put_contents(\App\Support\Fichiers::chemin($chemin), app(VisuelPartage::class)->imageMarque());

            return $chemin;
        }
        if (is_file(public_path('images/partage-defaut.jpg'))) {
            File::ensureDirectoryExists(\App\Support\Fichiers::chemin($dossier));
            copy(public_path('images/partage-defaut.jpg'), \App\Support\Fichiers::chemin($chemin));

            return $chemin;
        }

        return null;
    }
}
