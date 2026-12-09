<?php

use App\Filament\Pages\Parametres;
use App\Models\Equipe;
use App\Models\OffreBillet;
use App\Models\Tournoi;
use App\Models\User;
use App\Support\IconeSite;
use App\Support\SeoTournoi;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

afterEach(fn () => IconeSite::reinitialiser());

test('l’administration change l’icône du site : toutes les tailles, nouvelle adresse, /favicon.ico suit', function () {
    $this->seed();
    Storage::fake('local');
    $admin = User::where('role', 'admin')->first();
    $avant = IconeSite::url('onglet-48.png');

    Livewire::actingAs($admin)->test(Parametres::class)
        ->set('data.icone_source', UploadedFile::fake()->image('logo.png', 600, 400))
        ->call('enregistrer')->assertHasNoErrors();

    expect(IconeSite::personnalisee())->toBeTrue()
        ->and(getimagesize(IconeSite::chemin('onglet-48.png'))[0])->toBe(48)
        ->and(getimagesize(IconeSite::chemin('application-512.png'))[1])->toBe(512)
        ->and(IconeSite::url('onglet-48.png'))->not->toBe($avant);
    $this->get('/')->assertSee(IconeSite::url('onglet-48.png'), false);
    $r = $this->get('/favicon.ico')->assertOk();
    expect(substr((string) file_get_contents($r->baseResponse->getFile()->getPathname()), 0, 4))->toBe("\0\0\1\0");

    IconeSite::reinitialiser();
    expect(IconeSite::personnalisee())->toBeFalse()->and(IconeSite::chemin('onglet.ico'))->toBe(resource_path('icones/onglet.ico'));
});

test('Google et Gemini : Mondialito Sports et le Mondialito de Toumodi sont décrits et reliés', function () {
    $this->seed();
    $html = $this->get('/')->assertOk()->getContent();
    expect($html)->toContain('"@id":"'.rtrim(url('/'), '/').'/#organisation"')
        ->toContain('"name":"Mondialito de Toumodi"')
        ->toContain('tournoi principal de la région du Bélier')
        ->toContain('"organizer":{"@id"');
    $this->get('/a-propos')->assertOk()->assertSee('Mondialito de Toumodi')->assertSee('fait la promotion du sport');
});

test('Google Search Console : le fichier de validation est servi tel que Google l’attend', function () {
    $this->get('/googlec457b45e8d52bae7.html')->assertOk()
        ->assertHeader('Content-Type', 'text/html; charset=UTF-8')
        ->assertContent('google-site-verification: googlec457b45e8d52bae7.html');
});

test('Événements (Search Console) : performer et offers présents, d’après les vraies équipes et billets', function () {
    $this->seed();
    // Page d'accueil : la série « Mondialito de Toumodi » a toujours un performer et une offre
    $html = $this->get('/')->assertOk()->getContent();
    expect($html)->toContain('"performer"')->toContain('"offers"');

    $t = Tournoi::create(['nom' => 'Mondialito Toumodi 2027', 'description' => 'x', 'date_debut' => now()->addDays(20),
        'date_fin' => now()->addDays(30), 'max_equipe' => 8, 'max_equipe_poule' => 4, 'nbr_equipe_qualifie_poule' => 2, 'statut' => 'ouvert']);
    Equipe::create(['tournoi_id' => $t->id, 'nom' => 'Lions de Kokumbo', 'statut' => 'approuve']);
    Equipe::create(['tournoi_id' => $t->id, 'nom' => 'Équipe refusée', 'statut' => 'rejete']);
    $e = SeoTournoi::evenement($t);
    expect(collect($e['performer'])->pluck('name')->all())->toBe(['Lions de Kokumbo'])
        ->and($e['offers'][0]['price'])->toBe(0);

    OffreBillet::create(['tournoi_id' => $t->id, 'libelle' => 'Tribune', 'prix' => 1000, 'quota' => 100]);
    $e = SeoTournoi::evenement($t);
    expect($e['offers'][0])->toMatchArray(['name' => 'Tribune', 'price' => 1000, 'priceCurrency' => 'XOF']);
});
