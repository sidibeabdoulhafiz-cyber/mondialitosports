<?php

use App\Enums\StatutPaiement;
use App\Livewire\Paiements\Suivi;
use App\Models\OffreBillet;
use App\Models\Tournoi;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed();
    config(['mondialito.saspay.cle' => 'sk_test_abc', 'mondialito.saspay.secret_webhook' => 'whsec_test']);
    $t = Tournoi::where('slug', 'mondialito-toumodi-2026')->firstOrFail();
    $offre = OffreBillet::create(['tournoi_id' => $t->id, 'libelle' => 'Tribune', 'prix' => 2000, 'quota' => 10]);
    $this->client = User::factory()->create(['name' => 'Awa Koné', 'email' => 'awa@exemple.com']);
    $this->commande = app(\App\Services\BilletterieService::class)->commander($offre, $this->client, 1, ['Awa Koné']);
    $this->p = \App\Models\Paiement::where("payable_type", $this->commande->getMorphClass())->where("payable_id", $this->commande->id)->firstOrFail();
});

function fauxSasPay(string $statut = 'PENDING'): void
{
    Http::fake([
        'sandbox-api.saspay.me/api/v1/checkout-sessions/' => Http::response(['success' => true, 'data' => ['id' => 'sess-1', 'checkout_url' => 'https://pay.saspay.me/checkout/abc', 'status' => 'PENDING']], 201),
        'sandbox-api.saspay.me/api/v1/checkout-sessions/sess-1/status/' => Http::response(['success' => true, 'data' => ['id' => 'sess-1', 'status' => $statut, 'transaction_id' => 'tx-9', 'transaction_status' => $statut === 'PAID' ? 'SUCCESS' : 'PENDING']]),
        'sandbox-api.saspay.me/api/v1/payments/tx-9/verify/' => Http::response(['success' => true, 'data' => ['id' => 'tx-9', 'status' => 'SUCCESS', 'network' => 'wave_ci', 'net_amount' => '1922.00']]),
    ]);
}

test('« Payer » ouvre la page SasPay (bac à sable) avec le bon montant, sans clé côté navigateur', function () {
    fauxSasPay();
    $this->actingAs($this->client);
    $html = $this->get(route('paiements.suivi', $this->p))->assertOk()->assertSee('Payez en ligne')->assertSee('Mode test')->assertDontSee('sk_test_abc')->getContent();
    expect($html)->not->toContain('Envoyez la capture du reçu');

    Livewire::test(Suivi::class, ['paiement' => $this->p])->call('payerEnLigne')->assertRedirect('https://pay.saspay.me/checkout/abc');
    Http::assertSent(fn ($r) => $r->url() === 'https://sandbox-api.saspay.me/api/v1/checkout-sessions/' && $r->hasHeader('Authorization', 'Bearer sk_test_abc')
        && $r['amount'] === '2000.00' && $r['currency'] === 'XOF' && $r['country'] === 'CI' && $r['customer_email'] === 'awa@exemple.com'
        && $r['return_url'] === route('paiements.retour', $this->p) && $r['metadata']['reference'] === $this->p->reference);
    expect($this->p->fresh()->saspay_session_id)->toBe('sess-1');
});

test('retour après paiement : SasPay confirme → paiement validé automatiquement, billets émis, une seule fois', function () {
    fauxSasPay('PAID');
    $this->actingAs($this->client);
    Livewire::test(Suivi::class, ['paiement' => $this->p])->call('payerEnLigne');
    $this->get(route('paiements.retour', $this->p))->assertRedirect(route('paiements.suivi', $this->p));
    $p = $this->p->fresh();
    expect($p->statut)->toBe(StatutPaiement::Valide)->and($p->saspay_transaction_id)->toBe('tx-9')->and($p->reseau)->toBe('wave_ci')
        ->and($p->montant_net)->toBe(1922)->and($p->verifie_par)->toBeNull()
        ->and($this->commande->fresh()->tickets()->count())->toBe(1);
    // le retour et la notification arrivent souvent ensemble : rien n'est délivré deux fois
    app(\App\Services\SasPay::class)->verifier($p);
    expect($this->commande->fresh()->tickets()->count())->toBe(1);
});

test('paiement non confirmé : rien n’est validé', function () {
    fauxSasPay('PENDING');
    $this->actingAs($this->client);
    Livewire::test(Suivi::class, ['paiement' => $this->p])->call('payerEnLigne');
    $this->get(route('paiements.retour', $this->p));
    expect($this->p->fresh()->statut)->toBe(StatutPaiement::EnAttente);
});

test('notification SasPay : signature vérifiée (HMAC horodatage.corps), puis statut revérifié', function () {
    fauxSasPay('PAID');
    $this->actingAs($this->client);
    Livewire::test(Suivi::class, ['paiement' => $this->p])->call('payerEnLigne');
    auth()->logout();
    $corps = json_encode(['event' => 'transaction.success', 'data' => ['id' => 'tx-9', 'status' => 'SUCCESS']]);
    $ts = (string) time();

    $this->call('POST', route('webhooks.saspay'), [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_WEBHOOK_SIGNATURE' => 'faux', 'HTTP_X_WEBHOOK_TIMESTAMP' => $ts], $corps)->assertOk()->assertJson(['traite' => false]);
    expect($this->p->fresh()->statut)->toBe(StatutPaiement::EnAttente);

    $sig = hash_hmac('sha256', $ts.'.'.$corps, 'whsec_test');
    $this->call('POST', route('webhooks.saspay'), [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_WEBHOOK_SIGNATURE' => $sig, 'HTTP_X_WEBHOOK_TIMESTAMP' => $ts], $corps)->assertOk();
    expect($this->p->fresh()->statut)->toBe(StatutPaiement::Valide);

    // horodatage trop ancien : refusé
    $vieux = (string) (time() - 600);
    $this->call('POST', route('webhooks.saspay'), [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_WEBHOOK_SIGNATURE' => hash_hmac('sha256', $vieux.'.'.$corps, 'whsec_test'), 'HTTP_X_WEBHOOK_TIMESTAMP' => $vieux], $corps)->assertOk()->assertJson(['traite' => false]);
});

test('ajout du webhook dans SasPay : l’adresse répond 200 (test non signé, GET, HEAD) sans rien traiter', function () {
    config(['mondialito.saspay.secret_webhook' => null]);
    Http::fake();
    $corps = json_encode(['event' => 'webhook.test']);
    $this->call('POST', route('webhooks.saspay'), [], [], [], ['CONTENT_TYPE' => 'application/json'], $corps)->assertOk();
    $this->get('/webhooks/saspay')->assertOk()->assertJson(['ok' => true]);
    $this->call('HEAD', '/webhooks/saspay')->assertOk();
    Http::assertNothingSent();
});

test('sans clé SasPay : l’ancien parcours (lien Wave + justificatif) reste en place', function () {
    config(['mondialito.saspay.cle' => null]);
    $this->actingAs($this->client);
    $this->get(route('paiements.suivi', $this->p))->assertOk()->assertDontSee('Payez en ligne')->assertSee('Envoyez la capture du reçu');
});

test('admin : état de SasPay et paiement de test de 100 F', function () {
    Http::fake(['sandbox-api.saspay.me/api/v1/checkout-sessions/' => Http::response(['data' => ['id' => 's', 'checkout_url' => 'https://pay.saspay.me/checkout/test']], 201)]);
    $this->actingAs(User::where('role', 'admin')->firstOrFail());
    Livewire::test(\App\Filament\Pages\Parametres::class)->assertSee('mode')->assertSee('webhooks/saspay')
        ->callAction(\Filament\Actions\Testing\TestAction::make('testerSasPay')->schemaComponent('saspay_actions', schema: 'form'))->assertNotified('Connexion SasPay réussie');
    Http::assertSent(fn ($r) => $r['amount'] === '200.00');
});

test('transaction pas encore SUCCESS à la vérification finale : rien n’est délivré', function () {
    Http::fake([
        'sandbox-api.saspay.me/api/v1/checkout-sessions/' => Http::response(['data' => ['id' => 'sess-1', 'checkout_url' => 'https://pay.saspay.me/checkout/abc']], 201),
        'sandbox-api.saspay.me/api/v1/checkout-sessions/sess-1/status/' => Http::response(['data' => ['status' => 'PAID', 'transaction_id' => 'tx-9', 'transaction_status' => 'SUCCESS']]),
        'sandbox-api.saspay.me/api/v1/payments/tx-9/verify/' => Http::response(['data' => ['id' => 'tx-9', 'status' => 'PENDING']]),
    ]);
    $this->actingAs($this->client);
    Livewire::test(Suivi::class, ['paiement' => $this->p])->call('payerEnLigne');
    expect(app(\App\Services\SasPay::class)->verifier($this->p->fresh()))->toBe('PENDING')
        ->and($this->p->fresh()->statut)->toBe(StatutPaiement::EnAttente);
});

test('paiement échoué : la page est oubliée et le client peut réessayer ; clé refusée : message clair', function () {
    Http::fake([
        'sandbox-api.saspay.me/api/v1/checkout-sessions/' => Http::sequence()
            ->push(['data' => ['id' => 'sess-1', 'checkout_url' => 'https://pay.saspay.me/checkout/abc']], 201)
            ->push(['data' => ['id' => 'sess-2', 'checkout_url' => 'https://pay.saspay.me/checkout/def']], 201)
            ->push(['success' => false, 'error' => ['message' => 'Clé invalide', 'code' => 'invalid_key'], 'code' => 401], 401),
        'sandbox-api.saspay.me/api/v1/checkout-sessions/sess-1/status/' => Http::response(['data' => ['status' => 'FAILED', 'transaction_status' => 'FAILED']]),
        'sandbox-api.saspay.me/api/v1/checkout-sessions/sess-2/status/' => Http::response(['data' => ['status' => 'EXPIRED']]),
    ]);
    $this->actingAs($this->client);
    $c = Livewire::test(Suivi::class, ['paiement' => $this->p])->call('payerEnLigne')->assertRedirect('https://pay.saspay.me/checkout/abc');
    Livewire::test(Suivi::class, ['paiement' => $this->p->fresh()])->call('payerEnLigne')->assertRedirect('https://pay.saspay.me/checkout/def');
    expect($this->p->fresh()->saspay_session_id)->toBe('sess-2');
    Livewire::test(Suivi::class, ['paiement' => $this->p->fresh()])->call('payerEnLigne')
        ->assertHasErrors(['enligne'])->assertSee('momentanément indisponible');
});

test('refus de SasPay : la vraie raison est affichée et journalisée ; numéro mis au format international', function () {
    Http::fake(['sandbox-api.saspay.me/api/v1/checkout-sessions/' => Http::response(['success' => false, 'code' => 400, 'error' => ['amount' => ['Le montant minimum est de 100 XOF.']]], 400)]);
    $this->actingAs($this->client);
    Livewire::test(Suivi::class, ['paiement' => $this->p])->call('payerEnLigne')
        ->assertHasErrors('enligne')->assertSee('SasPay refuse ce paiement : amount : Le montant minimum est de 100 XOF.');

    Http::fake(['sandbox-api.saspay.me/*' => fn () => throw new \Illuminate\Http\Client\ConnectionException('timeout')]);
    Livewire::test(Suivi::class, ['paiement' => $this->p])->call('payerEnLigne')->assertSee('Le serveur n’arrive pas à joindre SasPay');

    expect(\App\Services\SasPay::telephone('07 07 08 09 10'))->toBe('+2250707080910')
        ->and(\App\Services\SasPay::telephone('+225 0707080910'))->toBe('+2250707080910')
        ->and(\App\Services\SasPay::telephone('123'))->toBeNull();
});
