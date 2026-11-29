<?php

namespace App\Livewire\Compte;

use App\Models\CommandeLicence;
use App\Models\Equipe;
use App\Models\Joueur;
use App\Models\Licence;
use App\Models\Paiement;
use App\Services\EffectifService;
use App\Services\PaiementService;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Licences d'une équipe, dans l'espace du président (son back-office) :
 * état de la licence de chaque joueur, obtention des licences offertes puis achat des licences payantes avec Wave.
 */
#[Layout('layouts.espace')]
class LicencesEquipe extends Component
{
    use Concerns\AccesEquipe;

    public Equipe $equipe;

    /** @var array<int, int> joueurs cochés */
    public array $choix = [];

    public function mount(Equipe $equipe, EffectifService $service): void
    {
        $this->equipe = $equipe;
        $this->garde();
    }

    /** Joueurs actifs avec l'état de leur licence : licencie, en_attente (paiement), aucune. */
    private function joueurs(): Collection
    {
        $t = $this->equipe->tournoi;
        $licences = Licence::where('tournoi_id', $t->id)->where('equipe_id', $this->equipe->id)->get()->keyBy('joueur_id');
        $enAttente = CommandeLicence::ouvertes()->where('equipe_id', $this->equipe->id)->pluck('joueurs')->flatten()->map(fn ($i) => (int) $i)->flip();

        return Joueur::where('equipe_id', $this->equipe->id)->actifs()->orderBy('nom')->orderBy('prenom')->get()
            ->map(function (Joueur $j) use ($licences, $enAttente) {
                $l = $licences->get($j->id);
                $j->setAttribute('licence', $l);
                $j->setAttribute('etat', $l ? 'licencie' : ($enAttente->has($j->id) ? 'en_attente' : 'aucune'));

                return $j;
            });
    }

    public function toutCocher(): void
    {
        if (! $this->garde()) {
            return;
        }
        $this->choix = $this->joueurs()->where('etat', 'aucune')->pluck('id')->all();
    }

    /** Licences cochées : les offertes restantes d'abord, le reste à payer avec Wave (dans la limite du tournoi). */
    public function obtenir(PaiementService $paiements)
    {
        if (! $this->garde()) {
            return null;
        }
        $t = $this->equipe->tournoi;
        abort_unless($this->equipe->statut?->value === 'approuve', 403);

        $eligibles = $this->joueurs()->where('etat', 'aucune')->pluck('id')->all();
        $choix = array_values(array_intersect(array_map('intval', $this->choix), $eligibles));
        if (! $choix) {
            $this->addError('choix', 'Cochez au moins un joueur sans licence.');

            return null;
        }

        $gratuites = Licence::gratuitesRestantes($this->equipe, $t);
        $nbPayantes = $gratuites === null ? 0 : max(0, count($choix) - $gratuites);
        $payantesRestantes = Licence::payantesRestantes($this->equipe, $t);
        if ($nbPayantes > 0 && (int) $t->prix_licence > 0 && $payantesRestantes !== null && $nbPayantes > $payantesRestantes) {
            $this->addError('choix', $payantesRestantes > 0
                ? 'Le tournoi autorise encore '.$payantesRestantes.' licence'.($payantesRestantes > 1 ? 's payantes' : ' payante').' pour votre équipe : cochez moins de joueurs.'
                : 'Le maximum de licences payantes autorisé pour votre équipe est atteint.');

            return null;
        }

        $offertes = Licence::offrirAEquipe($this->equipe, $t, $choix, $creees);
        \App\Mail\LicencesEmises::envoyer(auth()->user(), $creees);
        $deja = Licence::where('tournoi_id', $t->id)->whereIn('joueur_id', $choix)->pluck('joueur_id')->all();
        $aPayer = array_values(array_diff($choix, $deja));
        $this->choix = [];

        if (! $aPayer) {
            session()->flash('succes', $offertes.' licence'.($offertes > 1 ? 's offertes activées' : ' offerte activée').'.');

            return null;
        }
        $prix = (int) $t->prix_licence;
        if ($prix <= 0) {
            session()->flash('succes', ($offertes ? $offertes.' licence(s) offerte(s) activée(s). ' : '').'Les licences supplémentaires ne sont pas en vente : contactez Mondialito Sports.');

            return null;
        }

        $commande = CommandeLicence::forceCreate([
            'tournoi_id' => $t->id, 'equipe_id' => $this->equipe->id, 'user_id' => auth()->id(),
            'joueurs' => $aPayer, 'quantite' => count($aPayer), 'montant' => count($aPayer) * $prix, 'statut' => 'en_attente',
        ]);
        $p = $paiements->demander($commande, 'licence', $commande->montant, auth()->user());
        if ($offertes) {
            session()->flash('succes', $offertes.' licence(s) offerte(s) activée(s). Réglez maintenant les '.count($aPayer).' autres.');
        }

        return $this->redirectRoute('paiements.suivi', $p, navigate: true);
    }

    public function annuler(string $reference, PaiementService $service): void
    {
        $p = Paiement::where('reference', $reference)->where('user_id', auth()->id())->firstOrFail();
        $service->annulerParClient($p, auth()->user());
        session()->flash('succes', 'Achat annulé : '.$p->refresh()->libelle().'.');
    }

    public function render()
    {
        $t = $this->equipe->tournoi;

        return view('livewire.compte.licences-equipe', [
            'tournoi' => $t,
            'joueurs' => $this->joueurs(),
            'gratuites' => Licence::gratuitesRestantes($this->equipe, $t),
            'payantes' => Licence::payantesRestantes($this->equipe, $t),
            'paiements' => Paiement::with('payable')->where('user_id', auth()->id())
                ->whereHasMorph('payable', [CommandeLicence::class], fn ($q) => $q->where('equipe_id', $this->equipe->id))->latest()->get(),
        ])->title('Licences de '.$this->equipe->nom.' | Mon espace');
    }
}
