<?php

use App\Enums\StatutPaiement;
use App\Filament\Resources\Paiements\Pages\ViewPaiement;
use App\Livewire\Paiements\Suivi;
use App\Livewire\Tournoi\Inscription;
use App\Mail\JustificatifRecu;
use App\Mail\PaiementTraite;
use App\Models\Equipe;
use App\Models\Paiement;
use App\Models\Tournoi;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed();
    Storage::fake('local');
    Storage::fake('public');
    Mail::fake();
    config(['mondialito.wave_link' => 'https://pay.wave.com/m/M_ci_TEST/c/ci/?amount=100']);
    $this->tournoi = Tournoi::create([
        'nom' => 'Coupe de Noël 2026', 'description' => 'Test', 'date_debut' => now()->addDays(20), 'date_fin' => now()->addDays(27),
        'max_equipe' => 8, 'max_equipe_poule' => 4, 'montant_inscription' => 25000, 'statut' => 'ouvert',
    ]);
    $this->president = User::factory()->create(['telephone' => '0700000001', 'role' => 'president']);
});

function inscrire($test, string $nom = 'Lions de Kokumbo'): Paiement
{
    Livewire::actingAs($test->president)->test(Inscription::class, ['tournoi' => $test->tournoi])
        ->set('nom', $nom)->set('telephone', '07 00 00 00 01')->set('reglement', true)
        ->call('inscrire')->assertHasNoErrors();

    return Paiement::latest('id')->firstOrFail();
}

test('parcours complet : inscription, lien Wave au montant exact, justificatif, validation admin', function () {
    $p = inscrire($this);
    $equipe = Equipe::where('nom', 'Lions de Kokumbo')->firstOrFail();

    expect($p->montant_attendu)->toBe(25000)
        ->and($p->statut)->toBe(StatutPaiement::EnAttente)
        ->and($equipe->statut->value)->toBe('en_attente')
        ->and($this->president->fresh()->role->value)->toBe('president');

    // Lien Wave : montant exact, ancien « amount » retiré
    $this->actingAs($this->president)->get(route('paiements.suivi', $p))->assertOk()
        ->assertSee('https://pay.wave.com/m/M_ci_TEST/c/ci/?amount=25000', false)
        ->assertDontSee('amount=100', false);

    Livewire::actingAs($this->president)->test(Suivi::class, ['paiement' => $p])
        ->set('transaction_id', 't_abc123xyz')->set('montant_declare', '25000')->set('telephone', '0707070707')->set('paye_at', now()->format('Y-m-d\TH:i'))
        ->set('capture', UploadedFile::fake()->image('recu.png', 400, 800))
        ->call('envoyer')->assertHasNoErrors();

    $p->refresh();
    expect($p->statut)->toBe(StatutPaiement::EnVerification)->and($p->transaction_id)->toBe('T_ABC123XYZ');
    Storage::disk('local')->assertExists($p->capture_path);
    Mail::assertSent(JustificatifRecu::class);

    $admin = User::where('role', 'admin')->first();
    $this->actingAs($admin)->get(route('admin.paiements.capture', $p))->assertOk();

    Livewire::actingAs($admin)->test(ViewPaiement::class, ['record' => $p->reference])->assertSee($p->reference)->callAction('valider');
    expect($p->fresh()->statut)->toBe(StatutPaiement::Valide)
        ->and($p->fresh()->verifie_par)->toBe($admin->id)
        ->and($equipe->fresh()->statut->value)->toBe('approuve');
    Mail::assertSent(PaiementTraite::class);
});

test('montant différent, transaction ou capture déjà utilisées : refusés', function () {
    $p = inscrire($this);
    $capture = UploadedFile::fake()->image('recu.png', 400, 800);

    Livewire::actingAs($this->president)->test(Suivi::class, ['paiement' => $p])
        ->set('transaction_id', 'T_1')->set('montant_declare', '20000')->set('telephone', '0707070707')->set('paye_at', now()->format('Y-m-d\TH:i'))->set('capture', $capture)
        ->call('envoyer')->assertHasErrors(['transaction_id']); // trop court

    Livewire::actingAs($this->president)->test(Suivi::class, ['paiement' => $p])
        ->set('transaction_id', 'T_MONTANT1')->set('montant_declare', '20000')->set('telephone', '0707070707')->set('paye_at', now()->format('Y-m-d\TH:i'))->set('capture', $capture)
        ->call('envoyer')->assertHasErrors(['montant_declare']);
    expect($p->fresh()->statut)->toBe(StatutPaiement::EnAttente);

    // Un autre paiement déjà validé avec ce numéro de transaction
    $autre = Paiement::forceCreate(['reference' => 'MS-AUTRE1', 'payable_type' => 'equipe', 'payable_id' => 1, 'objet' => 'inscription',
        'montant_attendu' => 25000, 'transaction_id' => 'T_DEJAVU99', 'statut' => 'valide']);
    Livewire::actingAs($this->president)->test(Suivi::class, ['paiement' => $p])
        ->set('transaction_id', 't_dejavu99')->set('montant_declare', '25000')->set('telephone', '0707070707')->set('paye_at', now()->format('Y-m-d\TH:i'))->set('capture', $capture)
        ->call('envoyer')->assertHasErrors(['transaction_id']);
});

test('le client ne peut ni valider lui-même, ni voir le paiement d’un autre, ni voir les captures', function () {
    $p = inscrire($this);
    $intrus = User::factory()->create();

    $this->actingAs($intrus)->get(route('paiements.suivi', $p))->assertNotFound();
    $this->actingAs($this->president)->get(route('admin.paiements.capture', $p))->assertForbidden();
    $this->actingAs($this->president)->get('/admin/paiements')->assertForbidden();

    // Tentative de modifier le statut via les propriétés du composant : impossible
    Livewire::actingAs($this->president)->test(Suivi::class, ['paiement' => $p])
        ->set('paiement.statut', 'valide');
})->throws(\Exception::class);

test('refus avec motif : le client peut renvoyer un justificatif corrigé', function () {
    $p = inscrire($this);
    $capture = UploadedFile::fake()->image('recu.png', 400, 800);
    Livewire::actingAs($this->president)->test(Suivi::class, ['paiement' => $p])
        ->set('transaction_id', 'T_ERREUR01')->set('montant_declare', '25000')->set('telephone', '0707070707')->set('paye_at', now()->format('Y-m-d\TH:i'))->set('capture', $capture)->call('envoyer');

    $admin = User::where('role', 'admin')->first();
    Livewire::actingAs($admin)->test(ViewPaiement::class, ['record' => $p->reference])->callAction('refuser', data: ['motif' => ''])->assertHasActionErrors(['motif' => 'required']);
    Livewire::actingAs($admin)->test(ViewPaiement::class, ['record' => $p->reference])->callAction('refuser', data: ['motif' => 'Transaction introuvable dans Wave.']);
    expect($p->fresh()->statut)->toBe(StatutPaiement::Refuse)->and($p->fresh()->transaction_id)->toBeNull();

    Livewire::actingAs($this->president)->test(Suivi::class, ['paiement' => $p->fresh()])
        ->assertSee('Transaction introuvable dans Wave.')
        ->set('transaction_id', 'T_CORRIGE02')->set('montant_declare', '25000')->set('telephone', '0707070707')->set('paye_at', now()->format('Y-m-d\TH:i'))->set('capture', UploadedFile::fake()->image('recu2.png', 400, 800))
        ->call('envoyer')->assertHasNoErrors();
    expect($p->fresh()->statut)->toBe(StatutPaiement::EnVerification);
});

test('inscription : tournoi fermé, nom en double, une seule équipe par président', function () {
    inscrire($this);
    Livewire::actingAs($this->president)->test(Inscription::class, ['tournoi' => $this->tournoi])
        ->set('nom', 'Autre équipe')->set('telephone', '0700000001')->set('reglement', true)->call('inscrire')->assertForbidden();

    // Un simple spectateur ne peut pas inscrire d'équipe : il doit d'abord être validé comme président
    $spectateur = User::factory()->create();
    Livewire::actingAs($spectateur)->test(Inscription::class, ['tournoi' => $this->tournoi])
        ->set('nom', 'Les Aigles')->set('telephone', '0700000009')->set('reglement', true)->call('inscrire')->assertForbidden();
    $this->actingAs($spectateur)->get(route('tournois.inscription', $this->tournoi))->assertOk()->assertSee('Réservé aux présidents d’équipe');

    $autre = User::factory()->create(['role' => 'president']);
    Livewire::actingAs($autre)->test(Inscription::class, ['tournoi' => $this->tournoi])
        ->set('nom', 'Lions de Kokumbo')->set('telephone', '0700000002')->set('reglement', true)->call('inscrire')->assertHasErrors(['nom']);

    $this->tournoi->update(['statut' => 'en_cours']);
    $this->actingAs($autre)->get(route('tournois.inscription', $this->tournoi))->assertOk()->assertSee('Les inscriptions ne sont pas ouvertes');
    $this->get('/mon-espace')->assertOk();
});
