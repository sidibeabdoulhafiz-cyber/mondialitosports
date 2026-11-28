<?php

namespace App\Livewire\Admin\Tournois;

use App\Models\Equipe;
use App\Models\Fixture;
use App\Models\Tournoi;
use App\Support\TournoiCourant;
use Flux\Flux;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Tableau de bord d'un tournoi : où en est-il, que reste-t-il à faire, et un accès direct à chaque outil
 * (déjà réglé sur ce tournoi). Ouvrir cette page fait de ce tournoi le « tournoi en cours de gestion ».
 */
#[Layout('layouts::app')]
class DetailTournoi extends Component
{
    public Tournoi $tournoi;

    #[Url(as: 'onglet', except: 'apercu')]
    public string $ongletActif = 'apercu';

    public function mount(Tournoi $tournoi): void
    {
        $this->tournoi = $tournoi;
        TournoiCourant::definir($tournoi->id);
    }

    public function changerOnglet(string $onglet): void
    {
        $this->ongletActif = in_array($onglet, ['apercu', 'equipes', 'matchs', 'classement'], true) ? $onglet : 'apercu';
    }

    public function changerStatut(string $statut): void
    {
        abort_unless(in_array($statut, ['brouillon', 'ouvert', 'en_cours', 'termine'], true), 422);
        $this->tournoi->changerStatut($statut);
        Flux::toast(variant: 'success', text: match ($statut) {
            'ouvert' => 'Inscriptions ouvertes : le tournoi est visible sur le site.',
            'en_cours' => 'Le tournoi a démarré.',
            'termine' => 'Tournoi terminé.',
            default => 'Le tournoi est repassé en brouillon (invisible sur le site).',
        });
    }

    public function mettreEnAvant(): void
    {
        if ($this->tournoi->statut->value === 'brouillon') {
            Flux::toast(variant: 'danger', text: 'Ouvrez d’abord le tournoi : un brouillon n’est pas visible sur le site.');

            return;
        }
        DB::transaction(function () {
            Tournoi::where('mis_en_avant', true)->update(['mis_en_avant' => false]);
            $this->tournoi->update(['mis_en_avant' => true]);
        });
        Flux::toast(variant: 'success', text: 'C’est maintenant le tournoi actif du site.');
    }

    public function decider(int $equipeId, string $statut): void
    {
        abort_unless(in_array($statut, ['approuve', 'rejete'], true), 422);
        $e = Equipe::where('tournoi_id', $this->tournoi->id)->findOrFail($equipeId);
        $e->changerStatut($statut);
        Flux::toast(variant: $statut === 'approuve' ? 'success' : 'warning', text: $e->nom.($statut === 'approuve' ? ' est inscrite.' : ' est refusée.'));
    }

    public function modifier(): void
    {
        $this->dispatch('ouvrir-modal-edit', id: $this->tournoi->id);
    }

    #[On('tournoi-cree-ou-modifier')]
    public function rafraichir(): void
    {
        $this->tournoi->refresh();
    }

    /** Les étapes d'un tournoi, avec leur état et l'outil à ouvrir. */
    private function etapes(array $c): array
    {
        $s = $this->tournoi->statut->value;
        $q = ['tournoi' => $this->tournoi->id];

        $etapes = [
            [
                'titre' => 'Paramétrage',
                'detail' => $s === 'brouillon' ? 'Brouillon : invisible sur le site.' : 'Publié sur le site.',
                'fait' => $s !== 'brouillon',
                'action' => $s === 'brouillon' ? ['Ouvrir les inscriptions', 'statut:ouvert'] : null,
            ],
            [
                'titre' => 'Inscriptions',
                'detail' => $c['approuvees'].' équipe'.($c['approuvees'] > 1 ? 's' : '').' sur '.$this->tournoi->max_equipe
                    .($c['en_attente'] ? ' · '.$c['en_attente'].' à valider' : ''),
                'fait' => $c['approuvees'] >= 2 && $c['en_attente'] === 0 && $s !== 'ouvert',
                'action' => $c['en_attente'] ? ['Valider les inscriptions', 'onglet:equipes'] : ($s === 'ouvert' && $c['approuvees'] >= 2 ? ['Démarrer le tournoi', 'statut:en_cours'] : null),
            ],
            [
                'titre' => 'Poules et tirage',
                'detail' => $c['poules'] ? $c['poules'].' poule'.($c['poules'] > 1 ? 's' : '').($c['sans_poule'] ? ' · '.$c['sans_poule'].' équipe'.($c['sans_poule'] > 1 ? 's' : '').' sans poule' : ' · toutes les équipes placées') : 'Aucune poule',
                'fait' => $c['poules'] > 0 && $c['sans_poule'] === 0,
                'action' => ['Ouvrir les poules', route('admin.poule.index', $q)],
            ],
            [
                'titre' => 'Matchs de poule',
                'detail' => $c['matchs_poule'] ? $c['joues_poule'].' joué'.($c['joues_poule'] > 1 ? 's' : '').' sur '.$c['matchs_poule'] : 'Pas encore générés',
                'fait' => $c['matchs_poule'] > 0 && $c['joues_poule'] === $c['matchs_poule'],
                'action' => $c['matchs_poule'] ? ['Saisir les résultats', route('admin.matchs.index', $q)] : ['Générer les matchs', route('admin.poule.index', $q)],
            ],
            [
                'titre' => 'Phase finale',
                'detail' => $c['matchs_finale'] ? $c['joues_finale'].' joué'.($c['joues_finale'] > 1 ? 's' : '').' sur '.$c['matchs_finale'] : ($c['croisements'] ? 'Croisements prêts' : 'Après les poules'),
                'fait' => $s === 'termine' || ($c['matchs_finale'] > 0 && $c['joues_finale'] === $c['matchs_finale']),
                'action' => ['Ouvrir les phases finales', route('admin.phases.index', $q)],
            ],
            [
                'titre' => 'Clôture',
                'detail' => $s === 'termine' ? 'Tournoi terminé.' : 'Quand la finale est jouée.',
                'fait' => $s === 'termine',
                'action' => $s === 'en_cours' ? ['Terminer le tournoi', 'statut:termine'] : null,
            ],
        ];

        // L'étape en cours = la première qui n'est pas faite
        $enCours = collect($etapes)->search(fn ($e) => ! $e['fait']);
        foreach ($etapes as $i => &$e) {
            $e['etat'] = $e['fait'] ? 'fait' : ($i === $enCours ? 'en_cours' : 'a_venir');
        }

        return $etapes;
    }

    public function render()
    {
        $t = $this->tournoi;
        $groupes = fn ($q) => $q->whereHas('phase', fn ($p) => $p->where('type', 'groupes'));
        $finale = fn ($q) => $q->whereHas('phase', fn ($p) => $p->where('type', '!=', 'groupes'));

        $c = [
            'approuvees' => $t->equipes()->where('statut', 'approuve')->count(),
            'en_attente' => $t->equipes()->where('statut', 'en_attente')->count(),
            'poules' => $t->poules()->count(),
            'sans_poule' => $t->equipes()->where('statut', 'approuve')->whereNull('poule_id')->count(),
            'matchs_poule' => $groupes($t->fixtures())->count(),
            'joues_poule' => $groupes($t->fixtures())->where('statut', 'termine')->count(),
            'matchs_finale' => $finale($t->fixtures())->count(),
            'joues_finale' => $finale($t->fixtures())->where('statut', 'termine')->count(),
            'croisements' => $t->croisements()->count(),
        ];

        $donnees = ['c' => $c, 'etapes' => $this->etapes($c)];

        if ($this->ongletActif === 'apercu') {
            $donnees['aSaisir'] = Fixture::with(['equipeDomicile', 'equipeExterieur', 'poule', 'phase'])
                ->where('tournoi_id', $t->id)->whereIn('statut', ['planifie', 'encours'])
                ->where('date_planifie', '<', now()->subHours(2))->orderBy('date_planifie')->limit(5)->get();
            $donnees['prochains'] = Fixture::with(['equipeDomicile', 'equipeExterieur', 'poule', 'phase'])
                ->where('tournoi_id', $t->id)->whereIn('statut', ['planifie', 'encours'])
                ->where('date_planifie', '>=', now()->subHours(2))->orderBy('date_planifie')->limit(5)->get();
            $donnees['attente'] = $t->equipes()->with(['userPresident', 'paiements'])->where('statut', 'en_attente')->latest()->limit(5)->get();
        }
        if ($this->ongletActif === 'equipes') {
            $donnees['equipes'] = $t->equipes()->with(['ville', 'userPresident', 'poule', 'paiements'])->withCount('joueurs')
                ->orderByRaw("case statut when 'en_attente' then 0 when 'approuve' then 1 else 2 end")->orderBy('nom')->get();
        }
        if ($this->ongletActif === 'matchs') {
            $donnees['parPhase'] = $t->fixtures()->with(['equipeDomicile', 'equipeExterieur', 'poule', 'phase'])
                ->orderBy('date_planifie')->get()->groupBy(fn ($f) => $f->phase?->nom ?? 'Sans phase');
        }
        if ($this->ongletActif === 'classement') {
            $donnees['classements'] = $t->classements()->with(['equipe', 'poule'])->orderBy('poule_id')->orderBy('rang')->get()->groupBy('poule_id');
        }

        return view('livewire.admin.tournois.detail-tournoi', $donnees)->title($t->nom);
    }
}
