<?php

use App\Models\OffreBillet;
use App\Models\Paiement;
use App\Models\Tournoi;
use App\Models\User;
use App\Services\BilletterieService;
use App\Services\SasPay;
use App\Support\PrixPaiement;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->seed();
    Mail::fake();
    config(['mondialito.saspay.cle' => 'sk_test_abc', 'mondialito.saspay.minimum' => 200]);
    $this->offre = OffreBillet::create(['tournoi_id' => Tournoi::firstOrFail()->id, 'libelle' => 'Tribune', 'prix' => 200, 'max_par_commande' => 2, 'est_active' => true]);
    $this->client = User::factory()->create();
});

test('billetterie : textes du paiement en ligne et plusieurs commandes possibles (3 en attente au plus)', function () {
    $this->actingAs($this->client)->get(route('billetterie.offre', $this->offre))
        ->assertSee('Réserver et payer')->assertSee('Wave, Orange Money, MTN MoMo, Moov Money ou carte bancaire')
        ->assertDontSee('payer avec Wave');
    $s = app(BilletterieService::class);
    foreach (range(1, 3) as $i) {
        $s->commander($this->offre, $this->client, 1, 'Koffi Yao');
    }
    expect(fn () => $s->commander($this->offre, $this->client, 1, 'Koffi Yao'))->toThrow(ValidationException::class);
});

test('montant minimum du paiement en ligne : 200 F, refusé avant d’appeler SasPay, contrôlé dans l’administration', function () {
    Http::fake();
    $this->offre->forceFill(['prix' => 100])->save();
    app(BilletterieService::class)->commander($this->offre, $this->client, 1, 'Koffi Yao');
    $p = Paiement::latest('id')->firstOrFail();
    expect(fn () => app(SasPay::class)->creerSession($p))->toThrow(RuntimeException::class, 'Le paiement en ligne commence à 200 F CFA');
    Http::assertNothingSent();

    $erreurs = [];
    (PrixPaiement::regle())('prix', 150, function ($m) use (&$erreurs) { $erreurs[] = $m; });
    (PrixPaiement::regle())('prix', 0, function ($m) use (&$erreurs) { $erreurs[] = $m; });
    (PrixPaiement::regle())('prix', 200, function ($m) use (&$erreurs) { $erreurs[] = $m; });
    expect($erreurs)->toHaveCount(1);
});

test('sécurité : formulaires sensibles limités, pages légales nettoyées', function () {
    foreach (range(1, 5) as $i) {
        $this->post('/forgot-password', ['email' => 'x'.$i.'@exemple.com']);
    }
    $this->post('/forgot-password', ['email' => 'y@exemple.com'])->assertSessionHasErrors(['email' => 'Trop d’essais. Réessayez dans 10 minutes.']);

    $p = new \App\Models\PageLegale(['slug' => 'test', 'titre' => 'Test', 'contenu' => '<p onclick="x()">Bonjour</p><script>alert(1)</script><a href="javascript:alert(1)">a</a><a href="https://ok.ci" onmouseover="x">b</a>']);
    expect($p->contenuAffiche())->toBe('<p>Bonjour</p>alert(1)<a>a</a><a href="https://ok.ci" rel="noopener">b</a>');
});
