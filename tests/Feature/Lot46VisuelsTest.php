<?php

use App\Models\Actualite;
use App\Models\Fixture;
use App\Models\Tournoi;
use App\Services\VisuelPartage;

beforeEach(function () {
    $this->seed();
    $this->t = Tournoi::where('slug', 'mondialito-toumodi-2026')->firstOrFail();
    $this->f = Fixture::where('tournoi_id', $this->t->id)->where('statut', 'termine')->firstOrFail();
});

test('visuel du match : miniature 1200×630 et affiche 1080×1350, en JPEG', function () {
    $r = $this->get(route('visuels.match', [$this->f->id, 'lien']))->assertOk()->assertHeader('Content-Type', 'image/jpeg');
    expect(getimagesize($r->baseResponse->getFile()->getPathname()))->toMatchArray([0 => 1200, 1 => 630]);
    $r = $this->get(route('visuels.match', [$this->f->id, 'affiche']))->assertOk();
    expect(getimagesize($r->baseResponse->getFile()->getPathname()))->toMatchArray([0 => 1080, 1 => 1350]);
    $this->get(route('visuels.match', [$this->f->id, 'affiche', 'telecharger' => 1]))->assertOk()
        ->assertHeader('Content-Disposition', 'attachment; filename=mondialito-match-'.\Illuminate\Support\Str::slug($this->f->equipeDomicile->nom.'-'.$this->f->equipeExterieur->nom).'-affiche.jpg');
});

test('le visuel change avec le score ; un match privé n’a pas de visuel public', function () {
    $v = app(VisuelPartage::class);
    $avant = $v->match($this->f);
    $this->f->update(['score_domicile' => 7]);
    $apres = $v->match($this->f->fresh());
    expect($apres)->not->toBe($avant)->and(file_exists($avant))->toBeFalse()->and(file_exists($apres))->toBeTrue();

    $this->f->update(['est_publie' => false]);
    $this->get(route('visuels.match', [$this->f->id, 'lien']))->assertNotFound();
});

test('la page du match et l’actualité annoncent leur visuel aux réseaux et proposent le téléchargement', function () {
    $this->get(route('tournois.match', [$this->t, $this->f]))->assertOk()
        ->assertSee('/visuels/match/'.$this->f->id.'/lien.jpg', false)->assertSee('og:image:width', false)->assertSee('Télécharger le visuel');

    $a = Actualite::create(['titre' => 'Grande finale à Toumodi devant 3 000 supporters', 'resume' => 'x', 'categorie' => 'Résultats', 'contenu' => '<p>x</p>', 'est_publie' => true, 'published_at' => now()]);
    $this->get(route('actualites.show', $a->slug))->assertOk()->assertSee('/visuels/actualite/'.$a->id.'/lien.jpg', false)->assertSee('Télécharger le visuel');
    $r = $this->get(route('visuels.actualite', [$a->id, 'lien']))->assertOk();
    expect(getimagesize($r->baseResponse->getFile()->getPathname())[0])->toBe(1200);
    $this->get(route('visuels.actualite', [$a->id, 'affiche']))->assertOk();

    $a->update(['est_publie' => false]);
    $this->get(route('visuels.actualite', [$a->id, 'lien']))->assertNotFound();
});
