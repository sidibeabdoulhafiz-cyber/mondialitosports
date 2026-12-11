<?php

namespace App\Livewire\Tournoi;

use App\Concerns\EspaceTournoi;
use App\Models\But;
use App\Models\DiapoTournoi;
use App\Models\Fixture;
use App\Models\OffreBillet;
use App\Models\Tournoi;
use App\Models\Vote;
use App\Support\Seo;
use App\Support\SeoTournoi;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.tournoi')]
class Bienvenue extends Component
{
    use EspaceTournoi;

    public function mount(Tournoi $tournoi): void
    {
        $this->ouvrirTournoi($tournoi);
    }

    public function render()
    {
        $tournoi = $this->tournoi->loadMissing('ville')->loadCount(['equipes' => fn ($q) => $q->where('statut', 'approuve'), 'fixtures']);

        $avec = ['equipeDomicile', 'equipeExterieur', 'phase', 'poule'];
        $base = fn () => Fixture::publics()->with($avec)->when($tournoi, fn ($q) => $q->where('tournoi_id', $tournoi->id));

        $enDirect = $base()->where('statut', 'encours')->orderBy('date_planifie')->first();
        $prochainsMatchs = $base()->whereIn('statut', ['planifie', 'reporte'])
            ->orderByRaw('date_planifie is null')->orderBy('date_planifie')->limit(4)->get();
        $derniersResultats = $base()->where('statut', 'termine')
            ->orderByDesc('date_planifie')->orderByDesc('id')->limit(4)->get();

        // Carrousel : diapositives réglées dans l'administration, sinon direct, résultats et matchs à venir
        $diapos = DiapoTournoi::pourAccueil($tournoi);

        // Le « match du moment » : en direct, sinon le prochain, sinon le dernier joué
        $vedette = $enDirect ?? $prochainsMatchs->first() ?? $derniersResultats->first();

        $buteurs = $tournoi
            ? But::query()
                ->select('joueur_id', 'equipe_id', DB::raw('count(*) as total'))
                ->where('type', '!=', 'csc')
                ->whereHas('fixture', fn ($q) => $q->where('tournoi_id', $tournoi->id))
                ->whereHas('joueur', fn ($q) => $q->where('inconnu', false))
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

        $offres = OffreBillet::enVente()->where('tournoi_id', $tournoi->id)->get()->filter->estEnVente()->take(3);
        $votes = Vote::publies()->where('tournoi_id', $tournoi->id)->get()->filter(fn ($v) => $v->etat() !== 'clos');

        return view('livewire.tournoi.bienvenue', compact('tournoi', 'diapos', 'vedette', 'enDirect', 'prochainsMatchs', 'derniersResultats', 'buteurs', 'offres', 'votes'))
            ->title($tournoi->nom.' | Mondialito Sports')->layoutData(['tournoi' => $tournoi]);
    }
}
