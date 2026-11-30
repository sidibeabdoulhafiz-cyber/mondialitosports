<?php

use App\Models\User;
use App\Support\Guide;

test('guide : lien dans le pied de page, chapitres par profil, aucun terme technique', function () {
    $this->get('/')->assertOk()->assertSee(route('guide'), false)->assertSee('Guide d’utilisation');
    $this->get(route('guide'))->assertOk()->assertSee('Profitez de Mondialito Sports')->assertSee('Acheter un billet')
        ->assertSee('Président : joueurs et licences')->assertSee('Télécharger le guide (PDF)');
    $this->get(route('guide', ['pour' => 'spectateur']))->assertOk()->assertSee('Acheter un billet')->assertDontSee('Président : joueurs et licences');
    $this->get(route('guide', ['pour' => 'president']))->assertOk()->assertSee('Président : joueurs et licences')->assertDontSee('Acheter un billet');

    $texte = mb_strtolower(json_encode(Guide::chapitres(), JSON_UNESCAPED_UNICODE));
    foreach (['laravel', 'livewire', 'filament', 'brevo', 'serveur', 'navigateur', 'api', 'base de données', 'cookie', 'url', 'php', 'javascript', 'cache'] as $mot) {
        expect(preg_match('/\b'.preg_quote($mot, '/').'\b/u', $texte))->toBe(0, "terme technique : $mot");
    }
});

test('guide PDF : plusieurs pages A4 téléchargeables', function () {
    $r = $this->get(route('guide.pdf'))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect($r->getContent())->toStartWith('%PDF-1.4')->and(substr_count($r->getContent(), '/Type /Page '))->toBeGreaterThan(4)
        ->and($r->headers->get('Content-Disposition'))->toContain('mondialito-guide-utilisation.pdf');
});

test('bien démarrer : après l’inscription, on choisit son profil et on voit les étapes avec le bon bouton', function () {
    $this->get(route('compte.demarrer'))->assertRedirect();   // réservé aux comptes connectés
    $this->actingAs(User::factory()->create(['name' => 'Awa Koné']));
    $this->get(route('compte.demarrer'))->assertOk()->assertSee('Bienvenue Awa')->assertSee('Je suis supporter')->assertSee('Je suis président d’équipe');
    \Livewire\Livewire::test(\App\Livewire\Compte\BienDemarrer::class)->call('choisir', 'spectateur')
        ->assertSee('Suivre un tournoi et ses matchs')->assertSee('Voir la billetterie')->assertDontSee('Président : inscrire votre équipe')
        ->call('choisir', 'president')->assertSee('Président : inscrire votre équipe')->assertSee('Aller dans Mon espace');
});
