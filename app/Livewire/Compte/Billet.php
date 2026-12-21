<?php

namespace App\Livewire\Compte;

use App\Models\Ticket;
use App\Support\Seo;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Billet à présenter à l'entrée (QR code). Visible uniquement par son acheteur. */
#[Layout('layouts.espace')]
#[Title('Mon billet | Mondialito Sports')]
class Billet extends Component
{
    public Ticket $ticket;

    public function mount(Ticket $ticket): void
    {
        abort_unless(auth()->user()?->can('voir', $ticket), 404);
        $this->ticket = $ticket->load(['offre.tournoi', 'offre.fixture.equipeDomicile', 'offre.fixture.equipeExterieur']);
    }

    public function render()
    {
        Seo::page(indexable: false);

        $freres = $this->ticket->commande->tickets()->orderBy('id')->pluck('code')->values();
        $i = $freres->search($this->ticket->code);

        return view('livewire.compte.billet', [
            'position' => $i + 1,
            'total' => $freres->count(),
            'valides' => $this->ticket->commande->tickets()->where('statut', 'valide')->count(),
            'precedent' => $i > 0 ? $freres[$i - 1] : null,
            'suivant' => $i < $freres->count() - 1 ? $freres[$i + 1] : null,
        ]);
    }
}
