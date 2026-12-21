<?php

use App\Livewire\Billetterie\Offre;
use App\Models\OffreBillet;
use App\Models\Ticket;
use App\Models\Tournoi;
use App\Models\User;
use App\Services\BilletterieService;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed();
    $this->offre = OffreBillet::create(['tournoi_id' => Tournoi::actif()->id, 'libelle' => 'Tribune test', 'prix' => 0, 'max_par_commande' => 5]);
});

test('le nombre de billets et les noms saisis reviennent après la connexion', function () {
    Livewire::test(Offre::class, ['offre' => $this->offre])
        ->call('changerQuantite', 1)->call('changerQuantite', 1)
        ->set('titulaires.0', 'Awa Koné')->set('titulaires.1', 'Yao Kouassi')->set('titulaires.2', 'Fatou Traoré')
        ->call('commander')->assertRedirect(route('login'));

    // Une autre offre ne reprend pas cette saisie
    $autre = OffreBillet::create(['tournoi_id' => Tournoi::actif()->id, 'libelle' => 'Autre', 'prix' => 0, 'max_par_commande' => 5]);
    Livewire::test(Offre::class, ['offre' => $autre])->assertSet('quantite', 1);

    // Vraie connexion : la session est régénérée, la saisie reste
    $u = User::factory()->create();
    $this->post(route('login'), ['email' => $u->email, 'password' => 'password']);
    $this->actingAs($u);

    Livewire::test(Offre::class, ['offre' => $this->offre])
        ->assertSet('quantite', 3)->assertSet('titulaires', ['Awa Koné', 'Yao Kouassi', 'Fatou Traoré'])
        ->call('commander')->assertHasNoErrors();
    expect(Ticket::where('offre_billet_id', $this->offre->id)->orderBy('id')->pluck('titulaire')->all())->toBe(['Awa Koné', 'Yao Kouassi', 'Fatou Traoré']);

    // Commande passée : la page repart à zéro
    Livewire::test(Offre::class, ['offre' => $this->offre])->assertSet('quantite', 1)->assertSet('titulaires', [$u->name]);
});

test('la saisie reprise est ramenée aux places restantes', function () {
    session()->put('achat_billets.'.$this->offre->id, ['quantite' => 4, 'titulaires' => ['', 'B Deux', 'C Trois', 'D Quatre']]);
    $this->offre->forceFill(['quota' => 2])->save();
    $u = User::factory()->create();
    Livewire::actingAs($u)->test(Offre::class, ['offre' => $this->offre->fresh()])
        ->assertSet('quantite', 2)->assertSet('titulaires', [$u->name, 'B Deux']);
});

test('impression : tous les billets valides de la commande, un par page, pour l’acheteur seulement', function () {
    $u = User::factory()->create();
    $c = app(BilletterieService::class)->commander($this->offre, $u, 3, ['Awa Koné', 'Yao Kouassi', 'Fatou Traoré']);
    [$a, $b, $d] = $c->tickets()->orderBy('id')->get()->all();
    $b->forceFill(['statut' => 'utilise'])->save();

    $this->get(route('billets.imprimer', $a))->assertRedirect();
    $this->actingAs(User::factory()->create())->get(route('billets.imprimer', $a))->assertNotFound();

    $this->actingAs($u)->get(route('billets.show', $a))->assertOk()->assertSee('Imprimer les 2 billets, un par page');
    $r = $this->get(route('billets.imprimer', $a))->assertOk()
        ->assertSee('Awa Koné')->assertSee($d->numero)->assertDontSee('Yao Kouassi')->assertSee('noindex', false);
    expect(substr_count($r->getContent(), '<article class="billet">'))->toBe(2);
});
