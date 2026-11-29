<?php

namespace App\Livewire\Tournoi;

use App\Concerns\EspaceTournoi;
use App\Models\Equipe;
use App\Models\Licence;
use App\Models\Tournoi;
use App\Support\Seo;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Licences d'un tournoi.
 * - Public : vérification d'une licence par son numéro (les listes des équipes ne sont pas affichées).
 * - Président : un lien vers l'onglet Licences de son équipe, dans son espace (gestion et achat, lot 38).
 * - Administration : toutes les équipes.
 */
#[Layout('layouts.tournoi')]
class Licences extends Component
{
    use EspaceTournoi;

    public string $numero = '';

    public function mount(Tournoi $tournoi)
    {
        $this->ouvrirTournoi($tournoi);

        // Réservé aux présidents d'équipe validés et aux administrateurs
        if (! auth()->check()) {
            return $this->redirect(route('connexion', ['retour' => route('tournois.licences', $tournoi)]));
        }
        if (! \App\Support\Acces::voitLicences()) {
            return $this->redirectRoute('tournois.show', $tournoi, navigate: true);
        }
    }

    private function monEquipe(): ?Equipe
    {
        $id = auth()->id();

        return $id && auth()->user()->peutGererEquipe() ? Equipe::where('tournoi_id', $this->tournoi->id)->where('president_id', $id)->first() : null;
    }

    public function render()
    {
        $numero = strtoupper(trim($this->numero));
        $trouvee = strlen($numero) >= 6
            ? Licence::with(['joueur', 'equipe'])->where('tournoi_id', $this->tournoi->id)->where('numero_licence', $numero)->first()
            : null;

        $equipe = $this->monEquipe();
        $estAdmin = (bool) auth()->user()?->estAdmin();

        Seo::page('Licences des joueurs de '.$this->tournoi->nom, indexable: false);

        return view('livewire.tournoi.licences', [
            'trouvee' => $trouvee,
            'equipe' => $equipe,
            'toutes' => $estAdmin
                ? Licence::with(['joueur', 'equipe'])->where('tournoi_id', $this->tournoi->id)->get()
                    ->sortBy(fn ($l) => [$l->equipe?->nom, $l->joueur?->nom])->groupBy(fn ($l) => $l->equipe?->nom ?? '-')
                : collect(),
        ])->title('Licences | '.$this->tournoi->nom)->layoutData(['tournoi' => $this->tournoi]);
    }
}
