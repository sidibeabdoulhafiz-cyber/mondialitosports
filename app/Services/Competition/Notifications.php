<?php

namespace App\Services\Competition;

use App\Mail\ProgrammeEquipe;
use App\Models\Croisement;
use App\Models\EmailJournal;
use App\Models\Equipe;
use App\Models\Fixture;
use App\Models\Phase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;

/**
 * Prévient les présidents par e-mail : leur(s) rencontre(s) du tour (adversaire, date, heure, terrain s'ils sont
 * connus), ou leur exemption et sa raison. Un échec d'envoi est noté dans le journal des e-mails, sans bloquer.
 */
class Notifications
{
    /** @return array{envoyes: int, echecs: int} */
    public function programme(Phase $phase, string $contexte): array
    {
        $equipes = Equipe::with('userPresident')->whereIn('id', Croisement::where('phase_id', $phase->id)->get()
            ->flatMap(fn ($c) => [$c->equipe1_id, $c->equipe2_id])->filter()->unique())->get();

        return $this->envoyer($equipes, $phase, $contexte);
    }

    /** Programme d'une sélection de matchs (après programmation en masse ou individuelle). */
    public function matchs(Collection $fixtures, string $contexte): array
    {
        $r = ['envoyes' => 0, 'echecs' => 0];
        $ids = $fixtures->flatMap(fn ($f) => [$f->equipe_domicile_id, $f->equipe_exterieur_id])->filter()->unique();
        foreach (Equipe::with('userPresident')->whereIn('id', $ids)->get() as $e) {
            $siens = $fixtures->filter(fn ($f) => in_array($e->id, [$f->equipe_domicile_id, $f->equipe_exterieur_id]))->values();
            $this->un($e, $siens, null, $contexte, $r);
        }

        return $r;
    }

    private function envoyer(Collection $equipes, Phase $phase, string $contexte): array
    {
        $r = ['envoyes' => 0, 'echecs' => 0];
        $matchs = Fixture::with(['equipeDomicile', 'equipeExterieur'])->where('phase_id', $phase->id)->get();
        $exemptions = \App\Models\DecisionQualification::where('phase_id', $phase->id)->where('decision', 'exemptee')->pluck('explication', 'equipe_id');
        foreach ($equipes as $e) {
            $siens = $matchs->filter(fn ($f) => in_array($e->id, [$f->equipe_domicile_id, $f->equipe_exterieur_id]))->values();
            $this->un($e, $siens, $exemptions[$e->id] ?? null, $contexte, $r, $phase);
        }

        return $r;
    }

    private function un(Equipe $e, Collection $matchs, ?string $exemption, string $contexte, array &$r, ?Phase $phase = null): void
    {
        $p = $e->userPresident;
        if (! $p?->email) {
            return;
        }
        $mail = new ProgrammeEquipe($e, $matchs, $contexte, $exemption, $phase);
        try {
            Mail::to($p)->send($mail);
            $r['envoyes']++;
        } catch (\Throwable $ex) {
            report($ex);
            EmailJournal::echec($p->email, $contexte, 'ProgrammeEquipe', $ex);
            $r['echecs']++;
        }
    }
}
