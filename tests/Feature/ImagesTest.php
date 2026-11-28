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
