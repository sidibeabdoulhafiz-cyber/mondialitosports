<?php

use App\Livewire\Paiements\Suivi;
use App\Models\OffreBillet;
use App\Models\Paiement;
use App\Models\Tournoi;
use App\Models\User;
use App\Support\PrixPaiement;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed();
    config(['mondialito.saspay.cle' => 'sk_test_abc', 'mondialito.saspay.secret_webhook' => 'whsec_test']);
    $t = Tournoi::where('slug', 'mondialito-toumodi-2026')->firstOrFail();
    $offre = OffreBillet::create(['tournoi_id' => $t->id, 'libelle' => 'Tribune', 'prix' => 2500, 'quota' => 10]);
    $this->client = User::factory()->create();
    $c = app(\App\Services\BilletterieService::class)->commander($offre, $this->client, 1, ['Awa']);
    $this->p = Paiement::where('payable_type', $c->getMorphClass())->where('payable_id', $c->id)->firstOrFail();
});

test('règle centralisée : montant identique au prix affiché, en chaîne décimale, jamais négatif', function () {
    expect(PrixPaiement::montantClient(2500))->toBe('2500.00')->and(PrixPaiement::montantClient(0))->toBe('0.00')
        ->and(PrixPaiement::ecartDebite(2500, ['debited_amount' => '2500.00']))->toBe(0)
        ->and(PrixPaiement::ecartDebite(2500, ['debited_amount' => '2598.00']))->toBe(98)
        ->and(PrixPaiement::ecartDebite(2500, []))->toBeNull();
    expect(fn () => PrixPaiement::montantClient(-1))->toThrow(InvalidArgumentException::class);
});

test('SasPay : frais déduits (DEDUCTED) et montant = prix affiché, même si un ancien réglage demandait ADD_ON', function () {
    config(['mondialito.saspay.frais' => 'ADD_ON']);   // ancien réglage éventuel du .env : ignoré
    Http::fake(['sandbox-api.saspay.me/api/v1/checkout-sessions/' => Http::response(['success' => true, 'data' => ['id' => 'sess-1', 'checkout_url' => 'https://pay.saspay.me/checkout/abc', 'status' => 'PENDING']], 201)]);
    $this->actingAs($this->client)->get(route('paiements.suivi', $this->p))->assertOk()->assertSee('Prix tout compris')->assertSee('sans frais ajoutés');
    Livewire::actingAs($this->client)->test(Suivi::class, ['paiement' => $this->p])->call('payerEnLigne');
    Http::assertSent(fn ($r) => $r['amount'] === '2500.00' && $r['fee_charge_mode'] === 'DEDUCTED');
});

test('après paiement : un écart entre prix affiché et montant débité est signalé, sans toucher aux montants', function () {
    Log::spy();
    app(\App\Services\SasPay::class)->confirmer($this->p, 'tx-1', ['debited_amount' => '2598.00', 'net_amount' => '2402.00']);
    $p = $this->p->fresh();
    expect($p->montant_attendu)->toBe(2500)->and($p->montant_declare)->toBe(2500)->and($p->montant_net)->toBe(2402);
    Log::shouldHaveReceived('critical')->withArgs(fn ($m, $c) => str_contains($m, 'prix affiché') && $c['ecart'] === 98)->once();
});
