<?php

use App\Http\Controllers\AbonnementPushController;
use App\Http\Controllers\AlertesController;
use App\Http\Controllers\CalendrierController;
use App\Http\Controllers\CaptureController;
use App\Http\Controllers\FichierPublicController;
use App\Http\Controllers\IconeController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\VisuelController;
use App\Http\Middleware\AdresseConfirmee;
use App\Livewire\Billets\Controle;
use App\Livewire\Billetterie\Offre;
use App\Livewire\Billetterie\Offres;
use App\Livewire\Carrieres\Annuaire;
use App\Livewire\Carrieres\FicheClub;
use App\Livewire\Carrieres\FicheJoueur;
use App\Livewire\Carrieres\FicheResponsable;
use App\Livewire\Compte\BienDemarrer;
use App\Livewire\Compte\Billet;
use App\Livewire\Compte\Effectif;
use App\Livewire\Compte\LicencesEquipe;
use App\Livewire\Compte\MonEspace;
use App\Livewire\Compte\Paiements;
use App\Livewire\Compte\ReglesEquipe;
use App\Livewire\Gestion\Console;
use App\Livewire\Gestion\MesMatchs;
use App\Livewire\Paiements\Suivi;
use App\Livewire\Public\Accueil;
use App\Livewire\Public\Alertes;
use App\Livewire\Public\Apropos;
use App\Livewire\Public\Contact;
use App\Livewire\Public\DetailActualite;
use App\Livewire\Public\GuideUtilisation;
use App\Livewire\Public\Historique;
use App\Livewire\Public\ListeActualites;
use App\Livewire\Public\PageLegale;
use App\Livewire\Public\Palmares;
use App\Livewire\Public\Tournois;
use App\Livewire\Tournoi\Bienvenue;
use App\Livewire\Tournoi\Billets;
use App\Livewire\Tournoi\ClassementsPoule;
use App\Livewire\Tournoi\Equipes;
use App\Livewire\Tournoi\FicheMatch;
use App\Livewire\Tournoi\Inscription;
use App\Livewire\Tournoi\Licences;
use App\Livewire\Tournoi\Matchs;
use App\Livewire\Tournoi\PhaseFinale;
use App\Livewire\Tournoi\Schema;
use App\Livewire\Tournoi\Votes;
use App\Livewire\Votes\Fiche;
use App\Livewire\Votes\Liste;
use App\Models\Annonce;
use App\Models\Fixture;
use App\Models\HistoriqueDemande;
use App\Models\Paiement;
use App\Models\Tournoi;
use App\Services\ContactService;
use App\Services\FeuilleMatchPdf;
use App\Services\GuidePdf;
use App\Services\ListeEquipesPdf;
use App\Services\SasPay;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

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
Route::get('/storage/{chemin}', FichierPublicController::class)->where('chemin', '.+')->name('fichiers.public');
// Visuels de partage aux couleurs Mondialito (miniature des liens + affiche à télécharger)
Route::get('/visuels/match/{fixture}/{format}.jpg', [VisuelController::class, 'match'])->whereNumber('fixture')->whereIn('format', ['lien', 'affiche'])->name('visuels.match');
Route::get('/visuels/match/{fixture}/resume.pdf', [VisuelController::class, 'resume'])->whereNumber('fixture')->middleware('throttle:30,1')->name('visuels.match.resume');
Route::get('/visuels/actualite/{actualite}/{format}.jpg', [VisuelController::class, 'actualite'])->whereNumber('actualite')->whereIn('format', ['lien', 'affiche'])->name('visuels.actualite');
Route::get('/a-propos', Apropos::class)->name('apropos');
foreach (array_keys(\App\Support\PagesServices::PAGES) as $service) {
    Route::get('/'.$service, \App\Livewire\Public\Service::class)->defaults('page', $service)->name('services.'.$service);
}
Route::get('/historique', Historique::class)->name('historique');
Route::get('/palmares', Palmares::class)->name('palmares');
Route::get('/alertes', Alertes::class)->name('alertes');
Route::get('/alertes/recentes', [AlertesController::class, 'recentes'])->middleware('throttle:60,1')->name('alertes.recentes');
Route::post('/alertes/vues', [AlertesController::class, 'vues'])->middleware(['auth', 'throttle:30,1'])->name('alertes.vues');
Route::get('/statistiques', Annuaire::class)->name('carrieres');
Route::get('/joueurs/{sportif:slug}', FicheJoueur::class)->name('carrieres.joueur');
Route::get('/equipes/{club:slug}', FicheClub::class)->name('carrieres.club');
Route::get('/presidents/{cle}', FicheResponsable::class)->defaults('role', 'president')->whereNumber('cle')->name('carrieres.president');
Route::get('/entraineurs/{cle}', FicheResponsable::class)->defaults('role', 'entraineur')->name('carrieres.entraineur');
Route::get('/guide', GuideUtilisation::class)->name('guide');
Route::get('/guide/mondialito-guide-utilisation.pdf', function () {
    $pdf = app(GuidePdf::class)->pdf();
    abort_unless($pdf, 404);

    return response($pdf, 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="mondialito-guide-utilisation.pdf"']);
})->name('guide.pdf');
Route::get('/contact', Contact::class)->name('contact');

// Connexion ou inscription depuis une page (tournoi…) : on y revient ensuite
Route::get('/se-connecter', function (Request $r) {
    $retour = (string) $r->query('retour', '');
    if ($retour !== '' && parse_url($retour, PHP_URL_HOST) === $r->getHost()) {
        session()->put('url.intended', $retour);
    }

    return redirect()->route($r->boolean('creer') ? 'register' : 'login');
})->middleware('guest')->name('connexion');

// Code de confirmation de l'adresse e-mail, aussi depuis un autre appareil (lien de l'e-mail)
Route::get('/confirmer-mon-adresse', fn () => auth()->user()?->hasVerifiedEmail() ? redirect()->route('compte') : view('livewire.auth.verify-email'))->name('email.code');

// Pages légales
Route::get('/confidentialite', PageLegale::class)->defaults('page', 'confidentialite')->name('legal.confidentialite');
Route::get('/conditions-utilisation', PageLegale::class)->defaults('page', 'conditions')->name('legal.conditions');
Route::get('/cookies', PageLegale::class)->defaults('page', 'cookies')->name('legal.cookies');

// -----------------------------
// TOURNOI
// ------------------------------

// Liste des tournois (organisés ou accompagnés par Mondialito Sports)
Route::get('/tournois', Tournois::class)->name('tournois');

// « Tournoi actif » : porte d'entrée vers l'espace du tournoi du moment (rubrique facultative)
Route::get('/tournoi-actif/{rubrique?}', function (?string $rubrique = null) {
    $t = Tournoi::actif();
    if (! $t) {
        return redirect()->route('tournois');
    }
    $routes = ['matchs' => 'tournois.matchs', 'classements' => 'tournois.classements', 'equipes' => 'tournois.equipes', 'phase-finale' => 'tournois.phase-finale', 'inscription' => 'tournois.inscription', 'statistiques' => 'tournois.statistiques'];

    return redirect()->route($routes[$rubrique] ?? 'tournois.show', $t);
})->name('tournoi.actif');

// Espace d'un tournoi
Route::prefix('tournois/{tournoi:slug}')->group(function () {
    Route::get('/', Bienvenue::class)->name('tournois.show');
    Route::get('/matchs', Matchs::class)->name('tournois.matchs');
    Route::get('/matchs/{fixture}', FicheMatch::class)->whereNumber('fixture')->name('tournois.match');
    Route::get('/calendrier-poules.jpg', [CalendrierController::class, 'image'])->name('tournois.calendrier.image');
    Route::get('/calendrier-poules.pdf', [CalendrierController::class, 'pdf'])->name('tournois.calendrier.pdf');
    Route::get('/classements', ClassementsPoule::class)->name('tournois.classements');
    Route::get('/phase-finale', PhaseFinale::class)->name('tournois.phase-finale');
    Route::get('/comment-se-joue', Schema::class)->name('tournois.schema');
    Route::get('/statistiques', \App\Livewire\Tournoi\Statistiques::class)->name('tournois.statistiques');
    Route::get('/equipes', Equipes::class)->name('tournois.equipes');
    Route::get('/billetterie', Billets::class)->name('tournois.billets');
    Route::get('/votes', Votes::class)->name('tournois.votes');
    Route::get('/licences', Licences::class)->name('tournois.licences');
    // L'inscription d'une équipe se fait dans l'espace du président (son back-office)
    Route::get('/inscription', fn (Tournoi $tournoi) => redirect()->route('compte.inscription', $tournoi))->middleware('auth')->name('tournois.inscription');
});

// Billetterie, votes, licences (pages publiques partageables)
Route::get('/billetterie', Offres::class)->name('billetterie');
Route::get('/billetterie/{offre}', Offre::class)->whereNumber('offre')->name('billetterie.offre');
Route::get('/votes', Liste::class)->name('votes');
Route::get('/votes/{vote:slug}', Fiche::class)->name('votes.show');
Route::get('/licence/{numero}', App\Livewire\Licences\Fiche::class)->where('numero', '[A-Za-z0-9\-]{4,30}')->middleware('throttle:60,1')->name('licences.show');

// Anciennes adresses (liens déjà partagés) → tournoi actif
Route::redirect('/tournoi/bienvenue', '/tournoi-actif');
Route::redirect('/tournoi/matchs', '/tournoi-actif/matchs');
Route::redirect('/tournoi/classements', '/tournoi-actif/classements');
Route::redirect('/tournoi/equipes', '/tournoi-actif/equipes');
// ══════════════════════════════════════════════════════
// SEO & PARTAGE
// ══════════════════════════════════════════════════════
// /favicon.ico : toujours l'icône Mondialito (Google la lit pour les résultats de recherche)
Route::get('/favicon.ico', fn () => app(IconeController::class)('onglet.ico'))->name('favicon');
// Google Search Console : fichier de validation de la propriété (servi par l'application, même avec une vieille copie du dossier web)
Route::get('/googlec457b45e8d52bae7.html', fn () => response('google-site-verification: googlec457b45e8d52bae7.html', 200, ['Content-Type' => 'text/html; charset=UTF-8']))->name('google.validation');
Route::get('/icones/{fichier}', IconeController::class)->where('fichier', '[a-z0-9\-]+\.(png|ico)')->name('icones');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');

// Clic sur une annonce : compté puis redirigé vers le site de l'annonceur
Route::get('/annonce/{annonce}', function (Annonce $annonce) {
    abort_unless($annonce->est_en_ligne && $annonce->lien && preg_match('#^https?://#i', $annonce->lien), 404);
    $annonce->increment('clics');

    return redirect()->away($annonce->lien);
})->middleware('throttle:30,1')->name('annonces.clic');

// Notifications Web Push : abonnement d'un navigateur (visiteur ou compte), sans inscription obligatoire
Route::middleware('throttle:20,1')->controller(AbonnementPushController::class)->group(function () {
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
Route::middleware(['auth', AdresseConfirmee::class])->get('/dashboard', function () {
    return auth()->user()->estAdmin()
        ? redirect('/admin')
        : redirect()->route('compte');
})->name('dashboard');

// Espace personnel (présidents d'équipe, supporters), achats et paiements : seulement une fois l'adresse e-mail
// confirmée avec le code à 6 chiffres. Sinon, la page du code s'ouvre (et un code part si besoin).
Route::middleware(['auth', AdresseConfirmee::class])->group(function () {
    Route::get('/mon-espace', MonEspace::class)->name('compte');
    Route::get('/bien-demarrer', BienDemarrer::class)->name('compte.demarrer');
    Route::get('/mon-espace/billets', App\Livewire\Compte\Billets::class)->name('compte.billets');
    Route::get('/mon-espace/paiements', Paiements::class)->name('compte.paiements');
    Route::get('/mon-espace/equipes', App\Livewire\Compte\Equipes::class)->name('compte.equipes');
    Route::get('/mon-espace/equipes/{equipe}/effectif', Effectif::class)->whereNumber('equipe')->name('compte.effectif');
    Route::get('/mon-espace/equipes/{equipe}/licences', LicencesEquipe::class)->whereNumber('equipe')->name('compte.licences');
    Route::get('/mon-espace/equipes/{equipe}/regles', ReglesEquipe::class)->whereNumber('equipe')->name('compte.regles');
    Route::get('/mon-espace/inscrire/{tournoi:slug}', Inscription::class)->name('compte.inscription');
    Route::get('/paiement/{paiement}', Suivi::class)->name('paiements.suivi');
    // Retour de la page de paiement SasPay : on redemande le statut à SasPay, puis on affiche le suivi
    Route::get('/paiement/{paiement}/retour', function (Paiement $paiement, SasPay $saspay) {
        abort_unless(auth()->user()?->can('voir', $paiement), 404);
        $statut = $saspay->verifier($paiement);
        session()->flash($statut === 'PAID' ? 'succes' : 'info', $statut === 'PAID'
            ? 'Paiement reçu, merci ! '.$paiement->refresh()->libelle().' : c’est confirmé.'
            : 'Nous attendons encore la confirmation de votre paiement. Cette page se met à jour toute seule.');

        return redirect()->route('paiements.suivi', $paiement);
    })->name('paiements.retour');
    Route::get('/mes-billets/{ticket}', Billet::class)->name('billets.show');
    // Tous les billets valides de la même commande, un par page
    Route::get('/mes-billets/{ticket}/imprimer', function (\App\Models\Ticket $ticket) {
        abort_unless(auth()->user()->can('voir', $ticket), 404);
        $billets = $ticket->commande->tickets()->where('statut', 'valide')->orderBy('id')
            ->with(['offre.tournoi', 'offre.fixture.equipeDomicile', 'offre.fixture.equipeExterieur'])->get();

        return response()->view('billets.imprimer', compact('ticket', 'billets'))->header('Cache-Control', 'no-store, private');
    })->name('billets.imprimer');

    // Gestionnaires de match : feuilles des matchs qui leur sont confiés (mission §7)
    Route::get('/gestion-matchs', MesMatchs::class)->name('gestion.matchs');
    Route::get('/gestion-matchs/{fixture}', Console::class)->whereNumber('fixture')->name('gestion.match');
    // Feuille de match imprimable (PDF) : administration et gestionnaire attitré (mission §8)
    Route::get('/gestion-matchs/{fixture}/feuille.pdf', function (Fixture $fixture, FeuilleMatchPdf $pdf) {
        abort_unless(auth()->user()->can('gerer', $fixture), 403);
        $contenu = $pdf->pdf($fixture);
        abort_unless($contenu, 503, 'La création du PDF est indisponible sur ce serveur (extension GD).');

        return response($contenu, 200, ['Content-Type' => 'application/pdf',
            'Content-Disposition' => (request()->boolean('telecharger') ? 'attachment' : 'inline').'; filename="'.$pdf->nomFichier($fixture).'.pdf"',
            'Cache-Control' => 'private, no-store']);
    })->whereNumber('fixture')->middleware('throttle:20,1')->name('gestion.match.pdf');
    // Fiche de match à cocher (A4 paysage, une page) et sa vérification par photo
    Route::get('/gestion-matchs/{fixture}/fiche-a-cocher.pdf', function (Fixture $fixture, \App\Services\FicheCocheePdf $fiche) {
        abort_unless(auth()->user()->can('gerer', $fixture), 403);
        [$contenu] = $fiche->generer($fixture, auth()->id()) ?? [null];
        abort_unless($contenu, 503, 'La création du PDF est indisponible sur ce serveur (extension GD).');

        return response($contenu, 200, ['Content-Type' => 'application/pdf',
            'Content-Disposition' => (request()->boolean('telecharger') ? 'attachment' : 'inline').'; filename="'.$fiche->nomFichier($fixture).'.pdf"',
            'Cache-Control' => 'private, no-store']);
    })->whereNumber('fixture')->middleware('throttle:20,1')->name('gestion.match.fiche');
    Route::get('/gestion-matchs/{fixture}/verifier-fiche', \App\Livewire\Gestion\VerifierFiche::class)->whereNumber('fixture')->name('gestion.match.verifier');

    // Contrôle à l'entrée (administrateurs et comptes « contrôleur ») : le QR code du billet ouvre cette page
    Route::get('/controle', Controle::class)->name('billets.controle.index');
    Route::get('/controle/{code}', Controle::class)->where('code', '[A-Za-z0-9]{40}')->name('billets.controle');
});

// ══════════════════════════════════════════════════════
// ADMINISTRATION : le back-office Filament est sur /admin (app/Filament).
// Seule la capture des justificatifs reste ici : stockée hors du dossier public, réservée aux administrateurs.
// La liste imprimable des équipes inscrites (PDF, sans données privées) aussi.
Route::middleware(['auth', 'verified', 'admin'])
    ->get('/admin-documents/tournois/{tournoi}/equipes-inscrites.pdf', function (Tournoi $tournoi, ListeEquipesPdf $pdf) {
        $contenu = $pdf->pdf($tournoi);
        abort_unless($contenu, 503, 'La création du PDF est indisponible sur ce serveur (extension GD).');

        return response($contenu, 200, ['Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$pdf->nomFichier($tournoi).'.pdf"', 'Cache-Control' => 'private, no-store']);
    })->whereNumber('tournoi')->name('admin.tournois.equipes.pdf');
Route::middleware(['auth', 'verified', 'admin'])
    ->get('/admin-documents/contact/piece/{historique}', fn (HistoriqueDemande $historique) => app(ContactService::class)->telechargerPiece($historique))
    ->whereNumber('historique')->name('admin.contact.piece');
// ══════════════════════════════════════════════════════
Route::middleware(['auth', 'verified', 'admin'])
    ->get('/justificatifs/{paiement}', [CaptureController::class, 'show'])
    ->name('admin.paiements.capture');

// Sauvegardes (back-office > Réglages > Sauvegardes) : téléchargement réservé aux administrateurs
Route::get('/admin-documents/sauvegardes/{nom}', function (string $nom) {
    abort_unless(preg_match('/^(base|fichiers)-[\d-]+\.(sql\.gz|zip)$/', $nom), 404);
    $chemin = app(\App\Services\Sauvegarde::class)->chemin($nom);
    abort_unless(is_file($chemin), 404);

    return response()->download($chemin, 'mondialito-'.$nom, ['Cache-Control' => 'private, no-store']);
})->middleware(['auth', 'verified', 'admin', \App\Http\Middleware\ExigerDoubleAuthentification::class])->name('admin.sauvegarde');

// Fiche tournoi (modèle, prompt pour une IA, export d'une édition) : fichiers texte pour le back-office
Route::middleware(['auth', 'verified', 'admin'])->prefix('admin-documents/fiche-tournoi')->group(function () {
    $texte = fn (string $contenu, string $nom) => response($contenu, 200, ['Content-Type' => 'text/plain; charset=UTF-8',
        'Content-Disposition' => 'attachment; filename="'.$nom.'"', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    Route::get('/modele.txt', fn () => $texte(\App\Services\FicheTournoi::modele(), 'fiche-tournoi-modele.txt'))->name('admin.fiche.modele');
    Route::get('/prompt-ia.txt', fn () => $texte(\App\Services\FicheTournoi::prompt(), 'fiche-tournoi-prompt-ia.txt'))->name('admin.fiche.prompt');
    Route::get('/edition/{id}.txt', function (int $id) use ($texte) {
        $t = Tournoi::withoutGlobalScopes()->findOrFail($id);

        return $texte(app(\App\Services\FicheTournoi::class)->exporter($t), 'fiche-'.\Illuminate\Support\Str::slug($t->nom).'.txt');
    })->whereNumber('id')->name('admin.fiche.export');
});

require __DIR__.'/settings.php';

// Notifications de paiement SasPay (signées) : https://votre-site/webhooks/saspay à déclarer dans le tableau de bord SasPay
// Vérification de l'adresse par SasPay (ou ouverture dans un navigateur) : simple réponse « en ligne ».
Route::match(['get', 'head'], '/webhooks/saspay', fn () => response()->json(['ok' => true, 'service' => 'saspay']))
    ->middleware('throttle:120,1')->name('webhooks.saspay.ping');
Route::post('/webhooks/saspay', function (Request $request, SasPay $saspay) {
    $corps = $request->getContent();
    if (! SasPay::signatureValide($corps, $request->header('X-Webhook-Signature'), $request->header('X-Webhook-Timestamp'))) {
        // Réponse 200 sans aucun traitement : SasPay teste l'adresse au moment de l'ajout, avant que le secret
        // de signature soit connu du serveur ; un 401 lui faisait croire que l'adresse « ne répond pas correctement ».
        // Rien n'est délivré sans signature valide (et, même signée, une livraison exige SUCCESS à la revérification).
        $evenement = json_decode($corps, true)['event'] ?? '?';
        \Illuminate\Support\Facades\Log::info('SasPay : notification non signée ou signature invalide, ignorée', [
            'evenement' => $evenement, 'secret_configure' => filled(config('mondialito.saspay.secret_webhook')),
        ]);

        return response()->json(['ok' => true, 'traite' => false]);
    }
    // Réponse immédiate à SasPay, vérification juste après (traitement idempotent : un événement peut arriver plusieurs fois)
    $evenement = json_decode($corps, true) ?: [];
    app()->terminating(fn () => $saspay->traiterNotification($evenement));

    return response()->json(['ok' => true]);
})->middleware('throttle:120,1')->name('webhooks.saspay');
