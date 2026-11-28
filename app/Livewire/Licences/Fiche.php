<?php

namespace App\Livewire\Licences;

use App\Models\Licence;
use App\Support\Seo;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Carte de licence publique : permet à un arbitre ou à un adversaire de vérifier qu'un joueur est bien licencié
 * (scan du QR code). Non indexée par Google : ce sont des données personnelles.
 */
#[Layout('layouts.public')]
class Fiche extends Component
{
    public Licence $licence;

    public function mount(string $numero): void
    {
        $this->licence = Licence::with(['joueur.poste', 'equipe', 'tournoi'])->where('numero_licence', $numero)->firstOrFail();
    }

    public function render()
    {
        $l = $this->licence;
        Seo::page('Licence '.$l->numero_licence.' · '.($l->tournoi?->nom ?? 'Mondialito Sports'), $l->joueur?->photo, indexable: false);

        return view('livewire.licences.fiche', [
            'valide' => $l->statut->value === 'active' && (! $l->expire_at || $l->expire_at->isFuture()),
        ])->title('Licence '.$l->numero_licence.' | Mondialito Sports');
    }
}
