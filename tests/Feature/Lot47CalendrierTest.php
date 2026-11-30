<?php

use App\Filament\Pages\Poules;
use App\Mail\CalendrierPoules;
use App\Models\Equipe;
use App\Models\Tournoi;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed();
    $this->t = Tournoi::where('slug', 'mondialito-toumodi-2026')->firstOrFail();
});

test('calendrier des poules : image A4 et PDF téléchargeables depuis la page Matchs', function () {
    $this->get(route('tournois.matchs', $this->t))->assertOk()->assertSee('Calendrier des poules')
        ->assertSee(route('tournois.calendrier.pdf', [$this->t, 'telecharger' => 1]), false);

    $r = $this->get(route('tournois.calendrier.image', $this->t))->assertOk()->assertHeader('Content-Type', 'image/jpeg');
    expect(getimagesize($r->baseResponse->getFile()->getPathname()))->toMatchArray([0 => 1240, 1 => 1754]);

    $r = $this->get(route('tournois.calendrier.pdf', [$this->t, 'telecharger' => 1]))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect($r->getContent())->toStartWith('%PDF-1.4')->toContain('/Type /Page ')->toEndWith('%%EOF')
        ->and($r->headers->get('Content-Disposition'))->toContain('attachment; filename="calendrier-mondialito-toumodi-2026.pdf"');

    // Une seule poule
    $poule = $this->t->poules()->orderBy('nom')->first();
    $this->get(route('tournois.calendrier.pdf', [$this->t, 'poule' => $poule->id]))->assertOk();
});

test('admin : le calendrier part par e-mail aux présidents des équipes approuvées, PDF joint', function () {
    Mail::fake();
    $presidents = User::factory()->count(2)->create(['role' => 'president']);
    $equipes = Equipe::where('tournoi_id', $this->t->id)->where('statut', 'approuve')->take(2)->get();
    foreach ($equipes as $i => $e) {
        $e->forceFill(['president_id' => $presidents[$i]->id])->save();
    }
    $attendus = Equipe::where('tournoi_id', $this->t->id)->where('statut', 'approuve')->whereNotNull('president_id')->distinct()->count('president_id');

    $this->actingAs(User::where('role', 'admin')->firstOrFail());
    Livewire::test(Poules::class)->set('tournoiId', $this->t->id)->callAction('calendrierEnvoyer')->assertNotified();

    Mail::assertSent(CalendrierPoules::class, $attendus);
    Mail::assertSent(CalendrierPoules::class, fn ($m) => $m->hasTo($presidents[0]->email)
        && str_starts_with($m->pdf, '%PDF') && collect($m->attachments())->pluck('as')->contains('calendrier-mondialito-toumodi-2026.pdf'));
});
