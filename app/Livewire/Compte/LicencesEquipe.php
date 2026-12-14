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
        $this->garde(lecture: true);
    }

    /** Joueurs actifs avec l'état de leur licence : licencie, en_attente (paiement), aucune. */
    private function joueurs(): Collection
    {
        $t = $this->equipe->tournoi;
        $licences = Licence::where('tournoi_id', $t->id)->where('equipe_id', $this->equipe->id)->get()->keyBy('joueur_id');
        $enAttente = CommandeLicence::ouvertes()->where('equipe_id', $this->equipe->id)->pluck('joueurs')->flatten()->map(fn ($i) => (int) $i)->flip();

        return Joueur::with('poste')->where('equipe_id', $this->equipe->id)->actifs()->orderBy('nom')->orderBy('prenom')->get()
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

    /**
     * Joueurs cochés : licences offertes d'abord, puis celles de la réserve (déjà payées) ; les joueurs qui restent
     * sont achetés en une commande (dans la limite du tournoi) et reçoivent leur licence au paiement validé.
     */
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
        $prix = (int) $t->prix_licence;
        $dispo = Licence::gratuitesRestantes($this->equipe, $t);
        $dispo = $dispo === null ? PHP_INT_MAX : $dispo + Licence::reserve($this->equipe, $t);
        $nbPayantes = max(0, count($choix) - $dispo);
        $payantesRestantes = Licence::payantesRestantes($this->equipe, $t);
        if ($nbPayantes > 0 && $prix > 0 && $payantesRestantes !== null && $nbPayantes > $payantesRestantes) {
            $this->addError('choix', $payantesRestantes > 0
                ? 'Le tournoi autorise encore '.$payantesRestantes.' licence'.($payantesRestantes > 1 ? 's payantes' : ' payante').' pour votre équipe : cochez moins de joueurs.'
                : 'Le maximum de licences payantes autorisé pour votre équipe est atteint.');

            return null;
        }

        $creees = collect();
        foreach (Joueur::whereIn('id', $choix)->where('equipe_id', $this->equipe->id)->orderBy('nom')->get() as $j) {
            if (($l = Licence::attribuer($this->equipe, $t, $j)) && $l->wasRecentlyCreated) {
                $creees->push($l);
            }
        }
        \App\Mail\LicencesEmises::envoyer(auth()->user(), $creees);
        $deja = Licence::where('tournoi_id', $t->id)->whereIn('joueur_id', $choix)->pluck('joueur_id')->all();
        $aPayer = array_values(array_diff($choix, $deja));
        $this->choix = [];
        $n = $creees->count();

        if (! $aPayer) {
            session()->flash('succes', $n.' licence'.($n > 1 ? 's attribuées' : ' attribuée').'.');

            return null;
        }
        if ($prix <= 0) {
            session()->flash('succes', ($n ? $n.' licence(s) attribuée(s). ' : '').'Les licences supplémentaires ne sont pas en vente : contactez Mondialito Sports.');

            return null;
        }

        $commande = CommandeLicence::forceCreate([
            'tournoi_id' => $t->id, 'equipe_id' => $this->equipe->id, 'user_id' => auth()->id(),
            'joueurs' => $aPayer, 'quantite' => count($aPayer), 'montant' => count($aPayer) * $prix, 'statut' => 'en_attente',
        ]);
        $p = $paiements->demander($commande, 'licence', $commande->montant, auth()->user());
        if ($n) {
            session()->flash('succes', $n.' licence(s) attribuée(s). Réglez maintenant les '.count($aPayer).' autres.');
        }

        return $this->redirectRoute('paiements.suivi', $p, navigate: true);
    }

    /** Achat direct pour un seul joueur (bouton « Acheter » de sa ligne). */
    public function acheterPour(int $joueurId, PaiementService $paiements)
    {
        $this->choix = [$joueurId];

        return $this->obtenir($paiements);
    }

    /** Une licence pour ce joueur : offerte s'il en reste, sinon prise dans la réserve achetée d'avance. */
    public function attribuer(int $joueurId): void
    {
        if (! $this->garde()) {
            return;
        }
        abort_unless($this->equipe->statut?->value === 'approuve', 403);
        $j = Joueur::where('equipe_id', $this->equipe->id)->actifs()->findOrFail($joueurId);
        $l = Licence::attribuer($this->equipe, $this->equipe->tournoi, $j);
        if (! $l) {
            $this->addError('choix', 'Plus de licence offerte ni en réserve : achetez des licences pour '.trim($j->prenom.' '.$j->nom).'.');

            return;
        }
        if ($l->wasRecentlyCreated) {
            \App\Mail\LicencesEmises::envoyer(auth()->user(), collect([$l]));
        }
        $this->choix = array_values(array_diff($this->choix, [$joueurId]));
        $this->dispatch('ms-annonce', message: 'Licence '.($l->est_gratuit ? 'offerte' : 'achetée').' attribuée à '.trim($j->prenom.' '.$j->nom).'.');
    }

    /** Joueurs cochés : licences offertes puis réserve ; ceux qui restent sans licence sont signalés (à acheter). */
    public function attribuerChoix(): void
    {
        if (! $this->garde()) {
            return;
        }
        abort_unless($this->equipe->statut?->value === 'approuve', 403);
        $t = $this->equipe->tournoi;
        $creees = collect();
        $sans = 0;
        foreach (Joueur::where('equipe_id', $this->equipe->id)->actifs()->whereIn('id', array_map('intval', $this->choix))->orderBy('nom')->get() as $j) {
            $l = Licence::attribuer($this->equipe, $t, $j);
            $l?->wasRecentlyCreated ? $creees->push($l) : ($l ? null : $sans++);
        }
        \App\Mail\LicencesEmises::envoyer(auth()->user(), $creees);
        $this->choix = $sans ? $this->joueurs()->where('etat', 'aucune')->pluck('id')->intersect($this->choix)->values()->all() : [];
        session()->flash('succes', $creees->count().' licence'.($creees->count() > 1 ? 's attribuées' : ' attribuée').'.'
            .($sans ? ' '.$sans.' joueur'.($sans > 1 ? 's restent' : ' reste').' sans licence : achetez-en pour '.($sans > 1 ? 'eux' : 'lui').'.' : ''));
    }

    /**
     * Achat de licences d'avance (même s'il reste des licences offertes) : elles vont dans la réserve de l'équipe
     * après le paiement, puis le président les attribue à ses joueurs d'un clic.
     */
    public function acheter(int $quantite, PaiementService $paiements)
    {
        if (! $this->garde()) {
            return null;
        }
        abort_unless($this->equipe->statut?->value === 'approuve', 403);
        $t = $this->equipe->tournoi;
        $prix = (int) $t->prix_licence;
        $max = min(50, Licence::payantesRestantes($this->equipe, $t) ?? 50);
        if ($prix <= 0) {
            $this->addError('achat', 'Les licences supplémentaires ne sont pas en vente pour ce tournoi.');

            return null;
        }
        if ($quantite < 1 || $quantite > $max) {
            $this->addError('achat', $max > 0 ? 'Choisissez entre 1 et '.$max.' licence'.($max > 1 ? 's' : '').'.' : 'Le maximum de licences payantes autorisé pour votre équipe est atteint.');

            return null;
        }
        $commande = CommandeLicence::forceCreate([
            'tournoi_id' => $t->id, 'equipe_id' => $this->equipe->id, 'user_id' => auth()->id(),
            'joueurs' => [], 'quantite' => $quantite, 'montant' => $quantite * $prix, 'statut' => 'en_attente',
        ]);

        return $this->redirectRoute('paiements.suivi', $paiements->demander($commande, 'licence', $commande->montant, auth()->user()), navigate: true);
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
            'reserve' => Licence::reserve($this->equipe, $t),
            'paiements' => Paiement::with('payable')->where('user_id', auth()->id())
                ->whereHasMorph('payable', [CommandeLicence::class], fn ($q) => $q->where('equipe_id', $this->equipe->id))->latest()->get(),
        ])->title('Licences de '.$this->equipe->nom.' | Mon espace');
    }
}
