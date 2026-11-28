<?php
// app/Livewire/Tournoi/Matchs.php
namespace App\Livewire\Tournoi;

use App\Models\{Tournoi, Fixture};
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.tournoi')]
#[Title('Matchs — Tournoi Mondialito')]
class Matchs extends Component
{
    use WithPagination;

    public ?int $tournoiId = null;
    public ?int $phaseId = null;
    public ?int $pouleId = null;
    public string $filtre = 'tous'; // tous | a_venir | termine

    public function mount(): void
    {
        $t = Tournoi::where('statut', 'en_cours')->first()
            ?? Tournoi::whereIn('statut', ['en_cours', 'ouvert', 'termine'])->latest()->first();

        $this->tournoiId = $t?->id;
    }

    public function filtrer(string $filtre): void
    {
        $this->filtre = $filtre;
    }

    public function render()
    {
        $tournois = Tournoi::whereIn('statut', ['en_cours', 'ouvert'])->latest()->get();

        $query = Fixture::with(['equipeDomicile', 'equipeExterieur', 'phase', 'poule', 'arbitre'])
            ->when($this->tournoiId, fn ($q) => $q->where('tournoi_id', $this->tournoiId))
            ->when($this->phaseId, fn ($q) => $q->where('phase_id', $this->phaseId))
            ->when($this->pouleId, fn ($q) => $q->where('poule_id', $this->pouleId));

        if ($this->filtre === 'a_venir') {
            $query->whereIn('statut', ['planifie', 'encours']);
        } elseif ($this->filtre === 'termine') {
            $query->where('statut', 'termine');
        }

        $matchs = $query->orderByRaw('date_planifie is null')->orderBy('date_planifie')->orderBy('id')->paginate(8);

        \App\Support\Seo::page('Calendrier et résultats des matchs du tournoi Mondialito : scores, horaires, terrains et matchs à venir.');

        return view('livewire.tournoi.matchs', [
            'tournois' => $tournois,
            'matchs'   => $matchs,
        ]);
    }
}
