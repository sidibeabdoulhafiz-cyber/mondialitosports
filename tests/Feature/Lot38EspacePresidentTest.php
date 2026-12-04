<?php

use App\Models\Equipe;
use App\Models\Tournoi;
use App\Models\User;

beforeEach(function () {
    $this->seed();
    $this->tournoi = Tournoi::where('slug', 'mondialito-toumodi-2026')->firstOrFail();
    $this->president = User::factory()->create(['role' => 'president']);
    $this->equipe = Equipe::where('tournoi_id', $this->tournoi->id)->where('statut', 'approuve')->has('joueurs')->firstOrFail();
    $this->equipe->update(['president_id' => $this->president->id]);
});

test('back-office de l’équipe : Joueurs, Licences et Règles, avec retour à « Mes équipes » et onglets', function () {
    foreach (['compte.effectif' => 'Les règles de l’effectif', 'compte.licences' => 'Achetées à attribuer', 'compte.regles' => 'L’essentiel du règlement'] as $route => $texte) {
        $this->actingAs($this->president)->get(route($route, $this->equipe))->assertOk()
            ->assertSee($texte)->assertSee('Mes équipes')->assertSee(route('compte.equipes'), false)
            ->assertSee(route('compte.effectif', $this->equipe), false)->assertSee(route('compte.licences', $this->equipe), false)
            ->assertSee(route('compte.regles', $this->equipe), false)->assertSee('aria-current="page"', false)
            ->assertSee('Mon équipe et licences');   // menu de l'espace, rubrique allumée
    }
    // Un autre président, ou un spectateur, n'y a pas accès
    $autre = User::factory()->create(['role' => 'president']);
    foreach (['compte.effectif', 'compte.licences', 'compte.regles'] as $route) {
        $this->actingAs($autre)->get(route($route, $this->equipe))->assertForbidden();
    }
    // La page Mes équipes ouvre directement les trois onglets
    $this->actingAs($this->president)->get(route('compte.equipes'))->assertOk()
        ->assertSee(route('compte.licences', $this->equipe), false)->assertSee(route('compte.regles', $this->equipe), false);
});

test('inscription d’équipe : dans l’espace président, l’ancienne adresse y renvoie', function () {
    $ouvert = Tournoi::create(['nom' => 'Coupe ouverte', 'description' => 'Test', 'date_debut' => now()->addDays(10), 'date_fin' => now()->addDays(20),
        'max_equipe' => 8, 'max_equipe_poule' => 4, 'statut' => 'ouvert']);
    $this->actingAs($this->president)->get(route('tournois.inscription', $ouvert))->assertRedirect(route('compte.inscription', $ouvert));
    $this->actingAs($this->president)->get(route('compte.inscription', $ouvert))->assertOk()
        ->assertSee('Inscrire une équipe')->assertSee('Mes équipes')->assertSee('Page du tournoi')->assertSee('Mon espace');
});

test('connexion depuis le tournoi : retour à la page du tournoi ; déconnexion : on reste sur le tournoi', function () {
    $page = route('tournois.matchs', $this->tournoi);
    $this->get(route('connexion', ['retour' => $page]))->assertRedirect(route('login'));
    $this->get(route('login'))->assertOk()->assertSee('Retour au tournoi');
    $this->post(route('login.store'), ['email' => $this->president->email, 'password' => 'password'])->assertRedirect($page);

    $this->actingAs($this->president)->post(route('logout'), ['retour' => $page])->assertRedirect($page);
    $this->assertGuest();
    // Une adresse d'un autre site, ou une page privée : retour à l'accueil
    $this->actingAs($this->president)->post(route('logout'), ['retour' => 'https://exemple.com/x'])->assertRedirect('/');
    $this->actingAs($this->president)->post(route('logout'), ['retour' => url('/mon-espace')])->assertRedirect('/');
    // Adresse de retour d'un autre site refusée à la connexion
    $this->get(route('connexion', ['retour' => 'https://exemple.com/x']))->assertRedirect(route('login'));
    expect(session('url.intended'))->not->toBe('https://exemple.com/x');
});

test('rôle de président retiré : plus aucun bouton de président, et pas de page 403 mais un retour expliqué', function () {
    $this->president->forceFill(['role' => 'spectateur'])->save();
    $u = $this->president->fresh();

    // Pages de l'équipe : retour à Mon espace avec l'explication
    foreach (['compte.effectif', 'compte.licences', 'compte.regles'] as $route) {
        $this->actingAs($u)->get(route($route, $this->equipe))->assertRedirect(route('compte'));
    }
    $this->actingAs($u)->get(route('compte'))->assertOk()
        ->assertSee('Votre rôle de président d’équipe a été retiré')->assertSee($this->equipe->nom)
        ->assertDontSee('Mon équipe et licences')->assertDontSee(route('compte.effectif', $this->equipe), false)
        ->assertDontSee('L’essentiel du règlement');
    // Les visites suivantes : l'explication reste affichée
    $this->actingAs($u)->get(route('compte'))->assertSee('Vous n’êtes plus président d’équipe.');

    // Une page restée ouverte : le bouton ne déclenche pas d'erreur, il ramène à Mon espace
    $this->president->forceFill(['role' => 'president'])->save();
    $c = \Livewire\Livewire::actingAs($this->president->fresh())->test(\App\Livewire\Compte\Effectif::class, ['equipe' => $this->equipe]);
    $this->president->forceFill(['role' => 'spectateur'])->save();
    \Illuminate\Support\Facades\Auth::setUser($this->president->fresh());
    $c->call('nouveau')->assertRedirect(route('compte'));

    // Tournoi : ni onglet Licences, ni lien vers la gestion d'équipe
    $this->actingAs($this->president->fresh())->get(route('tournois.show', $this->tournoi))->assertOk()
        ->assertDontSee(route('tournois.licences', $this->tournoi), false)->assertDontSee('Mon équipe et licences');
    $this->actingAs($this->president->fresh())->get(route('tournois.licences', $this->tournoi))->assertRedirect(route('tournois.show', $this->tournoi));
});
