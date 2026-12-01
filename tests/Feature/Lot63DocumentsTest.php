<?php

use App\Models\Fixture;
use App\Models\Licence;
use App\Models\Tournoi;
use App\Models\User;
use App\Services\FeuilleMatchPdf;
use App\Services\ListeEquipesPdf;

beforeEach(function () {
    $this->seed();
    $this->admin = User::where('role', 'admin')->firstOrFail();
    $this->t = Tournoi::where('slug', 'mondialito-toumodi-2026')->firstOrFail();
    Licence::genererPourTournoi($this->t);
    $this->m = Fixture::where('tournoi_id', $this->t->id)->whereHas('equipeDomicile.joueurs')->whereHas('equipeExterieur.joueurs')->firstOrFail();
});

test('feuille de match PDF : 3 pages A4, joueurs réels avec licences, pour l’administration et le gestionnaire attitré seulement', function () {
    $r = $this->actingAs($this->admin)->get(route('gestion.match.pdf', $this->m))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect($r->getContent())->toStartWith('%PDF')->and(substr_count($r->getContent(), '/Type /Page '))->toBe(3);

    $lignes = app(FeuilleMatchPdf::class)->joueurs($this->m, $this->m->equipeDomicile);
    expect($lignes)->not->toBeEmpty()->and($lignes->every(fn ($l) => $l['licence']?->numero_licence !== null))->toBeTrue();

    $g = User::factory()->create(['role' => 'gestionnaire']);
    $this->actingAs($g)->get(route('gestion.match.pdf', $this->m))->assertForbidden();
    $this->m->forceFill(['gestionnaire_id' => $g->id])->saveQuietly();
    $this->actingAs($g)->get(route('gestion.match.pdf', $this->m))->assertOk();
    $this->actingAs(User::factory()->create(['role' => 'president']))->get(route('gestion.match.pdf', $this->m))->assertForbidden();
    auth()->logout();
    $this->get(route('gestion.match.pdf', $this->m))->assertRedirect();
});

test('liste des équipes inscrites PDF : administration seulement, aucune donnée privée', function () {
    $this->actingAs($this->admin)->get(route('admin.tournois.equipes.pdf', $this->t->id))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    $this->actingAs(User::factory()->create(['role' => 'president']))->get(route('admin.tournois.equipes.pdf', $this->t->id))->assertForbidden();

    $lignes = app(ListeEquipesPdf::class)->lignes($this->t);
    expect($lignes)->not->toBeEmpty()
        ->and(array_keys($lignes->first()))->toBe(['n', 'nom', 'ville', 'statut', 'poule', 'joueurs', 'licences', 'inscrite']);   // ni téléphone, ni e-mail, ni président
});
