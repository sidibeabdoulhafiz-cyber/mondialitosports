<?php

use App\Enums\StatutPaiement;
use App\Filament\Resources\Paiements\Pages\ViewPaiement;
use App\Livewire\Paiements\Suivi;
use App\Livewire\Tournoi\Licences;
use App\Livewire\Compte\LicencesEquipe;
use App\Models\CommandeLicence;
use App\Models\Equipe;
use App\Models\Joueur;
use App\Models\Licence;
use App\Models\Paiement;
use App\Models\Tournoi;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed();
    Mail::fake();
    Storage::fake('local');
    config(['mondialito.wave_link' => 'https://pay.wave.com/m/M_ci_TEST/c/ci/']);
    $this->tournoi = Tournoi::where('slug', 'mondialito-toumodi-2026')->firstOrFail();
    $this->tournoi->update(['licences_gratuites' => 3, 'prix_licence' => 2000]);
    $this->president = User::factory()->create();
    $this->president->forceFill(['role' => 'president'])->save();
    $this->equipe = Equipe::where('tournoi_id', $this->tournoi->id)->where('statut', 'approuve')->has('joueurs', '>=', 6)->firstOrFail();
    $this->equipe->update(['president_id' => $this->president->id]);
    $this->autre = Equipe::where('tournoi_id', $this->tournoi->id)->where('statut', 'approuve')->whereKeyNot($this->equipe->id)->firstOrFail();
    Licence::where('tournoi_id', $this->tournoi->id)->delete();
});

test('les licences offertes sont limitées au nombre réglé par équipe', function () {
    Licence::genererPourTournoi($this->tournoi);
    expect(Licence::where('equipe_id', $this->equipe->id)->count())->toBe(3)
        ->and(Licence::where('equipe_id', $this->equipe->id)->where('est_gratuit', false)->count())->toBe(0)
        ->and(Licence::gratuitesRestantes($this->equipe, $this->tournoi))->toBe(0);
});

test('le président voit SES joueurs ; le public ne voit pas les listes des équipes', function () {
    Licence::genererPourTournoi($this->tournoi);
    $joueurAutre = Joueur::where('equipe_id', $this->autre->id)->first();
    $licenceAutre = Licence::where('equipe_id', $this->autre->id)->first();

    // Visiteur : renvoyé vers la connexion ; spectateur (même enregistré comme président d'une équipe) : renvoyé au tournoi
    $this->get(route('tournois.licences', $this->tournoi))->assertRedirect();
    $spectateur = User::factory()->create();
    $this->equipe->update(['president_id' => $spectateur->id]);
    $this->actingAs($spectateur)->get(route('tournois.licences', $this->tournoi))->assertRedirect(route('tournois.show', $this->tournoi));
    $this->actingAs($spectateur)->get(route('tournois.show', $this->tournoi))->assertDontSee(route('tournois.licences', $this->tournoi), false);
    $this->equipe->update(['president_id' => $this->president->id]);
    // Président : la vérification par numéro, pas les listes des autres équipes
    Livewire::actingAs($this->president)->test(Licences::class, ['tournoi' => $this->tournoi])
        ->assertDontSee($joueurAutre->nom)
        ->set('numero', $licenceAutre->numero_licence)->assertSee($joueurAutre->nom)->assertSee('Valide');

    // Président : sur la page du tournoi, un bouton vers son espace ; dans son espace, ses joueurs seulement
    $this->actingAs($this->president)->get(route('tournois.licences', $this->tournoi))->assertOk()
        ->assertSee($this->equipe->nom)->assertSee(route('compte.licences', $this->equipe), false)->assertDontSee($licenceAutre->numero_licence);
    $this->actingAs($this->president)->get(route('compte.licences', $this->equipe))->assertOk()
        ->assertSee('Achetées à attribuer')->assertSee(Joueur::where('equipe_id', $this->equipe->id)->first()->nom)
        ->assertDontSee($licenceAutre->numero_licence);
    $this->actingAs($this->president)->get(route('compte.licences', $this->autre))->assertForbidden();
});

test('achat : offertes d’abord, puis paiement Wave, licences créées à la validation', function () {
    $ids = Joueur::where('equipe_id', $this->equipe->id)->orderBy('id')->take(5)->pluck('id')->all();

    $c = Livewire::actingAs($this->president)->test(LicencesEquipe::class, ['equipe' => $this->equipe])
        ->set('choix', $ids)->assertSee('3 attribuée(s) + 2 × 2 000 F')->assertSee('Payer 4 000 F')
        ->call('obtenir');
    $p = Paiement::where('objet', 'licence')->sole();
    $c->assertRedirect(route('paiements.suivi', $p));

    expect(Licence::where('equipe_id', $this->equipe->id)->where('est_gratuit', true)->count())->toBe(3)
        ->and($p->montant_attendu)->toBe(4000);
    $commande = CommandeLicence::sole();
    expect($commande->quantite)->toBe(2);

    // Les joueurs de la commande apparaissent « paiement en cours » et ne sont plus cochables
    Livewire::actingAs($this->president)->test(LicencesEquipe::class, ['equipe' => $this->equipe])->assertSee('Paiement en cours');

    // Justificatif puis validation par l'administration
    Livewire::actingAs($this->president)->test(Suivi::class, ['paiement' => $p])
        ->set('transaction_id', 'T_LIC123456')->set('montant_declare', '4000')
        ->set('telephone', '0707070707')->set('paye_at', now()->format('Y-m-d\TH:i'))
        ->set('capture', UploadedFile::fake()->image('recu.png', 400, 800))->call('envoyer')->assertHasNoErrors();
    $admin = User::where('role', 'admin')->first();
    Livewire::actingAs($admin)->test(ViewPaiement::class, ['record' => $p->reference])->callAction('valider');

    expect($p->fresh()->statut)->toBe(StatutPaiement::Valide)
        ->and(Licence::where('equipe_id', $this->equipe->id)->where('est_gratuit', false)->count())->toBe(2)
        ->and($commande->fresh()->statut)->toBe('payee');
});

test('un président ne peut pas acheter pour une autre équipe, ni une licence déjà prise', function () {
    $intrus = Joueur::where('equipe_id', $this->autre->id)->first();
    Livewire::actingAs($this->president)->test(LicencesEquipe::class, ['equipe' => $this->equipe])
        ->set('choix', [$intrus->id])->call('obtenir')->assertHasErrors('choix');
    expect(Licence::where('joueur_id', $intrus->id)->exists())->toBeFalse();

    $client = User::factory()->create();
    Livewire::actingAs($client)->test(LicencesEquipe::class, ['equipe' => $this->equipe])->assertForbidden();
});

test('sans prix de vente : seules les licences offertes sont activées', function () {
    $this->tournoi->update(['prix_licence' => 0]);
    $ids = Joueur::where('equipe_id', $this->equipe->id)->orderBy('id')->take(5)->pluck('id')->all();
    Livewire::actingAs($this->president)->test(LicencesEquipe::class, ['equipe' => $this->equipe])->set('choix', $ids)->call('obtenir');
    expect(Licence::where('equipe_id', $this->equipe->id)->count())->toBe(3)->and(Paiement::where('objet', 'licence')->count())->toBe(0);
});

test('mon espace : lien vers les licences de mes joueurs', function () {
    $this->actingAs($this->president)->get('/mon-espace/equipes')->assertOk()->assertSee('Licences de mes joueurs')->assertSee('Joueurs licenciés');
});
