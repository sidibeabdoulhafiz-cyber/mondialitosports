<?php

use App\Filament\Resources\Distinctions\Pages\ListDistinctions;
use App\Models\Distinction;
use App\Models\Equipe;
use App\Models\Fixture;
use App\Models\Tournoi;
use App\Models\User;
use App\Services\EliminationDirecteService;
use App\Services\PalmaresService;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed();
    $this->admin = User::where('role', 'admin')->firstOrFail();
    // Une édition à élimination directe jouée jusqu'au bout, avec des buts
    $this->t = Tournoi::create(['nom' => 'Coupe Historique 2025', 'description' => 'x', 'date_debut' => now()->subMonths(2), 'date_fin' => now()->subMonth(),
        'max_equipe' => 4, 'max_equipe_poule' => 4, 'nbr_equipe_qualifie_poule' => 2, 'statut' => 'en_cours', 'format_competition' => 'elimination']);
    foreach (['Lions', 'Aigles', 'Tigres', 'Panthères'] as $i => $nom) {
        $e = new Equipe;
        $e->forceFill(['tournoi_id' => $this->t->id, 'nom' => $nom, 'statut' => 'approuve', 'tete_de_serie' => $i + 1])->save();
        \App\Models\Joueur::create(['equipe_id' => $e->id, 'prenom' => 'Buteur', 'nom' => $nom, 'est_actif' => true]);
    }
    app(EliminationDirecteService::class)->tirer($this->t, $this->admin);
    $pf = app(\App\Services\PhaseFinaleService::class);
    $svc = app(\App\Services\FeuilleMatchService::class);
    for ($tour = 0; $tour < 3 && ! $this->t->fresh()->champion_id; $tour++) {
        $phase = $pf->dernierePhase($this->t);
        foreach (Fixture::where('phase_id', $phase->id)->where('statut', 'planifie')->get() as $f) {
            $svc->changerStatut($f, 'encours', $this->admin);
            $j = \App\Models\Joueur::where('equipe_id', $f->equipe_domicile_id)->first();
            $svc->ajouterBut($f, $j->id, 10, auteur: $this->admin);
            if ($f->equipeDomicile->nom === 'Lions') {
                $svc->ajouterBut($f, $j->id, 20, auteur: $this->admin);
            }
            $svc->changerStatut($f->fresh(), 'termine', $this->admin);
        }
        $pf->determinerVainqueurs($phase);
        $pf->genererTourSuivant($this->t);
    }
    $this->t->refresh()->update(['statut' => 'termine']);
});

test('proposition depuis les résultats : champion, finaliste, meilleur buteur ; rien de publié avant validation', function () {
    expect(app(PalmaresService::class)->proposer($this->t))->toBe(3);
    expect(app(PalmaresService::class)->proposer($this->t))->toBe(0);   // pas de doublon
    $types = Distinction::where('tournoi_id', $this->t->id)->pluck('type')->sort()->values()->all();
    expect($types)->toBe(['champion', 'finaliste', 'meilleur_buteur']);
    expect(Distinction::where('type', 'champion')->first()->equipe->nom)->toBe('Lions')
        ->and(Distinction::where('type', 'meilleur_buteur')->first()->valeur)->toBe('4 buts');

    // Rien sur le site tant que l'édition n'est pas publiée ET les distinctions validées
    $this->get(route('historique'))->assertOk()->assertDontSee('Coupe Historique 2025');
    $this->t->update(['historique_publie' => true]);
    $this->get(route('historique'))->assertOk()->assertSee('Coupe Historique 2025')->assertDontSee('Champion : Lions');
    $this->get(route('palmares'))->assertOk()->assertDontSee('Buteur Lions');

    Distinction::where('tournoi_id', $this->t->id)->get()->each(fn ($d) => app(PalmaresService::class)->valider($d, $this->admin));
    $this->get(route('historique'))->assertSee('Champion : Lions')->assertSee('Meilleur buteur : Buteur Lions (4 buts)');
    $this->get(route('palmares'))->assertSee('Buteur Lions')->assertSee('Équipes les plus titrées')->assertSee('1 titre');
    Livewire::test(\App\Livewire\Public\Palmares::class)->set('recherche', 'aigles')->assertSee('Aigles')->assertDontSee('Buteur Lions');
    $this->get('/')->assertSee(route('historique'))->assertSee(route('palmares'));   // liens du pied de page
});

test('administration : proposer, valider, modifier (repasse à valider), droits réservés', function () {
    $this->actingAs($this->admin);
    Livewire::test(ListDistinctions::class)->callAction('proposer', ['tournoi' => $this->t->id])->assertNotified();
    $d = Distinction::where('type', 'champion')->firstOrFail();
    Livewire::test(ListDistinctions::class)->callTableAction('valider', $d);
    expect($d->fresh()->statut)->toBe('validee')->and($d->fresh()->valide_par)->toBe($this->admin->id);

    Livewire::test(\App\Filament\Resources\Distinctions\Pages\EditDistinction::class, ['record' => $d->id])
        ->fillForm(['valeur' => 'Invaincu'])->call('save')->assertHasNoFormErrors();
    expect($d->fresh()->statut)->toBe('proposee');

    Livewire::test(\App\Filament\Resources\Distinctions\Pages\CreateDistinction::class)
        ->fillForm(['tournoi_id' => $this->t->id, 'type' => 'meilleur_joueur', 'joueur_id' => \App\Models\Joueur::whereHas('equipe', fn ($q) => $q->where('tournoi_id', $this->t->id))->value('id')])
        ->call('create')->assertHasNoFormErrors();
    expect(Distinction::where('type', 'meilleur_joueur')->value('statut'))->toBe('proposee');

    $this->actingAs(User::factory()->create(['role' => 'president']))->get('/admin/palmares')->assertForbidden();
    expect(fn () => app(PalmaresService::class)->valider($d, User::factory()->create(['role' => 'gestionnaire'])))->toThrow(\Symfony\Component\HttpKernel\Exception\HttpException::class);
});
