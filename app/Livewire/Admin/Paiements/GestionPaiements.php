<?php

namespace App\Livewire\Admin\Paiements;

use App\Models\Paiement;
use App\Services\PaiementService;
use Flux\Flux;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::app')]
#[Title('Paiements')]
class GestionPaiements extends Component
{
    use WithPagination;

    #[Url]
    public string $statut = 'en_verification';

    public ?int $ouvertId = null;
    public string $motif = '';

    public function filtrer(string $statut): void
    {
        $this->statut = in_array($statut, ['en_verification', 'en_attente', 'valide', 'refuse', 'tous'], true) ? $statut : 'en_verification';
        $this->resetPage();
    }

    public function ouvrir(int $id): void
    {
        $this->ouvertId = $id;
        $this->motif = '';
        $this->resetValidation();
        Flux::modal('paiement')->show();
    }

    public function valider(PaiementService $service): void
    {
        $service->valider(Paiement::findOrFail($this->ouvertId), auth()->user());
        Flux::modal('paiement')->close();
        Flux::toast(variant: 'success', text: 'Paiement validé. Le client est prévenu par e-mail.');
    }

    public function refuser(PaiementService $service): void
    {
        $service->refuser(Paiement::findOrFail($this->ouvertId), auth()->user(), $this->motif);
        Flux::modal('paiement')->close();
        Flux::toast(text: 'Justificatif refusé. Le client peut en renvoyer un.');
    }

    public function render()
    {
        $compte = Paiement::selectRaw('statut, count(*) as n')->groupBy('statut')->pluck('n', 'statut');

        return view('livewire.admin.paiements.gestion-paiements', [
            'paiements' => Paiement::with(['payable', 'user'])
                ->when($this->statut !== 'tous', fn ($q) => $q->where('statut', $this->statut))
                ->orderByRaw('soumis_at is null')->latest('soumis_at')->latest('id')
                ->paginate(20),
            'compte' => $compte,
            'ouvert' => $this->ouvertId ? Paiement::with(['payable', 'user', 'verificateur'])->find($this->ouvertId) : null,
        ]);
    }
}
