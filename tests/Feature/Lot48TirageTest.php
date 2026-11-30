<?php

use App\Filament\Resources\Tournois\Pages\EditTournoi;
use App\Mail\RappelTirage;
use App\Models\Equipe;
use App\Models\Tournoi;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed();
    $this->t = Tournoi::create(['nom' => 'Coupe 48', 'description' => 'x', 'date_debut' => now()->addDays(20), 'date_fin' => now()->addDays(30),
        'max_equipe' => 8, 'max_equipe_poule' => 4, 'nbr_equipe_qualifie_poule' => 2, 'statut' => 'ouvert',
        'tirage_at' => now()->addDays(5)->setTime(16, 0), 'tirage_lieu' => 'Mairie de Toumodi']);
    $this->presidents = User::factory()->count(3)->create(['role' => 'president']);
    foreach (['approuve', 'en_attente', 'rejete'] as $i => $statut) {
        $e = new Equipe;
        $e->forceFill(['tournoi_id' => $this->t->id, 'president_id' => $this->presidents[$i]->id, 'nom' => 'Équipe '.$i, 'statut' => $statut])->save();
    }
});

test('tirage à venir : boîte sur l’accueil du tournoi, bande sur les autres pages ; disparaît une fois fait', function () {
    $this->get(route('tournois.show', $this->t))->assertOk()->assertSee('Tirage au sort')->assertSee('Dans 5 jours')->assertSee('Mairie de Toumodi');
    $this->get(route('tournois.matchs', $this->t))->assertOk()->assertSee('Tirage au sort')->assertSee('Dans 5 jours');

    $phase = \App\Models\Phase::create(['tournoi_id' => $this->t->id, 'nom' => 'Phase de groupes', 'type' => 'groupes', 'ordre' => 1, 'type_croisement' => 'tirage', 'statut' => 'en_cours']);
    $poule = \App\Models\Poule::create(['tournoi_id' => $this->t->id, 'phase_id' => $phase->id, 'nom' => 'Poule A']);
    Equipe::where('tournoi_id', $this->t->id)->first()->update(['poule_id' => $poule->id]);
    expect($this->t->fresh()->tirageAVenir())->toBeFalse();
    $this->get(route('tournois.show', $this->t))->assertDontSee('Dans 5 jours');
});

test('rappel automatique la veille : une seule fois, aux présidents des équipes inscrites (pas les rejetées)', function () {
    Mail::fake();
    $this->artisan('tirage:rappels')->assertSuccessful();
    Mail::assertNothingSent();   // J-5 : trop tôt

    $this->travelTo($this->t->tirage_at->copy()->subHours(20));
    $this->artisan('tirage:rappels')->assertSuccessful();
    Mail::assertSent(RappelTirage::class, 2);
    Mail::assertSent(RappelTirage::class, fn ($m) => $m->hasTo($this->presidents[0]->email));
    Mail::assertNotSent(RappelTirage::class, fn ($m) => $m->hasTo($this->presidents[2]->email));

    $this->artisan('tirage:rappels');
    Mail::assertSent(RappelTirage::class, 2);   // pas de doublon

    // Nouvelle date : le rappel repartira la veille de la nouvelle date
    $this->t->update(['tirage_at' => now()->addDays(3)]);
    expect($this->t->fresh()->tirage_rappel_envoye_at)->toBeNull();

    // Rappel désactivé : rien ne part
    $this->t->update(['tirage_rappel_auto' => false]);
    $this->travelTo($this->t->tirage_at->copy()->subHours(2));
    $this->artisan('tirage:rappels');
    Mail::assertSent(RappelTirage::class, 2);
});

test('admin : envoi manuel du rappel depuis le tournoi', function () {
    Mail::fake();
    $this->actingAs(User::where('role', 'admin')->firstOrFail());
    Livewire::test(EditTournoi::class, ['record' => $this->t->getRouteKey()])
        ->assertFormFieldExists('tirage_at')->callAction('rappelTirage')->assertNotified();
    Mail::assertSent(RappelTirage::class, 2);
    expect((new RappelTirage($this->t, $this->presidents[0]))->render())->toContain('Mairie de Toumodi');
});
