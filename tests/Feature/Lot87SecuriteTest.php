<?php

use App\Filament\Pages\Sauvegardes;
use App\Models\User;
use App\Services\Sauvegarde;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed();
    $this->admin = User::where('role', 'admin')->firstOrFail();
});

test('aucune directive Blade collée à un mot : elle s’afficherait comme du code (« Wave@if (…) »)', function () {
    $fautes = collect(File::allFiles(resource_path('views')))->filter(fn ($f) => str_ends_with($f->getFilename(), '.blade.php'))
        ->flatMap(function ($f) {
            preg_match_all('/[\p{L}\d]@(if|elseif|else|endif|foreach|endforeach|forelse|empty|endforelse|auth|endauth|guest|endguest|isset|endisset|unless|endunless|switch|endswitch|error|enderror)\b/u', $f->getContents(), $m);

            return array_map(fn ($x) => $f->getRelativePathname().' : '.$x, $m[0]);
        })->all();
    expect($fautes)->toBe([]);
});

test('back-office : double authentification obligatoire pour les administrateurs (désactivable)', function () {
    config(['mondialito.admin_2fa_obligatoire' => true]);
    $this->actingAs($this->admin)->get(route('filament.admin.pages.parametres'))->assertRedirect(route('security.edit'));
    expect(session('avertissement_2fa'))->toContain('double authentification est obligatoire');

    $this->admin->forceFill(['two_factor_secret' => encrypt('secret'), 'two_factor_confirmed_at' => now()])->save();
    $this->actingAs($this->admin->fresh())->get(route('filament.admin.pages.parametres'))->assertOk();

    config(['mondialito.admin_2fa_obligatoire' => false]);
    $this->admin->forceFill(['two_factor_secret' => null, 'two_factor_confirmed_at' => null])->save();
    $this->actingAs($this->admin->fresh())->get(route('filament.admin.pages.parametres'))->assertOk();
});

test('sauvegardes : base exportée et vérifiée, page et téléchargement réservés aux administrateurs', function () {
    $s = app(Sauvegarde::class);
    $nom = $s->base();
    $v = $s->verifier($nom);
    expect($v['ok'])->toBeTrue()->and($v['tables'])->toBeGreaterThan(30)->and($v['message'])->toContain('Sauvegarde complète et lisible');

    $this->actingAs($this->admin);
    Livewire::test(Sauvegardes::class)->assertSee($nom)->call('verifier', $nom)->assertSee('Sauvegarde complète et lisible')
        ->callAction('base')->assertNotified();
    $this->get(route('admin.sauvegarde', $nom))->assertOk()->assertDownload('mondialito-'.$nom);
    $this->get(route('admin.sauvegarde', '..%2F.env'))->assertNotFound();
    $this->actingAs(User::factory()->create())->get(route('admin.sauvegarde', $nom))->assertForbidden();
    \Illuminate\Support\Facades\Storage::disk('local')->deleteDirectory(Sauvegarde::DOSSIER);
});

test('en-têtes : CSP appliquée (plugins, adresse de base, cadres) et politique complète en observation ; fichiers cachés refusés', function () {
    $r = $this->get('/')->assertOk();
    expect($r->headers->get('Content-Security-Policy'))->toContain("object-src 'none'")->toContain("frame-ancestors 'self'")
        ->and($r->headers->get('Content-Security-Policy-Report-Only'))->toContain("default-src 'self'");
    expect(file_get_contents(public_path('.htaccess')))->toContain('RewriteRule (^|/)\.(?!well-known/) - [R=404,L]');
});
