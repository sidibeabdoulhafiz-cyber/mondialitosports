<?php

use App\Livewire\Compte\Effectif;
use App\Models\Equipe;
use App\Models\Joueur;
use App\Models\Tournoi;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed();
    Storage::fake('public');
    $this->tournoi = Tournoi::where('slug', 'mondialito-toumodi-2026')->firstOrFail();
    $this->president = User::factory()->create(['role' => 'president']);
    $this->equipe = Equipe::where('tournoi_id', $this->tournoi->id)->where('statut', 'approuve')->has('joueurs', '>=', 2)->firstOrFail();
    $this->equipe->update(['president_id' => $this->president->id]);
});

test('le président ajoute un joueur avec photo, sans date de naissance ; la photo est recadrée et réenregistrée', function () {
    Livewire::actingAs($this->president)->test(Effectif::class, ['equipe' => $this->equipe])
        ->call('nouveau')->set('prenom', 'Awa')->set('nom', 'Zéphyrin-Test')->set('dorsard', 77)
        ->set('photo', UploadedFile::fake()->image('awa.png', 800, 1200))
        ->call('enregistrer')->assertHasNoErrors();
    $j = Joueur::where('nom', 'Zéphyrin-Test')->firstOrFail();
    expect($j->date_naissance)->toBeNull()->and($j->photo)->toStartWith('joueurs/')->toEndWith('.jpg');
    Storage::disk('public')->assertExists($j->photo);
    [$l, $h] = getimagesizefromstring(Storage::disk('public')->get($j->photo));
    expect([$l, $h])->toBe([600, 600]);

    // Changer la photo efface l'ancienne ; « retirer » la supprime
    $ancienne = $j->photo;
    Livewire::actingAs($this->president)->test(Effectif::class, ['equipe' => $this->equipe])
        ->call('modifier', $j->id)->set('photo', UploadedFile::fake()->image('awa2.jpg', 400, 400))->call('enregistrer')->assertHasNoErrors();
    Storage::disk('public')->assertMissing($ancienne);
    Livewire::actingAs($this->president)->test(Effectif::class, ['equipe' => $this->equipe])
        ->call('modifier', $j->id)->set('sansPhoto', true)->call('enregistrer')->assertHasNoErrors();
    expect($j->fresh()->photo)->toBeNull();
});

test('envois refusés : faux fichier image, format non accepté, photo trop petite', function () {
    $c = Livewire::actingAs($this->president)->test(Effectif::class, ['equipe' => $this->equipe])->call('nouveau')->set('prenom', 'Ali')->set('nom', 'Inconnu-Test');
    $c->set('photo', UploadedFile::fake()->createWithContent('photo.jpg', '<?php echo "pirate"; ?>'))->call('enregistrer')->assertHasErrors(['photo']);
    $c->set('photo', UploadedFile::fake()->create('photo.svg', 10, 'image/svg+xml'))->call('enregistrer')->assertHasErrors(['photo']);
    $c->set('photo', UploadedFile::fake()->image('mini.png', 50, 50))->call('enregistrer')->assertHasErrors(['photo']);
    expect(Joueur::where('nom', 'Inconnu-Test')->where('equipe_id', $this->equipe->id)->exists())->toBeFalse();
});

test('doublons dans l’équipe : même joueur ou même numéro refusés, homonyme accepté avec dates différentes', function () {
    $j = Joueur::where('equipe_id', $this->equipe->id)->firstOrFail();
    $j->update(['dorsard' => 9, 'date_naissance' => null]);
    $c = fn () => Livewire::actingAs($this->president)->test(Effectif::class, ['equipe' => $this->equipe])->call('nouveau');
    $c()->set('prenom', mb_strtoupper($j->prenom))->set('nom', ' '.$j->nom.' ')->call('enregistrer')->assertHasErrors(['nom']);
    $c()->set('prenom', 'Nouveau')->set('nom', 'Joueur')->set('dorsard', 9)->call('enregistrer')->assertHasErrors(['dorsard']);

    $j->update(['date_naissance' => '2000-01-01']);
    $c()->set('prenom', $j->prenom)->set('nom', $j->nom)->set('date_naissance', '2004-05-05')->call('enregistrer')->assertHasNoErrors();
    expect(Joueur::where('equipe_id', $this->equipe->id)->where('nom', $j->nom)->count())->toBe(2);
});

test('un autre président ne peut pas changer les joueurs de cette équipe', function () {
    $autre = User::factory()->create(['role' => 'president']);
    Livewire::actingAs($autre)->test(Effectif::class, ['equipe' => $this->equipe])->assertForbidden();
});
