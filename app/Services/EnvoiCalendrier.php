<?php

namespace App\Services;

use App\Mail\CalendrierPoules;
use App\Models\Poule;
use App\Models\Tournoi;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/** Envoie le calendrier des poules (PDF + image) aux présidents des équipes approuvées du tournoi. */
class EnvoiCalendrier
{
    public function __construct(private AfficheCalendrier $affiche) {}

    /** @return array{envoyes: int, echecs: int, sansAdresse: int} */
    public function envoyer(Tournoi $t, ?Poule $poule = null): array
    {
        $pdf = $this->affiche->pdf($t, $poule);
        $pages = $this->affiche->pages($t, $poule);
        $nom = $this->affiche->nomFichier($t, $poule);
        $resultat = ['envoyes' => 0, 'echecs' => 0, 'sansAdresse' => 0];
        if (! $pdf) {
            return $resultat;
        }
        $presidents = User::whereIn('id', $t->equipes()->where('statut', 'approuve')
            ->when($poule, fn ($q) => $q->where('poule_id', $poule->id))->whereNotNull('president_id')->pluck('president_id'))->get();

        foreach ($presidents as $p) {
            if (blank($p->email)) {
                $resultat['sansAdresse']++;

                continue;
            }
            try {
                Mail::to($p)->send(new CalendrierPoules($t, $p, $pdf, $nom, $pages[0] ?? null));
                $resultat['envoyes']++;
            } catch (\Throwable $e) {
                Log::warning('Calendrier non envoyé à '.$p->email.' : '.$e->getMessage());
                $resultat['echecs']++;
            }
        }

        return $resultat;
    }
}
