<?php

use App\Livewire\Admin\Actualites\GestionActualites;
use App\Livewire\Admin\Carousel\GestionCarousel;
use App\Livewire\Admin\Classements\ListeClassements;
use App\Livewire\Admin\Croisements\CroisementLibre;
use App\Livewire\Admin\Equipe\DetailEquipe;
use App\Livewire\Admin\Equipe\ListeEquipes;
use App\Livewire\Admin\Fixtures\DetailFixture;
use App\Livewire\Admin\Fixtures\FeuilleMatch;
use App\Livewire\Admin\Fixtures\ListeFixtures;
use App\Livewire\Admin\Joueurs\DetailJoueur;
use App\Livewire\Admin\Joueurs\ListeJoueurs;
use App\Livewire\Admin\Phases\GestionPhases;
use App\Livewire\Admin\Phases\ArbreCroisements;
use App\Livewire\Admin\Poules\GestionPoules;
use App\Livewire\Admin\Tournois\DetailTournoi;
use App\Livewire\Admin\Tournois\ListeTournois;
use App\Livewire\Public\Accueil;
use App\Livewire\Public\Apropos;
use App\Livewire\Public\Contact;
use App\Livewire\Public\DetailActualite;
use App\Livewire\Public\ListeActualites;
use Illuminate\Support\Facades\Route;
use App\Livewire\Tournoi\{Bienvenue, Matchs, Equipes, ClassementsPoule, PhaseFinale};

// ══════════════════════════════════════════════════════
// SITE VITRINE PUBLIC
// ══════════════════════════════════════════════════════

Route::get('/', Accueil::class)->name('accueil');
// Route::get('/tournois', ListeTournoisPublic::class)->name('tournois');
// Route::get('/tournois/{tournoi}', DetailTournoiPublic::class)->name('tournois.show');
Route::get('/actualites', ListeActualites::class)->name('actualites');
Route::get('/actualites/{slug}', DetailActualite::class)->name('actualites.show');
Route::get('/a-propos', Apropos::class)->name('apropos');
Route::get('/contact', Contact::class)->name('contact');;

//-----------------------------
//TOURNOI
//------------------------------

Route::prefix('tournoi')->group(function () {
    Route::get('/bienvenue', Bienvenue::class)->name('tournoi.accueil');
    Route::get('/matchs',    Matchs::class)->name('tournoi.matchs');
    Route::get('/equipes',   Equipes::class)->name('tournoi.equipes');
    Route::get('/classements', ClassementsPoule::class)->name('tournoi.classements');
    Route::get('/{tournoi}/phase-finale', PhaseFinale::class)->name('tournois.phase-finale');
});
// ══════════════════════════════════════════════════════
// AUTH (Breeze)
// ══════════════════════════════════════════════════════
// Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
Route::view('dashboard', 'dashboard')->name('dashboard');
});

// ══════════════════════════════════════════════════════
// ESPACE ADMIN (auth requis)
// ══════════════════════════════════════════════════════
Route::middleware(['auth', 'verified'])->group(function () {

    // Tournois
    Route::get('/tournois', ListeTournois::class)
        ->name('admin.tournois.index');
    Route::get('/tournois/{tournoi}', DetailTournoi::class)
        ->name('admin.tournois.detail');

    // Équipes
    Route::get('/equipes', ListeEquipes::class)
        ->name('admin.equipe.index');
    Route::get('/admin/equipe/{equipe}', DetailEquipe::class)
        ->name('admin.equipe.detail');

    // Joueurs
    Route::get('/joueurs', ListeJoueurs::class)
        ->name('admin.joueurs.index');
    Route::get('/admin/joueur/{joueur}', DetailJoueur::class)
        ->name('admin.joueur.detail');

    // Matchs
    Route::get('/matchs', ListeFixtures::class)
        ->name('admin.matchs.index');
    Route::get('/admin/match/{id}/feuille-match', FeuilleMatch::class)
        ->name('admin.match.feuille-match');
    Route::get('/admin/match/{match}', DetailFixture::class)
        ->name('admin.match.datail_match');

    // Poules
    Route::get('/admin/poule', GestionPoules::class)
        ->name('admin.poule.index');

    // Classements admin
    Route::get('/admin/classements', ListeClassements::class)
        ->name('admin.classements.index');

    // Phases
    Route::get('/admin/phases', GestionPhases::class)
        ->name('admin.phases.index');
    Route::get('/admin/phases/croisements', ArbreCroisements::class)
        ->name('admin.phases.croisements');
    Route::get('/admin/croisements/{type}/{tournoi}', CroisementLibre::class)
        ->name('admin.croisements.libre');
    // Actualites
    Route::get('/admin/actualites', GestionActualites::class)
        ->name('admin.actualites.index');
    // Carousels
    Route::get('/admin/carousel', GestionCarousel::class)->name('admin.carousel');
});

require __DIR__ . '/settings.php';
