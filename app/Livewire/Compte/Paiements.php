<?php

namespace App\Livewire\Compte;

use App\Livewire\Compte\Concerns\ListeMasquable;
use App\Models\Paiement;
use App\Services\PaiementService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Mes paiements : à régler en premier, recherche (référence, objet, montant), annulation vérifiée, paiements cachés. */
#[Layout('layouts.espace')]
#[Title('Mes paiements | Mondialito Sports')]
class Paiements extends Component
{
    use ListeMasquable;

    public const TYPE = 'paiement';

    #[Url(as: 'etat', except: 'tous')]
    public string $etat = 'tous';

    protected function appartient(int $id): bool
    {
        return Paiement::whereKey($id)->where('user_id', auth()->id())->exists();
    }

    public function updatedEtat(): void
    {
        $this->resetPage();
    }

    public function annuler(string $reference, PaiementService $service): void
    {
        $p = Paiement::where('reference', $reference)->where('user_id', auth()->id())->firstOrFail();
        $service->annulerParClient($p, auth()->user());
        $this->dispatch('ms-annonce', message: 'Achat annulé : '.$p->refresh()->libelle().'.');
    }

    public function render()
    {
        $masques = $this->idsMasques();
        $groupes = ['a_regler' => ['en_attente', 'refuse'], 'verification' => ['en_verification'], 'valide' => ['valide'], 'annule' => ['annule']];
        $requete = Paiement::with('payable')->where('user_id', auth()->id())
            ->when(! $this->voirMasques, fn ($q) => $q->whereNotIn('id', $masques))
            ->when(isset($groupes[$this->etat]), fn ($q) => $q->whereIn('statut', $groupes[$this->etat]));
        foreach ($this->termes() as $mot) {
            $chiffres = preg_replace('/\D/', '', $mot);
            $requete->where(fn ($q) => $q->where('reference', 'like', "%$mot%")->orWhere('objet', 'like', "%$mot%")
                ->orWhere('transaction_id', 'like', "%$mot%")
                ->when($chiffres !== '', fn ($q) => $q->orWhere('montant_attendu', $chiffres)));
        }

        return view('livewire.compte.paiements', [
            'paiements' => $requete->orderByRaw("statut in ('en_attente', 'refuse') desc")->latest()->paginate(12),
            'masques' => $masques,
        ]);
    }
}
