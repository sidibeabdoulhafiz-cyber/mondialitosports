<?php

namespace App\Livewire\Compte;

use App\Livewire\Compte\Concerns\ListeMasquable;
use App\Models\Ticket;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Mes billets : recherche (offre, titulaire, numéro), filtre par état, billets cachés. */
#[Layout('layouts.espace')]
#[Title('Mes billets | Mondialito Sports')]
class Billets extends Component
{
    use ListeMasquable;

    public const TYPE = 'billet';

    #[Url(as: 'etat', except: 'tous')]
    public string $etat = 'tous';

    protected function base()
    {
        return Ticket::query()->whereHas('commande', fn ($q) => $q->where('user_id', auth()->id()));
    }

    protected function appartient(int $id): bool
    {
        return $this->base()->whereKey($id)->exists();
    }

    public function updatedEtat(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $masques = $this->idsMasques();
        $requete = $this->base()->with(['offre.tournoi', 'offre.fixture.equipeDomicile', 'offre.fixture.equipeExterieur'])
            ->when(! $this->voirMasques, fn ($q) => $q->whereNotIn('id', $masques))
            ->when(in_array($this->etat, ['valide', 'utilise', 'annule'], true), fn ($q) => $q->where('statut', $this->etat));
        foreach ($this->termes() as $mot) {
            $requete->where(fn ($q) => $q->where('titulaire', 'like', "%$mot%")->orWhere('numero', 'like', "%$mot%")
                ->orWhereHas('offre', fn ($o) => $o->where('libelle', 'like', "%$mot%")->orWhereHas('tournoi', fn ($t) => $t->where('nom', 'like', "%$mot%"))));
        }

        return view('livewire.compte.billets', [
            'billets' => $requete->orderByRaw("statut = 'valide' desc")->latest('id')->paginate(12),
            'masques' => $masques,
            'compteurs' => $this->base()->whereNotIn('id', $masques)->selectRaw('statut, count(*) as n')->groupBy('statut')->pluck('n', 'statut'),
        ]);
    }
}
