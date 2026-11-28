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

test('une actualité est mise en forme sans danger et référencée avec ses mots-clés', function () {
    $a = \App\Models\Actualite::create([
        'titre' => 'Les Lions de Cocody sacrés',
        'resume' => 'Les Lions de Cocody remportent le Mondialito Toumodi 2026.',
        'contenu' => "## La finale\n\nUn match **historique**.\n\n<script>alert(1)</script>\n\n[piège](javascript:alert(1))",
        'mots_cles' => 'Lions de Cocody, Toumodi; finale, toumodi',
        'est_publie' => true,
    ]);

    expect($a->user_id)->not->toBeNull()
        ->and($a->mots_cles)->toBe('Lions de Cocody, Toumodi, finale');

    $this->get(route('actualites.show', $a->slug))->assertOk()
        ->assertSee('<h2>La finale</h2>', false)
        ->assertSee('<strong>historique</strong>', false)
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertDontSee('javascript:alert', false)
        ->assertSee('Les Lions de Cocody remportent le Mondialito Toumodi 2026.', false)
        ->assertSee('"keywords":"Lions de Cocody, Toumodi, finale"', false)
        ->assertSee('BreadcrumbList', false)
        ->assertSee(route('actualites.sujet', 'lions-de-cocody'), false);

    $this->get(route('actualites.sujet', 'lions-de-cocody'))->assertOk()
        ->assertSee('<title>Actualités : Lions de Cocody — Mondialito Sports</title>', false)
        ->assertSee('Les Lions de Cocody sacrés');
    $this->get(route('actualites.sujet', 'sujet-inconnu'))->assertNotFound();

    $this->get('/sitemap.xml')->assertSee('/actualites/sujet/lions-de-cocody');
    $this->get('/actualites/flux.xml')->assertOk()->assertSee('<category>finale</category>', false);

    // Deux articles du même titre : adresses distinctes
    $b = \App\Models\Actualite::create(['titre' => 'Les Lions de Cocody sacrés', 'contenu' => 'Suite', 'est_publie' => true]);
    expect($b->slug)->toBe('les-lions-de-cocody-sacres-2');
});

test('les annonces s’affichent selon l’emplacement et la période, et les clics sont comptés', function () {
    $en = \App\Models\Annonce::create(['titre' => 'Coupe des vétérans', 'lien' => 'https://exemple.ci', 'emplacements' => ['accueil']]);
    \App\Models\Annonce::create(['titre' => 'Annonce expirée', 'emplacements' => ['accueil'], 'fin_at' => now()->subDay()]);
    \App\Models\Annonce::create(['titre' => 'Annonce actualités seulement', 'emplacements' => ['actualites']]);

    $this->get('/')->assertSee('Coupe des vétérans')->assertDontSee('Annonce expirée')->assertDontSee('Annonce actualités seulement')
        ->assertSee('rel="sponsored noopener"', false);

    $this->get(route('annonces.clic', $en))->assertRedirect('https://exemple.ci');
    expect($en->fresh()->clics)->toBe(1);
});

test('l’administration des annonces et le tableau de bord sont réservés aux admins', function () {
    $admin = \App\Models\User::where('role', 'admin')->first();
    $this->actingAs($admin)->get('/admin/annonces')->assertOk();
    $this->actingAs($admin)->get('/dashboard')->assertOk()->assertSee('Matchs joués')->assertSee('Mondialito Toumodi 2026');

    $e = \App\Models\Equipe::first();
    $e->update(['statut' => 'en_attente']);
    \Livewire\Livewire::actingAs($admin)->test(\App\Livewire\Admin\Dashboard::class)->call('approuver', $e->id);
    expect($e->fresh()->statut->value)->toBe('approuve');

    $spectateur = \App\Models\User::factory()->create();
    $this->actingAs($spectateur)->get('/admin/annonces')->assertForbidden();
});
