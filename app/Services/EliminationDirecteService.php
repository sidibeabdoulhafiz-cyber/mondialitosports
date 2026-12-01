<?php

namespace App\Services;

use App\Enums\StatutEquipe;
use App\Models\Croisement;
use App\Models\Equipe;
use App\Models\Fixture;
use App\Models\Phase;
use App\Models\Tournoi;
use App\Models\User;
use App\Services\Competition\Etapes;
use App\Services\Competition\Regles;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Format « élimination directe » sans poules (mission §6).
 *
 * - Le tableau a la taille de la plus petite puissance de 2 qui contient toutes les équipes (12 → 16, 24 → 32, 48 → 64).
 * - Les places en trop sont des exemptions : les mieux classées des têtes de série passent directement au 2e tour
 *   (12 équipes : 4 exemptées ; 24 : 8 ; 48 : 16).
 * - Ordre des têtes de série : celles fixées par l'administration (1, 2, 3…), puis les autres équipes tirées au sort
 *   (générateur aléatoire sécurisé de PHP). Placement classique du tableau : la tête de série 1 et la 2 ne peuvent se
 *   rencontrer qu'en finale, la 1 et la 4 qu'en demi-finale, etc.
 * - Le tirage est tracé (qui, quand, ordre obtenu, exemptions) et affiché sur le site.
 * - Les tours suivants réutilisent PhaseFinaleService (vainqueurs appariés dans l'ordre du tableau, jusqu'au champion).
 */
class EliminationDirecteService
{
    public const MIN = 2;

    public const MAX = 64;

    /** Type de phase du premier tour selon la taille du tableau. */
    private const PREMIER_TOUR = [2 => 'finale', 4 => 'demi_finale', 8 => 'quart_finale', 16 => 'huitieme_finale', 32 => 'seizieme_finale', 64 => 'trente_deuxieme_finale'];

    private const ORDRE = ['trente_deuxieme_finale' => 2, 'seizieme_finale' => 3, 'huitieme_finale' => 4, 'quart_finale' => 5, 'demi_finale' => 6, 'finale' => 8];

    /** Taille du tableau, exemptions, premier tour, nombre de tours, nombre de matchs pour n équipes. */
    public function plan(int $n): array
    {
        $taille = 2;
        while ($taille < $n) {
            $taille *= 2;
        }
        $type = self::PREMIER_TOUR[$taille] ?? null;

        return [
            'equipes' => $n,
            'taille' => $taille,
            'exemptions' => $taille - $n,
            'premier_tour' => $type ? PhaseFinaleService::NOMS[$type] : null,
            'type_premier_tour' => $type,
            'tours' => (int) log($taille, 2),
            'matchs' => max(0, $n - 1),
            'valide' => $n >= self::MIN && $n <= self::MAX,
        ];
    }

    /**
     * Ordre des têtes de série dans le tableau (position 1 → tête de série n°…) : 1-8-4-5-2-7-3-6 pour 8 places.
     *
     * @return array<int, int>
     */
    public function positions(int $taille): array
    {
        $p = [1];
        while (count($p) < $taille) {
            $n = count($p) * 2;
            $suivant = [];
            foreach ($p as $s) {
                $suivant[] = $s;
                $suivant[] = $n + 1 - $s;
            }
            $p = $suivant;
        }

        return $p;
    }

    /** Équipes qui entrent dans le tableau : inscriptions approuvées. */
    public function equipes(Tournoi $t): Collection
    {
        return Equipe::where('tournoi_id', $t->id)->where('statut', StatutEquipe::Approuve)->orderBy('id')->get();
    }

    /** Règles affichées avant le début, générées si l'administration n'en a pas écrit. */
    public function regles(Tournoi $t): string
    {
        if (filled($t->regles_elimination)) {
            return $t->regles_elimination;
        }
        $criteres = Regles::texte(Regles::generales($t));
        $nul = Regles::NULS[$t->regle_nul ?: 'tirs_au_but'] ?? 'Tirs au but';
        if ($t->estParEtapes()) {
            $lignes = collect((array) $t->etapes)->map(fn ($e) => Etapes::normaliser($e))->map(function ($e, $i) {
                $l = ($i + 1).'. '.$e['nom'].' : '.mb_strtolower(Etapes::APPARIEMENTS[$e['appariement']]).($e['appariement'] === 'tableau' ? ' ('.$e['paires'].')' : '');
                if ($e['qualification_directe']) {
                    $l .= ' ; les '.$e['nombre_directes'].' meilleurs vainqueurs ('.Regles::texte(Etapes::criteresDirectes($e)).') sont qualifiés directement et protégés';
                }

                return $l.'.';
            });

            return $lignes->implode("\n").($t->petite_finale ? "\nMatch pour la 3e place entre les perdants des demi-finales." : '')
                ."\nMatch nul : ".mb_strtolower($nul).'.';
        }
        if ($t->mode_elimination === 'tour_par_tour') {
            return "Élimination directe tour par tour : à chaque tour, les confrontations sont tirées au sort entre les équipes qualifiées.\n"
                .'Match nul : '.mb_strtolower($nul).".\n"
                .'Nombre impair d’équipes : '.mb_strtolower(Regles::IMPAIRS[$t->regle_impair ?: 'exemption_tirage'] ?? '').".\n"
                .'Départage : '.$criteres.'.';
        }
        $p = $this->plan(max((int) $t->max_equipe, 2));

        return "Élimination directe dès le premier tour : chaque match se joue jusqu’à ce qu’il y ait un vainqueur.\n"
            .'Match nul : '.mb_strtolower($nul).".\n"
            .'Tableau de '.$p['taille'].' places pour '.$p['equipes'].' équipes au maximum'
            .($p['exemptions'] ? ' : les têtes de série les mieux classées sont exemptées du premier tour s’il manque des équipes.' : '.')."\n"
            ."Têtes de série fixées par l’organisation ; les autres équipes sont placées par tirage au sort, publié sur le site.\n"
            ."Les têtes de série 1 et 2 ne peuvent se rencontrer qu’en finale.\n"
            .'Départage : '.$criteres.'.';
    }

    /** Le tableau peut-il encore être refait ? Seulement si aucun match n'a commencé. */
    public function peutRefaire(Tournoi $t): bool
    {
        return ! Fixture::where('tournoi_id', $t->id)->whereNotNull('phase_id')->whereIn('statut', ['encours', 'termine'])->exists();
    }

    /**
     * Tire le tableau : têtes de série, tirage au sort des autres, exemptions, matchs du premier tour.
     *
     * @return array{phase: Phase, plan: array, matchs: int}
     */
    public function tirer(Tournoi $t, User $admin): array
    {
        abort_unless($admin->estAdmin(), 403);
        if (! $t->estElimination()) {
            throw ValidationException::withMessages(['format' => 'Ce tournoi se joue avec des poules : le tableau se tire après les poules.']);
        }
        if ($t->estParTours()) {
            throw ValidationException::withMessages(['format' => 'Ce tournoi se joue tour par tour : préparez le tirage de chaque tour.']);
        }
        if (Croisement::where('tournoi_id', $t->id)->exists()) {
            throw ValidationException::withMessages(['tableau' => 'Le tableau est déjà tiré. Refaites-le seulement si aucun match n’a commencé.']);
        }
        $equipes = $this->equipes($t);
        $plan = $this->plan($equipes->count());
        if (! $plan['valide']) {
            throw ValidationException::withMessages(['equipes' => 'Il faut entre '.self::MIN.' et '.self::MAX.' équipes approuvées ('.$equipes->count().' aujourd’hui).']);
        }

        // Têtes de série fixées, puis tirage au sort des autres (mélange de Fisher-Yates avec random_int)
        $fixees = $equipes->filter(fn ($e) => $e->tete_de_serie)->sortBy([['tete_de_serie', 'asc'], ['id', 'asc']])->values();
        $autres = $equipes->reject(fn ($e) => $e->tete_de_serie)->values()->all();
        for ($i = count($autres) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$autres[$i], $autres[$j]] = [$autres[$j], $autres[$i]];
        }
        $ordre = $fixees->concat($autres)->values();   // index 0 = tête de série n°1

        $type = $plan['type_premier_tour'];
        $positions = $this->positions($plan['taille']);
        $matchs = 0;
        $phase = DB::transaction(function () use ($t, $admin, $type, $positions, $ordre, $plan, $fixees) {
            Tournoi::whereKey($t->id)->lockForUpdate()->first();
            if (Croisement::where('tournoi_id', $t->id)->exists()) {
                throw ValidationException::withMessages(['tableau' => 'Le tableau vient d’être tiré.']);
            }
            $phase = Phase::create(['tournoi_id' => $t->id, 'type' => $type, 'nom' => PhaseFinaleService::NOMS[$type],
                'ordre' => self::ORDRE[$type], 'type_croisement' => 'tirage', 'statut' => 'en_cours']);
            $duels = [];
            foreach (array_chunk($positions, 2) as $i => [$s1, $s2]) {
                $a = $ordre->get($s1 - 1);
                $b = $ordre->get($s2 - 1);   // null = exemption (tête de série au-delà du nombre d'équipes)
                Croisement::create(['tournoi_id' => $t->id, 'phase_id' => $phase->id, 'position_croisement' => $i + 1,
                    'equipe1_id' => $a?->id, 'equipe2_id' => $b?->id,
                    'gagnant_id' => $a && ! $b ? $a->id : null]);   // exempté : qualifié d'office
                $duels[] = ['position' => $i + 1, 'tete1' => $s1, 'equipe1' => $a?->nom, 'tete2' => $s2, 'equipe2' => $b?->nom ?? 'Exempt'];
            }
            $t->forceFill(['tirage_tableau' => [
                'annulations' => $t->tirage_tableau['annulations'] ?? [],
                'fait_le' => now()->toIso8601String(),
                'par' => $admin->name,
                'methode' => $fixees->isEmpty() ? 'Tirage au sort intégral' : $fixees->count().' tête(s) de série fixée(s), puis tirage au sort des autres équipes',
                'taille' => $plan['taille'],
                'exemptions' => $plan['exemptions'],
                'ordre' => $ordre->map(fn ($e, $i) => ['tete' => $i + 1, 'equipe_id' => $e->id, 'nom' => $e->nom, 'fixee' => (bool) $e->tete_de_serie])->all(),
                'duels' => $duels,
            ]])->saveQuietly();

            return $phase;
        });
        $matchs = app(PhaseFinaleService::class)->creerMatchs($phase);

        return ['phase' => $phase, 'plan' => $plan, 'matchs' => $matchs];
    }

    /** Annule le tableau (aucun match commencé) pour le retirer, en gardant la trace de l'annulation. */
    public function annuler(Tournoi $t, User $admin, string $motif): void
    {
        abort_unless($admin->estAdmin(), 403);
        if (! $this->peutRefaire($t)) {
            throw ValidationException::withMessages(['tableau' => 'Des matchs ont commencé : le tableau ne peut plus être refait.']);
        }
        if (blank($motif)) {
            throw ValidationException::withMessages(['motif' => 'Indiquez pourquoi le tableau est refait.']);
        }
        DB::transaction(function () use ($t, $admin, $motif) {
            $ancien = $t->tirage_tableau ?? [];
            Phase::where('tournoi_id', $t->id)->where('type', '!=', 'groupes')->get()->each->delete();   // matchs et duels suivent
            // On garde la trace des tirages annulés (date, auteur, motif)
            $annulations = $ancien['annulations'] ?? [];
            $annulations[] = ['tirage_du' => $ancien['fait_le'] ?? null, 'annule_le' => now()->toIso8601String(), 'par' => $admin->name, 'motif' => trim($motif)];
            $t->forceFill(['tirage_tableau' => ['annulations' => $annulations], 'champion_id' => null])->saveQuietly();
        });
    }
}
