<?php

namespace App\Services;

use App\Enums\ChoixDerniereEquipe;
use App\Models\Fixture;
use App\Models\Phase;
use App\Models\Qualification;
use App\Models\Tournoi;
use App\Support\FormatTournoi;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Qualifiés pour la phase finale.
 *
 * 1. Les « nbr_equipe_qualifie_poule » premiers de chaque poule sont qualifiés directement.
 * 2. Le tableau final doit compter 2, 4, 8, 16 ou 32 équipes (FormatTournoi::placesPour) : les places libres
 *    sont données aux équipes classées juste après la ligne de qualification (les « suivants »), selon le système
 *    du tournoi : meilleurs suivants, tirage au sort, meilleure attaque, fair-play ou match de barrage.
 * 3. Si les poules n'ont pas toutes le même nombre de matchs, les suivants sont comparés par moyenne par match.
 * 4. Égalité parfaite à la limite : l'administration choisit ($choix = équipes retenues).
 *
 * Retour : ['success' => true, 'message'] ; ['success' => false, 'message'] ;
 * ['success' => false, 'action' => 'admin_choisis', 'candidats' => [...], 'places' => n, 'message'] ;
 * ['success' => true, 'action' => 'barrage_cree', 'message'] quand les matchs de barrage viennent d'être créés.
 */
class QualificationService
{
    public function determinerQualifies(Tournoi $tournoi, array $choix = []): array
    {
        try {
            $this->validerTournoi($tournoi);
            $choix = array_map('intval', $choix);

            $directs = $this->extraireQualifies($tournoi);
            $places = FormatTournoi::placesPour(count($directs));
            $manquantes = $places - count($directs);
            $systeme = $tournoi->choix_derniere_equipe ?? ChoixDerniereEquipe::Best4e;

            $complement = [];
            if ($manquantes > 0) {
                $r = $systeme === ChoixDerniereEquipe::Barrage
                    ? $this->parBarrage($tournoi, $manquantes, $choix)
                    : $this->parClassement($tournoi, $systeme, $manquantes, $choix);
                if (! isset($r['equipes'])) {
                    return $r;   // choix de l'administration, ou barrage à jouer
                }
                $complement = $r['equipes'];
            }

            DB::transaction(function () use ($tournoi, $directs, $complement, $systeme) {
                Qualification::where('tournoi_id', $tournoi->id)->delete();
                foreach ($directs as $q) {
                    Qualification::create(['tournoi_id' => $tournoi->id, 'equipe_id' => $q['equipe_id'], 'poule_id' => $q['poule']['id'],
                        'rang' => $q['rang'], 'type' => 'direct']);
                }
                foreach ($complement as $q) {
                    Qualification::create(['tournoi_id' => $tournoi->id, 'equipe_id' => $q['equipe_id'], 'poule_id' => $q['poule']['id'],
                        'rang' => $q['rang'], 'type' => $q['type'] ?? $systeme->value]);
                }
            });
        } catch (\Exception $e) {
            return $this->erreur($e->getMessage());
        }

        $n = count($directs) + count($complement);

        return $this->succes($n.' équipes qualifiées'.($complement ? ' (dont '.count($complement).' par '.$systeme->court().')' : '').'.');
    }

    private function validerTournoi(Tournoi $tournoi): void
    {
        if ($tournoi->poules->isEmpty()) {
            throw new \Exception('Le tournoi ne possède aucune poule.');
        }
        if ($tournoi->classements->isEmpty()) {
            throw new \Exception('Le tournoi ne possède aucun classement.');
        }
        if (! $tournoi->nbr_equipe_qualifie_poule) {
            throw new \Exception('Nombre d’équipes qualifiées par poule non défini : réglez-le dans les paramètres du tournoi.');
        }
    }

    /** Qualifiés directs : les N premiers de chaque poule. */
    public function extraireQualifies(Tournoi $tournoi): array
    {
        $n = (int) $tournoi->nbr_equipe_qualifie_poule;
        $qualifies = [];
        foreach ($tournoi->poules()->with('classements')->get() as $poule) {
            foreach ($poule->classements->sortBy('rang')->take($n) as $c) {
                $qualifies[] = ['equipe_id' => $c->equipe_id, 'rang' => $c->rang, 'poule' => ['id' => $poule->id, 'nom' => $poule->nom]];
            }
        }

        return $qualifies;
    }

    /**
     * Candidats pour les places libres : d'abord le suivant de chaque poule (rang N+1), puis N+2… tant qu'il en faut.
     * Chaque candidat porte ses statistiques, en moyenne par match si les poules ont des nombres de matchs différents.
     */
    public function candidats(Tournoi $tournoi, int $besoin): Collection
    {
        $n = (int) $tournoi->nbr_equipe_qualifie_poule;
        $poules = $tournoi->poules()->with(['classements.equipe'])->get();
        // Poules de tailles différentes, ou nombres de matchs joués différents : comparaison à la moyenne par match
        $tailles = $poules->map(fn ($p) => $p->classements->count())->unique();
        $joues = $poules->map(fn ($p) => (int) $p->classements->max('joue'))->unique();
        $moyenne = $tailles->count() > 1 || $joues->count() > 1;

        $liste = collect();
        $niveau = $n;
        $max = (int) $poules->map(fn ($p) => $p->classements->count())->max();
        while ($liste->count() < $besoin && $niveau < $max) {
            foreach ($poules as $poule) {
                $c = $poule->classements->sortBy('rang')->values()->get($niveau);
                if (! $c) {
                    continue;
                }
                $j = max(1, (int) $c->joue);
                $div = fn ($v) => $moyenne ? round(((float) $v) / $j, 3) : (float) $v;
                $liste->push([
                    'equipe_id' => $c->equipe_id,
                    'equipe_nom' => $c->equipe?->nom ?? 'Équipe',
                    'rang' => $c->rang,
                    'poule' => ['id' => $poule->id, 'nom' => $poule->nom],
                    'points' => $div($c->points),
                    'difference_but' => $div($c->difference_but),
                    'but_marque' => $div($c->but_marque),
                    'discipline' => $div((int) $c->carton_jaune + 3 * (int) $c->carton_rouge),
                    'but_encaisse' => $div($c->but_encaisse),
                    'gagne' => $div($c->gagne),
                    'moyenne' => $moyenne,
                ]);
            }
            $niveau++;
        }

        return $liste;
    }

    /** Clé de comparaison (plus grand = meilleur) selon le système. */
    private function cle(ChoixDerniereEquipe $s, array $c): array
    {
        return match ($s) {
            ChoixDerniereEquipe::MeilleureAttaque => [$c['but_marque'], $c['difference_but'], $c['points']],
            ChoixDerniereEquipe::FairPlay => [-$c['discipline'], $c['points'], $c['difference_but']],
            ChoixDerniereEquipe::MeilleureDefense => [-$c['but_encaisse'], $c['points'], $c['difference_but']],
            ChoixDerniereEquipe::PlusDeVictoires => [$c['gagne'], $c['difference_but'], $c['but_marque']],
            default => [$c['points'], $c['difference_but'], $c['but_marque'], -$c['discipline']],
        };
    }

    private function trier(ChoixDerniereEquipe $s, Collection $liste): Collection
    {
        return $liste->sort(fn ($a, $b) => $this->cle($s, $b) <=> $this->cle($s, $a))->values();
    }

    /**
     * Garde les k meilleurs d'une liste triée. Si la limite tombe au milieu d'une égalité parfaite,
     * l'administration choisit parmi les équipes à égalité ($choix), sinon on lui demande.
     */
    private function retenir(ChoixDerniereEquipe $s, Collection $tries, int $k, array $choix, string $motif): array
    {
        if ($tries->count() <= $k) {
            return ['equipes' => $tries->all()];
        }
        $limite = $this->cle($s, $tries[$k - 1]);
        if ($this->cle($s, $tries[$k]) !== $limite) {
            return ['equipes' => $tries->take($k)->all()];
        }
        $surs = $tries->filter(fn ($c) => $this->cle($s, $c) > $limite)->values();
        $egalite = $tries->filter(fn ($c) => $this->cle($s, $c) === $limite)->values();
        $besoin = $k - $surs->count();

        $retenus = $egalite->whereIn('equipe_id', $choix)->values();
        if ($retenus->count() === $besoin) {
            return ['equipes' => $surs->concat($retenus->map(fn ($c) => $c + ['type' => 'admin_choix']))->all()];
        }

        return [
            'success' => false,
            'action' => 'admin_choisis',
            'message' => $motif.' : '.$egalite->count().' équipes à égalité parfaite pour '.$besoin.' place'.($besoin > 1 ? 's' : '').'. Choisissez.',
            'candidats' => $egalite->all(),
            'places' => $besoin,
        ];
    }

    private function parClassement(Tournoi $t, ChoixDerniereEquipe $s, int $manquantes, array $choix): array
    {
        $liste = $this->candidats($t, $manquantes);
        if ($liste->count() < $manquantes) {
            throw new \Exception('Pas assez d’équipes classées pour compléter le tableau ('.$manquantes.' place(s) libre(s)).');
        }

        if ($s === ChoixDerniereEquipe::Tirage) {
            // Tirage fait une seule fois : même résultat à chaque calcul (graine liée au tournoi et aux candidats)
            $ordre = $liste->sortBy('equipe_id')->values()->all();
            mt_srand(crc32($t->id.':'.implode(',', array_column($ordre, 'equipe_id'))));
            for ($i = count($ordre) - 1; $i > 0; $i--) {
                $j = mt_rand(0, $i);
                [$ordre[$i], $ordre[$j]] = [$ordre[$j], $ordre[$i]];
            }
            mt_srand();

            return ['equipes' => array_slice($ordre, 0, $manquantes)];
        }

        return $this->retenir($s, $this->trier($s, $liste), $manquantes, $choix, 'Places libres');
    }

    /** Matchs de barrage repérés par fixtures.est_barrage. */
    public function matchsBarrage(Tournoi $t): Collection
    {
        return Fixture::with(['equipeDomicile', 'equipeExterieur'])->where('tournoi_id', $t->id)->where('est_barrage', true)->orderBy('id')->get();
    }

    private function parBarrage(Tournoi $t, int $manquantes, array $choix): array
    {
        $matchs = $this->matchsBarrage($t);

        // 1. Pas encore de barrage : les 2 × (places libres) meilleurs suivants s'affrontent, meilleur contre moins bon
        if ($matchs->isEmpty()) {
            $liste = $this->candidats($t, 2 * $manquantes);
            if ($liste->count() < 2 * $manquantes) {
                throw new \Exception('Pas assez d’équipes classées pour organiser '.$manquantes.' barrage(s).');
            }
            $r = $this->retenir(ChoixDerniereEquipe::Best4e, $this->trier(ChoixDerniereEquipe::Best4e, $liste), 2 * $manquantes, $choix, 'Participants au barrage');
            if (! isset($r['equipes'])) {
                return $r;
            }
            $phase = Phase::where('tournoi_id', $t->id)->where('type', 'groupes')->first();
            if (! $phase) {
                throw new \Exception('La phase de groupes est introuvable : générez d’abord les poules.');
            }
            $e = array_values($r['equipes']);
            DB::transaction(function () use ($t, $phase, $e, $manquantes) {
                $numero = (int) Fixture::where('tournoi_id', $t->id)->count();
                // Meilleur contre moins bon ; jamais deux équipes de la même poule (échange avec un autre barrage)
                $duels = [];
                for ($i = 0; $i < $manquantes; $i++) {
                    $duels[] = [$e[$i], $e[2 * $manquantes - 1 - $i]];
                }
                $meme = fn ($a, $b) => ($a['poule']['id'] ?? null) !== null && ($a['poule']['id'] ?? null) === ($b['poule']['id'] ?? null);
                foreach ($duels as $i => [$a, $b]) {
                    if ($meme($a, $b)) {
                        foreach ($duels as $k => [$c, $d]) {
                            if ($k !== $i && ! $meme($a, $d) && ! $meme($c, $b)) {
                                [$duels[$i][1], $duels[$k][1]] = [$d, $b];
                                break;
                            }
                        }
                    }
                }
                foreach ($duels as [$a, $b]) {
                    Fixture::create(['tournoi_id' => $t->id, 'phase_id' => $phase->id, 'est_barrage' => true, 'statut' => 'planifie',
                        'equipe_domicile_id' => $a['equipe_id'], 'equipe_exterieur_id' => $b['equipe_id'],
                        'num_match' => (string) (++$numero)]);
                }
            });

            return ['success' => true, 'action' => 'barrage_cree',
                'message' => $manquantes.' match'.($manquantes > 1 ? 's' : '').' de barrage créé'.($manquantes > 1 ? 's' : '').' : programmez-'.($manquantes > 1 ? 'les' : 'le').' dans « Matchs et résultats », puis actualisez les qualifiés une fois joué'.($manquantes > 1 ? 's' : '').'.'];
        }

        // 2. Barrages joués : les vainqueurs sont qualifiés ; match nul = l'administration désigne le vainqueur
        if ($matchs->contains(fn ($f) => $f->statut?->value !== 'termine' || $f->score_domicile === null)) {
            throw new \Exception('Les matchs de barrage ne sont pas tous terminés.');
        }
        $infos = $this->candidats($t, PHP_INT_MAX)->keyBy('equipe_id');
        $vainqueurs = [];
        $nuls = [];
        foreach ($matchs as $f) {
            if ($f->score_domicile === $f->score_exterieur && ($tab = $f->vainqueurId())) {
                $gagnant = $tab;
                $type = 'barrage';
            } elseif ($f->score_domicile === $f->score_exterieur) {
                $gagnant = in_array((int) $f->equipe_domicile_id, $choix, true) ? $f->equipe_domicile_id
                    : (in_array((int) $f->equipe_exterieur_id, $choix, true) ? $f->equipe_exterieur_id : null);
                if (! $gagnant) {
                    $nuls[] = $f;
                    continue;
                }
                $type = 'admin_choix';
            } else {
                $gagnant = $f->score_domicile > $f->score_exterieur ? $f->equipe_domicile_id : $f->equipe_exterieur_id;
                $type = 'barrage';
            }
            $vainqueurs[] = ($infos[$gagnant] ?? ['equipe_id' => $gagnant, 'rang' => null, 'poule' => ['id' => null, 'nom' => '']]) + ['type' => $type];
        }
        if ($nuls) {
            $f = $nuls[0];

            return ['success' => false, 'action' => 'admin_choisis', 'places' => 1,
                'message' => 'Barrage '.$f->equipeDomicile?->nom.' - '.$f->equipeExterieur?->nom.' : match nul. Indiquez le vainqueur (tirs au but).',
                'candidats' => collect([$f->equipe_domicile_id, $f->equipe_exterieur_id])
                    ->map(fn ($id) => $infos[$id] ?? ['equipe_id' => $id, 'equipe_nom' => \App\Models\Equipe::find($id)?->nom, 'poule' => ['nom' => ''], 'points' => 0])->all(),
                'choix_existants' => $choix];
        }

        return ['equipes' => $vainqueurs];
    }

    private function succes(string $message): array
    {
        return ['success' => true, 'message' => $message];
    }

    private function erreur(string $message): array
    {
        return ['success' => false, 'message' => $message];
    }
}
