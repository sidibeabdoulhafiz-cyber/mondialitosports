<?php

namespace App\Livewire\Tournoi;

use App\Models\But;
use App\Models\Fixture;
use App\Models\Tournoi;
use App\Support\Seo;
use App\Support\SeoTournoi;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.tournoi')]
class Bienvenue extends Component
{
    public function render()
    {
        // Tournoi mis en avant : celui en cours, sinon le plus récent ouvert ou terminé.
        $tournoi = Tournoi::whereIn('statut', ['en_cours', 'ouvert', 'termine'])
            ->with('ville')
            ->withCount(['equipes', 'fixtures'])
            ->orderByRaw("case statut when 'en_cours' then 0 when 'ouvert' then 1 else 2 end")
            ->latest('date_debut')
            ->first();

        $avec = ['equipeDomicile', 'equipeExterieur', 'phase', 'poule'];
        $base = fn () => Fixture::with($avec)->when($tournoi, fn ($q) => $q->where('tournoi_id', $tournoi->id));

        $enDirect = $base()->where('statut', 'encours')->orderBy('date_planifie')->first();
        $prochainsMatchs = $base()->whereIn('statut', ['planifie', 'reporte'])
            ->orderByRaw('date_planifie is null')->orderBy('date_planifie')->limit(4)->get();
        $derniersResultats = $base()->where('statut', 'termine')
            ->orderByDesc('date_planifie')->orderByDesc('id')->limit(4)->get();

        // Le « match du moment » : en direct, sinon le prochain, sinon le dernier joué
        $vedette = $enDirect ?? $prochainsMatchs->first() ?? $derniersResultats->first();

        $buteurs = $tournoi
            ? But::query()
                ->select('joueur_id', 'equipe_id', DB::raw('count(*) as total'))
                ->where('type', '!=', 'csc')
                ->whereHas('fixture', fn ($q) => $q->where('tournoi_id', $tournoi->id))
                ->groupBy('joueur_id', 'equipe_id')
                ->orderByDesc('total')
                ->with(['joueur', 'equipe'])
                ->limit(5)
                ->get()
            : collect();

        if ($tournoi) {
            Seo::page(
                $tournoi->description ?: 'Suivez le tournoi '.$tournoi->nom.' en direct : matchs, résultats, classements et phase finale.',
                $tournoi->photo_couverture ?: $tournoi->logo,
            );
            Seo::jsonLd(SeoTournoi::evenement($tournoi));
        }

        return view('livewire.tournoi.bienvenue', compact('tournoi', 'vedette', 'enDirect', 'prochainsMatchs', 'derniersResultats', 'buteurs'))
            ->title($tournoi ? $tournoi->nom.' — Tournoi Mondialito' : 'Tournoi Mondialito — Suivi en direct');
    }
}
