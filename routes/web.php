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
use App\Http\Controllers\SeoController;
use Illuminate\Support\Facades\Route;
use App\Livewire\Tournoi\{Bienvenue, Matchs, Equipes, ClassementsPoule, PhaseFinale};

// ══════════════════════════════════════════════════════
// SITE VITRINE PUBLIC
// ══════════════════════════════════════════════════════

Route::get('/', Accueil::class)->name('accueil');
// Route::get('/tournois', ListeTournoisPublic::class)->name('tournois');
// Route::get('/tournois/{tournoi}', DetailTournoiPublic::class)->name('tournois.show');
Route::get('/actualites', ListeActualites::class)->name('actualites');
Route::get('/actualites/sujet/{sujet}', ListeActualites::class)->name('actualites.sujet');
Route::get('/actualites/flux.xml', [SeoController::class, 'flux'])->name('actualites.flux');
Route::get('/actualites/{slug}', DetailActualite::class)->name('actualites.show');
Route::get('/a-propos', Apropos::class)->name('apropos');
Route::get('/contact', Contact::class)->name('contact');

//-----------------------------
//TOURNOI
//------------------------------

// Liste des tournois (organisés ou accompagnés par Mondialito Sports)
Route::get('/tournois', \App\Livewire\Public\Tournois::class)->name('tournois');

// « Tournoi actif » : porte d'entrée vers l'espace du tournoi du moment (rubrique facultative)
Route::get('/tournoi-actif/{rubrique?}', function (?string $rubrique = null) {
    $t = \App\Models\Tournoi::actif();
    if (! $t) {
        return redirect()->route('tournois');
    }
    $routes = ['matchs' => 'tournois.matchs', 'classements' => 'tournois.classements', 'equipes' => 'tournois.equipes', 'phase-finale' => 'tournois.phase-finale', 'inscription' => 'tournois.inscription'];

    return redirect()->route($routes[$rubrique] ?? 'tournois.show', $t);
})->name('tournoi.actif');

// Espace d'un tournoi
Route::prefix('tournois/{tournoi:slug}')->group(function () {
    Route::get('/', Bienvenue::class)->name('tournois.show');
    Route::get('/matchs', Matchs::class)->name('tournois.matchs');
    Route::get('/classements', ClassementsPoule::class)->name('tournois.classements');
    Route::get('/phase-finale', PhaseFinale::class)->name('tournois.phase-finale');
    Route::get('/equipes', Equipes::class)->name('tournois.equipes');
    Route::get('/inscription', \App\Livewire\Tournoi\Inscription::class)->middleware(['auth', 'verified'])->name('tournois.inscription');
});

// Billetterie, votes, licences (pages publiques partageables)
Route::get('/billetterie', \App\Livewire\Billetterie\Offres::class)->name('billetterie');
Route::get('/billetterie/{offre}', \App\Livewire\Billetterie\Offre::class)->whereNumber('offre')->name('billetterie.offre');
Route::get('/votes', \App\Livewire\Votes\Liste::class)->name('votes');
Route::get('/votes/{vote:slug}', \App\Livewire\Votes\Fiche::class)->name('votes.show');
Route::get('/licence/{numero}', \App\Livewire\Licences\Fiche::class)->where('numero', '[A-Za-z0-9\-]{4,30}')->middleware('throttle:60,1')->name('licences.show');

// Anciennes adresses (liens déjà partagés) → tournoi actif
Route::redirect('/tournoi/bienvenue', '/tournoi-actif');
Route::redirect('/tournoi/matchs', '/tournoi-actif/matchs');
Route::redirect('/tournoi/classements', '/tournoi-actif/classements');
Route::redirect('/tournoi/equipes', '/tournoi-actif/equipes');
// ══════════════════════════════════════════════════════
// SEO & PARTAGE
// ══════════════════════════════════════════════════════
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');

// Clic sur une annonce : compté puis redirigé vers le site de l'annonceur
Route::get('/annonce/{annonce}', function (\App\Models\Annonce $annonce) {
    abort_unless($annonce->est_en_ligne && $annonce->lien && preg_match('#^https?://#i', $annonce->lien), 404);
    $annonce->increment('clics');

    return redirect()->away($annonce->lien);
})->middleware('throttle:30,1')->name('annonces.clic');

// ══════════════════════════════════════════════════════
// APRÈS CONNEXION
// Les administrateurs vont au tableau de bord ; les autres comptes reviennent sur le site.
// ══════════════════════════════════════════════════════
Route::middleware(['auth', 'verified'])->get('/dashboard', function () {
    return auth()->user()->estAdmin()
        ? view('dashboard')
        : redirect()->route('compte');
})->name('dashboard');

// Espace personnel (présidents d'équipe, supporters) et paiements
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/mon-espace', \App\Livewire\Compte\MonEspace::class)->name('compte');
    Route::get('/paiement/{paiement}', \App\Livewire\Paiements\Suivi::class)->name('paiements.suivi');
    Route::get('/mes-billets/{ticket}', \App\Livewire\Compte\Billet::class)->name('billets.show');

    // Contrôle à l'entrée (administrateurs et comptes « contrôleur ») : le QR code du billet ouvre cette page
    Route::get('/controle', \App\Livewire\Billets\Controle::class)->name('billets.controle.index');
    Route::get('/controle/{code}', \App\Livewire\Billets\Controle::class)->where('code', '[A-Za-z0-9]{40}')->name('billets.controle');
});

// ══════════════════════════════════════════════════════
// ESPACE ADMIN — réservé au rôle « admin »
// (les noms de routes sont inchangés : les menus existants continuent de fonctionner)
// ══════════════════════════════════════════════════════
Route::middleware(['auth', 'verified', 'admin'])->prefix('admin')->group(function () {

    // Tournoi de travail (choisi dans le menu) : les pages Compétition s'ouvrent dessus
    Route::get('/tournoi-courant/{tournoi}', function (\App\Models\Tournoi $tournoi) {
        \App\Support\TournoiCourant::definir($tournoi->id);
        $precedente = url()->previous();
        $propre = preg_replace('/([?&])tournoi=\d+&?/', '$1', $precedente);

        return redirect(rtrim($propre, '?&') ?: route('admin.tournois.detail', $tournoi));
    })->name('admin.tournoi-courant');

    // Tournois
    Route::get('/tournois', ListeTournois::class)->name('admin.tournois.index');
    Route::get('/tournois/{tournoi}', DetailTournoi::class)->name('admin.tournois.detail');

    // Équipes
    Route::get('/equipes', ListeEquipes::class)->name('admin.equipe.index');
    Route::get('/equipe/{equipe}', DetailEquipe::class)->name('admin.equipe.detail');

    // Joueurs
    Route::get('/joueurs', ListeJoueurs::class)->name('admin.joueurs.index');
    Route::get('/joueur/{joueur}', DetailJoueur::class)->name('admin.joueur.detail');

    // Matchs
    Route::get('/matchs', ListeFixtures::class)->name('admin.matchs.index');
    Route::get('/match/{id}/feuille-match', FeuilleMatch::class)->name('admin.match.feuille-match');
    Route::get('/match/{match}', DetailFixture::class)->name('admin.match.datail_match');

    // Poules
    Route::get('/poule', GestionPoules::class)->name('admin.poule.index');

    // Classements
    Route::get('/classements', ListeClassements::class)->name('admin.classements.index');

    // Phases
    Route::get('/phases', GestionPhases::class)->name('admin.phases.index');
    Route::get('/phases/croisements', ArbreCroisements::class)->name('admin.phases.croisements');
    Route::get('/croisements/{type}/{tournoi}', CroisementLibre::class)->name('admin.croisements.libre');

    // Billetterie, votes, licences
    Route::get('/billetterie', \App\Livewire\Admin\Billetterie\GestionBilletterie::class)->name('admin.billetterie');
    Route::get('/votes', \App\Livewire\Admin\Votes\GestionVotes::class)->name('admin.votes');
    Route::get('/licences', \App\Livewire\Admin\Licences\GestionLicences::class)->name('admin.licences');

    // Contenus
    Route::get('/actualites', GestionActualites::class)->name('admin.actualites.index');
    Route::get('/carousel', GestionCarousel::class)->name('admin.carousel');
    Route::get('/annonces', \App\Livewire\Admin\Annonces\GestionAnnonces::class)->name('admin.annonces');

    // Paiements (justificatifs Wave)
    Route::get('/paiements', \App\Livewire\Admin\Paiements\GestionPaiements::class)->name('admin.paiements');
    Route::get('/paiements/{paiement}/capture', [\App\Http\Controllers\CaptureController::class, 'show'])->name('admin.paiements.capture');
});

require __DIR__ . '/settings.php';
