<?php

// app/Livewire/Public/Tournois/PhaseFinale.php

namespace App\Livewire\Tournoi;

use App\Enums\TypePhase;
use App\Models\Croisement;
use App\Models\Tournoi;
use App\Support\Seo;
use App\Support\SeoTournoi;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.tournoi')]
#[Title('Phase Finale')]
class PhaseFinale extends Component
{
    public Tournoi $tournoi;

    public function mount(Tournoi $tournoi): void
    {
        abort_unless($tournoi->estPublic() || auth()->user()?->estAdmin(), 404);
        $this->tournoi = $tournoi;
    }

    private function phaseFinalePrete(): bool
    {
        $hasGroupes = $this->tournoi->phases()
            ->where('type', TypePhase::Groupes->value)
            ->exists();

        if (! $hasGroupes) {
            return true;
        }

        $phaseGroupes = $this->tournoi->phases()
            ->where('type', TypePhase::Groupes->value)
            ->first();

        return $phaseGroupes?->statut?->value === 'termine';
    }

    public function render()
    {
        Seo::page(
            'Tableau des phases finales du tournoi '.$this->tournoi->nom.' : huitièmes, quarts, demi-finales et finale.',
            $this->tournoi->photo_couverture ?: $this->tournoi->logo,
        );
        Seo::jsonLd(SeoTournoi::evenement($this->tournoi));

        $prete = $this->phaseFinalePrete();

        if (! $prete) {
            return view('livewire.tournoi.phase-finale', [
                'prete' => false,
                'phases' => collect(),
                'croisements' => collect(),
            ])->title('Phase finale | '.$this->tournoi->nom)->layoutData(['tournoi' => $this->tournoi]);
        }

        $phases = $this->tournoi->phases()
            ->where('type', '!=', TypePhase::Groupes->value)
            ->orderBy('ordre')
            ->get()
            ->reject(fn ($p) => (bool) ($p->regles['brouillon'] ?? false))   // tableau préparé, pas encore publié
            ->values();

        $croisements = Croisement::where('tournoi_id', $this->tournoi->id)
            ->whereIn('phase_id', $phases->pluck('id'))
            ->with([
                'equipe1', 'equipe2', 'gagnant',
                'fixture.equipeDomicile',
                'fixture.equipeExterieur',
                'phase',
            ])
            ->orderBy('position_croisement')
            ->get()
            ->groupBy('phase_id');

        return view('livewire.tournoi.phase-finale', [
            'prete' => $prete,
            'phases' => $phases,
            'croisements' => $croisements,
        ])->title('Phase finale | '.$this->tournoi->nom)->layoutData(['tournoi' => $this->tournoi]);
    }
}
