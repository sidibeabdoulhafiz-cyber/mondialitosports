<?php

namespace App\Services\Competition;

use App\Enums\StatutEquipe;
use App\Models\Croisement;
use App\Models\DecisionQualification;
use App\Models\Equipe;
use App\Models\Fixture;
use App\Models\JournalCompetition;
use App\Models\Phase;
use App\Models\Tirage;
use App\Models\Tournoi;
use App\Models\User;
use App\Services\PhaseFinaleService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Moteur de l'élimination « tour par tour » (scénario de référence : 24 équipes → 12 → 6 → 3 → finale).
 *
 * À chaque tour :
 *  1. PRÉPARER le tirage (brouillon, aperçu) avec les équipes encore en lice ;
 *     nombre impair → règle choisie avant la compétition : exemption tirée au sort, exemption de la mieux classée
 *     selon les critères, ou repêchage du meilleur perdant. Jamais d'équipe inventée ni de match impossible.
 *  2. PUBLIER : création du tour, des matchs, des exemptions (avec leur raison), e-mail aux présidents.
 *  3. Jouer et valider les matchs ; match nul → tirs au but (ou critères si le règlement le prévoit expressément).
 *  4. CLÔTURER : décisions qualifiée / éliminée / exemptée / repêchée, chacune expliquée ; tour suivant.
 * Un tirage publié ne se modifie pas en silence : on le refait (si aucun match n'a commencé) avec un motif journalisé.
 */
class Moteur
{
    public function __construct(private PhaseFinaleService $phases, private Notifications $notifications) {}

    // ------------------------------------------------------------------ lecture

    /** Phases du tableau « tour par tour », dans l'ordre. */
    public function tours(Tournoi $t): Collection
    {
        return Phase::where('tournoi_id', $t->id)->whereNotNull('numero_tour')->orderBy('numero_tour')->get();
    }

    public function dernierTour(Tournoi $t): ?Phase
    {
        return $this->tours($t)->last();
    }

    public function brouillon(Tournoi $t): ?Tirage
    {
        return Tirage::where('tournoi_id', $t->id)->where('statut', 'brouillon')->latest('id')->first();
    }

    /** Le tour est-il terminé (tous les duels ont un vainqueur, ou peuvent être tranchés) ? */
    public function tourTermine(Phase $p): bool
    {
        return ! Fixture::where('phase_id', $p->id)->where('statut', '!=', 'termine')->exists();
    }

    /** Équipes qui entrent dans le prochain tour. Tour 1 : inscriptions approuvées. */
    public function enLice(Tournoi $t): Collection
    {
        $dernier = $this->dernierTour($t);
        if (! $dernier) {
            return Equipe::where('tournoi_id', $t->id)->where('statut', StatutEquipe::Approuve)->orderBy('id')->get();
        }

        return Equipe::whereIn('id', DecisionQualification::where('phase_id', $dernier->id)
            ->whereIn('decision', ['qualifiee', 'exemptee', 'repechee'])->pluck('equipe_id'))->orderBy('id')->get();
    }

    /**
     * Parcours prévu, calculé à partir des seules règles (aucun match nécessaire) : sert au schéma public et à la
     * réunion des présidents. Exemple 24 équipes : 24 → 12 → 6 → 3 (1 exemptée + 1 barrage) → finale.
     *
     * @return array<int, array{numero: int, nom: string, type: string, equipes: int, matchs: int, exemptes: int, repeches: int, note: ?string}>
     */
    public static function planPrevu(int $n, string $regleImpair = 'exemption_tirage'): array
    {
        $tours = [];
        $numero = 0;
        while ($n > 1 && $numero < 12) {
            $numero++;
            $exemptes = $repeches = 0;
            $note = null;
            if ($n % 2 === 1) {
                if ($regleImpair === 'repechage' && $numero > 1) {
                    $repeches = 1;
                    $note = 'Nombre impair : le meilleur perdant du tour précédent est repêché selon les critères.';
                } else {
                    $exemptes = 1;
                    $note = $regleImpair === 'exemption_criteres' && $numero > 1
                        ? 'Nombre impair : l’équipe la mieux classée selon les critères est exemptée.'
                        : 'Nombre impair : une équipe est exemptée par tirage au sort.';
                }
            }
            $entrants = $n + $repeches;
            [$type, $nom] = self::nomTour($entrants, $exemptes, $numero);
            $matchs = intdiv($entrants - $exemptes, 2);
            $tours[] = compact('numero', 'nom', 'type', 'matchs', 'exemptes', 'repeches', 'note') + ['equipes' => $entrants];
            $n = $matchs + $exemptes;
        }

        return $tours;
    }

    // ------------------------------------------------------------------ 1. préparer

    public function preparer(Tournoi $t, User $admin): Tirage
    {
        abort_unless($admin->estAdmin(), 403);
        if (! $t->estElimination() || $t->mode_elimination !== 'tour_par_tour') {
            throw ValidationException::withMessages(['format' => 'Ce tournoi n’utilise pas l’élimination tour par tour.']);
        }

        // Le tour précédent est clôturé d'abord (décisions enregistrées, même si la préparation échoue ensuite)
        if ($precedent = $this->dernierTour($t)) {
            $this->cloturer($precedent, $admin);
            if (($precedent->type?->value ?? $precedent->type) === 'finale') {
                throw ValidationException::withMessages(['tour' => 'La finale est jouée : le tournoi a son champion.']);
            }
        }

        return DB::transaction(function () use ($t, $admin) {
            Tournoi::whereKey($t->id)->lockForUpdate()->first();
            $dernier = $this->dernierTour($t);
            $equipes = $this->enLice($t)->values();
            $n = $equipes->count();
            if ($n < 2) {
                throw ValidationException::withMessages(['equipes' => $dernier ? 'Il ne reste qu’une équipe.' : 'Il faut au moins 2 équipes approuvées.']);
            }
            $numero = ($dernier?->numero_tour ?? 0) + 1;
            $resultat = $this->tirer($t, $equipes, $dernier);

            Tirage::where('tournoi_id', $t->id)->where('statut', 'brouillon')->update(['statut' => 'abandonne']);
            $tirage = Tirage::create(['tournoi_id' => $t->id, 'numero_tour' => $numero, 'methode' => $resultat['methode'],
                'resultat' => $resultat, 'prepare_par' => $admin->id]);
            JournalCompetition::noter($t, $admin, 'tirage_prepare', 'Tour '.$numero.' : tirage préparé (brouillon), '.$n.' équipe(s).');

            return $tirage;
        });
    }

    /**
     * Tirage d'un tour, côté serveur (random_int). Retourne les duels, exemptions et repêchages avec leurs raisons.
     */
    private function tirer(Tournoi $t, Collection $equipes, ?Phase $precedent): array
    {
        $ids = $equipes->pluck('id')->map(fn ($i) => (int) $i)->all();
        $noms = $equipes->pluck('nom', 'id');
        $exemptes = [];
        $repeches = [];
        $regle = $t->regle_impair ?: 'exemption_tirage';
        $methode = 'Tirage au sort intégral des confrontations';

        if (count($ids) % 2 === 1) {
            $classement = $precedent ? $this->classerCumul($t, $ids, $precedent) : null;
            if ($regle === 'repechage' && $precedent) {
                $perdants = DecisionQualification::where('phase_id', $precedent->id)->where('decision', 'eliminee')->pluck('equipe_id')->map(fn ($i) => (int) $i)->all();
                if ($perdants) {
                    $r = $this->classerCumul($t, $perdants, $precedent);
                    $id = $r['ordre'][0];
                    $ids[] = $id;
                    $noms[$id] = Equipe::find($id)?->nom;
                    $raison = 'Meilleur perdant du tour précédent selon les critères ('.Regles::texte($r['criteres']).')'
                        .(isset($r['ordre'][1], $r['raisons'][$id.'-'.$r['ordre'][1]]) ? ' : '.$r['raisons'][$id.'-'.$r['ordre'][1]] : '');
                    $repeches[] = ['id' => $id, 'nom' => $noms[$id], 'raison' => $raison];
                    $methode = 'Repêchage du meilleur perdant, puis tirage au sort des confrontations';
                }
            }
            if (count($ids) % 2 === 1) {
                if ($regle === 'exemption_criteres' && $classement) {
                    $id = $classement['ordre'][0];
                    $raison = 'Équipe la mieux classée selon les critères ('.Regles::texte($classement['criteres']).')'
                        .(isset($classement['ordre'][1], $classement['raisons'][$id.'-'.$classement['ordre'][1]]) ? ' : '.$classement['raisons'][$id.'-'.$classement['ordre'][1]] : '');
                    $methode = 'Exemption de la mieux classée, puis tirage au sort des confrontations';
                } else {
                    $id = $ids[random_int(0, count($ids) - 1)];
                    $raison = 'Exemption tirée au sort par le serveur (nombre impair d’équipes : '.count($ids).')'
                        .($regle !== 'exemption_tirage' ? '. Règle prévue impossible à ce stade : tirage au sort' : '');
                    $methode = 'Exemption tirée au sort, puis tirage au sort des confrontations';
                }
                $exemptes[] = ['id' => $id, 'nom' => $noms[$id], 'raison' => $raison];
                $ids = array_values(array_diff($ids, [$id]));
            }
        }

        // Mélange de Fisher-Yates avec un générateur aléatoire sûr, puis appariement deux par deux
        for ($i = count($ids) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
        }
        $duels = [];
        foreach (array_chunk($ids, 2) as [$a, $b]) {
            $duels[] = ['a' => $a, 'b' => $b, 'nom_a' => $noms[$a], 'nom_b' => $noms[$b]];
        }

        return ['equipes' => $equipes->count() + count($repeches), 'duels' => $duels, 'exemptes' => $exemptes, 'repeches' => $repeches, 'methode' => $methode];
    }

    /** Classement cumulé (tous les matchs terminés du tournoi) selon les critères de la phase donnée. */
    public function classerCumul(Tournoi $t, array $ids, ?Phase $phase): array
    {
        $matchs = Fixture::where('tournoi_id', $t->id)->where('statut', 'termine')->get();
        $regles = Regles::pour($t, Regles::cles($phase));
        $r = (new Departage($t, new Statistiques($matchs, $ids, Regles::bareme($t))))->classer($ids, $regles['criteres']);

        return $r + ['criteres' => $regles['criteres']];
    }

    // ------------------------------------------------------------------ 2. publier

    public function publier(Tirage $tirage, User $admin): Phase
    {
        abort_unless($admin->estAdmin(), 403);
        $t = $tirage->tournoi;
        $phase = DB::transaction(function () use ($tirage, $admin, $t) {
            Tournoi::whereKey($t->id)->lockForUpdate()->first();
            $tirage->refresh();
            if ($tirage->statut !== 'brouillon') {
                throw ValidationException::withMessages(['tirage' => 'Ce tirage n’est plus un brouillon.']);
            }
            if (Tirage::where('tournoi_id', $t->id)->where('numero_tour', $tirage->numero_tour)->where('statut', 'publie')->exists()) {
                throw ValidationException::withMessages(['tirage' => 'Un tirage est déjà publié pour ce tour.']);
            }
            $r = $tirage->resultat;
            [$type, $nom] = self::nomTour($r['equipes'], count($r['exemptes']), $tirage->numero_tour);
            $cles = Regles::cles(null, $tirage->numero_tour, $type);
            $phase = Phase::create(['tournoi_id' => $t->id, 'type' => $type, 'nom' => $nom, 'ordre' => 100 + $tirage->numero_tour,
                'numero_tour' => $tirage->numero_tour, 'type_croisement' => 'tirage', 'statut' => 'en_cours',
                'regles' => Regles::pour($t, $cles) + ['regle_nul' => $t->regle_nul, 'regle_impair' => $t->regle_impair]]);
            $pos = 0;
            foreach ($r['duels'] as $d) {
                Croisement::create(['tournoi_id' => $t->id, 'phase_id' => $phase->id, 'position_croisement' => ++$pos, 'equipe1_id' => $d['a'], 'equipe2_id' => $d['b']]);
            }
            foreach ($r['exemptes'] as $e) {
                Croisement::create(['tournoi_id' => $t->id, 'phase_id' => $phase->id, 'position_croisement' => ++$pos, 'equipe1_id' => $e['id'], 'equipe2_id' => null, 'gagnant_id' => $e['id']]);
                DecisionQualification::create(['tournoi_id' => $t->id, 'phase_id' => $phase->id, 'equipe_id' => $e['id'], 'decision' => 'exemptee', 'explication' => mb_substr($e['raison'], 0, 255)]);
            }
            // Repêchage : la décision du tour précédent devient « repêchée », avec sa raison
            $precedent = Phase::where('tournoi_id', $t->id)->where('numero_tour', $tirage->numero_tour - 1)->first();
            foreach ($r['repeches'] as $e) {
                DecisionQualification::where('phase_id', $precedent?->id)->where('equipe_id', $e['id'])
                    ->update(['decision' => 'repechee', 'explication' => mb_substr($e['raison'], 0, 255)]);
            }
            $tirage->forceFill(['statut' => 'publie', 'phase_id' => $phase->id, 'publie_par' => $admin->id, 'publie_at' => now()])->save();
            JournalCompetition::noter($t, $admin, 'tirage_publie', $nom.' : tirage publié. '.$tirage->methode.'. '
                .collect($r['duels'])->map(fn ($d) => $d['nom_a'].' – '.$d['nom_b'])->implode(' ; ')
                .($r['exemptes'] ? '. Exemptée : '.collect($r['exemptes'])->pluck('nom')->implode(', ') : ''));

            return $phase;
        });
        $this->phases->creerMatchs($phase);
        $this->notifications->programme($phase->fresh(), 'Tirage publié : '.$phase->nom);

        return $phase;
    }

    /** Type et nom d'un tour selon le nombre d'équipes qui y entrent. */
    public static function nomTour(int $n, int $exemptees, int $numero): array
    {
        return match (true) {
            $n === 2 => ['finale', 'Finale'],
            $n === 3 && $exemptees === 1 => ['barrage', 'Barrage pour la finale'],
            $n === 4 => ['demi_finale', 'Demi-finales'],
            $n === 8 => ['quart_finale', 'Quarts de finale'],
            $n === 16 => ['huitieme_finale', 'Huitièmes de finale'],
            $n === 32 => ['seizieme_finale', 'Seizièmes de finale'],
            $n === 64 => ['trente_deuxieme_finale', 'Trente-deuxièmes de finale'],
            default => ['tour', 'Tour '.$numero.' ('.$n.' équipes'.($exemptees ? ', '.$exemptees.' exemptée' : '').')'],
        };
    }

    /**
     * Refait un tirage déjà publié (aucun match du tour commencé) : motif obligatoire, ancien tirage conservé
     * comme « remplacé », nouveau brouillon à publier. Rien n'est modifié en silence.
     */
    public function refaire(Tirage $tirage, User $admin, string $motif): Tirage
    {
        abort_unless($admin->estAdmin(), 403);
        if ($tirage->statut !== 'publie') {
            throw ValidationException::withMessages(['tirage' => 'Seul un tirage publié peut être refait ; un brouillon se prépare à nouveau.']);
        }
        if (mb_strlen(trim($motif)) < 5) {
            throw ValidationException::withMessages(['motif' => 'Indiquez le motif de la modification (il sera public).']);
        }
        $phase = $tirage->phase;
        if (Fixture::where('phase_id', $phase?->id)->whereIn('statut', ['encours', 'termine'])->exists()) {
            throw ValidationException::withMessages(['tirage' => 'Un match de ce tour a commencé : le tirage ne peut plus être modifié.']);
        }
        if (Phase::where('tournoi_id', $tirage->tournoi_id)->where('numero_tour', '>', $tirage->numero_tour)->exists()) {
            throw ValidationException::withMessages(['tirage' => 'Le tour suivant existe déjà : ce tirage ne peut plus être modifié.']);
        }
        $t = $tirage->tournoi;

        return DB::transaction(function () use ($tirage, $admin, $motif, $phase, $t) {
            $precedent = Phase::where('tournoi_id', $t->id)->where('numero_tour', $tirage->numero_tour - 1)->first();
            foreach ($tirage->resultat['repeches'] ?? [] as $e) {   // le repêchage sera recalculé
                DecisionQualification::where('phase_id', $precedent?->id)->where('equipe_id', $e['id'])->update(['decision' => 'eliminee', 'explication' => 'Éliminée (repêchage annulé avec le tirage)']);
            }
            $phase?->delete();   // matchs, duels et décisions du tour suivent
            $tirage->forceFill(['statut' => 'remplace', 'motif' => mb_substr(trim($motif), 0, 255), 'phase_id' => null])->save();
            JournalCompetition::noter($t, $admin, 'tirage_refait', 'Tour '.$tirage->numero_tour.' : tirage publié le '.$tirage->publie_at?->format('d/m/Y H:i').' annulé. Motif : '.trim($motif));
            $nouveau = $this->preparer($t, $admin);
            $nouveau->forceFill(['remplace_id' => $tirage->id])->save();

            return $nouveau;
        });
    }

    // ------------------------------------------------------------------ 4. clôturer

    /** Décisions de fin de tour (idempotent). Bloque si un match n'est pas terminé ou n'a pas de vainqueur. */
    public function cloturer(Phase $p, ?User $par = null): void
    {
        $t = $p->tournoi;
        $nonTermines = Fixture::where('phase_id', $p->id)->where('statut', '!=', 'termine')->count();
        if ($nonTermines) {
            throw ValidationException::withMessages(['tour' => $nonTermines.' match(s) de « '.$p->nom.' » ne sont pas terminés et validés.']);
        }
        $this->phases->determinerVainqueurs($p);
        $aTrancher = [];
        DB::transaction(function () use ($p, $t, &$aTrancher) {
            foreach (Croisement::with(['fixture', 'equipe1', 'equipe2'])->where('phase_id', $p->id)->whereNotNull('fixture_id')->get() as $c) {
                $f = $c->fixture;
                $gagnant = $c->gagnant_id;
                $comment = null;
                if (! $gagnant && $t->regle_nul === 'criteres') {
                    $r = $this->classerCumul($t, [(int) $c->equipe1_id, (int) $c->equipe2_id], $p);
                    $gagnant = $r['ordre'][0];
                    $comment = 'Match nul : départagée selon le règlement ('.($r['raisons'][$r['ordre'][0].'-'.$r['ordre'][1]] ?? 'égalité parfaite, ordre du tirage').')';
                    $c->update(['gagnant_id' => $gagnant]);
                }
                if (! $gagnant) {
                    $aTrancher[] = ($c->equipe1?->nom).' – '.($c->equipe2?->nom);
                    continue;
                }
                $perdant = (int) $gagnant === (int) $c->equipe1_id ? $c->equipe2 : $c->equipe1;
                $gagnante = (int) $gagnant === (int) $c->equipe1_id ? $c->equipe1 : $c->equipe2;
                $gDom = $f && (int) $gagnant === (int) $f->equipe_domicile_id;
                [$sg, $sp] = $f ? ($gDom ? [$f->score_domicile, $f->score_exterieur] : [$f->score_exterieur, $f->score_domicile]) : [null, null];
                $score = $f ? $sg.'-'.$sp : '';
                $scorePerdant = $f ? $sp.'-'.$sg : '';
                $tab = $tabPerdant = '';
                if ($f && $f->tab_domicile !== null && $f->tab_exterieur !== null) {
                    [$tg, $tp] = $gDom ? [$f->tab_domicile, $f->tab_exterieur] : [$f->tab_exterieur, $f->tab_domicile];
                    $tab = ' (tirs au but '.$tg.'-'.$tp.')';
                    $tabPerdant = ' (tirs au but '.$tp.'-'.$tg.')';
                }
                $finale = ($p->type?->value ?? $p->type) === 'finale';
                DecisionQualification::updateOrCreate(['phase_id' => $p->id, 'equipe_id' => $gagnante->id],
                    ['tournoi_id' => $t->id, 'decision' => $finale ? 'champion' : 'qualifiee', 'explication' => mb_substr($comment ?? ('Vainqueur '.$score.$tab.' contre '.$perdant?->nom), 0, 255)]);
                if ($perdant) {
                    $deja = DecisionQualification::where('phase_id', $p->id)->where('equipe_id', $perdant->id)->value('decision');
                    if ($deja !== 'repechee') {
                        DecisionQualification::updateOrCreate(['phase_id' => $p->id, 'equipe_id' => $perdant->id],
                            ['tournoi_id' => $t->id, 'decision' => 'eliminee', 'explication' => mb_substr(($comment ? 'Match nul '.$scorePerdant.', départagée par le règlement' : 'Battue '.$scorePerdant.$tabPerdant).' par '.$gagnante->nom, 0, 255)]);
                    }
                }
                if ($finale) {
                    $t->forceFill(['champion_id' => $gagnante->id])->saveQuietly();
                }
            }
        });
        if ($aTrancher) {
            throw ValidationException::withMessages(['tour' => 'Match nul sans vainqueur : saisissez les tirs au but de '.implode(', ', $aTrancher).'.']);
        }
        if ($p->statut?->value !== 'termine') {
            $p->forceFill(['statut' => 'termine'])->save();
            JournalCompetition::noter($t, $par, 'tour_cloture', $p->nom.' clôturé : décisions de qualification enregistrées.');
        }
    }

    /** Termine le tournoi après la finale : enregistre le champion. */
    public function terminer(Tournoi $t, User $admin): ?Equipe
    {
        $finale = $this->dernierTour($t);
        if (! $finale || ($finale->type?->value ?? $finale->type) !== 'finale') {
            throw ValidationException::withMessages(['tour' => 'La finale n’est pas encore jouée.']);
        }
        $this->cloturer($finale, $admin);

        return $t->fresh()->champion;
    }

    /**
     * Classement final : champion, finaliste, puis par tour d'élimination (le plus tardif d'abord) ;
     * à tour égal, selon les critères généraux sur tous les matchs du tournoi.
     *
     * @return Collection<int, array{rang: int, equipe: Equipe, statut: string, explication: ?string}>
     */
    public function classementFinal(Tournoi $t): Collection
    {
        $tours = $this->tours($t)->keyBy('id');
        $decisions = DecisionQualification::with('equipe')->whereIn('phase_id', $tours->keys())->get();
        $groupes = [];
        foreach ($decisions as $d) {
            $tour = $tours[$d->phase_id]->numero_tour;
            if ($d->decision === 'champion') {
                $groupes[PHP_INT_MAX][] = [$d, 'Championne'];
            } elseif ($d->decision === 'eliminee') {
                $groupes[$tour][] = [$d, 'Éliminée : '.$tours[$d->phase_id]->nom];
            }
        }
        krsort($groupes);
        $lignes = collect();
        $rang = 0;
        foreach ($groupes as $g) {
            $ids = array_map(fn ($x) => (int) $x[0]->equipe_id, $g);
            $r = count($ids) > 1 ? $this->classerCumul($t, $ids, null) : ['ordre' => $ids, 'raisons' => []];
            $parId = collect($g)->keyBy(fn ($x) => (int) $x[0]->equipe_id);
            $debut = $rang + 1;
            foreach ($r['ordre'] as $i => $id) {
                $rang++;
                $suivant = $r['ordre'][$i + 1] ?? null;
                $lignes->push(['rang' => $rang, 'equipe' => $parId[$id][0]->equipe, 'statut' => $parId[$id][1],
                    'explication' => $suivant !== null && isset($r['raisons'][$id.'-'.$suivant]) ? 'Devant '.$parId[$suivant][0]->equipe?->nom.' : '.$r['raisons'][$id.'-'.$suivant] : null]);
            }
        }

        return $lignes;
    }
}
