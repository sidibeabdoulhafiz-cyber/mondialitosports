<?php

namespace Database\Seeders;

use App\Models\But;
use App\Models\Croisement;
use App\Models\Equipe;
use App\Models\Fixture;
use App\Models\Phase;
use App\Models\Poule;
use App\Models\Tournoi;
use App\Services\ClassementService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Compétition de démonstration complète (LOCAL uniquement) :
 * 4 poules de 4, matchs joués / en cours / à venir / reporté, classements,
 * quarts joués, demi-finales en partie jouées, finale à venir, buteurs.
 * Sert à prévisualiser les pages publiques avec des données réalistes.
 */
class DemoCompetitionSeeder extends Seeder
{
    public function run(): void
    {
        mt_srand(2026);
        $tournoi = Tournoi::firstOrFail();
        $tournoi->update([
            'nom' => 'Mondialito Toumodi 2026', 'slug' => 'mondialito-toumodi-2026', 'statut' => 'en_cours',
            'description' => 'Le tournoi de Mondialito Sports à Toumodi : il réunit les jeunes de la ville autour du football. 16 équipes, 4 poules, une seule couronne.',
            'date_debut' => now()->subDays(12)->toDateString(), 'date_fin' => now()->addDays(6)->toDateString(),
        ]);

        $groupes = Phase::where('tournoi_id', $tournoi->id)->where('type', 'groupes')->firstOrFail();
        $groupes->update(['statut' => 'termine']);

        Poule::where('tournoi_id', $tournoi->id)->where('nom', 'Poule E')->each(function ($p) {
            Equipe::where('poule_id', $p->id)->update(['poule_id' => null]);
            $p->delete();
        });

        $terrains = ['Stade municipal de Toumodi', 'Terrain du Lycée moderne', 'Terrain de Kokumbo'];
        $jour = Carbon::now()->subDays(12)->setTime(16, 0);
        $n = 1;

        foreach (Poule::where('tournoi_id', $tournoi->id)->orderBy('nom')->get() as $i => $poule) {
            $equipes = Equipe::where('poule_id', $poule->id)->orderBy('id')->take(4)->get();
            $paires = [[0, 1], [2, 3], [0, 2], [1, 3], [0, 3], [1, 2]];
            foreach ($paires as $k => [$a, $b]) {
                $dom = $equipes[$a];
                $ext = $equipes[$b];
                $f = Fixture::create([
                    'tournoi_id' => $tournoi->id, 'phase_id' => $groupes->id, 'poule_id' => $poule->id,
                    'equipe_domicile_id' => $dom->id, 'equipe_exterieur_id' => $ext->id,
                    'terrain' => $terrains[($i + $k) % 3],
                    'date_planifie' => $jour->copy()->addDays(intdiv($k, 2) * 2 + $i % 2)->addHours(($k % 2) * 2),
                    'statut' => 'termine', 'num_match' => (string) $n++,
                    'score_domicile' => mt_rand(0, 4), 'score_exterieur' => mt_rand(0, 3),
                ]);
                $this->buteurs($f);
            }
            app(ClassementService::class)->recalculer($poule);
        }

        // Phases finales
        $classes = fn ($rang) => Poule::where('tournoi_id', $tournoi->id)->orderBy('nom')->get()
            ->map(fn ($p) => $p->classements()->orderByDesc('points')->orderByDesc('difference_but')->orderByDesc('but_marque')->get()[$rang - 1]->equipe_id);
        $premiers = $classes(1);
        $seconds = $classes(2);
        $quarts = [[$premiers[0], $seconds[1]], [$premiers[1], $seconds[0]], [$premiers[2], $seconds[3]], [$premiers[3], $seconds[2]]];

        $pQ = Phase::where('tournoi_id', $tournoi->id)->where('type', 'quart_finale')->first();
        $pD = Phase::where('tournoi_id', $tournoi->id)->where('type', 'demi_finale')->first();
        $pF = Phase::where('tournoi_id', $tournoi->id)->where('type', 'finale')->first();
        $pQ?->update(['statut' => 'termine', 'type_croisement' => 'poules']);
        $pD?->update(['statut' => 'en_cours', 'type_croisement' => 'poules']);

        $vainqueursQ = [];
        foreach ($quarts as $pos => [$e1, $e2]) {
            $f = $this->match($tournoi, $pQ, $e1, $e2, now()->subDays(2)->setTime(15 + $pos % 2 * 2, 0), 'termine', $n++, true);
            $g = $f->score_domicile > $f->score_exterieur ? $e1 : $e2;
            $vainqueursQ[] = $g;
            Croisement::create(['tournoi_id' => $tournoi->id, 'phase_id' => $pQ->id, 'fixture_id' => $f->id, 'equipe1_id' => $e1, 'equipe2_id' => $e2, 'gagnant_id' => $g, 'position_croisement' => $pos + 1]);
        }

        $d1 = $this->match($tournoi, $pD, $vainqueursQ[0], $vainqueursQ[1], now()->subDay()->setTime(16, 0), 'termine', $n++, true);
        $g1 = $d1->score_domicile > $d1->score_exterieur ? $vainqueursQ[0] : $vainqueursQ[1];
        Croisement::create(['tournoi_id' => $tournoi->id, 'phase_id' => $pD->id, 'fixture_id' => $d1->id, 'equipe1_id' => $vainqueursQ[0], 'equipe2_id' => $vainqueursQ[1], 'gagnant_id' => $g1, 'position_croisement' => 1]);
        $d2 = $this->match($tournoi, $pD, $vainqueursQ[2], $vainqueursQ[3], now()->addDay()->setTime(16, 0), 'planifie', $n++);
        Croisement::create(['tournoi_id' => $tournoi->id, 'phase_id' => $pD->id, 'fixture_id' => $d2->id, 'equipe1_id' => $vainqueursQ[2], 'equipe2_id' => $vainqueursQ[3], 'position_croisement' => 2]);

        $fin = Fixture::create(['tournoi_id' => $tournoi->id, 'phase_id' => $pF->id, 'terrain' => 'Stade municipal de Toumodi',
            'date_planifie' => now()->addDays(5)->setTime(17, 0), 'statut' => 'planifie', 'num_match' => (string) $n++]);
        Croisement::create(['tournoi_id' => $tournoi->id, 'phase_id' => $pF->id, 'fixture_id' => $fin->id, 'equipe1_id' => $g1, 'position_croisement' => 1]);

        // Autres tournois (organisés ou accompagnés par Mondialito Sports) — exemples à adapter dans l'admin
        foreach ([
            ['nom' => 'Challenge KOG 2026', 'description' => 'Challenge organisé en décembre 2026 avec l’accompagnement de Mondialito Sports.', 'est_mondialito' => false, 'organisateur' => 'KOG',
                'parrain' => 'KOG', 'statut' => 'ouvert', 'date_debut' => now()->addDays(14), 'date_fin' => now()->addDays(21), 'montant_inscription' => 25000],
            ['nom' => 'Veteran League', 'description' => 'Le tournoi des anciens : football réservé aux vétérans, dans l’esprit du jeu et de la convivialité.', 'est_mondialito' => true,
                'statut' => 'termine', 'date_debut' => now()->subMonths(3), 'date_fin' => now()->subMonths(3)->addDays(10)],
            ['nom' => 'KO Mondialito', 'description' => 'Format court à élimination directe : chaque match est décisif, pas de seconde chance.', 'est_mondialito' => true,
                'statut' => 'termine', 'date_debut' => now()->subMonths(5), 'date_fin' => now()->subMonths(5)->addDays(3)],
        ] as $autre) {
            Tournoi::create($autre + ['ville_id' => $tournoi->ville_id, 'max_equipe' => 16, 'max_equipe_poule' => 4]);
        }

        // Un match en direct et un match reporté (matchs amicaux de la journée, hors classement)
        $this->match($tournoi, $pD, $premiers[2], $seconds[0], now()->setTime(max(8, now()->hour), 0), 'encours', $n++, false, [1, 1])->update(['num_match' => 'Gala']);
        $this->match($tournoi, $pD, $premiers[3], $seconds[1], now()->addDays(2)->setTime(16, 0), 'reporte', $n++)->update(['num_match' => 'Gala 2']);

        // Compétitions propres à Mondialito Sports : épinglées (toujours affichées sur la page Tournois)
        foreach (['Mondialito Toumodi 2026', 'KO Mondialito', 'Veteran League'] as $i => $nom) {
            Tournoi::where('nom', $nom)->update(['est_epingle' => true, 'ordre_epingle' => $i + 1]);
        }
    }

    private function match(Tournoi $t, Phase $p, int $e1, int $e2, $date, string $statut, int $n, bool $vainqueur = false, ?array $score = null): Fixture
    {
        if ($statut === 'termine') {
            do {
                $score = [mt_rand(0, 4), mt_rand(0, 3)];
            } while ($vainqueur && $score[0] === $score[1]);
        }
        $f = Fixture::create([
            'tournoi_id' => $t->id, 'phase_id' => $p->id, 'equipe_domicile_id' => $e1, 'equipe_exterieur_id' => $e2,
            'terrain' => 'Stade municipal de Toumodi', 'date_planifie' => $date, 'statut' => $statut, 'num_match' => (string) $n,
            'score_domicile' => $score[0] ?? null, 'score_exterieur' => $score[1] ?? null,
        ]);
        $this->buteurs($f);

        return $f;
    }

    private function buteurs(Fixture $f): void
    {
        foreach ([[$f->equipe_domicile_id, $f->score_domicile], [$f->equipe_exterieur_id, $f->score_exterieur]] as [$eq, $nb]) {
            $joueurs = Equipe::find($eq)?->joueurs()->inRandomOrder()->take(3)->pluck('id');
            for ($i = 0; $i < (int) $nb && $joueurs?->isNotEmpty(); $i++) {
                But::create(['fixture_id' => $f->id, 'joueur_id' => $joueurs[$i % $joueurs->count()], 'equipe_id' => $eq, 'minute' => mt_rand(3, 88), 'type' => 'normal']);
            }
        }
    }
}
