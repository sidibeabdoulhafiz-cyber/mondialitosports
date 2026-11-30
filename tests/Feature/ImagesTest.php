<?php

use App\Filament\Resources\Actualites\Pages\EditActualite;
use App\Filament\Resources\Tournois\Pages\EditTournoi;
use App\Models\Actualite;
use App\Models\Tournoi;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed();
    Storage::fake('public');
    $this->actingAs(User::where('role', 'admin')->firstOrFail());
});

test('une image au format quelconque (ici très haute) est acceptée : plus d’erreur « dimensions »', function () {
    $t = Tournoi::where('slug', 'mondialito-toumodi-2026')->firstOrFail();
    Livewire::test(EditTournoi::class, ['record' => $t->id])
        ->fillForm([
            'photo_couverture' => UploadedFile::fake()->image('affiche.jpg', 600, 1200),
            'logo' => UploadedFile::fake()->image('logo.png', 800, 300),
        ])
        ->call('save')->assertHasNoFormErrors();
    expect($t->fresh()->photo_couverture)->not->toBeNull()->and($t->fresh()->logo)->not->toBeNull();
});

test('formats acceptés et refusés, 3 Mo au plus', function () {
    foreach (['photo.webp', 'photo.gif', 'photo.png'] as $nom) {
        $a = Actualite::create(['titre' => 'Article '.$nom, 'contenu' => 'x', 'est_publie' => false]);
        Livewire::test(EditActualite::class, ['record' => $a->id])
            ->set('data.image', [UploadedFile::fake()->image($nom, 800, 450)])
            ->call('save')->assertHasNoFormErrors();
        expect($a->fresh()->image)->toEndWith(pathinfo($nom, PATHINFO_EXTENSION));
    }
    Livewire::test(EditActualite::class, ['record' => $a->id])
        ->set('data.image', [UploadedFile::fake()->image('lourde.jpg')->size(4000)])
        ->call('save')->assertHasFormErrors(['image']);
    Livewire::test(EditActualite::class, ['record' => $a->id])
        ->set('data.image', [UploadedFile::fake()->create('document.pdf', 100, 'application/pdf')])
        ->call('save')->assertHasFormErrors(['image']);
});

test('remplacer ou retirer une image efface l’ancien fichier du serveur', function () {
    Storage::disk('public')->put('actualites/ancienne.jpg', 'x');
    Storage::disk('public')->put('actualites/nouvelle.jpg', 'x');
    $a = Actualite::create(['titre' => 'Article', 'contenu' => 'x', 'est_publie' => false, 'image' => 'actualites/ancienne.jpg']);

    $a->update(['image' => 'actualites/nouvelle.jpg']);
    Storage::disk('public')->assertMissing('actualites/ancienne.jpg');
    Storage::disk('public')->assertExists('actualites/nouvelle.jpg');

    $a->update(['image' => null]);
    Storage::disk('public')->assertMissing('actualites/nouvelle.jpg');

    // Jamais une adresse externe ni un chemin hors du dossier des envois
    $a->update(['image' => 'https://exemple.com/x.jpg']);
    $a->update(['image' => '../.env']);
    $a->update(['image' => null]);
    expect(file_exists(base_path('.env')) || ! file_exists(base_path('.env.example')))->toBeTrue();
});

test('supprimer un article efface son image', function () {
    Storage::disk('public')->put('actualites/a-effacer.jpg', 'x');
    $a = Actualite::create(['titre' => 'Article', 'contenu' => 'x', 'est_publie' => false, 'image' => 'actualites/a-effacer.jpg']);
    $a->delete();
    Storage::disk('public')->assertMissing('actualites/a-effacer.jpg');
});

test('les messages de validation sont en français, y compris « dimensions »', function () {
    expect(__('validation.dimensions', ['attribute' => 'image']))->toBe('Les dimensions de l’image image ne conviennent pas.')
        ->and(__('validation.uploaded', ['attribute' => 'logo']))->toContain('trop lourd');
});

test('vote, offre de billets et licence : image modifiable dans le back-office et affichée sur le site', function () {
    $t = \App\Models\Tournoi::where('slug', 'mondialito-toumodi-2026')->firstOrFail();
    $img = fn ($n) => UploadedFile::fake()->image($n, 1200, 700);

    $vote = \App\Models\Vote::create(['titre' => 'Meilleur joueur', 'slug' => 'meilleur-joueur', 'tournoi_id' => $t->id, 'est_publie' => true]);
    Livewire::test(\App\Filament\Resources\Votes\Pages\EditVote::class, ['record' => $vote->slug])
        ->set('data.image', [$img('vote.jpg')])->fillForm(['titre' => 'Meilleur joueur du tournoi'])
        ->call('save')->assertHasNoFormErrors();
    $vote->refresh();
    expect($vote->titre)->toBe('Meilleur joueur du tournoi')->and($vote->image)->not->toBeNull();
    $this->get(route('votes.show', $vote))->assertOk()->assertSee('storage/'.$vote->image, false);
    $this->get(route('tournois.votes', $t))->assertSee('storage/'.$vote->image, false);

    $offre = \App\Models\OffreBillet::create(['tournoi_id' => $t->id, 'libelle' => 'Tribune', 'prix' => 1000, 'max_par_commande' => 5]);
    Livewire::test(\App\Filament\Resources\OffresBillets\Pages\EditOffreBillet::class, ['record' => $offre->id])
        ->set('data.image', [$img('affiche.png')])->fillForm(['libelle' => 'Tribune d’honneur'])
        ->call('save')->assertHasNoFormErrors();
    $offre->refresh();
    expect($offre->libelle)->toBe('Tribune d’honneur')->and($offre->image)->not->toBeNull();
    $this->get(route('billetterie.offre', $offre))->assertOk()->assertSee('storage/'.$offre->image, false);
    $this->get(route('tournois.billets', $t))->assertSee('storage/'.$offre->image, false);

    \App\Models\Licence::genererPourTournoi($t);
    $l = \App\Models\Licence::firstOrFail();
    $this->get('/admin/licences/'.$l->id.'/edit')->assertOk()->assertSee($l->numero_licence);
    Livewire::test(\App\Filament\Resources\Licences\Pages\EditLicence::class, ['record' => $l->id])
        ->set('data.photo', [$img('portrait.jpg')])->fillForm(['statut' => 'suspendu', 'expire_at' => now()->addYear()->toDateString()])
        ->call('save')->assertHasNoFormErrors();
    $l->refresh();
    expect($l->photo)->not->toBeNull()->and($l->statut->value)->toBe('suspendu');
    $this->get(route('licences.show', $l->numero_licence))->assertOk()->assertSee('storage/'.$l->photo, false)->assertSee('Licence suspendue');
});
