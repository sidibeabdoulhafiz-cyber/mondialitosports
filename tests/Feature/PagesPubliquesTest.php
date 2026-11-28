<?php

use App\Livewire\Public\Contact;
use App\Livewire\Tournoi\Matchs;
use App\Mail\MessageContact;
use App\Models\Equipe;
use App\Models\Fixture;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

beforeEach(fn () => $this->seed());

test('le module tournoi affiche le match du moment, les buteurs et les classements', function () {
    $this->get('/tournoi/bienvenue')->assertOk()
        ->assertSee('En direct')
        ->assertSee('Meilleurs buteurs')
        ->assertSee('Mondialito Toumodi 2026');

    $this->get('/tournoi/classements')->assertOk()
        ->assertSee('Poule A')
        ->assertSee('Les 2 premiers de chaque poule sont qualifiés.');
});

test('la page Matchs filtre par résultat, par poule et garde le filtre dans l’adresse', function () {
    $c = Livewire::test(Matchs::class)->call('filtrer', 'termine');
    $termines = Fixture::where('statut', 'termine')->count();
    expect(substr_count($c->html(), '<article'))->toBe($termines);

    $poule = \App\Models\Poule::orderBy('nom')->first();
    $c->call('choisirGroupe', 'g'.$poule->id)->call('filtrer', 'tous');
    expect(substr_count($c->html(), '<article'))->toBe(Fixture::where('poule_id', $poule->id)->count());

    $this->get('/tournoi/matchs?filtre=a_venir')->assertOk()->assertSee('Reporté');
    $c->call('choisirGroupe', 'x; drop')->assertSet('groupe', '');
});

test('le tableau final montre les tours et le vainqueur de chaque duel', function () {
    $this->get('/tournoi/1/phase-finale')->assertOk()
        ->assertSee('Quarts de finale')
        ->assertSee('Demi-finales')
        ->assertSee('Finale')
        ->assertSee('À déterminer');
});

test('seules les équipes validées sont publiques', function () {
    $e = Equipe::where('tournoi_id', 1)->first();
    $e->update(['statut' => 'en_attente', 'nom' => 'Équipe en attente XYZ']);
    $this->get('/tournoi/equipes')->assertOk()->assertDontSee('Équipe en attente XYZ');
});

test('l’accueil relie au tournoi en direct et le menu signale le match en cours', function () {
    $this->get('/')->assertOk()
        ->assertSee('Suivre le tournoi')
        ->assertSee('(match en direct)', false);
});

test('le formulaire de contact envoie vraiment le message, et bloque les robots', function () {
    Mail::fake();

    Livewire::test(Contact::class)
        ->set('nom', 'Awa Koné')->set('email', 'awa@exemple.com')->set('message', 'Bonjour, je veux inscrire mon équipe.')
        ->call('envoyer')->assertHasNoErrors()->assertSet('envoye', true);
    Mail::assertSent(MessageContact::class, fn ($m) => $m->hasTo(config('mondialito.email')) && $m->hasReplyTo('awa@exemple.com'));

    Livewire::test(Contact::class)
        ->set('nom', 'Robot')->set('email', 'spam@exemple.com')->set('message', 'Achetez nos produits maintenant !')
        ->set('site_web', 'http://spam')->call('envoyer');
    Mail::assertSentCount(1);
});
