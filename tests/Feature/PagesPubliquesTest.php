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

test('la page Matchs : direct en haut, onglets À venir / Résultats, filtre par poule, fiche d’un match', function () {
    $t = \App\Models\Tournoi::first();
    $direct = Fixture::where('tournoi_id', $t->id)->where('statut', 'encours')->count();
    $aVenir = Fixture::where('tournoi_id', $t->id)->whereIn('statut', ['planifie', 'reporte'])->count();
    $joues = Fixture::where('tournoi_id', $t->id)->where('statut', 'termine')->count();

    $html = $this->get("/tournois/{$t->slug}/matchs")->assertOk()->assertSee('Reporté')->getContent();
    expect(strpos($html, 'id="t-direct"'))->toBeLessThan(strpos($html, 'role="tablist"'))
        ->and(substr_count($html, '<article'))->toBe($direct + $aVenir);
    $html = $this->get("/tournois/{$t->slug}/matchs?vue=resultats")->assertOk()->getContent();
    expect(substr_count($html, '<article'))->toBe($direct + $joues);

    $poule = \App\Models\Poule::orderBy('nom')->first();
    $c = Livewire::test(Matchs::class, ['tournoi' => $t])->call('voir', 'resultats')->call('choisirGroupe', 'g'.$poule->id);
    expect(substr_count($c->html(), '<article'))->toBe(Fixture::where('poule_id', $poule->id)->whereIn('statut', ['termine', 'encours'])->count());
    $c->call('choisirGroupe', 'x; drop')->assertSet('groupe', '');

    // Fiche d'un match, avec son image
    $m = Fixture::where('tournoi_id', $t->id)->where('statut', 'termine')->first();
    $m->update(['image' => 'matchs/affiche.jpg']);
    $this->get("/tournois/{$t->slug}/matchs/{$m->id}")->assertOk()->assertSee('Faits du match')->assertSee('storage/matchs/affiche.jpg', false);
    $autre = \App\Models\Tournoi::create(['nom' => 'Autre', 'description' => 'x', 'date_debut' => now(), 'date_fin' => now()->addDay(), 'max_equipe_poule' => 4, 'statut' => 'ouvert']);
    $this->get("/tournois/{$autre->slug}/matchs/{$m->id}")->assertNotFound();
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
        ->assertSee('Tournoi en cours')->assertSee('Le média qui fait vivre le sport')->assertSee('Mbappé décisif en Ligue des champions')
        ->assertSee('(match en direct)', false)
        // Une actualité n'entre dans le carrousel que si l'administration l'a mise « à la une »
        ->assertDontSee('aria-roledescription="carrousel"', false);
    \App\Models\Actualite::where('titre', 'like', 'Mbappé%')->update(['a_la_une' => true]);
    $this->get('/')->assertSee('aria-roledescription="carrousel"', false);
});

test('sans tournoi en cours ni ouvert : pas de bouton Tournoi actif, pas de bandeau, pas de scores sur l’accueil', function () {
    \App\Models\Tournoi::whereIn('statut', ['en_cours', 'ouvert'])->update(['statut' => 'termine']);
    $this->get('/')->assertOk()
        ->assertDontSee('Tournoi actif')->assertDontSee('Tournoi en cours')->assertDontSee('Inscriptions ouvertes')
        ->assertDontSee('Match en direct');
    $this->get('/tournoi-actif')->assertRedirect(route('tournois'));
});

test('un tournoi aux inscriptions ouvertes est mis en avant avec son image et l’appel à s’inscrire', function () {
    \App\Models\Tournoi::whereIn('statut', ['en_cours', 'ouvert'])->update(['statut' => 'termine']);
    $t = \App\Models\Tournoi::create(['nom' => 'Mondialito 2027', 'description' => 'x', 'date_debut' => now()->addMonth(), 'date_fin' => now()->addMonth()->addDays(10),
        'max_equipe' => 16, 'max_equipe_poule' => 4, 'statut' => 'ouvert', 'photo_couverture' => 'tournois/couverture.jpg']);
    $this->get('/')->assertOk()->assertSee('Inscriptions ouvertes')->assertSee('Inscrire mon équipe')
        ->assertSee('storage/tournois/couverture.jpg', false)->assertSee(route('tournois.show', $t), false);
});

test('page Tournois : compétitions épinglées toujours affichées, autres tournois dans une section à part', function () {
    $ko = \App\Models\Tournoi::where('nom', 'KO Mondialito')->first();
    $ko->update(['statut' => 'annule']);   // même annulée, une compétition épinglée reste présentée
    $this->get('/tournois')->assertOk()->assertSee('Nos compétitions')->assertSee('KO Mondialito')
        ->assertSee('Tournois et challenges')->assertSee('Challenge KOG')->assertDontSee('organisés par Mondialito');
    $this->get('/tournois/'.$ko->slug)->assertNotFound();

    \App\Models\Tournoi::where('est_epingle', false)->update(['statut' => 'brouillon']);
    $this->get('/tournois')->assertDontSee('Tournois et challenges');
});

test('espace tournoi : retour au site, onglets billetterie / votes / licences seulement s’il y en a', function () {
    $t = \App\Models\Tournoi::where('slug', 'mondialito-toumodi-2026')->first();
    $this->get('/tournois/'.$t->slug)->assertOk()->assertSee('Retour au site')
        ->assertDontSee(route('tournois.billets', $t), false)->assertDontSee(route('tournois.votes', $t), false);

    \App\Models\OffreBillet::create(['tournoi_id' => $t->id, 'libelle' => 'Tribune', 'prix' => 500]);
    \App\Models\Vote::create(['tournoi_id' => $t->id, 'titre' => 'Meilleur joueur', 'slug' => 'mj', 'est_publie' => true]);
    \App\Models\Licence::genererPourTournoi($t);
    // Licences : rubrique réservée aux présidents d'équipe et aux administrateurs
    $this->get('/tournois/'.$t->slug)->assertSee(route('tournois.billets', $t), false)
        ->assertSee(route('tournois.votes', $t), false)->assertDontSee(route('tournois.licences', $t), false);
    $this->get(route('tournois.billets', $t))->assertOk()->assertSee('Tribune');
    $president = \App\Models\User::factory()->create(['role' => 'president']);
    $this->actingAs($president)->get('/tournois/'.$t->slug)->assertSee(route('tournois.licences', $t), false);
    $this->actingAs($president)->get(route('tournois.licences', $t))->assertOk()->assertSee('Vérifier une licence');
});

test('les réseaux sociaux et le lien Wave se règlent dans l’administration (Paramètres)', function () {
    \App\Support\Parametres::enregistrer(['reseau_instagram' => 'https://instagram.com/mondialito', 'wave_link' => 'https://pay.wave.com/m/M_ci_X/c/ci/']);
    expect(config('mondialito.wave_link'))->toBe('https://pay.wave.com/m/M_ci_X/c/ci/')
        ->and(\App\Support\Wave::lien(1000))->toBe('https://pay.wave.com/m/M_ci_X/c/ci/?amount=1000');
    $t = \App\Models\Tournoi::where('slug', 'mondialito-toumodi-2026')->first();
    $this->get('/tournois/'.$t->slug)->assertSee('aria-label="Mondialito Sports sur Instagram"', false);
});

test('page Paramètres du back-office : le lien Wave se colle, un réseau vidé disparaît du pied de page', function () {
    $admin = \App\Models\User::where('role', 'admin')->first();
    $this->actingAs($admin)->get('/admin/parametres')->assertOk()->assertSee('Lien de paiement Wave');

    Livewire::actingAs($admin)->test(\App\Filament\Pages\Parametres::class)
        ->fillForm(['wave_link' => 'pay.wave.com/m/sans-https'])->call('enregistrer')->assertHasFormErrors(['wave_link']);

    Livewire::actingAs($admin)->test(\App\Filament\Pages\Parametres::class)
        ->fillForm(['wave_link' => 'https://pay.wave.com/m/M_ci_Y/c/ci/?amount=100', 'reseau_facebook' => ''])
        ->call('enregistrer')->assertHasNoFormErrors();
    expect(\App\Support\Wave::lien(5000))->toBe('https://pay.wave.com/m/M_ci_Y/c/ci/?amount=5000');
    $this->get('/')->assertDontSee('Mondialito Sports sur Facebook');
});

test('le formulaire de contact envoie vraiment le message, et bloque les robots', function () {
    Mail::fake();

    Livewire::test(Contact::class)->set('type', 'autre')
        ->set('sujet', 'Documents de tournoi')->set('nom', 'Awa Koné')->set('email', 'awa@exemple.com')->set('telephone', '07 00 00 00 01')
        ->set('message', 'Bonjour, il nous faut un règlement pour notre tournoi.')
        ->call('envoyer')->assertHasNoErrors()->assertSet('envoye', true)->assertSee('Message envoyé');
    Mail::assertSent(MessageContact::class, fn ($m) => $m->hasTo(config('mondialito.email')) && $m->hasReplyTo('awa@exemple.com')
        && str_starts_with($m->envelope()->subject, '[Autre demande] C-') && $m->demande->telephone === '07 00 00 00 01');

    Livewire::test(Contact::class)->set('type', 'pirate')->set('nom', 'X')->call('envoyer')->assertHasErrors(['nom', 'email', 'message']);

    Livewire::test(Contact::class)->set('type', 'autre')->set('sujet', 'x')
        ->set('nom', 'Robot')->set('email', 'spam@exemple.com')->set('message', 'Achetez nos produits maintenant !')
        ->set('site_web', 'http://spam')->call('envoyer');
    Mail::assertSentCount(2);   // l'alerte à l'équipe et l'accusé de réception du premier message seulement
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
        ->assertSee('<title>Actualités : Lions de Cocody | Mondialito Sports</title>', false)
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
    $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('Inscriptions à valider')->assertSee('Mondialito Toumodi 2026');

    $spectateur = \App\Models\User::factory()->create();
    $this->actingAs($spectateur)->get('/admin/annonces')->assertForbidden();
});

test('la liste des tournois distingue les tournois Mondialito et ceux des partenaires ; le tournoi actif mène à son espace', function () {
    \App\Models\Tournoi::create(['nom' => 'Challenge KOG', 'description' => 'Challenge parrainé', 'date_debut' => now()->addDays(10), 'date_fin' => now()->addDays(12),
        'max_equipe_poule' => 4, 'statut' => 'ouvert', 'est_mondialito' => false, 'organisateur' => 'KOG', 'parrain' => 'M. le Maire']);
    \App\Models\Tournoi::create(['nom' => 'Tournoi brouillon', 'description' => 'x', 'date_debut' => now(), 'date_fin' => now()->addDay(), 'max_equipe_poule' => 4]);

    $this->get('/tournois')->assertOk()
        ->assertSee('Mondialito Toumodi 2026')->assertDontSee('Géré par Mondialito Sports')->assertDontSee('Appartient à')
        ->assertSee('Challenge KOG')->assertSee('M. le Maire')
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
    Livewire::actingAs($admin)->test(\App\Filament\Resources\Tournois\Pages\ListTournois::class, ['activeTab' => 'tous'])
        ->callAction(\Filament\Actions\Testing\TestAction::make('mettreEnAvant')->table($kog));
    expect(\App\Models\Tournoi::where('mis_en_avant', true)->count())->toBe(1);
    $this->get('/tournoi-actif')->assertRedirect('/tournois/challenge-kog');

    // Un brouillon ne peut pas devenir le tournoi actif
    $brouillon = \App\Models\Tournoi::create(['nom' => 'Brouillon', 'description' => 'x', 'date_debut' => now(), 'date_fin' => now()->addDay(), 'max_equipe_poule' => 4]);
    Livewire::actingAs($admin)->test(\App\Filament\Resources\Tournois\Pages\ListTournois::class, ['activeTab' => 'tous'])
        ->assertActionHidden(\Filament\Actions\Testing\TestAction::make('mettreEnAvant')->table($brouillon));
    expect($brouillon->fresh()->mis_en_avant)->toBeFalse();
});

test('la page À propos est simple, sans partie fondateur', function () {
    $this->get(route('apropos'))
        ->assertOk()
        ->assertSee('À propos de Mondialito Sports')->assertSee('Ce que nous faisons')->assertSee('Nos compétitions')
        ->assertDontSee('fondateur')->assertDontSee('BAMBA Karim')->assertDontSee('"founder"', false);
});

test('le pied de page montre les réseaux sociaux en icônes, avec un nom lisible par les lecteurs d’écran', function () {
    config(['mondialito.reseaux' => ['Facebook' => 'https://www.facebook.com/MondialitoToumodi', 'Instagram' => 'https://instagram.com/mondialito', 'TikTok' => null]]);
    $this->get(route('apropos'))->assertOk()
        ->assertSee('aria-label="Mondialito Sports sur Facebook"', false)
        ->assertSee('aria-label="Mondialito Sports sur Instagram"', false)
        ->assertDontSee('Mondialito Sports sur TikTok', false);
});

test('l’accueil affiche toujours la section Actualité : article principal, ou message d’attente', function () {
    \App\Models\Actualite::query()->delete();
    $this->get('/')->assertOk()->assertSee('L’actualité')->assertSee('Les premières actualités arrivent bientôt');

    $admin = \App\Models\User::where('role', 'admin')->first();
    foreach (['Finale à Toumodi', 'Portrait du meilleur buteur', 'Le calendrier des vétérans'] as $i => $titre) {
        \App\Models\Actualite::create(['user_id' => $admin->id, 'titre' => $titre, 'contenu' => 'Texte de l’article.', 'est_publie' => true, 'published_at' => now()->subDays($i)]);
    }
    \App\Models\Actualite::create(['user_id' => $admin->id, 'titre' => 'Brouillon caché', 'contenu' => 'x', 'est_publie' => false]);

    $this->get('/')->assertOk()
        ->assertSeeInOrder(['L’actualité', 'Finale à Toumodi', 'Portrait du meilleur buteur', 'Le calendrier des vétérans'])
        ->assertDontSee('Brouillon caché')->assertDontSee('Les premières actualités arrivent bientôt');
});
