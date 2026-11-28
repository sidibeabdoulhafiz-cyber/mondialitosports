<?php

namespace App\Livewire\Billetterie;

use App\Models\OffreBillet;
use App\Support\Seo;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Liste publique des billets en vente (matchs et pass des tournois gérés par Mondialito Sports). */
#[Layout('layouts.public')]
#[Title('Billetterie | Mondialito Sports')]
class Offres extends Component
{
    public function render()
    {
        Seo::page('Achetez vos billets pour les matchs et tournois gérés par Mondialito Sports : paiement Wave, billet nominatif avec QR code.');

        return view('livewire.billetterie.offres', [
            'groupes' => OffreBillet::enVente()->with(['tournoi', 'fixture.equipeDomicile', 'fixture.equipeExterieur'])
                ->orderBy('vente_fin_at')->get()
                ->filter->estEnVente()
                ->groupBy(fn ($o) => $o->tournoi?->nom ?? 'Mondialito Sports'),
        ]);
    }
}
