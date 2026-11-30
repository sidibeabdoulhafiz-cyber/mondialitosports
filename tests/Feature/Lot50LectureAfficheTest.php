<?php

use App\Filament\Resources\Tournois\Pages\CreateTournoi;
use App\Models\User;
use App\Models\Ville;
use App\Services\LectureAffiche;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

const AFFICHE = <<<'TXT'
MONDIALITO SPORTS PRÉSENTE
CHALLENGE DES QUARTIERS
TOUMODI
Du 14 au 28 décembre 2026
Stade municipal
16 équipes
Inscription : 25 000 F CFA
Licence supplémentaire : 1 000 F
Tirage au sort le 10 décembre 2026 à 17h00
Parrain : Hon. Koné Ibrahim
Infos : 05 45 19 83 76
TXT;

beforeEach(function () {
    $this->seed();
    $this->toumodi = Ville::trouverOuCreer('Toumodi');
});

test('lecture du texte d’une affiche : nom, dates, ville, frais, équipes, tirage, parrain', function () {
    $c = app(LectureAffiche::class)->lire(AFFICHE, null)['champs'];
    expect($c)->toMatchArray([
        'nom' => 'Challenge des Quartiers 2026',
        'date_debut' => '2026-12-14',
        'date_fin' => '2026-12-28',
        'ville_id' => $this->toumodi->id,
        'max_equipe' => 16,
        'montant_inscription' => 25000,
        'prix_licence' => 1000,
        'tirage_at' => '2026-12-10 17:00:00',
        'parrain' => 'Hon. Koné Ibrahim',
    ]);
    expect(app(LectureAffiche::class)->lire('', null)['champs'])->toBe([]);
});

test('admin : déposer l’affiche pré-remplit le formulaire de création', function () {
    $this->actingAs(User::where('role', 'admin')->firstOrFail());
    Livewire::test(CreateTournoi::class)
        ->call('lireAffiche', AFFICHE, null)
        ->assertSchemaStateSet(['nom' => 'Challenge des Quartiers 2026', 'max_equipe' => 16, 'montant_inscription' => 25000, 'ville_id' => $this->toumodi->id])
        ->assertNotified();
});

test('lecture intelligente (clé configurée) : l’image est lue et ses champs priment', function () {
    config(['services.anthropic.key' => 'cle-de-test']);
    Http::fakeSequence('api.anthropic.com/*')
        ->push(['content' => [['type' => 'text', 'text' => '{"nom":"Coupe de la Paix 2027","ville":"Toumodi","date_debut":"2027-01-05","date_fin":"2027-01-20","montant_inscription":"30000","max_equipe":12,"description":"Le grand tournoi de janvier.","organisateur":"Mairie de Toumodi"}']]])
        ->push('erreur', 500);
    $r = app(LectureAffiche::class)->lire('texte ignoré', 'data:image/jpeg;base64,'.base64_encode('x'));
    expect($r['source'])->toBe('ia')->and($r['champs'])->toMatchArray([
        'nom' => 'Coupe de la Paix 2027', 'ville_id' => $this->toumodi->id, 'date_debut' => '2027-01-05', 'montant_inscription' => 30000,
        'max_equipe' => 12, 'organisateur' => 'Mairie de Toumodi', 'est_mondialito' => false,
    ]);
    Http::assertSent(fn ($req) => $req->hasHeader('x-api-key', 'cle-de-test') && $req['messages'][0]['content'][0]['type'] === 'image');

    // Échec du service : on retombe sur la lecture du texte
    expect(app(LectureAffiche::class)->lire(AFFICHE, 'data:image/jpeg;base64,eA==')['source'])->toBe('texte');
});

test('sans présentation sur l’affiche : une description simple est proposée', function () {
    $c = app(LectureAffiche::class)->lire(AFFICHE, null)['champs'];
    expect($c['description'])->toStartWith('Challenge des Quartiers 2026 à Toumodi du 14 décembre au 28 décembre 2026. 16 équipes');
});
