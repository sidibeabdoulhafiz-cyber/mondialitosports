<?php

use App\Enums\StatutPaiement;
use App\Livewire\Admin\Billetterie\GestionBilletterie;
use App\Livewire\Admin\Licences\GestionLicences;
use App\Livewire\Admin\Paiements\GestionPaiements;
use App\Livewire\Admin\Votes\GestionVotes;
use App\Livewire\Billetterie\Offre;
use App\Livewire\Billets\Controle;
use App\Livewire\Paiements\Suivi;
use App\Livewire\Votes\Fiche;
use App\Models\CommandeBillet;
use App\Models\Licence;
use App\Models\OffreBillet;
use App\Models\Paiement;
use App\Models\Ticket;
use App\Models\Tournoi;
use App\Models\User;
use App\Models\Vote;
use App\Models\VoteParticipation;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed();
    Storage::fake('local');
    Storage::fake('public');
    Mail::fake();
    config(['mondialito.wave_link' => 'https://pay.wave.com/m/M_ci_TEST/c/ci/']);
    $this->admin = User::where('role', 'admin')->firstOrFail();
    $this->tournoi = Tournoi::where('slug', 'mondialito-toumodi-2026')->firstOrFail();
    $this->client = User::factory()->create(['role' => 'spectateur']);
    $this->offre = OffreBillet::create(['tournoi_id' => $this->tournoi->id, 'libelle' => 'Tribune — finale', 'prix' => 1000, 'quota' => 3, 'max_par_commande' => 5]);
});

function payer($test, Paiement $p, string $transaction): void
{
    Livewire::actingAs($p->user)->test(Suivi::class, ['paiement' => $p])
        ->set('transaction_id', $transaction)->set('montant_declare', (string) $p->montant_attendu)
        ->set('capture', UploadedFile::fake()->image($transaction.'.png', 300 + strlen($transaction), 200))
        ->call('envoyer')->assertHasNoErrors();
    Livewire::actingAs($test->admin)->test(GestionPaiements::class)->call('ouvrir', $p->id)->call('valider');
}

test('billetterie : commande, paiement Wave, billets émis seulement après validation admin', function () {
    $this->get(route('billetterie'))->assertOk()->assertSee('Tribune — finale');
    $this->get(route('billetterie.offre', $this->offre))->assertOk()->assertSee('"SportsEvent"', false);

    Livewire::actingAs($this->client)->test(Offre::class, ['offre' => $this->offre])
        ->set('quantite', 2)->set('titulaire', 'Awa Koné')->call('commander')
        ->assertRedirect();

    $c = CommandeBillet::firstOrFail();
    $p = Paiement::firstOrFail();
    expect($c->montant)->toBe(2000)->and($p->montant_attendu)->toBe(2000)->and($p->objet)->toBe('ticket')
        ->and(Ticket::count())->toBe(0)                 // rien tant que l'admin n'a pas validé
        ->and($this->offre->placesRestantes())->toBe(1); // places bloquées

    // Le client ne peut pas forcer le statut de sa commande
    expect(fn () => CommandeBillet::create(['statut' => 'payee']))->toThrow(\Illuminate\Database\Eloquent\MassAssignmentException::class);

    payer($this, $p, 'T_BILLET001');

    expect($c->fresh()->statut)->toBe('payee')->and(Ticket::count())->toBe(2);
    $t = Ticket::first();
    expect($t->titulaire)->toBe('Awa Koné')->and(strlen($t->code))->toBe(40);

    // Le titulaire voit son billet (QR) ; un autre compte non
    $this->actingAs($this->client)->get(route('billets.show', $t))->assertOk()->assertSee($t->lienControle(), false);
    $this->actingAs(User::factory()->create())->get(route('billets.show', $t))->assertNotFound();
});

test('quota : impossible de commander plus de places qu’il n’en reste', function () {
    Livewire::actingAs($this->client)->test(Offre::class, ['offre' => $this->offre])
        ->set('quantite', 4)->set('titulaire', 'Awa Koné')->call('commander')
        ->assertHasErrors('quantite');
    expect(CommandeBillet::count())->toBe(0);
});

test('entrée gratuite : billets émis tout de suite, sans paiement', function () {
    $gratuit = OffreBillet::create(['tournoi_id' => $this->tournoi->id, 'libelle' => 'Pelouse', 'prix' => 0]);
    Livewire::actingAs($this->client)->test(Offre::class, ['offre' => $gratuit])
        ->set('quantite', 1)->set('titulaire', 'Yao Kouassi')->call('commander')->assertRedirect(route('compte'));

    expect(Paiement::count())->toBe(0)->and(Ticket::count())->toBe(1);
});

test('contrôle : un billet ne passe qu’une fois, et seulement par un agent', function () {
    $c = CommandeBillet::forceCreate(['offre_billet_id' => $this->offre->id, 'user_id' => $this->client->id, 'quantite' => 1, 'montant' => 1000, 'titulaire' => 'Awa Koné', 'statut' => 'en_attente']);
    $c->emettreBillets();
    $t = Ticket::firstOrFail();

    $this->actingAs($this->client)->get(route('billets.controle', $t->code))->assertForbidden();

    // L'admin nomme un agent de contrôle
    $agent = User::factory()->create(['email' => 'agent@test.ci']);
    Livewire::actingAs($this->admin)->test(GestionBilletterie::class)->set('agentEmail', 'agent@test.ci')->call('ajouterAgent')->assertHasNoErrors();
    $agent = $agent->fresh();
    expect($agent->peutControler())->toBeTrue();
    $this->actingAs($agent)->get('/admin/paiements')->assertForbidden(); // pas d'accès au reste de l'admin

    Livewire::actingAs($agent)->test(Controle::class, ['code' => $t->code])
        ->assertSee('Awa Koné')->call('valider')->assertSee('Entrée OK');
    Livewire::actingAs($agent)->test(Controle::class, ['code' => $t->code])
        ->call('valider')->assertSee('Refusé')->assertSee('déjà utilisé');

    Livewire::actingAs($agent)->test(Controle::class)->set('numero', 'X-INCONNU')->call('chercher')->assertSee('Aucun billet');
});

test('vote gratuit : une seule voix par compte', function () {
    $v = Vote::create(['titre' => 'Meilleur joueur', 'slug' => 'meilleur-joueur', 'est_publie' => true, 'prix_voix' => 0]);
    $a = $v->candidats()->create(['nom' => 'Koffi Yao']);
    $b = $v->candidats()->create(['nom' => 'Ibrahim Traoré']);

    $this->get(route('votes.show', $v))->assertOk()->assertSee('Koffi Yao')->assertSee('Partager le vote');

    Livewire::actingAs($this->client)->test(Fiche::class, ['vote' => $v])->call('choisir', $a->id)->call('voter')->assertHasNoErrors();
    Livewire::actingAs($this->client)->test(Fiche::class, ['vote' => $v])->call('choisir', $b->id)->call('voter')->assertHasErrors('vote');

    expect($v->totaux())->toBe([$a->id => 1]);
});

test('vote payant : les voix ne comptent qu’après validation du paiement', function () {
    $v = Vote::create(['titre' => 'Fair-play', 'slug' => 'fair-play', 'est_publie' => true, 'prix_voix' => 100]);
    $a = $v->candidats()->create(['nom' => 'ASC Toumodi']);

    Livewire::actingAs($this->client)->test(Fiche::class, ['vote' => $v])->call('choisir', $a->id)->set('voix', 15)->call('voter')->assertRedirect();
    $p = Paiement::firstOrFail();
    expect($p->montant_attendu)->toBe(1500)->and($p->objet)->toBe('vote')->and($v->totaux())->toBe([]);

    payer($this, $p, 'T_VOTE0001');
    expect($v->totaux())->toBe([$a->id => 15])
        ->and(VoteParticipation::first()->statut)->toBe('comptee');
});

test('vote clos ou non publié : impossible de voter', function () {
    $clos = Vote::create(['titre' => 'Clos', 'slug' => 'clos', 'est_publie' => true, 'fin_at' => now()->subDay()]);
    $c = $clos->candidats()->create(['nom' => 'X']);
    Livewire::actingAs($this->client)->test(Fiche::class, ['vote' => $clos])->set('choix', $c->id)->call('voter')->assertHasErrors('vote');

    $brouillon = Vote::create(['titre' => 'Brouillon', 'slug' => 'brouillon']);
    $this->get(route('votes.show', $brouillon))->assertNotFound();
});

test('admin : création d’un vote, candidats, publication', function () {
    Livewire::actingAs($this->admin)->test(GestionVotes::class)
        ->call('nouvelle')->set('titre', 'Meilleur buteur 2026')->call('enregistrer')->assertHasNoErrors()
        ->set('cNom', 'Koffi Yao')->call('ajouterCandidat')
        ->set('cNom', 'Ibrahim Traoré')->call('ajouterCandidat');
    $v = Vote::where('slug', 'meilleur-buteur-2026')->firstOrFail();
    expect($v->est_publie)->toBeFalse()->and($v->candidats()->count())->toBe(2);

    Livewire::actingAs($this->admin)->test(GestionVotes::class)->call('publier', $v->id);
    expect($v->fresh()->est_publie)->toBeTrue();
    $this->get(route('votes'))->assertSee('Meilleur buteur 2026');
});

test('licences : génération pour les équipes inscrites et page de vérification', function () {
    Livewire::actingAs($this->admin)->test(GestionLicences::class)->set('tournoi', $this->tournoi->id)->call('generer');
    $n = Licence::where('tournoi_id', $this->tournoi->id)->count();
    expect($n)->toBeGreaterThan(0);

    // Deuxième passage : rien en double
    Livewire::actingAs($this->admin)->test(GestionLicences::class)->set('tournoi', $this->tournoi->id)->call('generer');
    expect(Licence::where('tournoi_id', $this->tournoi->id)->count())->toBe($n);

    $l = Licence::first();
    $this->get(route('licences.show', $l->numero_licence))->assertOk()
        ->assertSee($l->numero_licence)->assertSee('Licence valide')
        ->assertSee('noindex', false);

    $l->update(['statut' => 'suspendu']);
    $this->get(route('licences.show', $l->numero_licence))->assertSee('Licence suspendue');
    $this->get('/licence/MS-0000-XXXXX')->assertNotFound();
});

test('les pages billetterie et votes figurent dans le plan du site', function () {
    Vote::create(['titre' => 'Meilleur joueur', 'slug' => 'meilleur-joueur', 'est_publie' => true]);
    $this->get(route('sitemap'))->assertOk()
        ->assertSee(route('billetterie.offre', $this->offre), false)
        ->assertSee(route('votes.show', 'meilleur-joueur'), false);
});

test('les écrans d’administration s’ouvrent et restent réservés aux administrateurs', function () {
    foreach (['admin.billetterie', 'admin.votes', 'admin.licences'] as $r) {
        $this->actingAs($this->admin)->get(route($r))->assertOk();
        $this->actingAs($this->client)->get(route($r))->assertForbidden();
    }
});
