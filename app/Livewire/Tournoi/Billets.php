<?php

namespace App\Livewire\Tournoi;

use App\Concerns\EspaceTournoi;
use App\Models\OffreBillet;
use App\Models\Tournoi;
use App\Support\Seo;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Billets en vente pour ce tournoi (onglet visible seulement s'il y en a). */
#[Layout('layouts.tournoi')]
class Billets extends Component
{
    use EspaceTournoi;

    public function mount(Tournoi $tournoi): void
    {
        $this->ouvrirTournoi($tournoi);
    }

    public function render()
    {
        Seo::page('Billets pour '.$this->tournoi->nom.' : réservation en ligne, paiement Wave, billet nominatif à QR code.');

        return view('livewire.tournoi.billets', [
            'offres' => OffreBillet::enVente()->where('tournoi_id', $this->tournoi->id)
                ->with(['tournoi', 'fixture.equipeDomicile', 'fixture.equipeExterieur'])->orderBy('vente_fin_at')->get()->filter->estEnVente(),
        ])->title('Billetterie | '.$this->tournoi->nom)->layoutData(['tournoi' => $this->tournoi]);
    }
}
