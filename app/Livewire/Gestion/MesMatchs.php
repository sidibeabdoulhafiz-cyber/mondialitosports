<?php

namespace App\Livewire\Gestion;

use App\Models\Fixture;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Liste des matchs confiés au gestionnaire (l'administration voit les matchs du jour et en cours). */
#[Layout('layouts.espace')]
#[Title('Mes matchs à gérer')]
class MesMatchs extends Component
{
    public function mount(): void
    {
        $u = auth()->user();
        abort_unless($u->estAdmin() || $u->estGestionnaire(), 403, 'Page réservée aux gestionnaires de match.');
    }

    public function render()
    {
        $u = auth()->user();
        $q = Fixture::with(['tournoi', 'equipeDomicile', 'equipeExterieur', 'poule', 'feuilleMatch'])
            ->when(! $u->estAdmin(), fn ($q) => $q->where('gestionnaire_id', $u->id))
            ->when($u->estAdmin(), fn ($q) => $q->where(fn ($q) => $q->where('statut', 'encours')->orWhereDate('date_planifie', today())->orWhereNotNull('gestionnaire_id')));

        return view('livewire.gestion.mes-matchs', [
            'aVenir' => (clone $q)->whereIn('statut', ['planifie', 'encours', 'reporte'])->orderByRaw('date_planifie is null')->orderBy('date_planifie')->limit(100)->get(),
            'termines' => (clone $q)->where('statut', 'termine')->orderByDesc('date_planifie')->limit(30)->get(),
        ]);
    }
}
