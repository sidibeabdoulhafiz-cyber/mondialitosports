<?php

use App\Filament\Pages\TournoisPasses;
use App\Models\User;
use App\Services\LectureProgramme;
use App\Support\Editions\Edition9;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

function lireLot80(string $texte): string
{
    return app(LectureProgramme::class)->versSaisie($texte, 2025);
}

test('affiche de programme lue par OCR : poules, heures, dates, scores et tirs au but en saisie rapide', function () {
    $texte = <<<'TXT'
    MONDIALITO TOUMODI 2025
    PROGRAMME DES MATCHS
    Samedi 12 avril
    POULE A
    16h00 LIONS DE COCODY vs AIGLES FC
    17H30  Panthères — Éléphants
    QUARTS DE FINALE
    Lions de Cocody 2 - 1 Tigres
    Requins 1-1 Panthères (4-3 tab)
    FINALE
    Lions de Cocody contre Requins
    Stade municipal - Entrée 500 F
    TXT;

    expect(lireLot80($texte))->toBe(<<<'TXT'
    [Poule A]
    Lions de Cocody vs Aigles FC | 12/04/2025 16:00
    Panthères vs Éléphants | 12/04/2025 17:30

    [Quarts de finale]
    Lions de Cocody 2-1 Tigres | 12/04/2025
    Requins 1-1 Panthères (4-3 tab) | 12/04/2025

    [Finale]
    Lions de Cocody vs Requins | 12/04/2025
    TXT);
});

test('poule donnée par sa seule liste d’équipes : tous les matchs sont proposés', function () {
    expect(lireLot80("POULE B : Tigres, Requins, Buffles"))->toBe("[Poule B]\nTigres vs Requins\nTigres vs Buffles\nRequins vs Buffles")
        ->and(lireLot80("Groupe C\n1. Lynx\n2. Gazelles"))->toBe("[Poule C]\nLynx vs Gazelles");
});

test('texte d’un PDF de résultats sans titre : rangé en Poule A ; scores mal lus corrigés ; rien de lisible : texte vide', function () {
    expect(lireLot80("Résultats du 05/06/2025\nAS Taabo 3:0 FC Oumé"))->toBe("[Poule A]\nAS Taabo 3-0 FC Oumé | 05/06/2025")
        ->and(lireLot80("SANFIOS 1 - O0 BOUAKE FC\nTigres l-2 Lions"))->toBe("[Poule A]\nSanfios 1-0 Bouake FC\nTigres 1-2 Lions")
        ->and(lireLot80("Grand tournoi de vacances\nContact : 07 07 07 07 07"))->toBe('');
});

test('éditions passées : un document lu sans clé d’IA ouvre la saisie rapide pré-remplie, sans appel extérieur', function () {
    $this->seed();
    Mail::fake();
    Http::fake();
    config(['services.anthropic.key' => null]);
    $this->actingAs(User::where('role', 'admin')->firstOrFail());
    $t = Edition9::creer();

    Livewire::test(TournoisPasses::class)->call('ouvrir', $t->id)
        ->mountAction('importerAffiche')
        ->call('lireProgramme', "POULE A\nLions 2-1 Aigles", 'data:image/png;base64,AAAA')
        ->assertActionMounted('saisieRapide')
        ->assertSchemaStateSet(['texte' => "[Poule A]\nLions 2-1 Aigles"], 'mountedActionSchema0');
    Http::assertNothingSent();

    Livewire::test(TournoisPasses::class)->call('ouvrir', $t->id)->mountAction('importerAffiche')
        ->call('lireProgramme', 'illisible')->assertReturned(false)->assertNotified('Aucun match reconnu sur ce document.');
});
