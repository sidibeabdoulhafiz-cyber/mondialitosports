<?php

use App\Livewire\Gestion\Console;
use App\Models\But;
use App\Models\EvenementMatch;
use App\Models\Fixture;
use App\Models\Joueur;
use App\Models\User;
use App\Services\FeuilleMatchService;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed();
    $this->admin = User::where('role', 'admin')->firstOrFail();
    $this->g = User::factory()->create(['role' => 'gestionnaire', 'name' => 'Koffi Gestion']);
    $this->autreG = User::factory()->create(['role' => 'gestionnaire']);
    $this->m = Fixture::whereNotNull('equipe_domicile_id')->whereNotNull('equipe_exterieur_id')
        ->whereHas('equipeDomicile.joueurs')->whereHas('equipeExterieur.joueurs')->firstOrFail();
    $this->m->buts()->withoutGlobalScopes()->delete();
    $this->m->cartons()->withoutGlobalScopes()->delete();
    $this->m->forceFill(['gestionnaire_id' => $this->g->id, 'statut' => 'encours', 'score_domicile' => 0, 'score_exterieur' => 0])->saveQuietly();
    \App\Models\FeuilleMatch::where('fixture_id', $this->m->id)->delete();
    $this->jDom = Joueur::where('equipe_id', $this->m->equipe_domicile_id)->firstOrFail();
    $this->jDom2 = Joueur::where('equipe_id', $this->m->equipe_domicile_id)->whereKeyNot($this->jDom->id)->first();
    $this->jExt = Joueur::where('equipe_id', $this->m->equipe_exterieur_id)->firstOrFail();
    $this->svc = app(FeuilleMatchService::class);
});

test('accès : le gestionnaire attitré et l’administration seulement', function () {
    $this->actingAs($this->g)->get(route('gestion.match', $this->m))->assertOk()->assertSee($this->jDom->nom);
    $this->actingAs($this->g)->get(route('gestion.matchs'))->assertOk()->assertSee($this->m->equipeDomicile->nom);
    $this->actingAs($this->admin)->get(route('gestion.match', $this->m))->assertOk();
    $this->actingAs($this->autreG)->get(route('gestion.match', $this->m))->assertForbidden();
    $this->actingAs(User::factory()->create(['role' => 'president']))->get(route('gestion.match', $this->m))->assertForbidden();
    $this->actingAs(User::factory()->create(['role' => 'president']))->get(route('gestion.matchs'))->assertForbidden();
    $this->actingAs($this->g)->get('/admin')->assertForbidden();   // pas d'accès à l'administration
    expect(fn () => $this->svc->ajouterBut($this->m, $this->jDom->id, 10, auteur: $this->autreG))->toThrow(\Symfony\Component\HttpKernel\Exception\HttpException::class);
});

test('pas de doublon : la même saisie renvoyée ne compte qu’une fois, deux vrais buts restent deux buts', function () {
    $uuid = (string) Str::uuid();
    $this->svc->ajouterBut($this->m, $this->jDom->id, 12, 'normal', $uuid, $this->g);
    $this->svc->ajouterBut($this->m, $this->jDom->id, 12, 'normal', $uuid, $this->g);   // double clic / renvoi réseau
    expect(But::where('fixture_id', $this->m->id)->count())->toBe(1)->and($this->m->fresh()->score_domicile)->toBe(1);

    $this->svc->ajouterBut($this->m, $this->jDom->id, 12, 'normal', (string) Str::uuid(), $this->g);   // même minute, vrai 2e but
    expect(But::where('fixture_id', $this->m->id)->count())->toBe(2)->and($this->m->fresh()->score_domicile)->toBe(2);
    expect(EvenementMatch::where('fixture_id', $this->m->id)->where('type', 'but')->count())->toBe(2)
        ->and(EvenementMatch::where('fixture_id', $this->m->id)->where('type', 'but')->first()->auteur_id)->toBe($this->g->id);
});

test('console : un double appui sur « Enregistrer » ne crée qu’un but', function () {
    $c = Livewire::actingAs($this->g)->test(Console::class, ['fixture' => $this->m])
        ->call('ouvrir', 'but', $this->jExt->id)->set('saisie.minute', 33);
    $jeton = $c->get('jeton');
    $c->call('enregistrer')->call('enregistrer')->assertSet('saisie', null);
    expect(But::where('fixture_id', $this->m->id)->count())->toBe(1)
        ->and(But::where('fixture_id', $this->m->id)->first()->uuid)->toBe($jeton)->and($this->m->fresh()->score_exterieur)->toBe(1);
    // Le jeton ne peut pas être modifié par le navigateur
    $c->call('ouvrir', 'but', $this->jExt->id);
    expect(fn () => $c->set('jeton', (string) Str::uuid()))->toThrow(\Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException::class);
});

test('un seul opérateur : la main se prend, se rend, et seule l’administration peut la reprendre', function () {
    $this->svc->ajouterBut($this->m, $this->jDom->id, 5, auteur: $this->g);   // prend la main
    expect($this->svc->operateurActif($this->m)?->id)->toBe($this->g->id);

    expect(fn () => $this->svc->ajouterCarton($this->m, $this->jExt->id, 6, 'jaune', auteur: $this->admin))->toThrow(ValidationException::class);
    expect(\App\Models\Carton::where('fixture_id', $this->m->id)->count())->toBe(0);

    $this->svc->prendreLaMain($this->m, $this->admin, transfert: true);   // transfert, journalisé
    expect($this->svc->operateurActif($this->m)?->id)->toBe($this->admin->id)
        ->and(EvenementMatch::where('fixture_id', $this->m->id)->where('type', 'transfert')->exists())->toBeTrue();
    expect(fn () => $this->svc->ajouterBut($this->m, $this->jDom->id, 7, auteur: $this->g))->toThrow(ValidationException::class);

    $this->svc->rendreLaMain($this->m, $this->admin);
    $this->svc->ajouterBut($this->m, $this->jDom->id, 8, auteur: $this->g);
    expect($this->m->fresh()->score_domicile)->toBe(2);

    // Verrou expiré : un autre opérateur autorisé peut saisir
    $this->travel(FeuilleMatchService::VERROU_MINUTES + 1)->minutes();
    $this->svc->ajouterBut($this->m, $this->jExt->id, 70, auteur: $this->admin);
    expect($this->svc->operateurActif($this->m)?->id)->toBe($this->admin->id);
});

test('correction : un but annulé ne compte plus mais reste tracé avec son motif', function () {
    $b = $this->svc->ajouterBut($this->m, $this->jDom->id, 20, auteur: $this->g);
    $this->svc->supprimerBut($this->m, $b->id, null, $this->g);
    expect($this->m->fresh()->score_domicile)->toBe(0)->and(But::where('fixture_id', $this->m->id)->count())->toBe(0)
        ->and(But::withoutGlobalScopes()->find($b->id)->annule_par)->toBe($this->g->id);
    $j = EvenementMatch::where('type', 'correction')->firstOrFail();
    expect($j->motif)->toBe('Erreur de saisie')->and($j->auteur_id)->toBe($this->g->id);

    // Match terminé : motif obligatoire
    $b2 = $this->svc->ajouterBut($this->m, $this->jDom->id, 30, auteur: $this->g);
    $this->svc->changerStatut($this->m, 'termine', $this->g);
    expect(fn () => $this->svc->supprimerBut($this->m, $b2->id, null, $this->g))->toThrow(ValidationException::class);
    $this->svc->supprimerBut($this->m, $b2->id, 'Hors-jeu signalé par l’arbitre', $this->g);
    expect($this->m->fresh()->score_domicile)->toBe(0)
        ->and(EvenementMatch::where('type', 'fin')->exists())->toBeTrue();
});

test('validation officielle : plus aucune saisie du gestionnaire, correction admin avec motif seulement', function () {
    $this->svc->ajouterBut($this->m, $this->jDom->id, 10, auteur: $this->g);
    expect(fn () => $this->svc->valider($this->m, $this->admin))->toThrow(ValidationException::class);   // match pas terminé
    $this->svc->changerStatut($this->m, 'termine', $this->g);
    expect(fn () => $this->svc->valider($this->m, $this->g))->toThrow(\Symfony\Component\HttpKernel\Exception\HttpException::class);
    $this->svc->valider($this->m, $this->admin, 'RAS');
    expect($this->m->fresh()->feuilleMatch->valide_par)->toBe($this->admin->id);

    expect(fn () => $this->svc->ajouterBut($this->m, $this->jDom->id, 80, auteur: $this->g))->toThrow(ValidationException::class);
    $b = But::where('fixture_id', $this->m->id)->firstOrFail();
    expect(fn () => $this->svc->supprimerBut($this->m, $b->id, null, $this->admin))->toThrow(ValidationException::class);
    $this->svc->supprimerBut($this->m, $b->id, 'Réclamation acceptée par la commission', $this->admin);
    expect($this->m->fresh()->score_domicile)->toBe(0);
    $this->actingAs($this->g)->get(route('gestion.match', $this->m))->assertOk()->assertSee('Feuille validée');
});

test('remplacement et incident : même équipe exigée, tout est journalisé', function () {
    expect(fn () => $this->svc->remplacement($this->m, $this->jDom->id, $this->jExt->id, 60, auteur: $this->g))->toThrow(ValidationException::class);
    if ($this->jDom2) {
        $uuid = (string) Str::uuid();
        $this->svc->remplacement($this->m, $this->jDom->id, $this->jDom2->id, 60, $uuid, $this->g);
        $this->svc->remplacement($this->m, $this->jDom->id, $this->jDom2->id, 60, $uuid, $this->g);
        expect(EvenementMatch::where('type', 'remplacement')->count())->toBe(1);
    }
    $this->svc->incident($this->m, 'Coupure de courant, reprise après 10 minutes', 55, $this->m->equipe_domicile_id, auteur: $this->g);
    expect(EvenementMatch::where('type', 'incident')->first()->details)->toContain('Coupure');
});
