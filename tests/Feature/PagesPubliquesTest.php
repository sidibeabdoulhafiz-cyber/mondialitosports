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
    $this->get('/tournois/mondialito-toumodi-2026')->assertOk()
        ->assertSee('En direct')
        ->assertSee('Meilleurs buteurs')
        ->assertSee('Mondialito Toumodi 2026');

    $this->get('/tournois/mondialito-toumodi-2026/classements')->assertOk()
        ->assertSee('Poule A')
        ->assertSee('Les 2 premiers de chaque poule sont qualifiés.');
});

test('la page Matchs sépare direct, à venir et résultats, et filtre par poule', function () {
    $t = \App\Models\Tournoi::first();
    $html = $this->get("/tournois/{$t->slug}/matchs")->assertOk()->getContent();
    // Ordre : En direct, puis À venir, puis Résultats
    expect(strpos($html, 'id="t-direct"'))->toBeLessThan(strpos($html, 'id="t-avenir"'))
        ->and(strpos($html, 'id="t-avenir"'))->toBeLessThan(strpos($html, 'id="t-resultats"'))
        ->and(substr_count($html, '<article'))->toBe(Fixture::where('tournoi_id', $t->id)->whereIn('statut', ['encours', 'planifie', 'reporte', 'termine'])->count());
    $this->get("/tournois/{$t->slug}/matchs")->assertSee('Reporté');

    $poule = \App\Models\Poule::orderBy('nom')->first();
    $c = Livewire::test(Matchs::class, ['tournoi' => $t])->call('choisirGroupe', 'g'.$poule->id);
    expect(substr_count($c->html(), '<article'))->toBe(Fixture::where('poule_id', $poule->id)->count());
    $c->call('choisirGroupe', 'x; drop')->assertSet('groupe', '');
});

test('le tableau final montre les tours et le vainqueur de chaque duel', function () {
    $this->get('/tournois/mondialito-toumodi-2026/phase-finale')->assertOk()
        ->assertSee('Quarts de finale')
        ->assertSee('Demi-finales')
        ->assertSee('Finale')
        ->assertSee('À déterminer');
});

test('seules les équipes validées sont publiques', function () {
    $e = Equipe::where('tournoi_id', 1)->first();
    $e->update(['statut' => 'en_attente', 'nom' => 'Équipe en attente XYZ']);
    $this->get('/tournois/mondialito-toumodi-2026/equipes')->assertOk()->assertDontSee('Équipe en attente XYZ');
});

test('l’accueil relie au tournoi en direct et le menu signale le match en cours', function () {
    \App\Models\Actualite::create(['titre' => 'Mbappé décisif en Ligue des champions', 'categorie' => 'Football', 'contenu' => 'Texte', 'est_publie' => true]);
    $this->get('/')->assertOk()
        ->assertSee('Le tournoi en ce moment')->assertSee('aria-roledescription="carrousel"', false)->assertSee('Nos services')->assertSee('Mbappé décisif en Ligue des champions')
        ->assertSee('(match en direct)', false);
});

test('le formulaire de contact envoie vraiment le message, et bloque les robots', function () {
    Mail::fake();

    Livewire::test(Contact::class)
        ->set('objet', 'documents')->set('nom', 'Awa Koné')->set('email', 'awa@exemple.com')->set('telephone', '07 00 00 00 01')
        ->set('message', 'Bonjour, il nous faut un règlement pour notre tournoi.')
        ->call('envoyer')->assertHasNoErrors()->assertSet('envoye', true)->assertSee('Message envoyé');
    Mail::assertSent(MessageContact::class, fn ($m) => $m->hasTo(config('mondialito.email')) && $m->hasReplyTo('awa@exemple.com')
        && $m->envelope()->subject === '[Documents de tournoi] Message de Awa Koné' && $m->telephone === '07 00 00 00 01');

    Livewire::test(Contact::class)->set('objet', 'pirate')->set('nom', 'X')->call('envoyer')->assertHasErrors(['objet', 'nom', 'email', 'message']);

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

test('la liste des tournois distingue les tournois Mondialito et ceux des partenaires ; le tournoi actif mène à son espace', function () {
    \App\Models\Tournoi::create(['nom' => 'Challenge KOG', 'description' => 'Challenge parrainé', 'date_debut' => now()->addDays(10), 'date_fin' => now()->addDays(12),
        'max_equipe_poule' => 4, 'statut' => 'ouvert', 'est_mondialito' => false, 'organisateur' => 'KOG', 'parrain' => 'M. le Maire']);
    \App\Models\Tournoi::create(['nom' => 'Tournoi brouillon', 'description' => 'x', 'date_debut' => now(), 'date_fin' => now()->addDay(), 'max_equipe_poule' => 4]);

    $this->get('/tournois')->assertOk()
        ->assertSee('Mondialito Toumodi 2026')->assertSee('Géré par Mondialito Sports')->assertSee('Appartient à Mondialito Sports')
        ->assertSee('Challenge KOG')->assertSee('Appartient à KOG')->assertSee('M. le Maire')
        ->assertDontSee('Tournoi brouillon');
    $this->get('/tournois/tournoi-brouillon')->assertNotFound();

    $this->get('/tournoi-actif')->assertRedirect('/tournois/mondialito-toumodi-2026');
    $this->get('/tournoi-actif/classements')->assertRedirect('/tournois/mondialito-toumodi-2026/classements');
    $this->get('/tournoi/bienvenue')->assertRedirect('/tournoi-actif');

    // L'espace d'un tournoi n'affiche que ses propres données
    $this->get('/tournois/challenge-kog')->assertOk()->assertSee('Challenge KOG')->assertDontSee('FC Yopougon');
});

test('le tournoi actif est celui choisi dans l’administration', function () {
    $kog = \App\Models\Tournoi::create(['nom' => 'Challenge KOG', 'description' => 'x', 'date_debut' => now()->addDays(10), 'date_fin' => now()->addDays(12),
        'max_equipe_poule' => 4, 'statut' => 'ouvert', 'est_mondialito' => false, 'organisateur' => 'KOG']);
    $this->get('/tournoi-actif')->assertRedirect('/tournois/mondialito-toumodi-2026');

    $admin = \App\Models\User::where('role', 'admin')->first();
    Livewire::actingAs($admin)->test(\App\Livewire\Admin\Tournois\ListeTournois::class)->call('mettreEnAvant', $kog->id);
    expect(\App\Models\Tournoi::where('mis_en_avant', true)->count())->toBe(1);
    $this->get('/tournoi-actif')->assertRedirect('/tournois/challenge-kog');

    // Un brouillon ne peut pas devenir le tournoi actif
    $brouillon = \App\Models\Tournoi::create(['nom' => 'Brouillon', 'description' => 'x', 'date_debut' => now(), 'date_fin' => now()->addDay(), 'max_equipe_poule' => 4]);
    Livewire::actingAs($admin)->test(\App\Livewire\Admin\Tournois\ListeTournois::class)->call('mettreEnAvant', $brouillon->id);
    expect($brouillon->fresh()->mis_en_avant)->toBeFalse();
});

test('la page À propos présente le fondateur et l\'organisation', function () {
    $this->get(route('apropos'))
        ->assertOk()
        ->assertSee('BAMBA Karim')
        ->assertSee('Une idée, un terrain, une ambition.')
        ->assertSee('"founder"', false);
});

test('le pied de page montre les réseaux sociaux en icônes, avec un nom lisible par les lecteurs d’écran', function () {
    config(['mondialito.reseaux' => ['Facebook' => 'https://www.facebook.com/MondialitoToumodi', 'Instagram' => 'https://instagram.com/mondialito', 'TikTok' => null]]);
    $this->get(route('apropos'))->assertOk()
        ->assertSee('aria-label="Mondialito Sports sur Facebook"', false)
        ->assertSee('aria-label="Mondialito Sports sur Instagram"', false)
        ->assertDontSee('Mondialito Sports sur TikTok', false);
});
