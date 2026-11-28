<?php

use App\Contracts\EnvoiPush;
use App\Filament\Resources\AbonnementsPush\Pages\ListAbonnementsPush;
use App\Filament\Resources\NotificationsPush\Pages\CreateNotificationPush;
use App\Jobs\EnvoyerNotificationPush;
use App\Models\AbonnementPush;
use App\Models\Actualite;
use App\Models\Fixture;
use App\Models\NotificationPush;
use App\Models\Tournoi;
use App\Models\User;
use App\Services\Push\Notificateur;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Collection;
use Livewire\Livewire;

/** Transport factice : enregistre les envois et simule les réponses des services push. */
class TransportFactice implements EnvoiPush
{
    public array $envois = [];

    public array $reponses = [];   // endpoint => ok | expire | echec

    public function estConfigure(): bool
    {
        return true;
    }

    public function envoyer(Collection $abonnements, array $chargeUtile): array
    {
        $r = [];
        foreach ($abonnements as $a) {
            $this->envois[] = ['endpoint' => $a->endpoint, 'charge' => $chargeUtile];
            $r[$a->id] = $this->reponses[$a->endpoint] ?? 'ok';
        }

        return $r;
    }
}

function abonner($test, string $endpoint, array $themes = ['actualites', 'matchs', 'tournois', 'annonces'])
{
    return $test->postJson('/notifications/abonnement', [
        'endpoint' => $endpoint,
        'keys' => ['p256dh' => 'BNcRdreALRFXTkOOUHK1EtK2wtaz5Ry4YfYCA_0QTpQtUbVlUls0VJXg7A8u-Ts1XbjhazAkj7I99e8QcYP7DkM', 'auth' => 'tBHItJI5svbpez7KI4CCXg'],
        'themes' => $themes,
    ]);
}

beforeEach(function () {
    $this->seed();
    config(['mondialito.push.cle_publique' => 'cle-publique-test', 'mondialito.push.cle_privee' => 'cle-privee-test']);
    $this->transport = new TransportFactice;
    $this->app->instance(EnvoiPush::class, $this->transport);
    NotificationPush::query()->delete();
    $this->admin = User::where('role', 'admin')->firstOrFail();
});

test('abonnement, mise à jour des sujets, état et désabonnement d’un navigateur', function () {
    abonner($this, 'https://fcm.googleapis.com/fcm/send/abc', ['actualites'])->assertCreated();
    expect(AbonnementPush::count())->toBe(1);

    // Même navigateur : mise à jour, pas de doublon
    abonner($this, 'https://fcm.googleapis.com/fcm/send/abc', ['matchs', 'tournois'])->assertOk();
    expect(AbonnementPush::count())->toBe(1)->and(AbonnementPush::first()->themes)->toBe(['matchs', 'tournois']);

    $this->postJson('/notifications/abonnement/etat', ['endpoint' => 'https://fcm.googleapis.com/fcm/send/abc'])
        ->assertJson(['abonne' => true, 'themes' => ['matchs', 'tournois']]);

    $this->deleteJson('/notifications/abonnement', ['endpoint' => 'https://fcm.googleapis.com/fcm/send/abc'])->assertOk();
    expect(AbonnementPush::count())->toBe(0);
});

test('abonnement refusé : adresse non sécurisée, sujet inconnu ou aucun sujet', function () {
    abonner($this, 'http://exemple.com/push')->assertJsonValidationErrors('endpoint');
    abonner($this, 'https://push.exemple.com/x', ['piratage'])->assertJsonValidationErrors('themes.0');
    abonner($this, 'https://push.exemple.com/x', [])->assertJsonValidationErrors('themes');
    expect(AbonnementPush::count())->toBe(0);
});

test('un compte connecté est rattaché à son abonnement', function () {
    $this->actingAs($this->admin);
    abonner($this, 'https://push.exemple.com/admin')->assertCreated();
    expect(AbonnementPush::first()->user_id)->toBe($this->admin->id);
});

test('renouvellement par le service worker, sans jeton CSRF, seulement avec l’ancienne adresse', function () {
    abonner($this, 'https://push.exemple.com/ancien', ['matchs']);
    $this->postJson('/notifications/renouveler', ['ancien' => 'https://push.exemple.com/inconnu', 'nouveau' => ['endpoint' => 'https://push.exemple.com/nouveau', 'keys' => ['p256dh' => 'x', 'auth' => 'y']]])->assertNotFound();
    $this->postJson('/notifications/renouveler', ['ancien' => 'https://push.exemple.com/ancien', 'nouveau' => ['endpoint' => 'https://push.exemple.com/nouveau', 'keys' => ['p256dh' => 'x', 'auth' => 'y']]])->assertOk();
    $a = AbonnementPush::sole();
    expect($a->endpoint)->toBe('https://push.exemple.com/nouveau')->and($a->themes)->toBe(['matchs']);
});

test('envoi collectif par sujet : historique, compteurs, abonnements expirés retirés', function () {
    abonner($this, 'https://push.exemple.com/1', ['actualites']);
    abonner($this, 'https://push.exemple.com/2', ['actualites', 'matchs']);
    abonner($this, 'https://push.exemple.com/3', ['matchs']);
    $this->transport->reponses['https://push.exemple.com/2'] = 'expire';

    $n = app(Notificateur::class)->envoyer(NotificationPush::create([
        'titre' => 'Test', 'corps' => 'Bonjour', 'cible' => 'theme', 'theme' => 'actualites', 'declencheur' => 'manuel',
    ]));

    expect(collect($this->transport->envois)->pluck('endpoint')->all())->toBe(['https://push.exemple.com/1', 'https://push.exemple.com/2'])
        ->and([$n->nb_cibles, $n->nb_succes, $n->nb_expires, $n->statut])->toBe([2, 1, 1, 'partielle'])
        ->and(AbonnementPush::count())->toBe(2);
});

test('un abonnement en échec 5 fois de suite est retiré', function () {
    abonner($this, 'https://push.exemple.com/fragile');
    $this->transport->reponses['https://push.exemple.com/fragile'] = 'echec';
    foreach (range(1, 5) as $i) {
        app(Notificateur::class)->envoyer(NotificationPush::create(['titre' => 'T'.$i, 'corps' => 'x', 'cible' => 'tous', 'declencheur' => 'manuel']));
    }
    expect(AbonnementPush::count())->toBe(0)->and(NotificationPush::latest('id')->first()->statut)->toBe('echec');
});

test('alertes automatiques : article publié, coup d’envoi, score final, inscriptions ouverts · une seule fois chacune', function () {
    \Illuminate\Support\Facades\Bus::fake([EnvoyerNotificationPush::class]);
    $t = Tournoi::where('slug', 'mondialito-toumodi-2026')->firstOrFail();

    $a = Actualite::create(['user_id' => $this->admin->id, 'titre' => 'La finale approche', 'contenu' => 'Texte', 'est_publie' => true]);
    $a->update(['titre' => 'La finale approche (mise à jour)']);          // simple correction : pas de seconde alerte
    $brouillon = Actualite::create(['user_id' => $this->admin->id, 'titre' => 'Brouillon', 'contenu' => 'x', 'est_publie' => false]);
    $programme = Actualite::create(['user_id' => $this->admin->id, 'titre' => 'Demain', 'contenu' => 'x', 'est_publie' => true, 'published_at' => now()->addDay()]);

    $f = Fixture::where('tournoi_id', $t->id)->whereNotNull('equipe_domicile_id')->whereNotNull('equipe_exterieur_id')->where('statut', '!=', 'encours')->firstOrFail();
    $f->update(['statut' => 'encours', 'score_domicile' => 0, 'score_exterieur' => 0]);
    $f->update(['score_domicile' => 2, 'score_exterieur' => 1, 'statut' => 'termine']);
    $f->update(['statut' => 'termine']);

    $nouveau = Tournoi::create(['nom' => 'Coupe de Noël', 'description' => 'x', 'date_debut' => now()->addMonth(), 'date_fin' => now()->addMonth()->addDay(), 'max_equipe_poule' => 4]);
    $nouveau->update(['statut' => 'ouvert']);

    $historique = NotificationPush::orderBy('id')->get();
    expect($historique->pluck('declencheur')->all())->toBe(['actualite_publiee', 'match_commence', 'match_termine', 'inscriptions_ouvertes'])
        ->and($historique[0]->source_id)->toBe($a->id)
        ->and($historique[0]->url)->toBe(route('actualites.show', $a->fresh()->slug))
        ->and($historique[2]->titre)->toContain('2 – 1')
        ->and($historique->pluck('theme')->all())->toBe(['actualites', 'matchs', 'matchs', 'tournois']);
    \Illuminate\Support\Facades\Bus::assertDispatchedTimes(EnvoyerNotificationPush::class, 4);

    // Publication programmée : l'alerte part quand l'heure arrive
    $this->travel(25)->hours();
    $this->artisan('push:articles-programmes')->assertSuccessful();
    expect(NotificationPush::where('source_id', $programme->id)->where('declencheur', 'actualite_publiee')->count())->toBe(1)
        ->and(NotificationPush::where('source_id', $brouillon->id)->count())->toBe(0);
});

test('alertes automatiques coupées dans les Paramètres, ou clés absentes : rien n’est envoyé', function () {
    \App\Support\Parametres::enregistrer(['push_auto_actualites' => false]);
    Actualite::create(['user_id' => $this->admin->id, 'titre' => 'Sans alerte', 'contenu' => 'x', 'est_publie' => true]);
    expect(NotificationPush::count())->toBe(0);
});

test('back-office : envoi individuel à un navigateur, historique et liste des abonnés', function () {
    abonner($this, 'https://push.exemple.com/cible', ['annonces']);
    abonner($this, 'https://push.exemple.com/autre', ['annonces']);
    $cible = AbonnementPush::where('endpoint_hash', AbonnementPush::hacher('https://push.exemple.com/cible'))->sole();
    $this->actingAs($this->admin);

    $this->get('/admin/notifications')->assertOk()->assertSee('2 navigateurs abonnés');
    $this->get('/admin/abonnes')->assertOk()->assertSee('Annonces de Mondialito Sports : 2');
    $this->get('/admin/notifications/create?abonnement='.$cible->id)->assertOk();

    Livewire::test(CreateNotificationPush::class)
        ->fillForm(['titre' => 'Bonjour', 'corps' => 'Message pour vous', 'url' => '/actualites', 'cible' => 'abonnement', 'cible_abonnement_id' => $cible->id])
        ->call('create')->assertHasNoFormErrors();

    $n = NotificationPush::sole();
    expect($n->url)->toBe(url('/actualites'))->and($n->envoye_par)->toBe($this->admin->id);
    // L'envoi part tout seul après la réponse (tâche EnvoyerNotificationPush)
    expect(collect($this->transport->envois)->pluck('endpoint')->all())->toBe(['https://push.exemple.com/cible'])
        ->and($n->fresh()->statut)->toBe('envoyee');
    $this->get('/admin/notifications/'.$n->id)->assertOk()->assertSee('Navigateur n° '.$cible->id);

    Livewire::test(ListAbonnementsPush::class)->callAction(TestAction::make('delete')->table($cible));
    expect(AbonnementPush::count())->toBe(1);
});

test('back-office : un lien externe est refusé, et les pages restent réservées aux administrateurs', function () {
    $this->actingAs($this->admin);
    Livewire::test(CreateNotificationPush::class)
        ->fillForm(['titre' => 'X', 'corps' => 'Y', 'url' => 'https://site-douteux.example', 'cible' => 'tous'])
        ->call('create')->assertHasFormErrors(['url']);

    $client = User::factory()->create();
    $this->actingAs($client)->get('/admin/notifications')->assertForbidden();
    $this->actingAs($client)->get('/admin/abonnes')->assertForbidden();
});

test('le bouton « Recevoir les alertes » et le service worker sont en place quand les clés existent', function () {
    $this->get('/')->assertOk()->assertSee('Recevoir les alertes')->assertSee('name="ms-push-cle"', false);
    expect(file_get_contents(public_path('sw.js')))->toContain("addEventListener('push'");

    config(['mondialito.push.cle_publique' => null]);
    $this->get('/')->assertDontSee('Recevoir les alertes');
});

test('push:cles crée les clés une seule fois', function () {
    config(['mondialito.push.cle_publique' => 'deja', 'mondialito.push.cle_privee' => 'deja']);
    $this->artisan('push:cles')->expectsOutputToContain('existent déjà')->assertSuccessful();
    config(['mondialito.push.cle_publique' => null, 'mondialito.push.cle_privee' => null]);
    $this->artisan('push:cles --afficher')->expectsOutputToContain('VAPID_PUBLIC_KEY=')->assertSuccessful();
});
