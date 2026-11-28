<?php

namespace App\Livewire\Admin;

use App\Models\Actualite;
use App\Models\Annonce;
use App\Models\Equipe;
use App\Models\Fixture;
use App\Models\Phase;
use App\Models\Tournoi;
use Flux\Flux;
use Livewire\Component;

/**
 * Tableau de bord : uniquement des chiffres réels tirés de la base,
 * et la liste de ce qui demande une action (résultats à saisir, équipes à valider…).
 */
class Dashboard extends Component
{
    public function approuver(int $id): void
    {
        Equipe::whereKey($id)->where('statut', 'en_attente')->update(['statut' => 'approuve']);
        Flux::toast(variant: 'success', text: 'Équipe validée : elle apparaît maintenant sur le site.');
    }

    public function rejeter(int $id): void
    {
        Equipe::whereKey($id)->where('statut', 'en_attente')->update(['statut' => 'rejete']);
        Flux::toast(text: 'Inscription refusée.');
    }

    public function render()
    {
        $tournoi = Tournoi::whereIn('statut', ['en_cours', 'ouvert'])
            ->orderByRaw("case statut when 'en_cours' then 0 else 1 end")->latest('date_debut')->first();

        $matchs = fn () => Fixture::with(['equipeDomicile', 'equipeExterieur', 'poule', 'phase'])
            ->when($tournoi, fn ($q) => $q->where('tournoi_id', $tournoi->id));

        $etape = $tournoi ? Phase::where('tournoi_id', $tournoi->id)->orderBy('ordre')->get()
            ->first(fn ($p) => ($p->statut?->value ?? $p->statut) !== 'termine') : null;

        return view('livewire.admin.dashboard', [
            'tournoi' => $tournoi,
            'etape' => $etape,
            'stats' => [
                'joues' => $matchs()->where('statut', 'termine')->count(),
                'restants' => $matchs()->whereIn('statut', ['planifie', 'encours', 'reporte'])->count(),
                'equipes' => $tournoi ? Equipe::where('tournoi_id', $tournoi->id)->where('statut', 'approuve')->count() : Equipe::where('statut', 'approuve')->count(),
                'enAttente' => Equipe::where('statut', 'en_attente')->count(),
            ],
            'aSaisir' => $matchs()->whereIn('statut', ['planifie', 'encours'])->where('date_planifie', '<', now()->subHours(2))->orderBy('date_planifie')->take(6)->get(),
            'prochains' => $matchs()->whereIn('statut', ['planifie', 'encours', 'reporte'])->where('date_planifie', '>=', now()->subHours(2))
                ->where('date_planifie', '<', now()->addDays(2)->endOfDay())->orderBy('date_planifie')->take(6)->get(),
            'resultats' => $matchs()->where('statut', 'termine')->latest('date_planifie')->take(5)->get(),
            'equipesEnAttente' => Equipe::where('statut', 'en_attente')->with(['tournoi', 'userPresident'])->latest()->take(5)->get(),
            'paiementsAVerifier' => \App\Models\Paiement::with('payable')->where('statut', 'en_verification')->oldest('soumis_at')->take(5)->get(),
            'brouillons' => Actualite::where('est_publie', false)->count(),
            'actualites' => Actualite::latest('updated_at')->take(4)->get(),
            'annoncesEnLigne' => Annonce::where('est_active', true)->get()->filter->est_en_ligne->count(),
            'clicsAnnonces' => (int) Annonce::sum('clics'),
        ]);
    }
}
