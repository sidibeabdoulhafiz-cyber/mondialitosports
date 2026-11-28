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

        $query = Fixture::with(['equipeDomicile', 'equipeExterieur', 'poule.phase','arbitre', 'poule'])
            ->when($this->tournoiId, fn($q) => $q->whereHas(
                'poule.phase',
                fn($q2) =>
                $q2->where('tournoi_id', $this->tournoiId)
            ))
            ->when($this->phaseId, fn($q) => $q->whereHas(
                'poule.phase',
                fn($q2) =>
                $q2->where('id', $this->phaseId)
            ))
            ->when($this->pouleId, fn($q) => $q->whereHas(
                'poule',
                fn($q2) =>
                $q2->where('id', $this->pouleId)
            ))
            ;

        if ($this->filtre === 'a_venir') {
            $query->whereIn('statut', ['planifie', 'reporte']);
        } elseif ($this->filtre === 'termine') {
            $query->where('statut', 'termine');
        }

        $matchs = $query->orderBy('num_match')->paginate(8);

        return view('livewire.tournoi.matchs', [
            'tournois' => $tournois,
            'matchs'   => $matchs,
        ]);
    }
}
