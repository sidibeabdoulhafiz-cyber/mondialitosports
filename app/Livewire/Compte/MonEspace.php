<?php

namespace App\Livewire\Compte;

use App\Enums\StatutPaiement;
use App\Models\Equipe;
use App\Models\Paiement;
use App\Models\Ticket;
use App\Models\Tournoi;
use App\Services\PaiementService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Accueil de l'espace : ce qui demande une action, le prochain billet, raccourcis vers chaque rubrique. */
#[Layout('layouts.espace')]
#[Title('Mon espace | Mondialito Sports')]
class MonEspace extends Component
{
    public function annuler(string $reference, PaiementService $service): void
    {
        $p = Paiement::where('reference', $reference)->where('user_id', auth()->id())->firstOrFail();
        $service->annulerParClient($p, auth()->user());
        session()->flash('succes', 'Achat annulé : '.$p->refresh()->libelle().'.');
    }

    public function render()
    {
        $id = auth()->id();
        $billets = Ticket::whereHas('commande', fn ($q) => $q->where('user_id', $id));

        return view('livewire.compte.mon-espace', [
            'aRegler' => Paiement::with('payable')->where('user_id', $id)
                ->whereIn('statut', [StatutPaiement::EnAttente, StatutPaiement::Refuse])->latest()->get(),
            'enVerification' => Paiement::where('user_id', $id)->where('statut', StatutPaiement::EnVerification)->count(),
            'prochain' => (clone $billets)->with(['offre.tournoi', 'offre.fixture.equipeDomicile', 'offre.fixture.equipeExterieur'])
                ->where('statut', 'valide')->latest('id')->first(),
            'nbBillets' => (clone $billets)->where('statut', 'valide')->count(),
            'nbEquipes' => Equipe::where('president_id', $id)->count(),
            'nbPaiements' => Paiement::where('user_id', $id)->count(),
            'ouverts' => Tournoi::where('statut', 'ouvert')->latest('date_debut')->get(['id', 'nom', 'slug', 'date_debut']),
        ]);
    }
}
