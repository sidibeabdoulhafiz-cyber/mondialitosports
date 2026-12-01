<?php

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
// Photos envoyées (/storage/…) quand l'hébergeur ne suit pas le lien public/storage
Route::get('/storage/{chemin}', \App\Http\Controllers\FichierPublicController::class)->where('chemin', '.+')->name('fichiers.public');
// Visuels de partage aux couleurs Mondialito (miniature des liens + affiche à télécharger)
Route::get('/visuels/match/{fixture}/{format}.jpg', [\App\Http\Controllers\VisuelController::class, 'match'])->whereNumber('fixture')->whereIn('format', ['lien', 'affiche'])->name('visuels.match');
Route::get('/visuels/actualite/{actualite}/{format}.jpg', [\App\Http\Controllers\VisuelController::class, 'actualite'])->whereNumber('actualite')->whereIn('format', ['lien', 'affiche'])->name('visuels.actualite');
Route::get('/a-propos', Apropos::class)->name('apropos');
Route::get('/historique', \App\Livewire\Public\Historique::class)->name('historique');
Route::get('/palmares', \App\Livewire\Public\Palmares::class)->name('palmares');
Route::get('/guide', \App\Livewire\Public\GuideUtilisation::class)->name('guide');
Route::get('/guide/mondialito-guide-utilisation.pdf', function () {
    $pdf = app(\App\Services\GuidePdf::class)->pdf();
    abort_unless($pdf, 404);

    return response($pdf, 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="mondialito-guide-utilisation.pdf"']);
})->name('guide.pdf');
Route::get('/contact', Contact::class)->name('contact');

// Connexion ou inscription depuis une page (tournoi…) : on y revient ensuite
Route::get('/se-connecter', function (\Illuminate\Http\Request $r) {
    $retour = (string) $r->query('retour', '');
    if ($retour !== '' && parse_url($retour, PHP_URL_HOST) === $r->getHost()) {
        session()->put('url.intended', $retour);
    }

    return redirect()->route($r->boolean('creer') ? 'register' : 'login');
})->middleware('guest')->name('connexion');

// Code de confirmation de l'adresse e-mail, aussi depuis un autre appareil (lien de l'e-mail)
Route::get('/confirmer-mon-adresse', fn () => auth()->user()?->hasVerifiedEmail() ? redirect()->route('compte') : view('livewire.auth.verify-email'))->name('email.code');

// Pages légales
Route::get('/confidentialite', \App\Livewire\Public\PageLegale::class)->defaults('page', 'confidentialite')->name('legal.confidentialite');
Route::get('/conditions-utilisation', \App\Livewire\Public\PageLegale::class)->defaults('page', 'conditions')->name('legal.conditions');
Route::get('/cookies', \App\Livewire\Public\PageLegale::class)->defaults('page', 'cookies')->name('legal.cookies');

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
    Route::get('/matchs/{fixture}', \App\Livewire\Tournoi\FicheMatch::class)->whereNumber('fixture')->name('tournois.match');
    Route::get('/calendrier-poules.jpg', [\App\Http\Controllers\CalendrierController::class, 'image'])->name('tournois.calendrier.image');
    Route::get('/calendrier-poules.pdf', [\App\Http\Controllers\CalendrierController::class, 'pdf'])->name('tournois.calendrier.pdf');
    Route::get('/classements', ClassementsPoule::class)->name('tournois.classements');
    Route::get('/phase-finale', PhaseFinale::class)->name('tournois.phase-finale');
    Route::get('/comment-se-joue', \App\Livewire\Tournoi\Schema::class)->name('tournois.schema');
    Route::get('/equipes', Equipes::class)->name('tournois.equipes');
    Route::get('/billetterie', \App\Livewire\Tournoi\Billets::class)->name('tournois.billets');
    Route::get('/votes', \App\Livewire\Tournoi\Votes::class)->name('tournois.votes');
    Route::get('/licences', \App\Livewire\Tournoi\Licences::class)->name('tournois.licences');
    // L'inscription d'une équipe se fait dans l'espace du président (son back-office)
    Route::get('/inscription', fn (\App\Models\Tournoi $tournoi) => redirect()->route('compte.inscription', $tournoi))->middleware('auth')->name('tournois.inscription');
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

// Notifications Web Push : abonnement d'un navigateur (visiteur ou compte), sans inscription obligatoire
Route::middleware('throttle:20,1')->controller(\App\Http\Controllers\AbonnementPushController::class)->group(function () {
    Route::post('/notifications/abonnement', 'enregistrer')->name('push.abonnement');
    Route::post('/notifications/abonnement/etat', 'etat')->name('push.etat');
    Route::delete('/notifications/abonnement', 'supprimer')->name('push.desabonnement');
    Route::post('/notifications/renouveler', 'renouveler')->name('push.renouveler');
    Route::post('/notifications/suivi', 'suivre')->name('push.suivi');
    Route::post('/notifications/suivi/etat', 'etatSuivi')->name('push.suivi.etat');
});

// ══════════════════════════════════════════════════════
// APRÈS CONNEXION
// Les administrateurs vont au tableau de bord ; les autres comptes reviennent sur le site.
// ══════════════════════════════════════════════════════
Route::middleware(['auth', \App\Http\Middleware\AdresseConfirmee::class])->get('/dashboard', function () {
    return auth()->user()->estAdmin()
        ? redirect('/admin')
        : redirect()->route('compte');
})->name('dashboard');

// Espace personnel (présidents d'équipe, supporters), achats et paiements : seulement une fois l'adresse e-mail
// confirmée avec le code à 6 chiffres. Sinon, la page du code s'ouvre (et un code part si besoin).
Route::middleware(['auth', \App\Http\Middleware\AdresseConfirmee::class])->group(function () {
    Route::get('/mon-espace', \App\Livewire\Compte\MonEspace::class)->name('compte');
    Route::get('/bien-demarrer', \App\Livewire\Compte\BienDemarrer::class)->name('compte.demarrer');
    Route::get('/mon-espace/billets', \App\Livewire\Compte\Billets::class)->name('compte.billets');
    Route::get('/mon-espace/paiements', \App\Livewire\Compte\Paiements::class)->name('compte.paiements');
    Route::get('/mon-espace/equipes', \App\Livewire\Compte\Equipes::class)->name('compte.equipes');
    Route::get('/mon-espace/equipes/{equipe}/effectif', \App\Livewire\Compte\Effectif::class)->whereNumber('equipe')->name('compte.effectif');
    Route::get('/mon-espace/equipes/{equipe}/licences', \App\Livewire\Compte\LicencesEquipe::class)->whereNumber('equipe')->name('compte.licences');
    Route::get('/mon-espace/equipes/{equipe}/regles', \App\Livewire\Compte\ReglesEquipe::class)->whereNumber('equipe')->name('compte.regles');
    Route::get('/mon-espace/inscrire/{tournoi:slug}', \App\Livewire\Tournoi\Inscription::class)->name('compte.inscription');
    Route::get('/paiement/{paiement}', \App\Livewire\Paiements\Suivi::class)->name('paiements.suivi');
    // Retour de la page de paiement SasPay : on redemande le statut à SasPay, puis on affiche le suivi
    Route::get('/paiement/{paiement}/retour', function (\App\Models\Paiement $paiement, \App\Services\SasPay $saspay) {
        abort_unless(auth()->user()?->can('voir', $paiement), 404);
        $statut = $saspay->verifier($paiement);
        session()->flash($statut === 'PAID' ? 'succes' : 'info', $statut === 'PAID'
            ? 'Paiement reçu, merci ! '.$paiement->refresh()->libelle().' : c’est confirmé.'
            : 'Nous attendons encore la confirmation de votre paiement. Cette page se met à jour toute seule.');

        return redirect()->route('paiements.suivi', $paiement);
    })->name('paiements.retour');
    Route::get('/mes-billets/{ticket}', \App\Livewire\Compte\Billet::class)->name('billets.show');

    // Gestionnaires de match : feuilles des matchs qui leur sont confiés (mission §7)
    Route::get('/gestion-matchs', \App\Livewire\Gestion\MesMatchs::class)->name('gestion.matchs');
    Route::get('/gestion-matchs/{fixture}', \App\Livewire\Gestion\Console::class)->whereNumber('fixture')->name('gestion.match');
    // Feuille de match imprimable (PDF) : administration et gestionnaire attitré (mission §8)
    Route::get('/gestion-matchs/{fixture}/feuille.pdf', function (\App\Models\Fixture $fixture, \App\Services\FeuilleMatchPdf $pdf) {
        abort_unless(auth()->user()->can('gerer', $fixture), 403);
        $contenu = $pdf->pdf($fixture);
        abort_unless($contenu, 503, 'La création du PDF est indisponible sur ce serveur (extension GD).');

        return response($contenu, 200, ['Content-Type' => 'application/pdf',
            'Content-Disposition' => (request()->boolean('telecharger') ? 'attachment' : 'inline').'; filename="'.$pdf->nomFichier($fixture).'.pdf"',
            'Cache-Control' => 'private, no-store']);
    })->whereNumber('fixture')->middleware('throttle:20,1')->name('gestion.match.pdf');

    // Contrôle à l'entrée (administrateurs et comptes « contrôleur ») : le QR code du billet ouvre cette page
    Route::get('/controle', \App\Livewire\Billets\Controle::class)->name('billets.controle.index');
    Route::get('/controle/{code}', \App\Livewire\Billets\Controle::class)->where('code', '[A-Za-z0-9]{40}')->name('billets.controle');
});

// ══════════════════════════════════════════════════════
// ADMINISTRATION : le back-office Filament est sur /admin (app/Filament).
// Seule la capture des justificatifs reste ici : stockée hors du dossier public, réservée aux administrateurs.
// La liste imprimable des équipes inscrites (PDF, sans données privées) aussi.
Route::middleware(['auth', 'verified', 'admin'])
    ->get('/admin-documents/tournois/{tournoi}/equipes-inscrites.pdf', function (\App\Models\Tournoi $tournoi, \App\Services\ListeEquipesPdf $pdf) {
        $contenu = $pdf->pdf($tournoi);
        abort_unless($contenu, 503, 'La création du PDF est indisponible sur ce serveur (extension GD).');

        return response($contenu, 200, ['Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$pdf->nomFichier($tournoi).'.pdf"', 'Cache-Control' => 'private, no-store']);
    })->whereNumber('tournoi')->name('admin.tournois.equipes.pdf');
Route::middleware(['auth', 'verified', 'admin'])
    ->get('/admin-documents/contact/piece/{historique}', fn (\App\Models\HistoriqueDemande $historique) => app(\App\Services\ContactService::class)->telechargerPiece($historique))
    ->whereNumber('historique')->name('admin.contact.piece');
// ══════════════════════════════════════════════════════
Route::middleware(['auth', 'verified', 'admin'])
    ->get('/justificatifs/{paiement}', [\App\Http\Controllers\CaptureController::class, 'show'])
    ->name('admin.paiements.capture');

require __DIR__ . '/settings.php';

// Notifications de paiement SasPay (signées) : https://votre-site/webhooks/saspay à déclarer dans le tableau de bord SasPay
Route::post('/webhooks/saspay', function (\Illuminate\Http\Request $request, \App\Services\SasPay $saspay) {
    $corps = $request->getContent();
    if (! \App\Services\SasPay::signatureValide($corps, $request->header('X-Webhook-Signature'), $request->header('X-Webhook-Timestamp'))) {
        return response()->json(['ok' => false], 401);
    }
    // Réponse immédiate à SasPay, vérification juste après (traitement idempotent : un événement peut arriver plusieurs fois)
    $evenement = json_decode($corps, true) ?: [];
    app()->terminating(fn () => $saspay->traiterNotification($evenement));

    return response()->json(['ok' => true]);
})->middleware('throttle:120,1')->name('webhooks.saspay');
