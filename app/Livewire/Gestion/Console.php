<?php

namespace App\Livewire\Gestion;

use App\Models\But;
use App\Models\Carton;
use App\Models\Fixture;
use App\Models\Joueur;
use App\Services\FeuilleMatchService;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Feuille de match au bord du terrain, pour le gestionnaire attitré (mission §7).
 * Une saisie s'ouvre (jeton unique créé par le serveur, non modifiable), puis s'enregistre une seule fois :
 * un double appui renvoie le même jeton et ne crée pas de second but.
 */
#[Layout('layouts.espace')]
class Console extends Component
{
    #[Locked]
    public int $fixtureId;

    /** Saisie en cours : type (but, carton, remplacement, incident, annuler, terminer, rapport) et ses champs. */
    public ?array $saisie = null;

    #[Locked]
    public ?string $jeton = null;

    public ?string $erreur = null;

    public function mount(Fixture $fixture): void
    {
        abort_unless(auth()->user()->can('gerer', $fixture), 403, 'Ce match ne vous est pas confié.');
        $this->fixtureId = $fixture->id;
    }

    private function match(): Fixture
    {
        $f = Fixture::with(['tournoi', 'poule', 'phase', 'equipeDomicile', 'equipeExterieur', 'feuilleMatch'])->findOrFail($this->fixtureId);
        abort_unless(auth()->user()->can('gerer', $f), 403, 'Ce match ne vous est plus confié.');

        return $f;
    }

    private function service(): FeuilleMatchService
    {
        return app(FeuilleMatchService::class);
    }

    public function ouvrir(string $type, ?int $joueur = null, ?int $cible = null): void
    {
        abort_unless(in_array($type, ['but', 'carton', 'remplacement', 'incident', 'annuler_but', 'annuler_carton', 'terminer', 'rapport'], true), 422);
        $this->erreur = null;
        $this->resetValidation();
        $this->jeton = (string) Str::uuid();
        $this->saisie = ['type' => $type, 'joueur' => $joueur, 'cible' => $cible, 'sorte' => $type === 'carton' ? 'jaune' : 'normal',
            'minute' => null, 'raison' => null, 'entrant' => null, 'details' => null, 'equipe' => null, 'motif' => null,
            'tab_domicile' => null, 'tab_exterieur' => null,
            'texte' => $type === 'rapport' ? $this->match()->feuilleMatch?->observations : null];
    }

    public function fermer(): void
    {
        $this->saisie = null;
        $this->jeton = null;
    }

    public function enregistrer(): void
    {
        if (! $this->saisie || ! $this->jeton) {
            return;   // déjà enregistrée (double appui)
        }
        $s = $this->saisie;
        $this->validate([
            'saisie.minute' => ['nullable', 'integer', 'min:0', 'max:130'],
            'saisie.raison' => ['nullable', 'string', 'max:120'],
            'saisie.details' => ['nullable', 'string', 'max:500'],
            'saisie.motif' => ['nullable', 'string', 'max:250'],
            'saisie.texte' => ['nullable', 'string', 'max:5000'],
            'saisie.tab_domicile' => ['nullable', 'integer', 'min:0', 'max:50'],
            'saisie.tab_exterieur' => ['nullable', 'integer', 'min:0', 'max:50'],
        ], [], ['saisie.minute' => 'minute']);
        $minute = filled($s['minute'] ?? null) ? (int) $s['minute'] : null;
        $m = $this->match();
        $svc = $this->service();
        try {
            match ($s['type']) {
                'but' => $svc->ajouterBut($m, (int) $s['joueur'], $minute, in_array($s['sorte'], ['normal', 'penalty', 'csc'], true) ? $s['sorte'] : 'normal', $this->jeton),
                'carton' => $svc->ajouterCarton($m, (int) $s['joueur'], $minute, in_array($s['sorte'], ['jaune', 'jaune_rouge', 'rouge'], true) ? $s['sorte'] : 'jaune', $s['raison'] ?: null, $this->jeton),
                'remplacement' => $svc->remplacement($m, (int) $s['joueur'], (int) $s['entrant'], $minute, $this->jeton),
                'incident' => $svc->incident($m, (string) $s['details'], $minute, filled($s['equipe']) ? (int) $s['equipe'] : null, $this->jeton),
                'annuler_but' => $svc->supprimerBut($m, (int) $s['cible'], $s['motif'] ?: null),
                'annuler_carton' => $svc->supprimerCarton($m, (int) $s['cible'], $s['motif'] ?: null),
                'terminer' => $this->terminer($m, $s),
                'rapport' => $svc->rapport($m, (string) $s['texte']),
            };
        } catch (ValidationException $e) {
            $this->erreur = collect($e->errors())->flatten()->first();

            return;
        }
        $this->fermer();
    }

    private function terminer(Fixture $m, array $s): void
    {
        $tab = $m->exigeVainqueur() && $m->estNul();
        if ($tab && ($s['tab_domicile'] === null || $s['tab_exterieur'] === null || (int) $s['tab_domicile'] === (int) $s['tab_exterieur'])) {
            throw ValidationException::withMessages(['tab' => 'Match nul à élimination directe : saisissez les tirs au but, sans égalité.']);
        }
        $this->service()->changerStatut($m, 'termine', extra: ['tab_domicile' => $tab ? (int) $s['tab_domicile'] : null, 'tab_exterieur' => $tab ? (int) $s['tab_exterieur'] : null]);
    }

    public function demarrer(): void
    {
        $this->agir(fn ($m) => in_array($m->statut?->value, ['planifie', 'reporte'], true) && $this->service()->changerStatut($m, 'encours'));
    }

    public function prendreLaMain(): void
    {
        $this->agir(fn ($m) => $this->service()->prendreLaMain($m, auth()->user()));
    }

    public function rendreLaMain(): void
    {
        $this->agir(fn ($m) => $this->service()->rendreLaMain($m, auth()->user()));
    }

    private function agir(callable $f): void
    {
        $this->erreur = null;
        try {
            $f($this->match());
        } catch (ValidationException $e) {
            $this->erreur = collect($e->errors())->flatten()->first();
        }
    }

    public function render()
    {
        $m = $this->match();
        $m->load(['buts.joueur', 'cartons.joueur']);
        $joueurs = fn ($e) => $e ? $e->joueurs()->where(fn ($q) => $q->where('est_actif', true)->orWhereNull('est_actif'))->orderBy('dorsard')->orderBy('nom')->get() : collect();
        $operateur = $this->service()->operateurActif($m);

        return view('livewire.gestion.console', [
            'm' => $m,
            'cotes' => array_values(array_filter([
                $m->equipeDomicile ? ['equipe' => $m->equipeDomicile, 'joueurs' => $joueurs($m->equipeDomicile)] : null,
                $m->equipeExterieur ? ['equipe' => $m->equipeExterieur, 'joueurs' => $joueurs($m->equipeExterieur)] : null,
            ])),
            'faits' => $m->buts->map(fn (But $b) => ['genre' => 'but', 'objet' => $b])
                ->concat($m->cartons->map(fn (Carton $c) => ['genre' => 'carton', 'objet' => $c]))
                ->sortBy(fn ($f) => [$f['objet']->minute ?? 999, $f['objet']->id])->values(),
            'journal' => $m->evenements()->with(['auteur', 'joueur', 'joueurEntrant'])->latest('id')->limit(30)->get(),
            'operateur' => $operateur,
            'autre' => $operateur && $operateur->id !== auth()->id() ? $operateur : null,
            'validee' => (bool) $m->feuilleMatch?->validated_at,
            'joueurSaisi' => ($this->saisie['joueur'] ?? null) ? Joueur::find($this->saisie['joueur']) : null,
        ])->title('Feuille · '.($m->equipeDomicile?->nom ?? '?').' – '.($m->equipeExterieur?->nom ?? '?'));
    }
}
