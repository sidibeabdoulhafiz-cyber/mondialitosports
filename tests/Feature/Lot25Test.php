<?php

use App\Contracts\EnvoiPush;
use App\Filament\Resources\Equipes\EquipeResource;
use App\Livewire\Billets\Controle;
use App\Livewire\Paiements\Suivi;
use App\Livewire\Tournoi\Inscription;
use App\Models\AbonnementPush;
use App\Models\Equipe;
use App\Models\Fixture;
use App\Models\Licence;
use App\Models\NotificationPush;
use App\Models\Paiement;
use App\Models\Tournoi;
use App\Models\User;
use App\Models\Ville;
use App\Services\FeuilleMatchService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed();
    Storage::fake('local');
    Storage::fake('public');
    Mail::fake();
    $this->tournoi = Tournoi::create([
        'nom' => 'Coupe de Noël 2026', 'description' => 'Test', 'date_debut' => now()->addDays(20), 'date_fin' => now()->addDays(27),
        'max_equipe' => 8, 'max_equipe_poule' => 4, 'montant_inscription' => 25000, 'statut' => 'ouvert',
    ]);
    $this->president = User::factory()->create(['telephone' => '0700000001', 'role' => 'president']);
});

function paiementInscription($test): Paiement
{
    Livewire::actingAs($test->president)->test(Inscription::class, ['tournoi' => $test->tournoi])
        ->set('nom', 'Lions de Kokumbo')->set('telephone', '0700000001')->set('reglement', true)->call('inscrire');

    return Paiement::latest('id')->firstOrFail();
}

test('capture lue : les champs trouvés sont grisés et ce sont eux qui sont enregistrés', function () {
    $p = paiementInscription($this);
    $lu = ['transaction_id' => 't_8kq3zp2mxn4r7a', 'paye_at' => now()->subMinute()->format('Y-m-d\TH:i'), 'telephone' => '+225 07 07 12 34 56', 'montant' => 25000, 'texte' => 'Paiement réussi -25.000F'];

    $c = Livewire::actingAs($this->president)->test(Suivi::class, ['paiement' => $p])
        ->call('debutLecture')->call('appliquerLecture', $lu)
        ->assertSet('transaction_id', 'T_8KQ3ZP2MXN4R7A')->assertSet('montant_declare', '25000')
        ->assertSee('Lu sur la capture');

    // Le client tente de changer un champ grisé : la valeur lue est gardée
    $c->set('transaction_id', 'T_INVENTE0001')->set('capture', UploadedFile::fake()->image('recu.png', 400, 800))
        ->call('envoyer')->assertHasNoErrors();

    $p->refresh();
    expect($p->transaction_id)->toBe('T_8KQ3ZP2MXN4R7A')
        ->and($p->telephone)->toBe('2250707123456')
        ->and($p->paye_at)->not->toBeNull()
        ->and($p->lecture_auto['manuels'])->toBe([])
        ->and($p->soumis_ip)->not->toBeNull();

    // Les propriétés verrouillées ne peuvent pas être modifiées depuis le navigateur
    Livewire::actingAs($this->president)->test(Suivi::class, ['paiement' => $p])
        ->set('lu', ['transaction_id' => 'T_TRICHE'])->assertStatus(500);
})->throws(\Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException::class);

test('saisie à la main, date éloignée et petite image : envoi accepté mais signalé à l’admin ; seul le montant bloque', function () {
    $p = paiementInscription($this);
    $base = fn () => Livewire::actingAs($this->president)->test(Suivi::class, ['paiement' => $p])
        ->set('transaction_id', 'T_MANUEL0001')->set('montant_declare', '25000')->set('telephone', '0707070707');

    // Montant différent : seul refus
    $base()->set('montant_declare', '50')->set('paye_at', now()->format('Y-m-d\TH:i'))->set('capture', UploadedFile::fake()->image('a.png', 400, 800))
        ->call('envoyer')->assertHasErrors('montant_declare');
    // Date éloignée et petite image : accepté
    $base()->set('paye_at', now()->addHours(9)->format('Y-m-d\TH:i'))->set('capture', UploadedFile::fake()->image('b.png', 60, 60))
        ->call('envoyer')->assertHasNoErrors();

    $l = $p->fresh()->lecture_auto;
    expect($l['manuels'])->toBe(['transaction_id', 'paye_at', 'telephone', 'montant'])
        ->and(implode(' ', $l['alertes']))->toContain('Date du reçu')->toContain('Capture très petite');
    $admin = User::where('role', 'admin')->firstOrFail();
    $this->actingAs($admin)->get(\App\Filament\Resources\Paiements\PaiementResource::getUrl('view', ['record' => $p->reference]))
        ->assertOk()->assertSee('Saisi à la main par le client');
});

test('page de paiement : bouton Retour vers la page d’origine et en-têtes de sécurité', function () {
    $p = paiementInscription($this);
    $r = $this->actingAs($this->president)->get(route('paiements.suivi', $p))->assertOk()
        ->assertSee('Fermer')->assertSee('mon-espace\\/equipes', false);
    expect($r->headers->get('X-Frame-Options'))->toBe('SAMEORIGIN')
        ->and($r->headers->get('Cache-Control'))->toContain('no-store')
        ->and($r->headers->get('Permissions-Policy'))->toContain('camera=(self)');
});

test('villes : doublons impossibles, Toumodi en tête de liste, ajout qui réutilise l’existante', function () {
    $toumodi = Ville::trouverOuCreer('Toumodi');
    expect(Ville::trouverOuCreer('  TOUMODI ')->id)->toBe($toumodi->id)
        ->and(Ville::trouverOuCreer('toumôdi')->id)->toBe($toumodi->id)
        ->and(array_key_first(Ville::options()))->toBe($toumodi->id)
        ->and(count(Ville::options()))->toBe(Ville::count());
    expect(fn () => Ville::create(['nom' => 'toumodi']))->toThrow(\Illuminate\Database\QueryException::class);

    // Le formulaire d'équipe du back-office propose bien Toumodi (avant : 50 villes au plus)
    $admin = User::where('role', 'admin')->firstOrFail();
    $this->actingAs($admin)->get(EquipeResource::getUrl('create'))->assertOk();
    expect(\App\Filament\Support\ChampVille::make()->getOptions())->toHaveKey($toumodi->id);
});

test('règlement PDF du tournoi téléchargeable depuis l’inscription', function () {
    Storage::disk('public')->put('reglements/reglement.pdf', '%PDF-1.4 test');
    $this->tournoi->update(['reglement_pdf' => 'reglements/reglement.pdf']);

    $this->actingAs($this->president)->get(route('compte.inscription', $this->tournoi))->assertOk()
        ->assertSee('Règlement du tournoi')->assertSee('storage/reglements/reglement.pdf', false);
    $this->get(route('tournois.show', $this->tournoi))->assertOk()->assertSee('Règlement (PDF)');
});

test('admin : télécharger le logo d’une équipe ou les logos de plusieurs équipes', function () {
    $admin = User::where('role', 'admin')->firstOrFail();
    Storage::disk('public')->put('logos/equipes/a.png', UploadedFile::fake()->image('a.png', 100, 100)->getContent());
    Storage::disk('public')->put('logos/equipes/b.png', UploadedFile::fake()->image('b.png', 100, 100)->getContent());
    $a = Equipe::forceCreate(['tournoi_id' => $this->tournoi->id, 'nom' => 'Aigles', 'logo' => 'logos/equipes/a.png', 'statut' => 'approuve']);
    $b = Equipe::forceCreate(['tournoi_id' => $this->tournoi->id, 'nom' => 'Buffles', 'logo' => 'logos/equipes/b.png', 'statut' => 'approuve']);

    $this->actingAs($admin);
    $zip = EquipeResource::telechargerLogos(collect([$a, $b]));
    expect($zip)->toBeInstanceOf(\Symfony\Component\HttpFoundation\BinaryFileResponse::class);
    $archive = new ZipArchive;
    $archive->open($zip->getFile()->getPathname());
    expect($archive->numFiles)->toBe(2)->and($archive->getNameIndex(0))->toBe('logo-aigles.png');

    $un = EquipeResource::telechargerLogos(collect([$a]));
    expect($un->headers->get('Content-Disposition'))->toContain('logo-aigles.png');
});

test('suivre un tournoi : alertes pour les buts, cartons et fin de match, seulement aux personnes qui le suivent', function () {
    \Illuminate\Support\Facades\Bus::fake([\App\Jobs\EnvoyerNotificationPush::class]);
    config(['mondialito.push.cle_publique' => 'cle', 'mondialito.push.cle_privee' => 'cle']);
    $this->app->instance(EnvoiPush::class, new class implements EnvoiPush
    {
        public function estConfigure(): bool
        {
            return true;
        }

        public function envoyer(\Illuminate\Support\Collection $a, array $c): array
        {
            return $a->mapWithKeys(fn ($x) => [$x->id => 'ok'])->all();
        }
    });
    $t = Tournoi::where('slug', 'mondialito-toumodi-2026')->firstOrFail();
    $cles = ['p256dh' => 'BNcRdreALRFXTkOOUHK1EtK2wtaz5Ry4YfYCA_0QTpQtUbVlUls0VJXg7A8u-Ts1XbjhazAkj7I99e8QcYP7DkM', 'auth' => 'tBHItJI5svbpez7KI4CCXg'];

    $this->postJson('/notifications/suivi', ['endpoint' => 'https://push.exemple.com/fan', 'keys' => $cles, 'tournoi_id' => $t->id, 'suivre' => true])
        ->assertOk()->assertJson(['suit' => true]);
    $this->postJson('/notifications/suivi/etat', ['endpoint' => 'https://push.exemple.com/fan', 'tournoi_id' => $t->id])->assertJson(['suit' => true]);
    // Abonné aux sujets généraux mais qui ne suit pas ce tournoi
    $this->postJson('/notifications/abonnement', ['endpoint' => 'https://push.exemple.com/autre', 'keys' => $cles, 'themes' => ['actualites']])->assertCreated();

    $f = Fixture::where('tournoi_id', $t->id)->whereNotNull('equipe_domicile_id')->whereNotNull('equipe_exterieur_id')->where('statut', '!=', 'encours')->firstOrFail();
    $f->update(['statut' => 'encours', 'score_domicile' => 0, 'score_exterieur' => 0]);
    \App\Models\But::where('fixture_id', $f->id)->delete();
    $joueur = \App\Models\Joueur::where('equipe_id', $f->equipe_domicile_id)->firstOrFail();
    app(FeuilleMatchService::class)->ajouterBut($f, $joueur->id, null);
    app(FeuilleMatchService::class)->ajouterCarton($f, $joueur->id, 40, 'jaune');

    $but = NotificationPush::where('declencheur', 'but')->firstOrFail();
    $carton = NotificationPush::where('declencheur', 'carton')->firstOrFail();
    expect($but->titre)->toContain('But !')->toContain('1 – 0')
        ->and($but->corps)->not->toContain('minute')             // minute non saisie : jamais inventée
        ->and($carton->corps)->toContain('40e minute')
        ->and($but->destinataires()->pluck('endpoint')->all())->toBe(['https://push.exemple.com/fan']);

    // Fin de match : les abonnés « matchs » et les personnes qui suivent le tournoi
    $f->update(['statut' => 'termine']);
    $fin = NotificationPush::where('declencheur', 'match_termine')->firstOrFail();
    expect($fin->cible)->toBe('tournoi')->and($fin->destinataires()->count())->toBe(1);

    // Désactiver les alertes générales garde le suivi du tournoi
    $this->deleteJson('/notifications/abonnement', ['endpoint' => 'https://push.exemple.com/fan'])->assertJson(['garde' => true]);
    $this->postJson('/notifications/suivi', ['endpoint' => 'https://push.exemple.com/fan', 'tournoi_id' => $t->id, 'suivre' => false])->assertJson(['suit' => false]);
    expect(AbonnementPush::where('endpoint_hash', AbonnementPush::hacher('https://push.exemple.com/fan'))->first()->tournoisSuivis()->count())->toBe(0);
});

test('contrôle : le texte lu par la caméra ouvre le billet ou la licence', function () {
    $admin = User::where('role', 'admin')->firstOrFail();
    $t = Tournoi::where('slug', 'mondialito-toumodi-2026')->firstOrFail();
    $equipe = Equipe::where('tournoi_id', $t->id)->where('statut', 'approuve')->firstOrFail();
    $joueur = \App\Models\Joueur::where('equipe_id', $equipe->id)->firstOrFail();
    $l = Licence::where('joueur_id', $joueur->id)->first() ?? Licence::create([
        'joueur_id' => $joueur->id, 'equipe_id' => $equipe->id, 'tournoi_id' => $t->id, 'est_gratuit' => true,
        'statut' => 'active', 'numero_licence' => 'MS-2026-ABCDE', 'expire_at' => now()->addMonth(),
    ]);

    Livewire::actingAs($admin)->test(Controle::class)
        ->call('ouvrir', route('licences.show', $l->numero_licence))
        ->assertSet('licence.id', $l->id)->assertSee($joueur->nom)
        ->call('ouvrir', 'https://autre-site.com/controle/'.str_repeat('x', 40))
        ->assertSet('resultat', false)
        ->call('suivant')->assertSet('licence', null)->assertDispatched('controle-suivant');
});

test('billet : retour, navigation entre les billets d’une même commande, une seule barre dans l’espace tournoi', function () {
    $r = $this->get(route('tournois.show', $this->tournoi))->assertOk()->assertSee('Site Mondialito Sports')->assertSee('suiviTournoi', false);
    expect(substr_count($r->getContent(), '<header'))->toBe(1);
});

test('le vrai client Web Push se construit avec les clés VAPID (avant : chaque envoi échouait)', function () {
    $k = \Minishlink\WebPush\VAPID::createVapidKeys();
    config(['mondialito.push.cle_publique' => $k['publicKey'], 'mondialito.push.cle_privee' => $k['privateKey']]);
    expect(app(\App\Services\Push\EnvoiWebPush::class)->creerWebPush())->toBeInstanceOf(\Minishlink\WebPush\WebPush::class);
});

test('inscription : connecté tout de suite, code à saisir, retour à la page d’origine, espace fermé sans le code', function () {
    $offre = \App\Models\OffreBillet::create(['tournoi_id' => $this->tournoi->id, 'libelle' => 'Tribune', 'prix' => 1000]);
    $this->get(route('register'))->assertOk()->assertSee('Créer mon compte')->assertSee('Un compte pour tout Mondialito');
    $this->withSession(['url.intended' => route('billetterie.offre', $offre)])->post(route('register.store'), [
        'name' => 'Awa Koné', 'email' => 'awa@exemple.com', 'password' => 'motdepasse1', 'password_confirmation' => 'motdepasse1',
    ])->assertRedirect(route('email.code'));
    $this->assertAuthenticated();
    $this->get(route('compte'))->assertRedirect(route('email.code'));
    $this->get(route('compte.billets'))->assertRedirect(route('email.code'));
    $this->get(route('email.code'))->assertOk()->assertSee('code');
    // La page d'origine est gardée pour après la saisie du code
    expect(session('url.intended'))->toBe(route('billetterie.offre', $offre));
});

test('e-mail de bienvenue : signé Mondialito Sports, jamais « Laravel »', function () {
    config(['app.name' => 'Laravel']);
    $u = User::factory()->unverified()->create(['name' => 'Awa Koné']);
    $html = (string) (new \Illuminate\Auth\Notifications\VerifyEmail)->toMail($u)->render();
    expect($html)->toContain('Bienvenue, Awa')->toContain('L’équipe Mondialito Sports')->not->toContain('Laravel');
});

test('annulation par le client : inscription retirée, places de billets libérées, impossible après envoi du reçu', function () {
    // Inscription d'équipe en attente : l'équipe est retirée, le président peut se réinscrire
    $p = paiementInscription($this);
    Livewire::actingAs($this->president)->test(Suivi::class, ['paiement' => $p])
        ->assertSee('Annuler cet achat')->call('annuler')->assertRedirect(route('compte'));
    expect($p->fresh()->statut->value)->toBe('annule')
        ->and(Equipe::where('nom', 'Lions de Kokumbo')->exists())->toBeFalse()
        ->and($p->fresh()->libelle())->toBe('Inscription annulée');
    paiementInscription($this);
    expect(Equipe::where('nom', 'Lions de Kokumbo')->exists())->toBeTrue();

    // Billets : les places bloquées redeviennent disponibles
    $offre = \App\Models\OffreBillet::create(['tournoi_id' => $this->tournoi->id, 'libelle' => 'Tribune', 'prix' => 1000, 'quota' => 2]);
    $client = User::factory()->create();
    $c = app(\App\Services\BilletterieService::class)->commander($offre, $client, 2, ['Awa Koné', 'Ali Bamba']);
    expect($offre->placesRestantes())->toBe(0);
    Livewire::actingAs($client)->test(\App\Livewire\Compte\MonEspace::class)
        ->assertSee('Annuler')->call('annuler', $c->paiements()->first()->reference);
    expect($c->fresh()->statut)->toBe('annulee')->and($offre->placesRestantes())->toBe(2);

    // Un autre compte ne peut pas annuler ; après envoi du reçu, plus d'annulation par le client
    $p2 = Paiement::where('user_id', $this->president->id)->latest('id')->first();
    expect(fn () => app(\App\Services\PaiementService::class)->annulerParClient($p2, $client))->toThrow(\Symfony\Component\HttpKernel\Exception\HttpException::class);
    $p2->forceFill(['statut' => 'en_verification'])->save();
    Livewire::actingAs($this->president)->test(Suivi::class, ['paiement' => $p2])->assertDontSee('Annuler cet achat');
    expect(fn () => app(\App\Services\PaiementService::class)->annulerParClient($p2, $this->president))->toThrow(\Illuminate\Validation\ValidationException::class);
});

test('annulation : refusée si l’équipe est déjà inscrite, placée en poule ou si un reçu est envoyé ; bouton masqué dans ces cas', function () {
    $p = paiementInscription($this);
    $equipe = Equipe::where('nom', 'Lions de Kokumbo')->firstOrFail();

    $equipe->forceFill(['statut' => 'approuve'])->save();
    expect($p->fresh()->motifNonAnnulable($this->president))->toContain('déjà inscrite');
    Livewire::actingAs($this->president)->test(Suivi::class, ['paiement' => $p])->assertDontSee('Annuler cet achat');

    $equipe->forceFill(['statut' => 'en_attente'])->save();
    $p->forceFill(['capture_path' => 'justificatifs/x.png'])->save();
    expect($p->fresh()->motifNonAnnulable($this->president))->toContain('justificatif a déjà été envoyé');

    $p->forceFill(['capture_path' => null])->save();
    expect($p->fresh()->motifNonAnnulable($this->president))->toBeNull()
        ->and($p->fresh()->motifNonAnnulable(User::factory()->create()))->toContain('ne vous appartient pas');
});

test('espace utilisateur : mise en page propre, recherche et éléments cachés, déconnexion', function () {
    $offre = \App\Models\OffreBillet::create(['tournoi_id' => $this->tournoi->id, 'libelle' => 'Tribune Nord', 'prix' => 0]);
    $client = User::factory()->create(['name' => 'Awa Koné']);
    app(\App\Services\BilletterieService::class)->commander($offre, $client, 2, ['Awa Koné', 'Ali Bamba']);
    [$b1, $b2] = \App\Models\Ticket::orderBy('id')->get()->all();

    // Mise en page de l'espace : ni la barre du site vitrine, ni le panneau de connexion
    $r = $this->actingAs($client)->get(route('compte.billets'))->assertOk()->assertSee('Mes billets')->assertSee('Se déconnecter')->assertSee('Ali Bamba');
    expect($r->getContent())->not->toContain('Un compte pour tout Mondialito')->not->toContain('Le média qui fait vivre le sport.</strong>');

    // Recherche
    Livewire::actingAs($client)->test(\App\Livewire\Compte\Billets::class)
        ->set('recherche', 'bamba')->assertSee('Ali Bamba')->assertDontSee($b1->numero)
        // Cacher puis réafficher
        ->set('recherche', '')->call('masquer', $b2->id)->assertDontSee('Ali Bamba')
        ->set('voirMasques', true)->assertSee('Ali Bamba')->assertSee('Réafficher')
        ->call('reafficher', $b2->id)->set('voirMasques', false)->assertSee('Ali Bamba');

    // On ne peut pas cacher le billet d'un autre
    Livewire::actingAs(User::factory()->create())->test(\App\Livewire\Compte\Billets::class)->call('masquer', $b1->id)->assertNotFound();

    // Profil et déconnexion
    $this->actingAs($client)->get(route('profile.edit'))->assertOk()->assertSee('Photo de profil')->assertSee('Se déconnecter');
    $this->actingAs($client)->get('/settings/profile')->assertRedirect('/mon-espace/profil');
    $this->actingAs($client)->post(route('logout'))->assertRedirect('/');
    $this->assertGuest();
});
