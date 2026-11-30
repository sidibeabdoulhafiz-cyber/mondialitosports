<?php

use App\Filament\Resources\OffresBillets\Pages\CreateOffreBillet;
use App\Models\Equipe;
use App\Models\Fixture;
use App\Models\Phase;
use App\Models\Poule;
use App\Models\Tournoi;
use App\Models\User;
use App\Support\FraisMobileMoney as F;
use Livewire\Livewire;

test('frais : détail, prix pour un net voulu et prix ronds', function () {
    expect(F::detail(1000))->toMatchArray(['encaissement' => 39, 'retrait' => 31, 'net' => 930, 'fixe' => 50])
        ->and(F::encaissement(150))->toBe(6)          // sous 200 F : pas de minimum
        ->and(F::encaissement(200))->toBe(8)          // minimum 8 F dès 200 F
        ->and(F::prixPourNet(1000))->toBe(1076)
        ->and(F::net(1076))->toBeGreaterThanOrEqual(1000)
        ->and(F::net(1075))->toBeLessThan(1000)
        ->and(F::prixRonds(1076))->toBe([1100, 1500])
        ->and(F::prixRonds(538))->toBe([550, 1000])
        ->and(F::petitMontant(1000))->toBeTrue()->and(F::petitMontant(2000))->toBeFalse();
});

test('admin : l’aide aux frais apparaît sous le prix et applique un prix rond', function () {
    $this->seed();
    $this->actingAs(User::where('role', 'admin')->firstOrFail());
    Livewire::test(CreateOffreBillet::class)
        ->fillForm(['prix' => 1000])
        ->assertSee('Vous retirez net')->assertSee('930 F')->assertSee('Pour recevoir 1 000 F net')->assertSee('1 076 F')
        ->assertSee('Petit montant')->assertSee('intégrez le prix arrondi')
        ->callAction(\Filament\Actions\Testing\TestAction::make('aide_frais_prix_0')->schemaComponent('aide_frais_prix', schema: 'form'))
        ->assertSchemaStateSet(['prix' => 1100]);
});

function tournoi45(): Tournoi
{
    return Tournoi::create(['nom' => 'Coupe 45', 'description' => 'x', 'date_debut' => now()->addDays(10)->startOfDay(), 'date_fin' => now()->addDays(20)->startOfDay(),
        'max_equipe' => 8, 'max_equipe_poule' => 4, 'nbr_equipe_qualifie_poule' => 2, 'statut' => 'ouvert']);
}

test('match reporté : date d’origine gardée, motif affiché, retour à la date d’origine efface la mention', function () {
    $t = tournoi45();
    $phase = Phase::create(['tournoi_id' => $t->id, 'nom' => 'Phase de groupes', 'type' => 'groupes', 'ordre' => 1, 'type_croisement' => 'tirage', 'statut' => 'en_cours']);
    $poule = Poule::create(['tournoi_id' => $t->id, 'phase_id' => $phase->id, 'nom' => 'Poule A']);
    $eq = collect([1, 2])->map(function ($i) use ($t, $poule) {
        $e = new Equipe;
        $e->forceFill(['tournoi_id' => $t->id, 'poule_id' => $poule->id, 'nom' => 'Équipe '.$i, 'statut' => 'approuve'])->save();

        return $e;
    });
    $origine = now()->addDays(12)->setTime(16, 0);
    $f = Fixture::create(['tournoi_id' => $t->id, 'phase_id' => $phase->id, 'poule_id' => $poule->id, 'equipe_domicile_id' => $eq[0]->id,
        'equipe_exterieur_id' => $eq[1]->id, 'statut' => 'planifie', 'date_planifie' => $origine]);
    expect($f->changementDate())->toBeNull();

    $f->update(['date_planifie' => $origine->copy()->addDays(2), 'motif_report' => 'Terrain impraticable']);
    $c = $f->fresh()->changementDate();
    expect($c['type'])->toBe('reporte')->and($c['texte'])->toStartWith('Reporté au')->and($c['motif'])->toBe('Terrain impraticable');

    $this->get(route('tournois.match', [$t, $f]))->assertOk()->assertSee('Reporté au')->assertSee('Terrain impraticable')->assertSee('Initialement prévu le');
    $this->get(route('tournois.matchs', $t))->assertSee('Reporté au');

    $f->update(['date_planifie' => $origine->copy()->setTime(18, 0)]);
    expect($f->fresh()->changementDate()['type'])->toBe('horaire');
    $f->update(['date_planifie' => $origine->copy()->subDay()]);
    expect($f->fresh()->changementDate()['type'])->toBe('avance');
    $f->update(['date_planifie' => null]);
    expect($f->fresh()->changementDate()['texte'])->toBe('Reporté : nouvelle date à venir');

    $f->update(['date_planifie' => $origine]);
    expect($f->fresh()->changementDate())->toBeNull()->and($f->fresh()->motif_report)->toBeNull();

    // Première programmation d'un match sans date : rien à signaler
    $g = Fixture::create(['tournoi_id' => $t->id, 'phase_id' => $phase->id, 'statut' => 'planifie']);
    $g->update(['date_planifie' => $origine]);
    expect($g->fresh()->changementDate())->toBeNull();
});

test('tournoi reporté : mention sur l’accueil du tournoi et la page Tournois', function () {
    $t = tournoi45();
    $t->update(['date_debut' => now()->addDays(40), 'date_fin' => now()->addDays(50), 'motif_report' => 'Saison des pluies']);
    $c = $t->fresh()->changementDate();
    expect($c['type'])->toBe('reporte')->and($c['initialement'])->toStartWith('Initialement prévu du');
    $this->get(route('tournois.show', $t))->assertOk()->assertSee('Reporté au')->assertSee('Saison des pluies');
    $this->get(route('tournois'))->assertSee('Reporté au');
});
