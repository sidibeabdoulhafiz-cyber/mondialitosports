<?php

use App\Livewire\Compte\Effectif;
use App\Models\But;
use App\Models\Carton;
use App\Models\Club;
use App\Models\Equipe;
use App\Models\Fixture;
use App\Models\Joueur;
use App\Models\NotificationPush;
use App\Models\Phase;
use App\Models\Sportif;
use App\Models\Tournoi;
use App\Models\User;
use App\Services\Carrieres;
use App\Services\StatistiquesCarriere;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed();
    Mail::fake();
    $this->president = User::factory()->create(['role' => 'president', 'name' => 'Awa Président']);
});

function tournoiCarriere(string $nom, string $statut = 'termine'): Tournoi
{
    return Tournoi::create(['nom' => $nom.' '.uniqid(), 'description' => 'x', 'date_debut' => now()->subDays(10), 'date_fin' => now()->subDays(2),
        'max_equipe' => 8, 'max_equipe_poule' => 4, 'nbr_equipe_qualifie_poule' => 2, 'statut' => $statut]);
}

function matchCarriere(Tournoi $t, Equipe $dom, Equipe $ext, int $sd, int $se): Fixture
{
    $phase = Phase::firstOrCreate(['tournoi_id' => $t->id, 'nom' => 'Phase de groupes'],
        ['type' => 'groupes', 'ordre' => 1, 'type_croisement' => 'tirage', 'statut' => 'termine']);

    return Fixture::create(['tournoi_id' => $t->id, 'phase_id' => $phase->id, 'equipe_domicile_id' => $dom->id, 'equipe_exterieur_id' => $ext->id,
        'score_domicile' => $sd, 'score_exterieur' => $se, 'statut' => 'termine']);
}

function equipeCarriere(Tournoi $t, string $nom, ?int $president = null): Equipe
{
    $e = new Equipe;
    $e->forceFill(['tournoi_id' => $t->id, 'nom' => $nom, 'statut' => 'approuve', 'president_id' => $president])->save();

    return $e->fresh();
}

function joueurCarriere(Equipe $e, string $prenom, string $nom, ?string $naissance = null): Joueur
{
    return Joueur::create(['equipe_id' => $e->id, 'prenom' => $prenom, 'nom' => $nom, 'date_naissance' => $naissance, 'est_actif' => true])->fresh();
}

test('un joueur garde sa carrière quand il change d’équipe et de tournoi (même date de naissance)', function () {
    $a = equipeCarriere(tournoiCarriere('Saison 1'), 'Lions');
    $b = equipeCarriere(tournoiCarriere('Saison 2'), 'Aigles');
    $j1 = joueurCarriere($a, 'Koffi', 'Yao', '2001-05-04');
    $j2 = joueurCarriere($b, 'Kofi', 'YAO', '2001-05-04');   // orthographe différente : nouvelle carrière
    $j3 = joueurCarriere($b, 'Koffi', 'Yaô', '2001-05-04');  // accents et majuscules ignorés : même carrière… mais pas deux fiches du même tournoi
    expect($j1->sportif_id)->not->toBeNull()->and($j3->sportif_id)->toBe($j1->sportif_id)->and($j2->sportif_id)->not->toBe($j1->sportif_id);
});

test('deux homonymes ne sont jamais fusionnés au hasard', function () {
    $a = equipeCarriere(tournoiCarriere('S1'), 'Lions');
    $b = equipeCarriere(tournoiCarriere('S2'), 'Aigles');
    $c = equipeCarriere(tournoiCarriere('S3'), 'Panthères');
    $j1 = joueurCarriere($a, 'Ali', 'Traoré', '2000-01-01');
    $j2 = joueurCarriere($b, 'Ali', 'Traoré', '1999-03-03');   // date différente
    $j3 = joueurCarriere($c, 'Ali', 'Traoré');                  // sans date, autre club
    expect(collect([$j1->sportif_id, $j2->sportif_id, $j3->sportif_id])->unique())->toHaveCount(3);
});

test('même club d’une saison à l’autre (même président) : la carrière suit, même sans date de naissance', function () {
    $a = equipeCarriere(tournoiCarriere('S1'), 'Lions de Kokumbo', $this->president->id);
    $b = equipeCarriere(tournoiCarriere('S2'), 'LIONS DE KOKUMBO', $this->president->id);
    expect($a->club_id)->not->toBeNull()->and($b->club_id)->toBe($a->club_id);
    $j1 = joueurCarriere($a, 'Moussa', 'Diallo');
    $j2 = joueurCarriere($b, 'Moussa', 'Diallo');
    expect($j2->sportif_id)->toBe($j1->sportif_id);
});

test('statistiques de carrière : buts et cartons de tous les tournois, sans les buts annulés ni contre son camp', function () {
    $t1 = tournoiCarriere('S1');
    $t2 = tournoiCarriere('S2');
    $a = equipeCarriere($t1, 'Lions', $this->president->id);
    $adv1 = equipeCarriere($t1, 'Adversaire 1');
    $b = equipeCarriere($t2, 'Aigles');
    $adv2 = equipeCarriere($t2, 'Adversaire 2');
    $j1 = joueurCarriere($a, 'Koffi', 'Yao', '2001-05-04');
    $j2 = joueurCarriere($b, 'Koffi', 'Yao', '2001-05-04');
    $m1 = matchCarriere($t1, $a, $adv1, 2, 1);
    $m2 = matchCarriere($t2, $adv2, $b, 0, 3);
    But::create(['fixture_id' => $m1->id, 'joueur_id' => $j1->id, 'equipe_id' => $a->id, 'minute' => 10, 'type' => 'normal']);
    But::create(['fixture_id' => $m1->id, 'joueur_id' => $j1->id, 'equipe_id' => $a->id, 'minute' => 20, 'type' => 'csc']);
    But::create(['fixture_id' => $m2->id, 'joueur_id' => $j2->id, 'equipe_id' => $b->id, 'minute' => 5, 'type' => 'normal']);
    But::create(['fixture_id' => $m2->id, 'joueur_id' => $j2->id, 'equipe_id' => $b->id, 'minute' => 6, 'type' => 'normal'])->forceFill(['annule_at' => now()])->save();
    Carton::create(['fixture_id' => $m2->id, 'joueur_id' => $j2->id, 'equipe_id' => $b->id, 'minute' => 30, 'type' => 'jaune']);

    $c = app(StatistiquesCarriere::class)->sportif(Sportif::find($j1->sportif_id));
    expect($c['totaux']['buts'])->toBe(2)->and($c['totaux']['tournois'])->toBe(2)->and($c['totaux']['jaunes'])->toBe(1)
        ->and($c['totaux']['matchs_equipe'])->toBe(2)->and($c['totaux']['clubs'])->toBe(2);

    // Pages publiques
    $this->get(route('carrieres.joueur', Sportif::find($j1->sportif_id)))->assertOk()->assertSee('Koffi Yao')->assertSee('Aigles')->assertSee('Lions');
    $this->get(route('carrieres.club', Club::find($a->club_id)))->assertOk()->assertSee('Lions')->assertSee('Koffi Yao');
    $this->get(route('carrieres.president', $this->president->id))->assertOk()->assertSee('Awa Président')
        ->assertDontSee($this->president->email);
    $this->get(route('carrieres', ['q' => 'Koffi Yao']))->assertOk()->assertSee('Koffi Yao');
});

test('bilan d’équipe : victoires, nuls, défaites, titres', function () {
    $t = tournoiCarriere('S1');
    $a = equipeCarriere($t, 'Lions');
    $b = equipeCarriere($t, 'Aigles');
    $t->update(['champion_id' => $a->id]);
    matchCarriere($t, $a, $b, 2, 0);
    matchCarriere($t, $b, $a, 1, 1);
    $stats = app(StatistiquesCarriere::class);
    $tot = $stats->totaux($stats->bilanEquipes(collect([$a->fresh()])));
    expect($tot)->toMatchArray(['joues' => 2, 'gagnes' => 1, 'nuls' => 1, 'perdus' => 0, 'bp' => 3, 'bc' => 1, 'titres' => 1]);
});

test('brouillons invisibles : pas de page publique pour un joueur d’un tournoi brouillon', function () {
    $e = equipeCarriere(tournoiCarriere('Secret', 'brouillon'), 'Lions');
    $j = joueurCarriere($e, 'Inconnu', 'Secret');
    $this->get(route('carrieres.joueur', $j->sportif))->assertNotFound();
});

test('le président reprend un joueur d’une saison précédente avec sa carrière, et désigne l’entraîneur', function () {
    $this->president->forceFill(['email_verified_at' => now()])->save();
    $a = equipeCarriere(tournoiCarriere('S1'), 'Lions', $this->president->id);
    $ancien = joueurCarriere($a, 'Moussa', 'Diallo');
    $b = equipeCarriere(tournoiCarriere('S2', 'ouvert'), 'Lions FC', $this->president->id);

    Livewire::actingAs($this->president)->test(Effectif::class, ['equipe' => $b])
        ->assertSee('Moussa')->call('reprendre', $ancien->id)
        ->set('coachPrenom', 'Jean')->set('coachNom', 'Kouassi')->call('enregistrerEntraineur');

    $nouveau = Joueur::where('equipe_id', $b->id)->firstOrFail();
    expect($nouveau->sportif_id)->toBe($ancien->sportif_id)
        ->and($b->fresh()->entraineur->nomComplet())->toBe('Jean Kouassi');
    $this->get(route('carrieres.entraineur', $b->fresh()->entraineur))->assertOk()->assertSee('Jean Kouassi');
});

test('fusion de deux carrières, refusée si elles ont une fiche dans le même tournoi', function () {
    $admin = User::where('role', 'admin')->first();
    $t1 = tournoiCarriere('S1');
    $a = equipeCarriere($t1, 'Lions');
    $b = equipeCarriere(tournoiCarriere('S2'), 'Aigles');
    $j1 = joueurCarriere($a, 'Ali', 'Kone', '2000-01-01');
    $j2 = joueurCarriere($b, 'Ali', 'Kone');
    expect($j2->sportif_id)->not->toBe($j1->sportif_id);
    app(Carrieres::class)->fusionnerSportifs($j1->sportif, $j2->sportif, $admin);
    expect($j2->fresh()->sportif_id)->toBe($j1->sportif_id);

    $c = equipeCarriere($t1, 'Panthères');
    $j3 = joueurCarriere($c, 'Ali', 'Kone', '1990-01-01');
    expect(fn () => app(Carrieres::class)->fusionnerSportifs($j1->fresh()->sportif, $j3->sportif, $admin))
        ->toThrow(ValidationException::class);
});

test('centre d’alertes : alertes publiques pour tous, alertes personnelles seulement pour leur destinataire', function () {
    $autre = User::factory()->create();
    NotificationPush::query()->delete();
    NotificationPush::create(['titre' => 'But pour les Lions', 'corps' => '1-0', 'cible' => 'tous', 'declencheur' => 'but'])->forceFill(['statut' => 'envoyee', 'envoyee_at' => now()])->save();
    NotificationPush::create(['titre' => 'Votre licence est prête', 'corps' => 'x', 'cible' => 'utilisateur', 'cible_user_id' => $this->president->id])->forceFill(['statut' => 'envoyee', 'envoyee_at' => now()])->save();
    NotificationPush::create(['titre' => 'En cours', 'corps' => 'x', 'cible' => 'tous'])->forceFill(['statut' => 'en_attente'])->save();

    $this->getJson(route('alertes.recentes'))->assertOk()->assertJsonCount(1, 'alertes')->assertJsonPath('alertes.0.titre', 'But pour les Lions');
    $this->actingAs($autre)->getJson(route('alertes.recentes'))->assertJsonCount(1, 'alertes');
    $this->actingAs($this->president)->getJson(route('alertes.recentes'))->assertJsonCount(2, 'alertes');
    $this->actingAs($this->president)->post(route('alertes.vues'))->assertNoContent();
    expect($this->president->fresh()->alertes_vues_at)->not->toBeNull();
    $this->get(route('alertes'))->assertOk()->assertSee('Votre licence est prête');
});

test('durée de garde des alertes pour un téléphone hors connexion', function () {
    expect((new NotificationPush(['declencheur' => 'but']))->optionsEnvoi()['TTL'])->toBe(3 * 3600)
        ->and((new NotificationPush(['declencheur' => 'manuel']))->optionsEnvoi()['TTL'])->toBe(28 * 86400)
        ->and((new NotificationPush(['declencheur' => 'match_termine']))->optionsEnvoi()['urgency'])->toBe('high');
});

test('statistiques du tournoi : buteurs et bloc des buts contre son camp', function () {
    $t = tournoiCarriere('Stats');
    $a = equipeCarriere($t, 'Lions');
    $b = equipeCarriere($t, 'Aigles');
    $j = joueurCarriere($a, 'Koffi', 'Yao', '2001-05-04');
    $d = joueurCarriere($b, 'Ali', 'Defenseur', '2000-02-02');
    $m = matchCarriere($t, $a, $b, 2, 0);
    But::create(['fixture_id' => $m->id, 'joueur_id' => $j->id, 'equipe_id' => $a->id, 'minute' => 10, 'type' => 'normal']);
    But::create(['fixture_id' => $m->id, 'joueur_id' => $d->id, 'equipe_id' => $b->id, 'minute' => 55, 'type' => 'csc']);

    $s = app(StatistiquesCarriere::class)->tournoi($t);
    expect($s['chiffres']['csc'])->toBe(1)->and($s['buteurs']->first()->buts)->toBe(1)->and($s['csc']->first()->joueur_id)->toBe($d->id);
    $this->get(route('tournois.statistiques', $t))->assertOk()->assertSee('Buts contre son camp')->assertSee('Ali Defenseur')->assertSee('Koffi Yao');
    expect(app(StatistiquesCarriere::class)->sportif($d->sportif)['totaux'])->toMatchArray(['buts' => 0, 'csc' => 1]);
});
