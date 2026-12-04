<?php

use App\Filament\Pages\TournoisPasses;
use App\Models\But;
use App\Models\Carton;
use App\Models\Classement;
use App\Models\Equipe;
use App\Models\Fixture;
use App\Models\Joueur;
use App\Models\Tournoi;
use App\Models\User;
use App\Services\ArchiveTournoi;
use App\Services\FicheTournoi;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed();
    Mail::fake();
    $this->actingAs($this->admin = User::where('role', 'admin')->firstOrFail());
    $this->fiche = app(FicheTournoi::class);
});

function ficheLot81(string $matchs, string $equipes = "Poule A : Lions, Aigles, Panthères\nPoule B : Tigres, Requins"): string
{
    return "=== TOURNOI ===\nNom : Coupe Test 2024\nÉdition : 3\nOrganisateur : Promo Abidjan Events\nVille : Bouaké\nDébut : 01/07/2024\n\n"
        ."=== ÉQUIPES ===\n{$equipes}\n\n=== JOUEURS ===\nLions : Koffi Yao (10), Bamba Issa\n\n=== MATCHS ===\n{$matchs}\n";
}

test('le modèle livré est une fiche valide : aucune erreur, tout est compris', function () {
    $a = $this->fiche->analyser(FicheTournoi::modele());

    expect($a['erreurs'])->toBe([])->and($a['avertissements'])->toBe([])
        ->and($a['tournoi'])->toMatchArray(['nom' => 'Tournoi Mondialito Toumodi 2025', 'numero_edition' => 8, 'date_debut' => '2025-08-02'])
        ->and($a['stats'])->toMatchArray(['poules' => 2, 'equipes' => 8, 'joueurs' => 5, 'matchs' => 4, 'buts' => 4, 'aCompleter' => 1, 'sansScore' => 1])
        ->and($a['questions'])->toHaveCount(2)
        ->and(FicheTournoi::prompt())->toContain('POSE-MOI TES QUESTIONS')->toContain('=== MATCHS ===');
});

test('les erreurs sont signalées avec leur numéro de ligne et bloquent l’import', function () {
    $a = $this->fiche->analyser(ficheLot81(<<<'TXT'
    [Poule A]
    Lions 1-0 Aigles | 31/02/2024
        Buts Lions : Koffi Yao 10', Bamba Issa 20'
        Cartons Aigles : Traoré Ali 30'
    Lions 2-1 Tigres
    Aigles 2-1 Panthères (4-3 tab)
        Buts Requins : Diallo
    [Tour bonus]
    TXT));
    $ligne = fn (string $morceau) => collect($a['erreurs'])->filter(fn ($m) => str_contains($m, $morceau))->keys()->first();

    expect($ligne('Date non comprise'))->toBe(17)
        ->and($ligne('2 buteur(s) pour 1 but'))->toBe(17)
        ->and($ligne('précisez jaune'))->toBe(19)
        ->and($ligne('est dans la Poule B'))->toBe(20)
        ->and($ligne('Tirs au but'))->toBe(21)
        ->and($ligne('ne joue pas ce match'))->toBe(22)
        ->and($ligne('Titre inconnu'))->toBe(23);
    expect(fn () => $this->fiche->importer($a))->toThrow(InvalidArgumentException::class);
    expect(Tournoi::where('nom', 'Coupe Test 2024')->exists())->toBeFalse();
});

test('import : édition, poules, effectifs, matchs, buteurs (penalty, csc), cartons, tirs au but, classement et champion', function () {
    $texte = ficheLot81(<<<'TXT'
    [Poule A]
    Lions 3-1 Aigles | 05/07/2024 16:30
        Buts Lions : Koffi Yao 12', Koffi Yao 40' (penalty), Traoré Ali (csc) 77'
        Buts Aigles : Traoré Ali 55'
        Cartons Aigles : Traoré Ali jaune 30', Konan Paul rouge 88'
    Aigles 3-0 Panthères (forfait Panthères)
    [Poule B]
    Tigres ?-? Requins
    [Finale]
    Lions 1-1 Tigres (5-4 tab) | 20/07/2024
        Buts Lions : Bamba Issa
        Buts Tigres : ?
    TXT);
    $a = $this->fiche->analyser($texte);
    expect($a['erreurs'])->toBe([]);
    $t = $this->fiche->importer($a);

    expect($t->est_archive)->toBeTrue()->and($t->statut->value)->toBe('brouillon')->and($t->numero_edition)->toBe(3)
        ->and($t->est_mondialito)->toBeFalse()->and($t->organisateur)->toBe('Promo Abidjan Events')->and($t->ville?->nom)->toBe('Bouaké')
        ->and($t->champion?->nom)->toBe('Lions');
    expect(Equipe::where('tournoi_id', $t->id)->count())->toBe(5)
        ->and(Joueur::whereHas('equipe', fn ($q) => $q->where('tournoi_id', $t->id))->where('nom', 'Yao')->value('dorsard'))->toBe(10);
    $match = Fixture::where('tournoi_id', $t->id)->whereHas('equipeDomicile', fn ($q) => $q->where('nom', 'Lions'))->whereNotNull('poule_id')->firstOrFail();
    expect($match->buts()->count())->toBe(4)->and($match->buts()->where('type', 'penalty')->count())->toBe(1)
        ->and(ArchiveTournoi::butsParCote($match))->toBe([3, 1])
        ->and(Carton::where('fixture_id', $match->id)->where('type', 'rouge')->count())->toBe(1)
        ->and($match->date_planifie->format('d/m/Y H:i'))->toBe('05/07/2024 16:30');
    expect(Fixture::where('tournoi_id', $t->id)->where('forfait', 'exterieur')->count())->toBe(1);
    $lions = Equipe::where('tournoi_id', $t->id)->where('nom', 'Lions')->first();
    expect(Classement::where('equipe_id', $lions->id)->value('points'))->toBe(3);

    // Seuls les buts de la finale manquent (le forfait ne demande aucun buteur)
    expect(app(ArchiveTournoi::class)->butsAAttribuer($t)->sum('manque'))->toBe(1);

    // Réimporter la même fiche : aucun doublon
    $this->fiche->importer($this->fiche->analyser($texte), $t);
    expect(Equipe::where('tournoi_id', $t->id)->count())->toBe(5)
        ->and(Fixture::where('tournoi_id', $t->id)->count())->toBe(4)
        ->and(But::whereIn('fixture_id', Fixture::where('tournoi_id', $t->id)->pluck('id'))->count())->toBe(5)
        ->and(Joueur::whereHas('equipe', fn ($q) => $q->where('tournoi_id', $t->id))->count())->toBe(4);
});

test('une fiche sans buteurs pour un match garde ceux déjà saisis à la main', function () {
    $t = $this->fiche->importer($this->fiche->analyser(ficheLot81("[Poule A]\nLions 1-0 Aigles\n    Buts Lions : Koffi Yao")));
    $this->fiche->importer($this->fiche->analyser(ficheLot81("[Poule A]\nLions 1-0 Aigles | 02/07/2024")), $t);

    expect(But::whereIn('fixture_id', Fixture::where('tournoi_id', $t->id)->pluck('id'))->count())->toBe(1);
});

test('export : la fiche d’une édition se réimporte à l’identique', function () {
    $t = $this->fiche->importer($this->fiche->analyser(FicheTournoi::modele()));
    $texte = $this->fiche->exporter($t);
    $a = $this->fiche->analyser($texte);

    expect($a['erreurs'])->toBe([])->and($a['stats'])->toMatchArray(['matchs' => 4, 'buts' => 4, 'joueurs' => 5, 'equipes' => 8])
        ->and($texte)->toContain("Koffi Yao 40' (penalty)")->toContain('Buts Tigres : ?')->toContain('(4-3 tab)');
    $avant = But::count();
    $this->fiche->importer($a, $t);
    expect(But::count())->toBe($avant);
});

test('buteurs obligatoires : jamais plus de buteurs que de buts, publication bloquée tant qu’il en manque', function () {
    $t = $this->fiche->importer($this->fiche->analyser(ficheLot81("[Poule A]\nLions 2-0 Aigles\n    Buts Lions : Koffi Yao")));
    $f = Fixture::where('tournoi_id', $t->id)->firstOrFail();
    $lions = $f->equipe_domicile_id;

    expect(fn () => app(ArchiveTournoi::class)->evenements($f, array_fill(0, 3, ['equipe_id' => $lions, 'joueur' => 'Koffi Yao'])))
        ->toThrow(InvalidArgumentException::class, '3 buteur(s) pour 2 but(s)');
    expect(fn () => app(ArchiveTournoi::class)->publier($t, $this->admin))->toThrow(InvalidArgumentException::class, '1 but(s) sans buteur');

    Livewire::test(TournoisPasses::class)->call('ouvrir', $t->id)->set('etape', 'publier')
        ->assertSee('Buteurs à attribuer')->assertSee('1 sans buteur')
        ->callAction('publier', ['buteurs' => 'exiger'])->assertNotified('Publication impossible');
    expect($t->fresh()->statut->value)->toBe('brouillon');

    app(ArchiveTournoi::class)->evenements($f, [['equipe_id' => $lions, 'joueur' => 'Koffi Yao'], ['equipe_id' => $lions, 'joueur' => 'Bamba Issa']]);
    Livewire::test(TournoisPasses::class)->call('ouvrir', $t->id)->callAction('publier')->assertNotified('Édition publiée.');
    expect($t->fresh()->statut->value)->toBe('termine');
});

test('back-office : coller, analyser, signaler le doublon, importer ; fichiers réservés à l’administration', function () {
    Livewire::test(TournoisPasses::class)->call('ouvrirImport')->assertSee('Copier le prompt')
        ->set('fiche', FicheTournoi::modele())->call('analyserFiche')
        ->assertSee('Fiche prête à importer')->assertSee('Buteurs 1/2')->assertSee('Buteurs inconnus → « Joueur 1 » de chaque équipe')
        ->set('inconnus', false)->call('importerFiche')->assertNotified()->assertSet('vue', null)->assertSet('etape', 'publier');
    $t = Tournoi::where('nom', 'Tournoi Mondialito Toumodi 2025')->firstOrFail();

    Livewire::test(TournoisPasses::class)->call('ouvrirImport')->set('fiche', FicheTournoi::modele())->call('analyserFiche')
        ->assertSee('existe déjà')->call('importerDansExistante')->assertSet('tournoiId', $t->id)->call('importerFiche');
    expect(Tournoi::where('nom', $t->nom)->count())->toBe(1);

    $this->get(route('admin.fiche.modele'))->assertOk()->assertHeader('Content-Type', 'text/plain; charset=UTF-8')->assertSee('=== MATCHS ===', false);
    $this->get(route('admin.fiche.prompt'))->assertOk()->assertSee('N\'invente jamais rien', false);
    $this->get(route('admin.fiche.export', $t->id))->assertOk()->assertSee('Nom : Tournoi Mondialito Toumodi 2025', false);

    $this->actingAs(User::factory()->create(['role' => 'spectateur']));
    $this->get(route('admin.fiche.modele'))->assertForbidden();
    $this->get(route('admin.fiche.export', $t->id))->assertForbidden();
});
