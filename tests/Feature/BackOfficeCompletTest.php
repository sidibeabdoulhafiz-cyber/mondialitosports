<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;

/**
 * Parcourt TOUTES les pages du back-office Filament (listes, création, modification, fiches, pages d'outils)
 * avec un vrai enregistrement, en mode debug comme sur le PC : aucune ne doit renvoyer d'erreur.
 */
test('toutes les pages du back-office s’ouvrent sans erreur', function () {
    $this->seed();
    $admin = User::where('role', 'admin')->firstOrFail();
    $this->actingAs($admin);

    // Quelques enregistrements pour les ressources vides après le seed
    $t = \App\Models\Tournoi::where('slug', 'mondialito-toumodi-2026')->firstOrFail();
    $t->update(['photo_couverture' => 'tournois/x.jpg', 'logo' => 'logos/tournois/x.png']);
    $offre = \App\Models\OffreBillet::create(['tournoi_id' => $t->id, 'libelle' => 'Tribune', 'prix' => 1000, 'max_par_commande' => 5]);
    $vote = \App\Models\Vote::create(['titre' => 'Meilleur joueur', 'slug' => 'meilleur-joueur', 'tournoi_id' => $t->id]);
    \App\Models\Actualite::create(['titre' => 'Article', 'contenu' => 'x', 'est_publie' => true, 'image' => 'actualites/x.jpg']);
    \App\Models\Annonce::create(['titre' => 'Annonce', 'emplacements' => ['accueil'], 'est_active' => true]);
    \App\Models\Carousel::create(['titre' => 'Visuel', 'image' => 'carousels/x.jpg', 'ordre' => 1, 'est_actif' => true]);
    \App\Models\Licence::genererPourTournoi($t);
    $abonnement = \App\Models\AbonnementPush::create(['endpoint' => 'https://push.exemple.com/a', 'endpoint_hash' => hash('sha256', 'https://push.exemple.com/a'), 'cle_p256dh' => 'x', 'cle_auth' => 'y', 'themes' => ['actualites']]);
    \App\Models\NotificationPush::create(['titre' => 'T', 'corps' => 'C', 'cible' => 'tous', 'declencheur' => 'manuel']);
    $u = User::factory()->create();
    $u->forceFill(['role' => 'president'])->save();
    $equipe = $t->equipes()->first();
    $equipe->update(['president_id' => $u->id, 'logo' => 'logos/equipes/x.png']);
    $p = \App\Models\Paiement::forceCreate([
        'reference' => 'PAY-TEST01', 'objet' => 'inscription', 'user_id' => $u->id,
        'payable_type' => $equipe->getMorphClass(), 'payable_id' => $equipe->id, 'montant_attendu' => 25000, 'statut' => 'en_verification',
    ]);

    $modeles = [
        'tournois' => \App\Models\Tournoi::class, 'equipes' => \App\Models\Equipe::class, 'joueurs' => \App\Models\Joueur::class,
        'matchs' => \App\Models\Fixture::class, 'paiements' => \App\Models\Paiement::class, 'billetterie' => \App\Models\OffreBillet::class,
        'votes' => \App\Models\Vote::class, 'licences' => \App\Models\Licence::class, 'actualites' => \App\Models\Actualite::class, 'notifications' => \App\Models\NotificationPush::class,
        'demandes-contact' => \App\Models\DemandeContact::class,
        'palmares' => \App\Models\Distinction::class, 'utilisateurs' => \App\Models\User::class,
    ];
    \App\Models\Distinction::create(['tournoi_id' => $t->id, 'type' => 'champion', 'equipe_id' => $t->equipes()->value('id')]);
    app(\App\Services\ContactService::class)->creer(['type' => 'organisation', 'nom' => 'Awa', 'email' => 'awa@exemple.com', 'telephone' => '0700000000',
        'structure' => 'Mairie', 'message' => 'Un tournoi svp.', 'details' => ['ville' => 'Toumodi', 'services' => ['Billetterie']]]);

    $vues = 0;
    foreach (Route::getRoutes() as $route) {
        $nom = $route->getName();
        if (! $nom || ! str_starts_with($nom, 'filament.admin.') || ! in_array('GET', $route->methods())
            || str_contains($nom, '.auth.') || str_ends_with($nom, '.home')) {
            continue;
        }
        $params = [];
        if (in_array('record', $route->parameterNames())) {
            preg_match('/resources\.([^.]+)\./', $nom, $m);
            $classe = $modeles[$m[1] ?? ''] ?? null;
            expect($classe)->not->toBeNull("Modèle inconnu pour $nom");
            $rec = $classe::query()->first();
            $params['record'] = $rec->getKey();
            if (in_array($classe, [\App\Models\Paiement::class, \App\Models\Vote::class], true)) {
                $params['record'] = $rec->getRouteKey();   // référence du paiement, adresse (slug) du vote
            }
        }
        $reponse = $this->get(route($nom, $params));
        expect($reponse->status())->toBe(200, $nom.' → '.$reponse->status().' '.mb_substr(strip_tags((string) $reponse->exception?->getMessage()), 0, 300));
        // Aucune clé de traduction affichée telle quelle (« filament-forms::components.… »)
        preg_match_all('/filament[\w-]*::[a-z_-]+\.[a-z_.]+/', $reponse->getContent(), $cles);
        expect(array_unique($cles[0]))->toBe([], $nom.' : textes non traduits');
        $vues++;
    }
    expect($vues)->toBeGreaterThan(30);

    // Les liens réellement produits par Filament (boutons « Modifier », « Voir ») mènent bien à la page
    foreach (\Filament\Facades\Filament::getPanel('admin')->getResources() as $ressource) {
        $rec = $ressource::getModel()::query()->first();
        foreach (['view', 'edit'] as $page) {
            if ($rec && $ressource::hasPage($page)) {
                $url = $ressource::getUrl($page, ['record' => $rec]);
                expect($this->get($url)->status())->toBe(200, $url);
            }
        }
    }

    // Pages avec paramètres utiles
    foreach (["/admin/notifications/create?abonnement={$abonnement->id}", '/admin/tournois?tab=tous', '/admin/equipes?tab=a_valider',
        "/admin/poules?tournoi={$t->id}", "/admin/phases-finales?tournoi={$t->id}", "/admin/classements?tournoi={$t->id}"] as $url) {
        expect($this->get($url)->status())->toBe(200, $url);
    }
});

test('formulaires du back-office : créer et modifier tournoi, équipe, joueur, match (avec image), ville, visuel, annonce', function () {
    $this->seed();
    \Illuminate\Support\Facades\Storage::fake('public');
    $this->actingAs(User::where('role', 'admin')->firstOrFail());
    $ville = \App\Models\Ville::first();
    $type = \App\Models\TypeTournoi::first();
    $img = fn ($n = 'x.jpg') => \Illuminate\Http\UploadedFile::fake()->image($n, 1200, 800);

    \Livewire\Livewire::test(\App\Filament\Resources\Tournois\Pages\CreateTournoi::class)
        ->fillForm(['nom' => 'Coupe test', 'description' => 'Description', 'type_tournoi_id' => $type->id, 'ville_id' => $ville->id,
            'date_debut' => now()->addMonth()->toDateString(), 'date_fin' => now()->addMonth()->addDays(3)->toDateString(), 'photo_couverture' => $img()])
        ->call('create')->assertHasNoFormErrors();
    $t = \App\Models\Tournoi::where('nom', 'Coupe test')->firstOrFail();
    expect($t->photo_couverture)->not->toBeNull();

    \Livewire\Livewire::test(\App\Filament\Resources\Equipes\Pages\CreateEquipe::class)
        ->fillForm(['nom' => 'Équipe test', 'tournoi_id' => $t->id, 'ville_id' => $ville->id, 'logo' => $img('logo.png')])
        ->call('create')->assertHasNoFormErrors();
    $e = \App\Models\Equipe::where('nom', 'Équipe test')->firstOrFail();
    \Livewire\Livewire::test(\App\Filament\Resources\Equipes\Pages\EditEquipe::class, ['record' => $e->id])
        ->fillForm(['nom' => 'Équipe test modifiée'])->call('save')->assertHasNoFormErrors();
    expect($e->fresh()->nom)->toBe('Équipe test modifiée');

    \Livewire\Livewire::test(\App\Filament\Resources\Joueurs\Pages\CreateJoueur::class)
        ->fillForm(['prenom' => 'Awa', 'nom' => 'Koné', 'equipe_id' => $e->id, 'photo' => $img('photo.jpg')])
        ->call('create')->assertHasNoFormErrors();
    expect(\App\Models\Joueur::where('nom', 'Koné')->where('equipe_id', $e->id)->exists())->toBeTrue();

    $toumodi = \App\Models\Tournoi::where('slug', 'mondialito-toumodi-2026')->firstOrFail();
    $phase = $toumodi->phases()->where('type', 'finale')->firstOrFail();
    [$a, $b] = $toumodi->equipes()->take(2)->pluck('id')->all();
    \Livewire\Livewire::test(\App\Filament\Resources\Fixtures\Pages\CreateFixture::class)
        ->fillForm(['tournoi_id' => $toumodi->id, 'phase_id' => $phase->id, 'equipe_domicile_id' => $a, 'equipe_exterieur_id' => $b,
            'date_planifie' => now()->addDays(3)->format('Y-m-d H:i:s'), 'statut' => 'planifie', 'image' => $img('affiche.jpg')])
        ->call('create')->assertHasNoFormErrors();
    $f = \App\Models\Fixture::latest('id')->first();
    expect($f->image)->not->toBeNull()->and($f->phase_id)->toBe($phase->id);
    // L'image apparaît dans la carte du match sur le site
    $this->get("/tournois/{$toumodi->slug}/matchs")->assertSee('storage/'.$f->image, false);

    \Livewire\Livewire::test(\App\Filament\Resources\Villes\Pages\ManageVilles::class)
        ->callAction('create', data: ['nom' => 'Village test'])->assertHasNoActionErrors();
    \Livewire\Livewire::test(\App\Filament\Resources\Carrousel\Pages\ManageCarrousel::class)
        ->callAction('create', data: ['titre' => 'Visuel'])->assertHasActionErrors(['image' => 'required']);
    \Livewire\Livewire::test(\App\Filament\Resources\Carrousel\Pages\ManageCarrousel::class)
        ->callAction('create', data: ['titre' => 'Visuel', 'image' => $img()])->assertHasNoActionErrors();
    \Livewire\Livewire::test(\App\Filament\Resources\Annonces\Pages\ManageAnnonces::class)
        ->callAction('create', data: ['titre' => 'Partenaire', 'emplacements' => ['accueil'], 'image' => $img()])->assertHasNoActionErrors();
    expect(\App\Models\Carousel::count())->toBe(1)->and(\App\Models\Annonce::where('titre', 'Partenaire')->exists())->toBeTrue();
});
