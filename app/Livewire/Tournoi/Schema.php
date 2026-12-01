<?php

namespace App\Livewire\Tournoi;

use App\Models\Tournoi;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * « Comment se joue le tournoi » en grand : le schéma du parcours et des croisements, calculé à partir des règles,
 * disponible avant le moindre match (réunion des présidents, jour du tirage au sort). Imprimable.
 */
#[Layout('layouts.tournoi')]
class Schema extends Component
{
    public Tournoi $tournoi;

    public function mount(Tournoi $tournoi): void
    {
        abort_unless($tournoi->estPublic() || auth()->user()?->estAdmin(), 404);
        $this->tournoi = $tournoi;
    }

    public function render()
    {
        return view('livewire.tournoi.schema')->title('Comment se joue le tournoi · '.$this->tournoi->nom);
    }
}
