<?php

namespace App\Filament\Support;

use App\Models\Tournoi;
use App\Support\TournoiCourant;
use Livewire\Attributes\Url;

/**
 * Pages d'outils (poules, classements, phases finales) : elles travaillent sur un tournoi,
 * choisi en haut de page et mémorisé comme « tournoi en cours de gestion ».
 */
trait ChoixTournoi
{
    #[Url(as: 'tournoi')]
    public ?int $tournoiId = null;

    public function bootedChoixTournoi(): void
    {
        $this->tournoiId ??= TournoiCourant::id();
    }

    public function updatedTournoiId(): void
    {
        TournoiCourant::definir((int) $this->tournoiId);
    }

    public function tournoi(): ?Tournoi
    {
        return $this->tournoiId ? Tournoi::find($this->tournoiId) : null;
    }

    public function listeTournois(): array
    {
        return Tournoi::orderByDesc('date_debut')->pluck('nom', 'id')->all();
    }
}
