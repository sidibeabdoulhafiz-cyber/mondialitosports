<?php

use App\Filament\Resources\Utilisateurs\Pages\ViewUtilisateur;
use App\Filament\Resources\Utilisateurs\UtilisateurResource;
use App\Models\Equipe;
use App\Models\Tournoi;
use App\Models\User;
use App\Services\SuppressionCompte;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed();
    $this->admin = User::where('role', 'admin')->firstOrFail();
});

test('fiche d’un utilisateur : informations, dates et historique visibles par l’administration', function () {
    $u = User::factory()->create(['name' => 'Awa Koné', 'telephone' => '0700000000', 'role' => 'president']);
    $e = new Equipe;
    $e->forceFill(['tournoi_id' => Tournoi::first()->id, 'nom' => 'Lions test', 'statut' => 'en_attente', 'president_id' => $u->id])->save();

    $this->actingAs($this->admin)->get(UtilisateurResource::getUrl('view', ['record' => $u]))
        ->assertOk()->assertSee('Awa Koné')->assertSee('0700000000')->assertSee('Inscrit le')->assertSee('Lions test')
        ->assertSee($u->created_at->format('d/m/Y'));
});

test('suppression : définitive sans historique, anonymisation avec historique, jamais soi-même ni le dernier admin', function () {
    $s = app(SuppressionCompte::class);
    $vide = User::factory()->create();
    expect($s->supprimer($vide, $this->admin))->toBe('supprime')->and(User::find($vide->id))->toBeNull();

    $president = User::factory()->create(['name' => 'Jean Président', 'telephone' => '0101010101', 'role' => 'president']);
    $e = new Equipe;
    $e->forceFill(['tournoi_id' => Tournoi::first()->id, 'nom' => 'Équipe gardée', 'statut' => 'approuve', 'president_id' => $president->id])->save();
    expect($s->supprimer($president, $this->admin))->toBe('anonymise');
    $president->refresh();
    expect($president->name)->toStartWith('Compte supprimé')->and($president->telephone)->toBeNull()
        ->and($president->supprime_at)->not->toBeNull()->and($president->email)->toEndWith('.invalid')
        ->and($e->fresh()->president_id)->toBe($president->id);
    // Plus de connexion possible
    $this->post('/login', ['email' => 'jean@example.com', 'password' => 'password'])->assertSessionHasErrors();

    expect(fn () => $s->supprimer($this->admin, $this->admin))->toThrow(ValidationException::class);
    $autreAdmin = User::factory()->create(['role' => 'admin']);
    User::where('role', 'admin')->whereKeyNot($autreAdmin->id)->update(['role' => 'spectateur']);
    expect(fn () => $s->supprimer($autreAdmin, User::factory()->create(['role' => 'admin'])))->not->toThrow(ValidationException::class);
});

test('l’action « Supprimer le compte » exige de taper SUPPRIMER', function () {
    $u = User::factory()->create();
    $this->actingAs($this->admin);
    Livewire::test(ViewUtilisateur::class, ['record' => $u->getRouteKey()])
        ->callAction('supprimerCompte', ['confirmation' => 'non'])->assertHasActionErrors(['confirmation']);
    expect(User::find($u->id))->not->toBeNull();
    Livewire::test(ViewUtilisateur::class, ['record' => $u->getRouteKey()])
        ->callAction('supprimerCompte', ['confirmation' => 'SUPPRIMER'])->assertHasNoActionErrors();
    expect(User::find($u->id))->toBeNull();
});
