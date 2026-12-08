<?php

use App\Filament\Pages\TournoisPasses;
use App\Livewire\Compte\Effectif;
use App\Livewire\Compte\LicencesEquipe;
use App\Models\But;
use App\Models\CommandeLicence;
use App\Models\Equipe;
use App\Models\Fixture;
use App\Models\Joueur;
use App\Models\Licence;
use App\Models\Paiement;
use App\Models\Sportif;
use App\Models\Tournoi;
use App\Models\User;
use App\Services\ArchiveTournoi;
use App\Services\FicheTournoi;
use App\Services\StatistiquesCarriere;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed();
    Mail::fake();
    config(['mondialito.wave_link' => 'https://pay.wave.com/m/M_ci_TEST/c/ci/', 'mondialito.saspay.cle' => null]);
    $this->tournoi = Tournoi::where('slug', 'mondialito-toumodi-2026')->firstOrFail();
    $this->tournoi->update(['licences_gratuites' => 2, 'prix_licence' => 1500, 'licences_supplementaires_max' => 5]);
    $this->president = User::factory()->create();
    $this->president->forceFill(['role' => 'president'])->save();
    $this->equipe = Equipe::where('tournoi_id', $this->tournoi->id)->where('statut', 'approuve')->has('joueurs', '>=', 5)->firstOrFail();
    $this->equipe->update(['president_id' => $this->president->id]);
    Licence::where('tournoi_id', $this->tournoi->id)->delete();
    $this->joueurs = Joueur::where('equipe_id', $this->equipe->id)->actifs()->orderBy('id')->get();
});

/** Paiement validé (comme après SasPay ou la vérification du reçu). */
function payerCommandeLot82(Paiement $p): void
{
    $p->forceFill(['statut' => 'valide'])->save();
    $p->payable->apresPaiementValide($p);
}

test('licences achetées d’avance, même avec des offertes restantes, puis attribuées d’un clic', function () {
    $page = Livewire::actingAs($this->president)->test(LicencesEquipe::class, ['equipe' => $this->equipe])
        ->assertSee('Besoin de licences en plus ?')->assertSee('1 500 F');

    $page->call('acheter', 6)->assertHasErrors('achat');   // plafond : 5
    $page->call('acheter', 3);
    $commande = CommandeLicence::latest('id')->firstOrFail();
    expect($commande->quantite)->toBe(3)->and($commande->montant)->toBe(4500)->and($commande->joueurs)->toBe([])
        ->and($commande->libellePaiement())->toContain('à attribuer')
        ->and(Licence::payantesRestantes($this->equipe, $this->tournoi))->toBe(2);
    payerCommandeLot82(Paiement::where('payable_id', $commande->id)->where('payable_type', $commande->getMorphClass())->sole());
    expect(Licence::reserve($this->equipe, $this->tournoi))->toBe(3)->and(Licence::where('equipe_id', $this->equipe->id)->count())->toBe(0);

    // Attribuer : d'abord les 2 offertes, puis la réserve
    $page = Livewire::actingAs($this->president)->test(LicencesEquipe::class, ['equipe' => $this->equipe])->assertSee('Achetées à attribuer');
    foreach ($this->joueurs->take(3) as $j) {
        $page->call('attribuer', $j->id)->assertDispatched('ms-annonce');
    }
    expect(Licence::where('equipe_id', $this->equipe->id)->where('est_gratuit', true)->count())->toBe(2)
        ->and(Licence::where('equipe_id', $this->equipe->id)->where('est_gratuit', false)->count())->toBe(1)
        ->and(Licence::reserve($this->equipe, $this->tournoi))->toBe(2);

    // Deux clics sur le même joueur : une seule licence
    $page->call('attribuer', $this->joueurs[0]->id);
    expect(Licence::where('joueur_id', $this->joueurs[0]->id)->count())->toBe(1);

    // Sélection : la réserve d'abord, le reste à payer pour ces joueurs
    $page->set('choix', $this->joueurs->slice(3, 2)->pluck('id')->all())->call('obtenir');
    expect(Licence::reserve($this->equipe, $this->tournoi))->toBe(0)
        ->and(Licence::where('equipe_id', $this->equipe->id)->count())->toBe(5);
});

test('réserve vide et offertes épuisées : le bouton du joueur propose l’achat, mis en avant en bas', function () {
    $this->tournoi->update(['licences_gratuites' => 0]);
    $j = $this->joueurs->first();
    Livewire::actingAs($this->president)->test(LicencesEquipe::class, ['equipe' => $this->equipe])
        ->assertSee('Vos licences offertes sont toutes utilisées')->assertSee('Acheter · 1 500 F')
        ->call('attribuer', $j->id)->assertHasErrors('choix')
        ->call('acheterPour', $j->id)->assertRedirect();
    expect(CommandeLicence::latest('id')->first()->joueurs)->toBe([$j->id]);

    // Depuis l'effectif : « Acheter sa licence » renvoie vers la page des licences
    Livewire::actingAs($this->president)->test(Effectif::class, ['equipe' => $this->equipe])
        ->assertSee('Acheter sa licence')->call('licence', $this->joueurs[1]->id)->assertRedirect(route('compte.licences', $this->equipe));
});

test('effectif : licence d’un clic, photo recadrée enregistrée petite, ancienne photo supprimée', function () {
    Storage::fake('public');
    $j = $this->joueurs->first();
    Livewire::actingAs($this->president)->test(Effectif::class, ['equipe' => $this->equipe])
        ->assertSee('Ajouter un joueur')->assertSee('Donner une licence')
        ->call('licence', $j->id)->assertDispatched('ms-annonce');
    expect(Licence::where('joueur_id', $j->id)->where('est_gratuit', true)->exists())->toBeTrue();

    $page = Livewire::actingAs($this->president)->test(Effectif::class, ['equipe' => $this->equipe])
        ->call('modifier', $j->id)->assertSee('Cadrez le visage')
        ->set('photo', UploadedFile::fake()->image('visage.jpg', 1200, 900))->call('enregistrer')->assertHasNoErrors();
    $premiere = $j->fresh()->photo;
    [$l, $h] = getimagesizefromstring(Storage::disk('public')->get($premiere));
    expect([$l, $h])->toBe([480, 480]);

    $page->call('modifier', $j->id)->set('photo', UploadedFile::fake()->image('autre.png', 600, 600))->call('enregistrer');
    expect($j->fresh()->photo)->not->toBe($premiere);
    Storage::disk('public')->assertMissing($premiere);
});

test('joueur inconnu : les buts sans buteur comptent, le site affiche « Buteur inconnu », jamais classé', function () {
    $admin = User::where('role', 'admin')->firstOrFail();
    $this->actingAs($admin);
    $fiche = app(FicheTournoi::class);
    $t = $fiche->importer($fiche->analyser(<<<'TXT'
    === TOURNOI ===
    Nom : Mondialito 2019
    Début : 01/08/2019
    === ÉQUIPES ===
    Poule A : Gina FC, Aigles, Lions
    === MATCHS ===
    [Poule A]
    Gina FC 3-1 Aigles | 02/08/2019
        Buts Gina FC : Koné Ali
    Lions 2-0 Gina FC
    [Finale]
    Gina FC 2-1 Lions
        Buts Gina FC : ?
    TXT));
    expect(app(ArchiveTournoi::class)->butsAAttribuer($t)->sum('manque'))->toBe(8);

    Livewire::test(TournoisPasses::class)->call('ouvrir', $t->id)->set('etape', 'publier')
        ->assertSee('Buteurs introuvables ?')->callAction('completerInconnus')->assertNotified();

    $gina = Equipe::where('tournoi_id', $t->id)->where('nom', 'Gina FC')->firstOrFail();
    $inconnu = Joueur::where('equipe_id', $gina->id)->where('inconnu', true)->sole();
    expect($inconnu->nom)->toBe('Joueur 1')->and($inconnu->prenom)->toBe('Gina FC')->and($inconnu->sportif_id)->toBeNull()
        ->and(But::where('joueur_id', $inconnu->id)->count())->toBe(4)
        ->and(app(ArchiveTournoi::class)->butsAAttribuer($t)->sum('manque'))->toBe(0)
        ->and(Sportif::where('nom', 'Joueur 1')->exists())->toBeFalse();
    // Une seule fiche « joueur inconnu » par équipe, même en recommençant
    app(ArchiveTournoi::class)->completerButsInconnus($t);
    expect(Joueur::where('equipe_id', $gina->id)->where('inconnu', true)->count())->toBe(1);

    Livewire::test(TournoisPasses::class)->call('ouvrir', $t->id)->callAction('publier')->assertNotified('Édition publiée.');

    $s = app(StatistiquesCarriere::class)->tournoi($t->fresh());
    expect($s['chiffres']['buts'])->toBe(9)->and($s['chiffres']['inconnus'])->toBe(8)
        ->and($s['buteurs']->pluck('nom')->all())->toBe(['Ali']);
    $match = Fixture::where('tournoi_id', $t->id)->where('equipe_domicile_id', $gina->id)->whereNotNull('poule_id')->firstOrFail();
    $this->get(route('tournois.match', [$t, $match]))->assertOk()->assertSee('Buteur inconnu')->assertDontSee('Joueur 1');
    $this->get(route('tournois.statistiques', $t))->assertOk()->assertSee('pas encore de buteur connu')->assertDontSee('Joueur 1');
    expect(app(\App\Services\PalmaresService::class)->meilleursButeurs($t->fresh())->pluck('joueur_id')->all())->not->toContain($inconnu->id);
});

test('pages de sécurité : « Retour » ramène à la page précédente, le site officiel a son propre lien', function () {
    $this->actingAs($this->president)->get(route('password.confirm'))->assertOk()
        ->assertSee('msRetourAuth', false)->assertSee('mon-espace', false)->assertSee('Site officiel')->assertSee('Zone protégée');
    auth()->logout();
    $this->get(route('password.request'))->assertOk()->assertSee('msRetourAuth', false)->assertSee('Site officiel');
});

test('publication : l’administrateur choisit quoi faire des buts sans buteur', function () {
    $this->actingAs(User::where('role', 'admin')->firstOrFail());
    $fiche = app(FicheTournoi::class);
    $creer = fn (string $nom) => $fiche->importer($fiche->analyser("=== TOURNOI ===\nNom : {$nom}\nDébut : 01/08/2018\n=== MATCHS ===\n[Poule A]\nGina FC 2-1 Aigles\n"));

    $t1 = $creer('Édition laisser');
    Livewire::test(TournoisPasses::class)->call('ouvrir', $t1->id)->callAction('publier', ['buteurs' => 'laisser'])->assertNotified('Édition publiée.');
    expect($t1->fresh()->statut->value)->toBe('termine')->and(But::count())->toBe(But::count())
        ->and(app(ArchiveTournoi::class)->butsAAttribuer($t1)->sum('manque'))->toBe(3);

    $t2 = $creer('Édition inconnu');
    Livewire::test(TournoisPasses::class)->call('ouvrir', $t2->id)->callAction('publier', ['buteurs' => 'inconnu'])->assertNotified('Édition publiée.');
    expect($t2->fresh()->statut->value)->toBe('termine')->and(app(ArchiveTournoi::class)->butsAAttribuer($t2)->sum('manque'))->toBe(0)
        ->and(Joueur::whereHas('equipe', fn ($q) => $q->where('tournoi_id', $t2->id))->where('inconnu', true)->count())->toBe(2);

    $t3 = $creer('Édition exiger');
    Livewire::test(TournoisPasses::class)->call('ouvrir', $t3->id)->callAction('publier', ['buteurs' => 'exiger'])->assertNotified('Publication impossible');
    expect($t3->fresh()->statut->value)->toBe('brouillon');
});

test('mobile : « Ajouter un joueur » est dans la page (jamais sous la barre d’onglets) et la fiche s’ouvre ; pas de bloc entraîneur', function () {
    $this->actingAs($this->president)->get(route('compte.effectif', $this->equipe))->assertOk()
        ->assertSee('data-test="ajouter-joueur"', false)
        ->assertDontSee('Entraîneur de l’équipe')->assertDontSee('wire:model="coachPrenom"', false);

    $avant = Joueur::where('equipe_id', $this->equipe->id)->count();
    Livewire::actingAs($this->president)->test(Effectif::class, ['equipe' => $this->equipe])
        ->call('nouveau')->assertSet('formulaire', true)->assertSee('Nouveau joueur')
        ->set('prenom', 'Awa')->set('nom', 'Koné')->call('enregistrer')->assertHasNoErrors()
        ->assertSet('formulaire', false);
    expect(Joueur::where('equipe_id', $this->equipe->id)->count())->toBe($avant + 1);
});

test('fiche joueur : crayon pour recadrer la photo, bouton Retirer, 7 ans minimum', function () {
    $j = $this->joueurs->first();
    $j->forceFill(['photo' => 'joueurs/essai.jpg'])->saveQuietly();
    $page = Livewire::actingAs($this->president)->test(Effectif::class, ['equipe' => $this->equipe])
        ->assertSee('Retirer')
        ->call('modifier', $j->id)->assertSee('Recadrer ou tourner la photo')->assertSee('Cadrez le visage');

    $page->set('date_naissance', now()->subYears(3)->toDateString())->call('enregistrer')->assertHasErrors(['date_naissance']);
    $page->set('date_naissance', now()->subYears(8)->toDateString())->call('enregistrer')->assertHasNoErrors();
    expect($j->fresh()->date_naissance->toDateString())->toBe(now()->subYears(8)->toDateString());

    // La règle vaut aussi hors de cette page (service)
    expect(fn () => app(\App\Services\EffectifService::class)->ajouter($this->president, $this->equipe, ['prenom' => 'Bébé', 'nom' => 'Test', 'date_naissance' => now()->subYear()->toDateString()]))
        ->toThrow(\Illuminate\Validation\ValidationException::class);
});
