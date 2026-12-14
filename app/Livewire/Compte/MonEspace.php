<?php

namespace App\Livewire\Compte;

use App\Enums\StatutPaiement;
use App\Models\Equipe;
use App\Models\Paiement;
use App\Models\Ticket;
use App\Models\Tournoi;
use App\Services\PaiementService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Accueil de l'espace : ce qui demande une action, le prochain billet, raccourcis vers chaque rubrique. */
#[Layout('layouts.espace')]
#[Title('Mon espace | Mondialito Sports')]
class MonEspace extends Component
{
    public function annuler(string $reference, PaiementService $service): void
    {
        $p = Paiement::where('reference', $reference)->where('user_id', auth()->id())->firstOrFail();
        $service->annulerParClient($p, auth()->user());
        session()->flash('succes', 'Achat annulé : '.$p->refresh()->libelle().'.');
    }

    /** Le spectateur demande à devenir président d'équipe : l'administration accepte ou refuse. */
    public function demanderPresidence(): void
    {
        $u = auth()->user();
        if ($u->estSpectateur()) {
            $u->forceFill(['demande_president' => true])->save();
            session()->flash('succes', 'Demande envoyée : Mondialito Sports vous confirmera dès qu’elle est acceptée.');
        }
    }

    public function render()
    {
        $id = auth()->id();
        $billets = Ticket::whereHas('commande', fn ($q) => $q->where('user_id', $id));

        // Le sport, pour tout le monde : tournoi actif (matchs à venir, derniers scores), sinon le palmarès
        $actif = Tournoi::actif();
        $matchs = fn () => \App\Models\Fixture::publics()->where('tournoi_id', $actif->id)
            ->with(['tournoi', 'phase', 'poule', 'equipeDomicile', 'equipeExterieur']);

        return view('livewire.compte.mon-espace', [
            'actif' => $actif,
            'aVenir' => $actif ? $matchs()->whereIn('statut', ['encours', 'planifie', 'a_venir'])->whereNotNull('date_planifie')
                ->orderByRaw("case statut when 'encours' then 0 else 1 end")->orderBy('date_planifie')->take(3)->get() : collect(),
            'resultats' => $actif ? $matchs()->where('statut', 'termine')->latest('date_planifie')->take(3)->get() : collect(),
            'champions' => $actif ? collect() : Tournoi::dansHistorique()->whereNotNull('champion_id')->with('champion')->latest('date_debut')->take(4)->get(),
            'aRegler' => Paiement::with('payable')->where('user_id', $id)
                ->whereIn('statut', [StatutPaiement::EnAttente, StatutPaiement::Refuse])->latest()->get(),
            'enVerification' => Paiement::where('user_id', $id)->where('statut', StatutPaiement::EnVerification)->count(),
            'prochain' => (clone $billets)->with(['offre.tournoi', 'offre.fixture.equipeDomicile', 'offre.fixture.equipeExterieur'])
                ->where('statut', 'valide')->latest('id')->first(),
            'nbBillets' => (clone $billets)->where('statut', 'valide')->count(),
            'nbEquipes' => Equipe::where('president_id', $id)->count(),
            'nbPaiements' => Paiement::where('user_id', $id)->count(),
            // Espace président : l'essentiel du règlement de chaque tournoi où il a une équipe en lice
            'mesTournois' => auth()->user()->peutGererEquipe()
                ? Equipe::with('tournoi')->where('president_id', $id)->whereIn('statut', ['approuve', 'en_attente'])->get()
                    ->filter(fn ($e) => $e->tournoi && ! $e->tournoiFerme())
                : collect(),
            // Espace administrateur : ce qui attend une décision
            // Ancien président : son rôle a été retiré, ses équipes restent mais il ne peut plus les gérer
            'equipesPerdues' => auth()->user()->peutGererEquipe() ? collect() : Equipe::where('president_id', $id)->pluck('nom'),
            'aTraiter' => auth()->user()->estAdmin() ? [
                ['Demandes de présidence', \App\Models\User::where('demande_president', true)->whereNotIn('role', ['admin', 'president'])->count(), \App\Filament\Resources\Utilisateurs\UtilisateurResource::getUrl('index')],
                ['Retraits de joueurs', \App\Models\Joueur::whereNotNull('retrait_demande_at')->count(), \App\Filament\Resources\Joueurs\JoueurResource::getUrl('index')],
                ['Demandes exceptionnelles', Equipe::whereNotNull('deverrouillage_demande_at')->count(), \App\Filament\Resources\Equipes\EquipeResource::getUrl('index', ['tableFilters' => ['demandes' => ['isActive' => true]]])],
                ['Paiements à vérifier', Paiement::where('statut', StatutPaiement::EnVerification)->count(), \App\Filament\Resources\Paiements\PaiementResource::getUrl('index')],
            ] : [],
            'ouverts' => Tournoi::where('statut', 'ouvert')->latest('date_debut')->get(['id', 'nom', 'slug', 'date_debut']),
        ]);
    }
}
