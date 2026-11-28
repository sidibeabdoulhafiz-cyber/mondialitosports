<?php

namespace App\Services;

use App\Models\Paiement;
use App\Models\User;
use App\Models\Vote;
use App\Models\VoteCandidat;
use App\Models\VoteParticipation;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

/**
 * Votes : gratuit = une voix par compte (garantie par un index unique en base) ;
 * payant = voix achetées, comptées seulement après validation du paiement par un administrateur.
 */
class VoteService
{
    public function __construct(private PaiementService $paiements) {}

    /** @return VoteParticipation|Paiement  la participation (gratuit) ou le paiement à régler (payant) */
    public function voter(Vote $vote, VoteCandidat $candidat, User $user, int $voix = 1): VoteParticipation|Paiement
    {
        if (! $vote->estOuvert()) {
            throw ValidationException::withMessages(['vote' => $vote->etat() === 'a_venir' ? 'Le vote n’est pas encore ouvert.' : 'Le vote est clos.']);
        }
        abort_unless($candidat->vote_id === $vote->id, 404);

        if ($vote->estGratuit()) {
            $p = new VoteParticipation;
            $p->forceFill([
                'vote_id' => $vote->id, 'vote_candidat_id' => $candidat->id, 'user_id' => $user->id,
                'voix' => 1, 'statut' => 'comptee', 'cle_gratuite' => $vote->id.':'.$user->id,
            ]);
            try {
                $p->save();
            } catch (UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['vote' => 'Vous avez déjà voté. Une seule voix par compte.']);
            }

            return $p;
        }

        if ($voix < 1 || $voix > $vote->max_voix_par_achat) {
            throw ValidationException::withMessages(['voix' => 'Choisissez entre 1 et '.$vote->max_voix_par_achat.' voix.']);
        }

        $p = new VoteParticipation;
        $p->forceFill([
            'vote_id' => $vote->id, 'vote_candidat_id' => $candidat->id, 'user_id' => $user->id,
            'voix' => $voix, 'statut' => 'en_attente',
        ])->save();

        return $this->paiements->demander($p, 'vote', $voix * $vote->prix_voix, $user);
    }

    public function aDejaVote(Vote $vote, ?User $user): ?VoteParticipation
    {
        return $user && $vote->estGratuit()
            ? VoteParticipation::with('candidat')->where('cle_gratuite', $vote->id.':'.$user->id)->first()
            : null;
    }
}
