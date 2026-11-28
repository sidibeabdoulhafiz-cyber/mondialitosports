<?php

namespace App\Livewire\Votes;

use App\Models\Paiement;
use App\Models\Vote;
use App\Models\VoteCandidat;
use App\Services\VoteService;
use App\Support\Seo;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Page d'un vote : candidats, vote (gratuit ou payant), résultats, partage. */
#[Layout('layouts.public')]
class Fiche extends Component
{
    public Vote $vote;

    public ?int $choix = null;
    public int $voix = 1;

    public function mount(Vote $vote): void
    {
        abort_unless($vote->est_publie || auth()->user()?->estAdmin(), 404);
        $this->vote = $vote->load('tournoi');
    }

    public function choisir(int $id): void
    {
        $this->choix = $id;
        $this->voix = 1;
        $this->resetValidation();
    }

    public function voter(VoteService $votes)
    {
        $user = auth()->user();
        if (! $user) {
            session()->put('url.intended', route('votes.show', $this->vote));

            return $this->redirectRoute('login');
        }
        if (! $user->hasVerifiedEmail()) {
            return $this->redirectRoute('verification.notice');
        }

        $cle = 'vote:'.$user->id;
        abort_if(RateLimiter::tooManyAttempts($cle, 20), 429);
        RateLimiter::hit($cle, 300);

        $candidat = VoteCandidat::where('vote_id', $this->vote->id)->findOrFail($this->choix);
        $resultat = $votes->voter($this->vote, $candidat, $user, $this->voix);

        if ($resultat instanceof Paiement) {
            return $this->redirectRoute('paiements.suivi', $resultat, navigate: true);
        }
        $this->choix = null;
        session()->flash('succes', 'Merci ! Votre voix pour '.$candidat->nom.' est enregistrée.');
    }

    public function render(VoteService $votes)
    {
        $v = $this->vote;
        $candidats = $v->candidats()->get();
        $voirResultats = $v->resultats_publics || auth()->user()?->estAdmin();
        $totaux = $voirResultats ? $v->totaux() : [];
        $somme = array_sum($totaux);

        if ($voirResultats && $somme > 0) {
            $candidats = $candidats->sortByDesc(fn ($c) => $totaux[$c->id] ?? 0)->values();
        }

        Seo::page(
            ($v->description ? \Illuminate\Support\Str::limit(strip_tags($v->description), 110).' ' : '').'Votez en ligne'.($v->tournoi ? ' · '.$v->tournoi->nom : '').'.',
            $v->image ?: $candidats->firstWhere('photo')?->photo,   // aperçu du lien partagé (WhatsApp, Facebook)
        );

        return view('livewire.votes.fiche', [
            'candidats' => $candidats,
            'totaux' => $totaux,
            'somme' => $somme,
            'voirResultats' => $voirResultats,
            'dejaVote' => $votes->aDejaVote($v, auth()->user()),
            'etat' => $v->etat(),
        ])->title($v->titre.' | Votes Mondialito Sports');
    }
}
