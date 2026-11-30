<?php

namespace App\Livewire\Tournoi;

use App\Concerns\EspaceTournoi;
use App\Models\Fixture;
use App\Models\Tournoi;
use App\Support\Seo;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Page d'un match : tableau d'affichage (avec l'image du match), buteurs, cartons, partage. */
#[Layout('layouts.tournoi')]
class FicheMatch extends Component
{
    use EspaceTournoi;

    public Fixture $match;

    public function mount(Tournoi $tournoi, Fixture $fixture): void
    {
        $this->ouvrirTournoi($tournoi);
        abort_unless($fixture->tournoi_id === $tournoi->id, 404);
        // Match privé : visible de l'administration seulement
        abort_if($fixture->est_publie === false && ! auth()->user()?->estAdmin(), 404);
        $this->match = $fixture;
    }

    public function render()
    {
        $m = $this->match->load(['equipeDomicile', 'equipeExterieur', 'phase', 'poule',
            'buts' => fn ($q) => $q->with('joueur')->orderByRaw('minute is null')->orderBy('minute'),
            'cartons' => fn ($q) => $q->with('joueur')->orderByRaw('minute is null')->orderBy('minute')]);
        $titre = ($m->equipeDomicile?->nom ?? 'À définir').' – '.($m->equipeExterieur?->nom ?? 'À définir');
        $score = $m->score_domicile !== null && in_array($m->statut?->value, ['encours', 'termine'], true) ? ' ('.$m->score_domicile.'-'.$m->score_exterieur.')' : '';

        Seo::page($titre.$score.' · '.$this->tournoi->nom.($m->date_planifie ? ', '.$m->date_planifie->translatedFormat('j F Y à H\hi') : '').'.', $m->image);
        // Miniature de partage : le visuel du match (score ou affiche), régénéré à chaque changement
        Seo::visuel(route('visuels.match', [$m->id, 'lien', 'v' => substr(app(\App\Services\VisuelPartage::class)->empreinteMatch($m), 0, 8)]));

        return view('livewire.tournoi.fiche-match', ['m' => $m, 'titre' => $titre])
            ->title($titre.$score.' | '.$this->tournoi->nom)->layoutData(['tournoi' => $this->tournoi]);
    }
}
