<?php

namespace App\Livewire\Carrieres;

use App\Models\Entraineur;
use App\Models\User;
use App\Services\StatistiquesCarriere;
use App\Support\Seo;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Bilan d'un président d'équipe ou d'un entraîneur sur toutes les équipes qu'il a dirigées.
 * Seul le nom est affiché : jamais d'adresse e-mail ni de téléphone.
 */
#[Layout('layouts.public')]
class FicheResponsable extends Component
{
    public string $role;

    public int $id;

    public string $nom;

    public function mount(string $role, string $cle): void
    {
        $this->role = $role;
        if ($role === 'president') {
            $u = User::findOrFail((int) $cle);
            $this->id = $u->id;
            $this->nom = $u->name;
        } else {
            $e = Entraineur::where('slug', $cle)->firstOrFail();
            $this->id = $e->id;
            $this->nom = $e->nomComplet();
        }
        abort_if($this->equipes()->isEmpty(), 404);
    }

    private function equipes()
    {
        return app(StatistiquesCarriere::class)->equipesDe($this->role === 'president' ? 'president_id' : 'entraineur_id', $this->id);
    }

    public function render(StatistiquesCarriere $stats)
    {
        $bilan = $stats->bilanEquipes($this->equipes());
        $libelle = $this->role === 'president' ? 'Président d’équipe' : 'Entraîneur';
        Seo::page('Bilan de '.$this->nom.' ('.mb_strtolower($libelle).') dans les tournois Mondialito Sports.');

        return view('livewire.carrieres.fiche-responsable', ['bilan' => $bilan, 'totaux' => $stats->totaux($bilan), 'libelle' => $libelle])
            ->title($this->nom.' · '.$libelle.' | Mondialito Sports');
    }
}
