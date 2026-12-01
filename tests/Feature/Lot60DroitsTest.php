<?php

use App\Models\Equipe;
use App\Models\OffreBillet;
use App\Models\Paiement;
use App\Models\Tournoi;
use App\Models\User;

/*
 * Matrice des droits (mission §1, §4) : chaque rôle × chaque page sensible.
 * Toute nouvelle page réservée doit être ajoutée ici.
 */
beforeEach(function () {
    $this->seed();
    $this->tournoi = Tournoi::where('slug', 'mondialito-toumodi-2026')->firstOrFail();
    $this->roles = [
        'visiteur' => null,
        'spectateur' => User::factory()->create(['role' => 'spectateur']),
        'president' => User::factory()->create(['role' => 'president']),
        'autre_president' => User::factory()->create(['role' => 'president']),
        'controleur' => User::factory()->create(['role' => 'controleur']),
        'admin' => User::where('role', 'admin')->firstOrFail(),
    ];
    $this->equipe = new Equipe;
    $this->equipe->forceFill(['tournoi_id' => $this->tournoi->id, 'president_id' => $this->roles['president']->id, 'nom' => 'Les Droits FC', 'statut' => 'approuve'])->save();
    $offre = OffreBillet::create(['tournoi_id' => $this->tournoi->id, 'libelle' => 'Tribune', 'prix' => 1000, 'quota' => 10]);
    $commande = app(\App\Services\BilletterieService::class)->commander($offre, $this->roles['spectateur'], 1, ['Awa']);
    $this->paiement = Paiement::where('payable_type', $commande->getMorphClass())->where('payable_id', $commande->id)->firstOrFail();
});

function statutPour($test, ?User $u, string $url): int
{
    auth()->logout();
    if ($u) {
        $test->actingAs($u);
    }

    return $test->get($url)->getStatusCode();
}

test('matrice rôle × page : seuls les ayants droit passent', function () {
    $ok = fn ($s) => $s === 200;
    $refus = fn ($s) => in_array($s, [302, 403, 404], true);   // redirection vers la connexion, interdit ou masqué
    $pages = [
        // page => rôles autorisés
        '/admin' => ['admin'],
        '/admin/paiements' => ['admin'],
        '/admin/utilisateurs' => ['admin'],
        '/controle' => ['controleur', 'admin'],
        route('compte.effectif', $this->equipe) => ['president', 'admin'],
        route('compte.licences', $this->equipe) => ['president', 'admin'],
        route('paiements.suivi', $this->paiement) => ['spectateur', 'admin'],
    ];
    foreach ($pages as $url => $autorises) {
        foreach ($this->roles as $role => $u) {
            $s = statutPour($this, $u, $url);
            $attendu = in_array($role, $autorises, true);
            expect($attendu ? $ok($s) : $refus($s))->toBeTrue("$role sur $url : statut $s");
        }
    }
});

test('politiques : un président ne gère que son équipe, un paiement n’est actionnable que par son auteur', function () {
    $r = $this->roles;
    expect($r['president']->can('gerer', $this->equipe))->toBeTrue()
        ->and($r['autre_president']->can('gerer', $this->equipe))->toBeFalse()
        ->and($r['spectateur']->can('gerer', $this->equipe))->toBeFalse()
        ->and($r['admin']->can('gerer', $this->equipe))->toBeTrue();
    expect($r['spectateur']->can('agir', $this->paiement))->toBeTrue()
        ->and($r['admin']->can('voir', $this->paiement))->toBeTrue()
        ->and($r['admin']->can('agir', $this->paiement))->toBeFalse()
        ->and($r['president']->can('voir', $this->paiement))->toBeFalse();
    // Ancien président (rôle retiré) : plus aucun droit sur son ancienne équipe
    $r['president']->forceFill(['role' => 'spectateur'])->save();
    expect($r['president']->fresh()->can('gerer', $this->equipe))->toBeFalse();
});

test('anti double clic : une seule inscription même si deux demandes arrivent en même temps', function () {
    $verrou = \Illuminate\Support\Facades\Cache::lock('une-seule-fois:test', 20);
    $verrou->get();   // une première demande est en cours
    $execute = false;
    expect(\App\Support\UneSeuleFois::executer('test', function () use (&$execute) { $execute = true; }))->toBeFalse()
        ->and($execute)->toBeFalse();
    $verrou->release();
    expect(\App\Support\UneSeuleFois::executer('test', function () use (&$execute) { $execute = true; }))->toBeTrue()
        ->and($execute)->toBeTrue();
});
