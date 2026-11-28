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
#[Title('Mon espace — Mondialito Sports')]
class MonEspace extends Component
{
    public function render()
    {
        $id = auth()->id();

        return view('livewire.compte.mon-espace', [
            'equipes' => Equipe::with(['tournoi', 'paiements'])->where('president_id', $id)->latest()->get(),
            'paiements' => Paiement::with('payable')->where('user_id', $id)->latest()->get(),
            'ouverts' => Tournoi::where('statut', 'ouvert')->latest('date_debut')->get(['id', 'nom', 'slug', 'date_debut', 'montant_inscription']),
        ]);
    }
}
