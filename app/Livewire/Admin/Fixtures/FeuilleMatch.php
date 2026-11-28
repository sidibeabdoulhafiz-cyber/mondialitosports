<?php

namespace App\Livewire\Admin\Fixtures;

use App\Models\Fixture;
use App\Models\But;
use App\Models\Carton;
use App\Models\Joueur;
use App\Models\Poule;
use App\Services\ClassementService;
use Flux\Flux;
use Livewire\Component;

class FeuilleMatch extends Component
{
    public $buts = [];
    public $cartons = [];
    public $fixture;

    public $joueursDomicile;
    public $joueursExterieur;
    public $cote = 'domicile';

    // But
    public $butJoueurId = '';
    public $butMinute = '';
    public $butType = 'normal';

    // Carton
    public $cartonJoueurId = '';
    public $cartonMinute = '';
    public $cartonType = 'jaune';
    public $cartonRaison = '';



    public function mount($id)
    {
        // Charger le match avec ses relations
        $this->fixture = Fixture::with([
            'equipeDomicile.joueurs',
            'equipeExterieur.joueurs',
            'buts.joueur',
            'cartons.joueur'
        ])->findOrFail($id);

        $this->recalculerScore();

        // Extraire directement les collections de joueurs
        $this->joueursDomicile = $this->fixture->equipeDomicile
            ? $this->fixture->equipeDomicile->joueurs
            : collect();

        $this->joueursExterieur = $this->fixture->equipeExterieur
            ? $this->fixture->equipeExterieur->joueurs
            : collect();
    }


    public function recalculerScore()
    {
        $buts = But::where('fixture_id', $this->fixture->id)->get();

        $scoreDomicile = 0;
        $scoreExterieur = 0;

        foreach ($buts as $but) {

            if ($but->type->value !== 'csc') {

                if ($but->equipe_id == $this->fixture->equipe_domicile_id) {
                    $scoreDomicile++;
                } else {
                    $scoreExterieur++;
                }
            } else {

                if ($but->equipe_id == $this->fixture->equipe_domicile_id) {
                    $scoreExterieur++;
                } else {
                    $scoreDomicile++;
                }
            }
        }

        //enregitrement en base
        Fixture::where('id', $this->fixture->id)->update([
            'score_domicile' => $scoreDomicile,
            'score_exterieur' => $scoreExterieur,
        ]);


        $this->fixture = Fixture::with([
            'buts.joueur',
            'cartons.joueur',
            'equipeDomicile',
            'equipeExterieur'
        ])->find($this->fixture->id);

        if ($this->fixture->poule_id) {
            $poule = Poule::with('equipes.cartons')->findOrFail($this->fixture->poule_id);
            (new ClassementService())->recalculer($poule);
        }
    }

    public function ouvrirModalBut($typeModal, $cote)
    {
        $this->resetFields();
        $this->cote = $cote;
        $this->butJoueurId = "";
        Flux::modal('modal-but')->show();
    }


    public function ouvrirModalCarton($typeModal, $cote)
    {
        $this->resetFields();
        $this->cote = $cote;
        Flux::modal('modal-carton')->show();
    }

    public function resetFields()
    {
        $this->reset([
            'cote',
            'butJoueurId',
            'butType',
            'butMinute',
            'cartonJoueurId',
            'cartonMinute',
            'cartonType',
            'cartonRaison',
        ]);
    }


    public function enregistrerBut()
    {
        $joueur = Joueur::findOrFail($this->butJoueurId);
        $minute = $this->butMinute ?: rand(1, 80);
        But::create([
            'fixture_id' => $this->fixture->id,
            'joueur_id'  => $joueur->id,
            'equipe_id'  => $joueur->equipe_id,
            'minute'     => $minute,
            'type'       => $this->butType,
        ]);


        $this->recalculerScore();

        $this->resetFields();

        Flux::modal('modal-but')->close();

        Flux::toast(
            heading: 'Succès',
            text: 'But ajouté ✅',
            variant: 'success'
        );

        $this->dispatch('modification-effectue');
    }

    public function enregistrerCarton()
    {
        $joueurCarton = Joueur::findOrFail($this->cartonJoueurId);

        $cartonMinute = $this->cartonMinute ?: rand(1, 80);

        Carton::create([
            'fixture_id' => $this->fixture->id,
            'joueur_id' => $this->cartonJoueurId,
            'equipe_id' => $joueurCarton->equipe_id,
            'minute' => $cartonMinute,
            'type' => $this->cartonType,
            'raison' => $this->cartonRaison,
        ]);

        $this->resetFields();

        Flux::modal('modal-carton')->close();

        Flux::toast(
            heading: 'Succès',
            text: 'Carton attribué ✅',
            variant: 'success'
        );

        $this->recalculerScore();

        $this->dispatch('modification-effectue');
    }

    public function supprimerBut(But $but)
    {
        $but->delete();
        $this->recalculerScore();

        Flux::toast(
            heading: 'Succès',
            text: 'But annulé ❌',
            variant: 'success'
        );
    }
    public function supprimerCarton(Carton $carton)
    {
        $carton->delete();
        $this->recalculerScore();

        Flux::toast(
            heading: 'Succès',
            text: 'Carton retiré avec succès ❌',
            variant: 'success'
        );
    }





    public function render()
    {
        return view('livewire.admin.fixtures.feuille-match');
    }
}
