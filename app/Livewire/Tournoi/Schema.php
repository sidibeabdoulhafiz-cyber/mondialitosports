<?php

namespace App\Livewire\Tournoi;

use App\Models\Tournoi;
use Livewire\Component;

/**
 * « Comment se joue le tournoi » en grand : le schéma du parcours et des croisements, calculé à partir des règles,
 * disponible avant le moindre match (réunion des présidents, jour du tirage au sort). Imprimable.
 */
class Schema extends Component
{
    public Tournoi $tournoi;

    public bool $apercu = false;

    public function mount(Tournoi $tournoi): void
    {
        abort_unless($tournoi->estPublic() || auth()->user()?->estAdmin(), 404);
        $this->tournoi = $tournoi;
        $this->apercu = request()->boolean('apercu') && (bool) auth()->user()?->estAdmin();
    }

    public function render()
    {
        $vue = view('livewire.tournoi.schema')
            ->title('Comment se joue le tournoi · '.$this->tournoi->nom);

        // Aperçu du back-office : exactement la page publique, sans menu ni pied de page
        return $vue->layout($this->apercu ? 'layouts.apercu' : 'layouts.tournoi');
    }
}
