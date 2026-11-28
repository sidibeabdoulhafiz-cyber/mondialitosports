<?php

use App\Enums\RoleUser;
use App\Models\Actualite;
use App\Models\Tournoi;
use App\Models\User;

function compte(RoleUser $role, bool $verifie = true): User
{
    $u = User::factory()->create(['email_verified_at' => $verifie ? now() : null]);
    $u->forceFill(['role' => $role])->save();

    return $u;
}

$pagesAdmin = [
    '/admin', '/admin/tournois', '/admin/equipes', '/admin/joueurs', '/admin/matchs', '/admin/poules',
    '/admin/classements', '/admin/phases-finales', '/admin/paiements', '/admin/billetterie', '/admin/votes',
    '/admin/licences', '/admin/actualites', '/admin/annonces', '/admin/carrousel', '/admin/parametres',
    '/admin/utilisateurs', '/admin/villes',
];

test('un visiteur est renvoyé vers la connexion depuis l’admin', function () use ($pagesAdmin) {
    foreach ($pagesAdmin as $url) {
        $this->get($url)->assertRedirect(route('login'));
    }
});

test('un compte spectateur ou président ne voit jamais l’admin', function () use ($pagesAdmin) {
    foreach ([RoleUser::Spectateur, RoleUser::President] as $role) {
        $this->actingAs(compte($role));
        foreach ($pagesAdmin as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->get('/dashboard')->assertRedirect(route('compte'));
    }
});

test('un compte non vérifié doit d’abord confirmer son e-mail', function () {
    $this->actingAs(compte(RoleUser::Admin, verifie: false))
        ->get('/admin/tournois')
        ->assertRedirect(route('verification.notice'));
});

test('l’administrateur accède à toutes les pages de gestion', function () use ($pagesAdmin) {
    $this->seed();
    $this->actingAs(compte(RoleUser::Admin));
    foreach ($pagesAdmin as $url) {
        $this->get($url)->assertOk();
    }
    $this->get('/dashboard')->assertRedirect('/admin');
    $t = Tournoi::first();
    $this->get("/admin/tournois/{$t->id}")->assertOk()->assertSee('Étape actuelle');
    $this->get("/admin/tournois/{$t->id}/edit")->assertOk();
    $e = $t->equipes()->first();
    $this->get("/admin/equipes/{$e->id}")->assertOk();
    $f = $t->fixtures()->first();
    $this->get("/admin/matchs/{$f->id}/feuille")->assertOk();
    $this->get("/admin/joueurs/{$e->joueurs()->first()->id}")->assertOk();
});

test('l’inscription crée un spectateur, même si on tente d’envoyer un rôle', function () {
    $this->post(route('register.store'), [
        'name' => 'Awa Koné',
        'email' => 'Awa@Exemple.com',
        'telephone' => '07 00 00 00 01',
        'password' => 'motdepasse-solide-2026',
        'password_confirmation' => 'motdepasse-solide-2026',
        'role' => 'admin',
    ])->assertRedirect();

    $u = User::where('email', 'awa@exemple.com')->firstOrFail();
    expect($u->role)->toBe(RoleUser::Spectateur)
        ->and($u->telephone)->toBe('07 00 00 00 01')
        ->and($u->hasVerifiedEmail())->toBeFalse();
});

test('les pages publiques s’affichent, en français, avec aperçu de partage', function () {
    $this->seed();
    $t = Tournoi::first();
    $t->update(['statut' => 'en_cours']);
    $a = Actualite::forceCreate([
        'user_id' => User::first()->id, 'titre' => 'Finale à Toumodi', 'slug' => 'finale-a-toumodi',
        'contenu' => '<p>Une finale <strong>historique</strong> devant 3 000 supporters.</p>', 'est_publie' => true, 'published_at' => now(),
    ]);

    foreach (['/', '/actualites', '/a-propos', '/contact', '/tournois', "/tournois/{$t->slug}", "/tournois/{$t->slug}/matchs", "/tournois/{$t->slug}/equipes", "/tournois/{$t->slug}/classements", "/tournois/{$t->slug}/phase-finale"] as $url) {
        $this->get($url)->assertOk()->assertSee('og:image', false)->assertSee('<meta name="description"', false);
    }

    $this->get(route('actualites.show', $a->slug))
        ->assertOk()
        ->assertSee('<title>Finale à Toumodi — Mondialito Sports</title>', false)
        ->assertSee('Une finale historique devant 3 000 supporters.', false)
        ->assertSee('NewsArticle', false)
        ->assertSee('wa.me/?text=', false);

    $this->get("/tournois/{$t->slug}")->assertSee('SportsEvent', false)->assertSee('Partager le tournoi');
    $this->get('/login')->assertOk()->assertSee('Se connecter');
});

test('sitemap et robots', function () {
    $this->seed();
    $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')->assertSee('/matchs');
    $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /');
});
