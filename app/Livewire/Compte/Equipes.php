<?php

namespace App\Livewire\Compte;

use App\Livewire\Compte\Concerns\ListeMasquable;
use App\Models\Equipe;
use App\Models\Licence;
use App\Models\Tournoi;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Équipes que je préside et licences de mes joueurs : recherche (joueur, numéro), licences cachées. */
#[Layout('layouts.espace')]
#[Title('Mon équipe et licences | Mondialito Sports')]
class Equipes extends Component
{
    use ListeMasquable;

    public const TYPE = 'licence';

    protected function mesEquipes()
    {
        return Equipe::where('president_id', auth()->id());
    }

    protected function appartient(int $id): bool
    {
        return Licence::whereKey($id)->whereIn('equipe_id', $this->mesEquipes()->select('id'))->exists();
    }

    public function mount(): void
    {
        // Réservé aux présidents validés et aux administrateurs ; un spectateur fait d'abord sa demande depuis l'accueil de son espace
        if (! auth()->user()->peutGererEquipe()) {
            $this->redirectRoute('compte', navigate: true);
        }
    }

    public function render()
    {
        $masques = $this->idsMasques();
        $licences = Licence::with(['joueur', 'tournoi', 'equipe'])->whereIn('equipe_id', $this->mesEquipes()->select('id'))
            ->when(! $this->voirMasques, fn ($q) => $q->whereNotIn('id', $masques));
        foreach ($this->termes() as $mot) {
            $licences->where(fn ($q) => $q->where('numero_licence', 'like', "%$mot%")
                ->orWhereHas('joueur', fn ($j) => $j->where('nom', 'like', "%$mot%")->orWhere('prenom', 'like', "%$mot%"))
                ->orWhereHas('equipe', fn ($e) => $e->where('nom', 'like', "%$mot%")));
        }

        return view('livewire.compte.equipes', [
            'equipes' => $this->mesEquipes()->with(['tournoi', 'paiements'])->withCount(['joueurs', 'licences'])->latest()->get(),
            'licences' => $licences->latest('id')->paginate(15),
            'masques' => $masques,
            'ouverts' => Tournoi::where('statut', 'ouvert')->latest('date_debut')->get(['id', 'nom', 'slug', 'date_debut']),
        ]);
    }
}
