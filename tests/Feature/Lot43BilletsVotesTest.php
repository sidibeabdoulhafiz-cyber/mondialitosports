<?php

use App\Livewire\Billetterie\Offre;
use App\Models\OffreBillet;
use App\Models\Tournoi;
use App\Models\Vote;

beforeEach(function () {
    $this->seed();
    $this->actif = Tournoi::actif();
    $this->autre = Tournoi::create(['nom' => 'Coupe des Quartiers', 'description' => 'x', 'date_debut' => now()->addDays(30), 'date_fin' => now()->addDays(40),
        'max_equipe' => 8, 'max_equipe_poule' => 4, 'statut' => 'ouvert']);
    OffreBillet::where('id', '>', 0)->delete();
    Vote::query()->update(['est_publie' => false]);
});

test('billetterie : celle du tournoi en cours ; les offres d’un autre tournoi n’y sont pas, sauf exception', function () {
    $a = OffreBillet::create(['tournoi_id' => $this->actif->id, 'libelle' => 'Tribune centrale', 'prix' => 1000]);
    $b = OffreBillet::create(['tournoi_id' => $this->autre->id, 'libelle' => 'Pass Quartiers', 'prix' => 2000]);

    $this->get(route('billetterie'))->assertRedirect(route('tournois.billets', $this->actif));
    $this->get(route('tournois.billets', $this->actif))->assertOk()->assertSee('Tribune centrale')->assertDontSee('Pass Quartiers');
    $this->get(route('tournois.billets', $this->autre))->assertOk()->assertSee('Pass Quartiers')->assertDontSee('Tribune centrale');

    $b->update(['visible_autres_tournois' => true]);   // exception décidée par l'admin
    $this->get(route('tournois.billets', $this->actif))->assertSee('Tribune centrale')->assertSee('Aussi en vente')->assertSee('Pass Quartiers');

    // La page d'une offre s'ouvre dans l'espace de son tournoi, avec le retour vers sa billetterie
    $this->get(route('billetterie.offre', $a))->assertOk()->assertSee('Rubriques du tournoi', false)->assertSee(route('tournois.billets', $this->actif), false);
});

test('billets en vente et vote ouvert : icônes qui clignotent sur le site et dans le tournoi', function () {
    $this->get(route('accueil'))->assertDontSee('Billets en vente')->assertDontSee('Vote ouvert');

    OffreBillet::create(['tournoi_id' => $this->actif->id, 'libelle' => 'Tribune', 'prix' => 1000]);
    Vote::create(['tournoi_id' => $this->actif->id, 'titre' => 'Meilleur joueur', 'slug' => 'mj-'.uniqid(), 'est_publie' => true]);

    foreach ([route('accueil'), route('tournois.show', $this->actif)] as $page) {
        $this->get($page)->assertOk()->assertSee('Billets en vente')->assertSee('Vote ouvert')
            ->assertSee('motion-safe:animate-ping', false)->assertSee('(en vente)')->assertSee('(vote ouvert)')
            ->assertSee(route('tournois.billets', $this->actif), false)->assertSee(route('tournois.votes', $this->actif), false);
    }
    // Les autres rubriques du tournoi gardent les onglets avec leurs icônes
    $this->get(route('tournois.matchs', $this->actif))->assertSee('(en vente)')->assertSee('(vote ouvert)')->assertDontSee('Soutenez votre favori');
});
