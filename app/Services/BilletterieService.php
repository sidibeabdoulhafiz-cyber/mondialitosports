<?php

namespace App\Services;

use App\Models\CommandeBillet;
use App\Models\OffreBillet;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Billetterie : la commande bloque les places, le paiement suit la logique Wave + justificatif.
 * Les billets (QR codes) ne sont émis qu'après validation par un administrateur (ou tout de suite si l'entrée est gratuite).
 */
class BilletterieService
{
    /** Commandes en attente de paiement au plus, par personne et par offre. */
    public const MAX_EN_ATTENTE = 3;

    public function __construct(private PaiementService $paiements) {}

    /** @param  string|array<int, string>  $titulaires  un nom par billet (ou un seul nom pour tous) */
    public function commander(OffreBillet $offre, User $user, int $quantite, string|array $titulaires): CommandeBillet
    {
        $noms = array_map(fn ($n) => trim(preg_replace('/\s+/', ' ', (string) $n)), (array) $titulaires);
        $noms = array_slice(array_pad($noms, $quantite, $noms[0] ?? ''), 0, max(1, $quantite));
        foreach ($noms as $i => $n) {
            if (mb_strlen($n) < 3 || mb_strlen($n) > 120) {
                throw ValidationException::withMessages(["titulaires.$i" => 'Indiquez le nom complet de la personne pour ce billet.']);
            }
        }
        $titulaire = $noms[0];

        $commande = DB::transaction(function () use ($offre, $user, $quantite, $titulaire, $noms) {
            $o = OffreBillet::whereKey($offre->id)->lockForUpdate()->firstOrFail();

            if (! $o->est_active || ($o->vente_fin_at && $o->vente_fin_at->isPast())) {
                throw ValidationException::withMessages(['quantite' => 'La vente de ces billets est terminée.']);
            }
            if ($quantite < 1 || $quantite > $o->max_par_commande) {
                throw ValidationException::withMessages(['quantite' => 'Vous pouvez prendre de 1 à '.$o->max_par_commande.' billets par commande.']);
            }
            $restantes = $o->placesRestantes();
            if ($restantes !== null && $quantite > $restantes) {
                throw ValidationException::withMessages(['quantite' => $restantes === 0 ? 'Il ne reste plus de place.' : 'Il ne reste que '.$restantes.' place'.($restantes > 1 ? 's' : '').'.']);
            }
            // Plusieurs commandes possibles (d'autres places, pour d'autres personnes), mais au plus 3 en attente de paiement
            // à la fois par offre : on ne bloque pas les places de tout un stade pour rien.
            if (CommandeBillet::where('offre_billet_id', $o->id)->where('user_id', $user->id)->where('statut', 'en_attente')->reservantes()->count() >= self::MAX_EN_ATTENTE) {
                throw ValidationException::withMessages(['quantite' => 'Vous avez déjà '.self::MAX_EN_ATTENTE.' commandes en attente de paiement pour ces billets : payez-en une (ou annulez-la) dans « Mon espace », puis recommencez.']);
            }

            $c = new CommandeBillet;
            $c->forceFill([
                'offre_billet_id' => $o->id,
                'user_id' => $user->id,
                'quantite' => $quantite,
                'montant' => $o->prix * $quantite,
                'titulaire' => $titulaire,
                'titulaires' => $noms,
                'statut' => 'en_attente',
            ])->save();

            return $c;
        });

        if ($commande->montant === 0) {
            $commande->emettreBillets();     // entrée gratuite : billets tout de suite
        } else {
            $this->paiements->demander($commande, 'ticket', $commande->montant, $user);
        }

        return $commande->fresh();
    }

    /**
     * Contrôle à l'entrée : un billet ne passe qu'une fois (verrou en base, même si deux agents scannent en même temps).
     *
     * @return array{0: bool, 1: string} [accepté, message]
     */
    public function valider(Ticket $ticket, User $agent): array
    {
        abort_unless($agent->peutControler(), 403);

        return DB::transaction(function () use ($ticket, $agent) {
            $t = Ticket::whereKey($ticket->id)->lockForUpdate()->firstOrFail();

            if ($t->statut === 'annule') {
                return [false, 'Billet annulé : entrée refusée.'];
            }
            if ($t->statut === 'utilise') {
                return [false, 'Billet déjà utilisé le '.$t->utilise_at?->translatedFormat('j M à H\hi').'.'];
            }
            $t->forceFill(['statut' => 'utilise', 'utilise_at' => now(), 'controle_par' => $agent->id])->save();

            return [true, 'Entrée validée pour '.$t->titulaire.'.'];
        });
    }
}
