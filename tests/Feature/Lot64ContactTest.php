<?php

use App\Filament\Resources\DemandesContact\Pages\ListDemandesContact;
use App\Filament\Resources\DemandesContact\Pages\ViewDemandeContact;
use App\Livewire\Public\Contact;
use App\Mail\AccuseReceptionContact;
use App\Mail\MessageContact;
use App\Mail\ReponseDemande;
use App\Models\DemandeContact;
use App\Models\EmailJournal;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed();
    $this->admin = User::where('role', 'admin')->firstOrFail();
});

test('organisation de tournoi : champs guidés obligatoires, référence, accusé de réception et alerte à l’équipe', function () {
    Mail::fake();
    Livewire::test(Contact::class)->set('type', 'organisation')
        ->set('nom', 'Awa Koné')->set('email', 'awa@exemple.com')->set('message', 'Nous voulons un tournoi pour les jeunes.')
        ->call('envoyer')->assertHasErrors(['telephone', 'structure', 'details.ville', 'details.discipline', 'details.nb_equipes', 'details.periode']);

    $c = Livewire::test(Contact::class)->set('type', 'organisation')
        ->set('nom', 'Awa Koné')->set('email', 'awa@exemple.com')->set('telephone', '07 00 00 00 01')->set('structure', 'Mairie de Toumodi')
        ->set('details.ville', 'Toumodi')->set('details.discipline', 'Grand Poteaux')->set('details.nb_equipes', 16)->set('details.periode', 'Pâques 2027')
        ->set('details.format', 'elimination')->set('details.services', ['billetterie', 'documents'])
        ->set('message', 'Nous voulons un tournoi pour les jeunes du quartier.')
        ->call('envoyer')->assertHasNoErrors()->assertSet('envoye', true);
    $d = DemandeContact::firstOrFail();
    expect($c->get('reference'))->toBe($d->reference)->and($d->reference)->toMatch('/^C-\d{4}-[A-Z0-9]{5}$/')
        ->and($d->statut)->toBe('nouvelle')->and($d->details['format'])->toBe('Élimination directe')
        ->and($d->details['services'])->toBe(['Billetterie', 'Feuilles de match et documents']);
    $c->assertSee($d->reference);

    Mail::assertSent(MessageContact::class, fn ($m) => $m->hasTo(config('mondialito.email')) && $m->hasReplyTo('awa@exemple.com') && str_contains($m->envelope()->subject, $d->reference));
    Mail::assertSent(AccuseReceptionContact::class, fn ($m) => $m->hasTo('awa@exemple.com') && $m->hasReplyTo(config('mondialito.email')) && str_contains($m->envelope()->subject, $d->reference));
});

test('communication et autre demande ; robots et formulaire inconnu', function () {
    Mail::fake();
    Livewire::test(Contact::class)->set('type', 'communication')
        ->set('nom', 'Boutique Koné')->set('email', 'pub@exemple.com')->set('telephone', '0700000002')->set('structure', 'Boutique Koné')
        ->set('message', 'Nous souhaitons une bannière pendant le tournoi.')->call('envoyer')->assertHasErrors(['details.besoin'])
        ->set('details.besoin', 'publicite')->call('envoyer')->assertHasNoErrors();
    Livewire::test(Contact::class)->set('type', 'autre')
        ->set('nom', 'Ali')->set('email', 'ali@exemple.com')->set('message', 'Une question sur les licences svp.')->call('envoyer')->assertHasErrors(['sujet'])
        ->set('sujet', 'Licences')->call('envoyer')->assertHasNoErrors();
    expect(DemandeContact::pluck('type')->sort()->values()->all())->toBe(['autre', 'communication']);

    Livewire::test(Contact::class)->set('type', 'autre')->set('nom', 'Robot')->set('email', 'spam@exemple.com')->set('sujet', 'x')
        ->set('message', 'Achetez nos produits maintenant !')->set('site_web', 'http://spam')->call('envoyer');
    expect(DemandeContact::count())->toBe(2);
});

test('administration : liste, assignation, note interne, réponse avec pièce jointe, statut, historique complet', function () {
    Mail::fake();
    Storage::fake('local');
    $d = app(\App\Services\ContactService::class)->creer(['type' => 'autre', 'nom' => 'Ali Traoré', 'email' => 'ali@exemple.com', 'sujet' => 'Licences', 'message' => 'Comment obtenir une licence ?']);
    $this->actingAs($this->admin);
    Livewire::test(ListDemandesContact::class)->assertCanSeeTableRecords([$d]);

    Livewire::test(ViewDemandeContact::class, ['record' => $d->id])
        ->callAction('assigner', ['assigne_a' => $this->admin->id])->assertHasNoActionErrors()
        ->callAction('note', ['note' => 'Rappeler jeudi'])->assertHasNoActionErrors()
        ->callAction('repondre', ['texte' => "Bonjour,\nvoici la marche à suivre.", 'piece' => UploadedFile::fake()->create('guide.pdf', 50, 'application/pdf')])->assertHasNoActionErrors();
    $d->refresh();
    expect($d->assigne_a)->toBe($this->admin->id)->and($d->statut)->toBe('en_attente')
        ->and($d->historique()->pluck('type')->sort()->values()->all())->toBe(['assignation', 'creation', 'note', 'reponse', 'statut', 'statut']);
    Mail::assertSent(ReponseDemande::class, fn ($m) => $m->hasTo('ali@exemple.com') && $m->hasReplyTo(config('mondialito.email')) && count($m->attachments()) === 1);
    $piece = $d->historique()->where('type', 'reponse')->value('piece_jointe');
    Storage::disk('local')->assertExists($piece);
    $this->get(route('admin.contact.piece', $d->historique()->where('type', 'reponse')->first()))->assertOk();

    Livewire::test(ViewDemandeContact::class, ['record' => $d->id])->callAction('statut', ['statut' => 'traitee']);
    expect($d->fresh()->traitee_at)->not->toBeNull();

    // Les autres rôles n'y ont pas accès
    $this->actingAs(User::factory()->create(['role' => 'president']))->get('/admin/demandes-contact')->assertForbidden();
    $this->get(route('admin.contact.piece', $d->historique()->where('type', 'reponse')->first()))->assertForbidden();
});

test('journal des e-mails : envois remis notés, échecs notés sans secret', function () {
    config(['mail.default' => 'array']);
    app(\App\Services\ContactService::class)->creer(['type' => 'autre', 'nom' => 'Ali', 'email' => 'ali@exemple.com', 'sujet' => 'x', 'message' => 'Message de test.']);
    expect(EmailJournal::where('statut', 'envoye')->count())->toBe(2)
        ->and(EmailJournal::where('destinataire', 'ali@exemple.com')->value('modele'))->toBe('AccuseReceptionContact')
        ->and(EmailJournal::whereNotNull('demande_contact_id')->count())->toBe(2);

    EmailJournal::echec('x@exemple.com', 'Test', 'Test', new RuntimeException('Brevo refuse : api-key: xkeysib-123456 invalide'));
    expect(EmailJournal::where('statut', 'echec')->value('erreur'))->not->toContain('xkeysib-123456');
    $this->actingAs($this->admin)->get('/admin/journal-emails')->assertOk()->assertSee('ali@exemple.com');
});
