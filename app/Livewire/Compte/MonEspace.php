<?php

namespace App\Livewire\Compte;

use App\Models\Equipe;
use App\Models\Paiement;
use App\Models\Tournoi;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Espace personnel d'un président d'équipe ou d'un supporter : ses équipes, ses paiements. */
#[Layout('layouts.public')]
#[Title('Mon espace | Mondialito Sports')]
class MonEspace extends Component
{
    public function annuler(string $reference, \App\Services\PaiementService $service): void
    {
        $p = Paiement::where('reference', $reference)->where('user_id', auth()->id())->firstOrFail();
        $service->annulerParClient($p, auth()->user());
        session()->flash('succes', 'Achat annulé : '.$p->refresh()->libelle().'.');
    }

    public function render()
    {
        $id = auth()->id();

        return view('livewire.compte.mon-espace', [
            'equipes' => Equipe::with(['tournoi', 'paiements'])->withCount(['joueurs', 'licences'])->where('president_id', $id)->latest()->get(),
            'billets' => \App\Models\Ticket::with(['offre.tournoi', 'offre.fixture.equipeDomicile', 'offre.fixture.equipeExterieur'])
                ->whereHas('commande', fn ($q) => $q->where('user_id', $id))->latest('id')->get(),
            'paiements' => Paiement::with('payable')->where('user_id', $id)->latest()->get(),
            'ouverts' => Tournoi::where('statut', 'ouvert')->latest('date_debut')->get(['id', 'nom', 'slug', 'date_debut', 'montant_inscription']),
        ]);
    }
}
