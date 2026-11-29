<?php

namespace App\Livewire\Tournoi;

use App\Concerns\EspaceTournoi;
use App\Models\CommandeLicence;
use App\Models\Equipe;
use App\Models\Joueur;
use App\Models\Licence;
use App\Models\Tournoi;
use App\Services\PaiementService;
use App\Support\Seo;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Licences d'un tournoi.
 * - Public : vérification d'une licence par son numéro (les listes des équipes ne sont pas affichées).
 * - Président : la liste de SES joueurs, leurs licences, et l'achat des licences manquantes
 *   (d'abord les licences offertes du tournoi, puis les licences payantes, une par une ou pour toute l'équipe).
 * - Administration : toutes les équipes.
 */
#[Layout('layouts.tournoi')]
class Licences extends Component
{
    use EspaceTournoi;

    public string $numero = '';

    /** @var array<int, int> joueurs cochés par le président */
    public array $choix = [];

    public function mount(Tournoi $tournoi): void
    {
        $this->ouvrirTournoi($tournoi);
    }

    private function monEquipe(): ?Equipe
    {
        $id = auth()->id();

        return $id ? Equipe::where('tournoi_id', $this->tournoi->id)->where('president_id', $id)->first() : null;
    }

    /** Joueurs de l'équipe avec l'état de leur licence : valide, en_attente (paiement), aucune. */
    private function joueursDe(Equipe $equipe): Collection
    {
        $licences = Licence::where('tournoi_id', $this->tournoi->id)->where('equipe_id', $equipe->id)->get()->keyBy('joueur_id');
        $enAttente = CommandeLicence::ouvertes()->where('equipe_id', $equipe->id)->pluck('joueurs')->flatten()->map(fn ($i) => (int) $i)->flip();

        return Joueur::where('equipe_id', $equipe->id)->where(fn ($q) => $q->where('est_actif', true)->orWhereNull('est_actif'))
            ->orderBy('nom')->orderBy('prenom')->get()
            ->map(function (Joueur $j) use ($licences, $enAttente) {
                $l = $licences->get($j->id);
                $j->setAttribute('licence', $l);
                $j->setAttribute('etat', $l ? 'licencie' : ($enAttente->has($j->id) ? 'en_attente' : 'aucune'));

                return $j;
            });
    }

    public function toutCocher(): void
    {
        $equipe = $this->monEquipe();
        abort_unless($equipe, 403);
        $this->choix = $this->joueursDe($equipe)->where('etat', 'aucune')->pluck('id')->all();
    }

    /** Licences cochées : les gratuites restantes d'abord, le reste à payer avec Wave. */
    public function obtenir(PaiementService $paiements)
    {
        $equipe = $this->monEquipe();
        abort_unless($equipe && $equipe->statut?->value === 'approuve' && auth()->user()->peutGererEquipe(), 403);

        $eligibles = $this->joueursDe($equipe)->where('etat', 'aucune')->pluck('id')->all();
        $choix = array_values(array_intersect(array_map('intval', $this->choix), $eligibles));
        if (! $choix) {
            $this->addError('choix', 'Cochez au moins un joueur sans licence.');

            return null;
        }

        // Plafond de licences payantes fixé par le tournoi : contrôlé avant toute attribution
        $gratuites = Licence::gratuitesRestantes($equipe, $this->tournoi);
        $nbPayantes = $gratuites === null ? 0 : max(0, count($choix) - $gratuites);
        $payantesRestantes = Licence::payantesRestantes($equipe, $this->tournoi);
        if ($nbPayantes > 0 && (int) $this->tournoi->prix_licence > 0 && $payantesRestantes !== null && $nbPayantes > $payantesRestantes) {
            $this->addError('choix', $payantesRestantes > 0
                ? 'Le tournoi autorise encore '.$payantesRestantes.' licence'.($payantesRestantes > 1 ? 's payantes' : ' payante').' pour votre équipe : cochez moins de joueurs.'
                : 'Le maximum de licences payantes autorisé pour votre équipe est atteint.');

            return null;
        }

        $offertes = Licence::offrirAEquipe($equipe, $this->tournoi, $choix, $creees);
        \App\Mail\LicencesEmises::envoyer(auth()->user(), $creees);
        $deja = Licence::where('tournoi_id', $this->tournoi->id)->whereIn('joueur_id', $choix)->pluck('joueur_id')->all();
        $aPayer = array_values(array_diff($choix, $deja));
        $this->choix = [];

        if (! $aPayer) {
            session()->flash('succes', $offertes.' licence'.($offertes > 1 ? 's offertes activées' : ' offerte activée').'.');

            return null;
        }
        $prix = (int) $this->tournoi->prix_licence;
        if ($prix <= 0) {
            session()->flash('succes', ($offertes ? $offertes.' licence(s) offerte(s) activée(s). ' : '').'Les licences supplémentaires ne sont pas encore en vente : contactez Mondialito Sports.');

            return null;
        }

        $commande = CommandeLicence::forceCreate([
            'tournoi_id' => $this->tournoi->id, 'equipe_id' => $equipe->id, 'user_id' => auth()->id(),
            'joueurs' => $aPayer, 'quantite' => count($aPayer), 'montant' => count($aPayer) * $prix, 'statut' => 'en_attente',
        ]);
        $p = $paiements->demander($commande, 'licence', $commande->montant, auth()->user());
        if ($offertes) {
            session()->flash('succes', $offertes.' licence(s) offerte(s) activée(s). Réglez maintenant les '.count($aPayer).' autres.');
        }

        return $this->redirectRoute('paiements.suivi', $p, navigate: true);
    }

    public function render()
    {
        $numero = strtoupper(trim($this->numero));
        $trouvee = strlen($numero) >= 6
            ? Licence::with(['joueur', 'equipe'])->where('tournoi_id', $this->tournoi->id)->where('numero_licence', $numero)->first()
            : null;

        $equipe = $this->monEquipe();
        $joueurs = $equipe ? $this->joueursDe($equipe) : collect();
        $estAdmin = (bool) auth()->user()?->estAdmin();

        Seo::page('Licences des joueurs de '.$this->tournoi->nom, indexable: false);

        return view('livewire.tournoi.licences', [
            'trouvee' => $trouvee,
            'equipe' => $equipe,
            'joueurs' => $joueurs,
            'gratuites' => $equipe ? Licence::gratuitesRestantes($equipe, $this->tournoi) : null,
            'payantes' => $equipe ? Licence::payantesRestantes($equipe, $this->tournoi) : null,
            'toutes' => $estAdmin
                ? Licence::with(['joueur', 'equipe'])->where('tournoi_id', $this->tournoi->id)->get()
                    ->sortBy(fn ($l) => [$l->equipe?->nom, $l->joueur?->nom])->groupBy(fn ($l) => $l->equipe?->nom ?? '-')
                : collect(),
        ])->title('Licences | '.$this->tournoi->nom)->layoutData(['tournoi' => $this->tournoi]);
    }
}
