<?php

namespace App\Livewire\Tournoi;

use App\Concerns\EspaceTournoi;
use App\Models\Licence;
use App\Models\Tournoi;
use App\Support\Seo;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Joueurs licenciés du tournoi, par équipe, avec accès à leur carte de licence (vérification). */
#[Layout('layouts.tournoi')]
class Licences extends Component
{
    use EspaceTournoi;

    public string $recherche = '';

    public function mount(Tournoi $tournoi): void
    {
        $this->ouvrirTournoi($tournoi);
    }

    public function render()
    {
        $r = trim($this->recherche);
        $licences = Licence::with(['joueur', 'equipe'])->where('tournoi_id', $this->tournoi->id)
            ->when($r !== '', fn ($q) => $q->where(fn ($q) => $q->where('numero_licence', 'like', "%$r%")
                ->orWhereHas('joueur', fn ($j) => $j->where('nom', 'like', "%$r%")->orWhere('prenom', 'like', "%$r%"))
                ->orWhereHas('equipe', fn ($e) => $e->where('nom', 'like', "%$r%"))))
            ->get()->sortBy(fn ($l) => [$l->equipe?->nom, $l->joueur?->nom])->groupBy(fn ($l) => $l->equipe?->nom ?? '—');

        Seo::page('Licences des joueurs de '.$this->tournoi->nom, indexable: false);

        return view('livewire.tournoi.licences', compact('licences'))
            ->title('Licences — '.$this->tournoi->nom)->layoutData(['tournoi' => $this->tournoi]);
    }
}
