<?php

namespace App\Services;

use App\Mail\RappelTirage as MailRappel;
use App\Models\Tournoi;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Rappel du tirage au sort par e-mail aux présidents des équipes inscrites (en attente ou approuvées).
 * Automatique la veille (commande tirage:rappels, chaque heure) ou envoyé à la main depuis l'administration.
 */
class RappelTirage
{
    /** @return array{envoyes: int, echecs: int} */
    public function envoyer(Tournoi $t): array
    {
        $r = ['envoyes' => 0, 'echecs' => 0];
        if (! $t->tirage_at) {
            return $r;
        }
        $ids = $t->equipes()->whereIn('statut', ['approuve', 'en_attente'])->whereNotNull('president_id')->pluck('president_id')->unique();
        foreach (User::whereIn('id', $ids)->whereNotNull('email')->get() as $p) {
            try {
                Mail::to($p)->send(new MailRappel($t, $p));
                $r['envoyes']++;
            } catch (\Throwable $e) {
                Log::warning('Rappel du tirage non envoyé à '.$p->email.' : '.$e->getMessage());
                $r['echecs']++;
            }
        }
        $t->forceFill(['tirage_rappel_envoye_at' => now()])->saveQuietly();

        return $r;
    }

    /** Tournois dont le tirage a lieu dans moins de 24 h et dont le rappel automatique n'est pas parti. */
    public function envoyerLesRappelsDuJour(): int
    {
        $n = 0;
        Tournoi::where('tirage_rappel_auto', true)->whereNull('tirage_rappel_envoye_at')
            ->whereBetween('tirage_at', [now(), now()->addDay()])->get()
            ->reject(fn (Tournoi $t) => $t->tirageFait())
            ->each(function (Tournoi $t) use (&$n) {
                $n += $this->envoyer($t)['envoyes'];
            });

        return $n;
    }
}
