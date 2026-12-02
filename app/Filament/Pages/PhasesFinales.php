<?php

namespace App\Filament\Pages;

use App\Enums\SystemeCroisement;
use App\Enums\TypeCroisementEliminatoire;
use App\Filament\Resources\Fixtures\FixtureResource;
use App\Filament\Support\ChoixTournoi;
use App\Filament\Support\ProgrammationMatchs;
use App\Models\Croisement;
use App\Models\DecisionQualification;
use App\Models\Equipe;
use App\Models\Fixture;
use App\Models\JournalCompetition;
use App\Models\Phase;
use App\Models\Qualification;
use App\Models\Tirage;
use App\Models\Tournoi;
use App\Services\Competition\Moteur;
use App\Services\CroisementService;
use App\Services\EliminationDirecteService;
use App\Services\PhaseFinaleService;
use App\Services\QualificationService;
use App\Services\SystemesCroisement;
use App\Services\TableauPersonnalise;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use UnitEnum;

/** Phases finales : qualifiés, croisements, matchs de chaque tour, vainqueurs et tour suivant jusqu'au champion. */
class PhasesFinales extends Page
{
    use ChoixTournoi;

    protected string $view = 'filament.pages.phases-finales';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsPointingIn;

    protected static string|UnitEnum|null $navigationGroup = 'Compétition';

    protected static ?int $navigationSort = 7;

    protected static ?string $navigationLabel = 'Phases finales';

    protected static ?string $title = 'Phases finales';

    protected ?string $subheading = '1. Qualifiés  2. Croisements  3. Matchs de chaque tour  4. Vainqueurs et tour suivant, jusqu’au champion.';

    /** Équipes à égalité que l'administration doit départager, et nombre de places à leur donner. */
    public array $aDepartager = [];

    public int $placesADepartager = 1;

    public string $motifDepartage = '';

    /** Choix déjà faits (égalités, vainqueurs de barrages nuls), conservés pendant le calcul. */
    public array $choixQualif = [];

    public function getSubheading(): ?string
    {
        $t = $this->tournoiId ? $this->tournoi() : null;

        return match (true) {
            (bool) $t?->estParTours() => '1. Préparer le tirage du tour  2. Publier (e-mails aux présidents)  3. Programmer et jouer les matchs  4. Tour suivant, jusqu’au champion.',
            (bool) $t?->estElimination() => '1. Têtes de série  2. Tirer le tableau  3. Matchs de chaque tour  4. Tour suivant, jusqu’au champion.',
            default => $this->subheading,
        };
    }

    private function service(): PhaseFinaleService
    {
        return app(PhaseFinaleService::class);
    }

    private function chargerQualifies(): void
    {
        $r = (new QualificationService)->determinerQualifies($this->tournoi(), $this->choixQualif);
        if (! $r['success']) {
            if (($r['action'] ?? null) === 'admin_choisis') {
                $this->aDepartager = $r['candidats'] ?? [];
                $this->placesADepartager = (int) ($r['places'] ?? 1);
                $this->motifDepartage = (string) $r['message'];
                $this->mountAction('choisir4e');
            } else {
                Notification::make()->danger()->title($r['message'])->send();
            }

            return;
        }
        $this->choixQualif = [];
        Notification::make()->success()->title($r['message'])->send();
    }

    protected function getHeaderActions(): array
    {
        $sans = fn () => ! $this->tournoiId;
        $elim = fn () => (bool) $this->tournoi()?->estElimination();
        $ed = fn () => app(EliminationDirecteService::class);
        $tpt = fn () => (bool) $this->tournoi()?->estParTours();
        $moteur = fn () => app(Moteur::class);
        $essayer = function (callable $f) {
            try {
                return $f();
            } catch (ValidationException $e) {
                Notification::make()->danger()->title(collect($e->errors())->flatten()->first())->persistent()->send();

                return null;
            }
        };

        return [
            Action::make('preparerTour')->icon(Heroicon::OutlinedSparkles)->color('primary')
                ->label(fn () => $moteur()->brouillon($this->tournoi()) ? 'Refaire le brouillon' : 'Préparer le tirage du tour '.(($moteur()->dernierTour($this->tournoi())?->numero_tour ?? 0) + 1))
                ->visible(fn () => $tpt() && ! $this->tournoi()?->champion_id)
                ->requiresConfirmation()
                ->modalDescription('Le serveur tire au sort les confrontations entre les équipes encore en lice (le tour précédent est d’abord clôturé). C’est un brouillon : rien n’est publié avant votre validation.')
                ->action(function () use ($moteur, $essayer) {
                    if ($essayer(fn () => $moteur()->preparer($this->tournoi(), auth()->user()))) {
                        Notification::make()->success()->title('Brouillon prêt : vérifiez l’aperçu, puis publiez.')->send();
                    }
                }),
            Action::make('refaireTirage')->label('Refaire le tirage publié')->icon(Heroicon::OutlinedArrowUturnLeft)->color('gray')
                ->visible(fn () => $tpt() && ! $moteur()->brouillon($this->tournoi()) && Tirage::where('tournoi_id', $this->tournoiId)->where('statut', 'publie')->exists())
                ->modalDescription('Possible seulement si aucun match de ce tour n’a commencé. Le tirage actuel reste dans l’historique avec votre motif, visible par tous.')
                ->schema([TextInput::make('motif')->label('Motif (public)')->required()->minLength(5)->maxLength(250)])
                ->action(function (array $data) use ($essayer, $moteur) {
                    $dernier = Tirage::where('tournoi_id', $this->tournoiId)->where('statut', 'publie')->latest('numero_tour')->first();
                    if ($essayer(fn () => $moteur()->refaire($dernier, auth()->user(), $data['motif']))) {
                        Notification::make()->success()->title('Tirage annulé : un nouveau brouillon est prêt.')->send();
                    }
                }),
            Action::make('rouvrirTour')->label('Rouvrir le dernier tour')->icon(Heroicon::OutlinedLockOpen)->color('gray')
                ->visible(fn () => $tpt() && ($d = $moteur()->dernierTour($this->tournoi())) && $d->statut?->value === 'termine')
                ->modalDescription('À utiliser si un résultat a été corrigé après la clôture : les décisions du tour seront recalculées. Impossible une fois l’étape suivante publiée. Le motif est journalisé.')
                ->schema([TextInput::make('motif')->label('Motif')->required()->minLength(5)->maxLength(250)])
                ->action(function (array $data) use ($essayer, $moteur) {
                    if ($essayer(fn () => $moteur()->rouvrir($moteur()->dernierTour($this->tournoi()), auth()->user(), $data['motif']) ?? true)) {
                        Notification::make()->success()->title('Tour rouvert : corrigez les résultats, puis préparez le tirage suivant.')->send();
                    }
                }),
            Action::make('terminerTournoi')->label('Désigner le champion')->icon(Heroicon::OutlinedTrophy)->color('success')
                ->visible(fn () => $tpt() && ! $this->tournoi()?->champion_id && ($moteur()->dernierTour($this->tournoi())?->type?->value === 'finale'))
                ->requiresConfirmation()
                ->action(function () use ($essayer, $moteur) {
                    if ($c = $essayer(fn () => $moteur()->terminer($this->tournoi(), auth()->user()))) {
                        Notification::make()->success()->title('Champion : '.$c->nom.'.')->send();
                    }
                }),
            Action::make('tirerTableau')->label('Tirer le tableau')->icon(Heroicon::OutlinedSparkles)->color('primary')
                ->visible(fn () => $elim() && ! $tpt() && ! Croisement::where('tournoi_id', $this->tournoiId)->exists())
                ->requiresConfirmation()->modalHeading('Tirer le tableau à élimination directe')
                ->modalDescription(function () use ($ed) {
                    $p = $ed()->plan($ed()->equipes($this->tournoi())->count());

                    return $p['valide']
                        ? $p['equipes'].' équipes approuvées : tableau de '.$p['taille'].' places, premier tour : '.$p['premier_tour'].', '
                            .($p['exemptions'] ? $p['exemptions'].' tête(s) de série exemptée(s) du premier tour. ' : 'aucune exemption. ')
                            .'Le tirage est définitif dès le premier match ; il est publié sur le site.'
                        : 'Il faut entre 2 et 64 équipes approuvées ('.$p['equipes'].' aujourd’hui).';
                })
                ->action(function () use ($ed) {
                    try {
                        $r = $ed()->tirer($this->tournoi(), auth()->user());
                    } catch (ValidationException $e) {
                        Notification::make()->danger()->title(collect($e->errors())->flatten()->first())->send();

                        return;
                    }
                    Notification::make()->success()->title('Tableau tiré : '.$r['matchs'].' match(s) créé(s) pour « '.$r['phase']->nom.' ».')
                        ->body('Programmez leur date dans « Matchs et résultats ».')->send();
                }),
            Action::make('refaireTableau')->label('Refaire le tableau')->icon(Heroicon::OutlinedArrowUturnLeft)->color('gray')
                ->visible(fn () => $elim() && ! $tpt() && Croisement::where('tournoi_id', $this->tournoiId)->exists() && $ed()->peutRefaire($this->tournoi()))
                ->modalDescription('Possible tant qu’aucun match n’a commencé. Le tableau et ses matchs sont supprimés ; l’annulation et son motif restent tracés.')
                ->schema([TextInput::make('motif')->label('Motif')->required()->maxLength(250)])
                ->action(function (array $data) use ($ed) {
                    $ed()->annuler($this->tournoi(), auth()->user(), $data['motif']);
                    Notification::make()->success()->title('Tableau annulé : vous pouvez le tirer à nouveau.')->send();
                }),
            Action::make('qualifies')->label(fn () => Qualification::where('tournoi_id', $this->tournoiId)->exists() ? 'Actualiser les qualifiés' : 'Déterminer les qualifiés')
                ->icon(Heroicon::OutlinedCheckBadge)->disabled($sans)->hidden($elim)
                ->requiresConfirmation()
                ->modalDescription(fn () => 'Les qualifiés sont calculés à partir du classement actuel des poules. Système pour les places libres : '
                    .($this->tournoi()?->choix_derniere_equipe?->court() ?? 'meilleurs suivants').'.')
                ->action(function () {
                    $this->choixQualif = [];
                    $this->chargerQualifies();
                }),
            Action::make('croisements')->label('Générer les croisements')->icon(Heroicon::OutlinedSparkles)->color('primary')
                ->disabled(fn () => ! $this->tournoiId || ! Qualification::where('tournoi_id', $this->tournoiId)->exists())
                ->visible(fn () => ! $elim() && ! Croisement::where('tournoi_id', $this->tournoiId)->exists())
                ->modalWidth('2xl')->modalSubmitActionLabel('Générer')
                ->fillForm(fn () => ['type' => $this->tournoi()?->systeme_croisement?->value ?? 'rotation'])
                ->schema([
                    Radio::make('type')->label('Système d’affrontement')->required()->live()
                        ->options(collect(SystemeCroisement::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])->all())
                        ->descriptions(collect(SystemeCroisement::cases())->mapWithKeys(fn ($c) => [$c->value => $c->explication()])->all()),
                    Repeater::make('paires')->label('Duels')->visible(fn (Get $get) => $get('type') === 'libre')
                        ->schema([Grid::make(2)->schema([
                            Select::make('a')->label('Équipe 1')->options(fn () => $this->optionsQualifies())->required()->distinct()->searchable(),
                            Select::make('b')->label('Équipe 2')->options(fn () => $this->optionsQualifies())->required()->distinct()->different('a')->searchable(),
                        ])])->addActionLabel('Ajouter un duel')->minItems(1)->defaultItems(1),
                ])
                ->action(function (array $data) {
                    $systeme = SystemeCroisement::from($data['type']);
                    $t = $this->tournoi();
                    // Libre : les duels saisis ; sinon les duels calculés selon la règle du système choisi
                    $paires = match ($systeme) {
                        SystemeCroisement::Libre => collect($data['paires'] ?? [])->map(fn ($p) => [(int) $p['a'], (int) $p['b']])->all(),
                        SystemeCroisement::Personnalise => TableauPersonnalise::duelsReels($t, app(SystemesCroisement::class)->places($t)),
                        default => app(SystemesCroisement::class)->paires($systeme, app(SystemesCroisement::class)->places($t)),
                    };
                    if ($systeme === SystemeCroisement::Personnalise) {
                        $erreurs = TableauPersonnalise::erreurs(TableauPersonnalise::config($t));
                        $manque = collect($paires)->flatten()->contains(null);
                        if ($erreurs || ! $paires || $manque) {
                            Notification::make()->danger()->title('Tableau défini incomplet')->persistent()
                                ->body($erreurs ? implode(' ', $erreurs) : ($paires ? 'Une place du tableau (« 1A », « 2B »…) ne correspond à aucune équipe qualifiée. Vérifiez les qualifiés et le tableau dans la fiche du tournoi.' : 'Définissez le tableau dans la fiche du tournoi (section Format sportif).'))->send();

                            return;
                        }
                    }
                    $t->update(['systeme_croisement' => $systeme]);
                    $type = match ($systeme) {
                        SystemeCroisement::Personnalise => TypeCroisementEliminatoire::Libre,
                        SystemeCroisement::Tirage => TypeCroisementEliminatoire::Tirage,
                        SystemeCroisement::Classement => TypeCroisementEliminatoire::Classement,
                        SystemeCroisement::Rotation => TypeCroisementEliminatoire::Poule,
                        default => TypeCroisementEliminatoire::Libre,
                    };
                    $r = (new CroisementService)->genererCroisements($t, $type, $paires, $systeme !== SystemeCroisement::Libre);
                    $estPerso = $systeme === SystemeCroisement::Personnalise;
                    if (! ($r['success'] ?? false)) {
                        Notification::make()->danger()->title($r['titre'] ?? 'Erreur')->body($r['message'] ?? '')->send();

                        return;
                    }
                    if ($phase = $this->service()->dernierePhase($this->tournoi())) {
                        $this->service()->creerMatchs($phase);
                        // Brouillon : rien n'est visible sur le site avant « Publier le tableau final »
                        $phase->update(['regles' => array_merge((array) $phase->regles, ['brouillon' => true])]);
                        Fixture::where('phase_id', $phase->id)->update(['est_publie' => false]);
                    }
                    Notification::make()->success()->title('Croisements préparés en brouillon')
                        ->body('Vérifiez le tableau ci-dessous, puis cliquez sur « Publier le tableau final » (ou « Supprimer ce brouillon »).')->send();
                }),
            Action::make('tourSuivant')->label('Tour suivant')->icon(Heroicon::OutlinedArrowPath)->color('success')
                ->visible(fn () => ! $tpt() && Croisement::where('tournoi_id', $this->tournoiId)->exists())
                ->requiresConfirmation()->modalDescription('Les vainqueurs du dernier tour sont appariés dans l’ordre du tableau (1-2, 3-4…). Après la finale, le champion est enregistré.')
                ->action(function () {
                    if ($phase = $this->service()->dernierePhase($this->tournoi())) {
                        $this->service()->determinerVainqueurs($phase);
                    }
                    [$ok, $message] = $this->service()->genererTourSuivant($this->tournoi());
                    Notification::make()->{$ok ? 'success' : 'warning'}()->title($message)->send();
                }),
            Action::make('supprimer')->label('Supprimer la phase finale')->icon(Heroicon::OutlinedTrash)->color('danger')->outlined()
                ->visible(fn () => ! $elim() && Croisement::where('tournoi_id', $this->tournoiId)->exists())
                ->requiresConfirmation()->modalDescription('Les tours éliminatoires, leurs croisements et leurs matchs sont supprimés. La phase de groupes est conservée.')
                ->action(function () {
                    DB::transaction(function () {
                        $phases = Phase::where('tournoi_id', $this->tournoiId)->where('type', '!=', 'groupes')->pluck('id');
                        Croisement::where('tournoi_id', $this->tournoiId)->delete();
                        Fixture::whereIn('phase_id', $phases)->delete();
                        Phase::whereIn('id', $phases)->delete();
                    });
                    Notification::make()->success()->title('Phase finale supprimée.')->send();
                }),
        ];
    }

    /** Bouton affiché dans la boîte du brouillon (et non en haut de page). */
    public function publierTirageAction(): Action
    {
        $moteur = fn () => app(Moteur::class);
        $tpt = fn () => (bool) $this->tournoi()?->estParTours();
        $elim = fn () => (bool) $this->tournoi()?->estElimination();
        $essayer = function (callable $f) {
            try {
                return $f();
            } catch (ValidationException $e) {
                Notification::make()->danger()->title(collect($e->errors())->flatten()->first())->persistent()->send();

                return null;
            }
        };

        return Action::make('publierTirage')->label('Publier le tirage')->icon(Heroicon::OutlinedMegaphone)->color('success')
            ->visible(fn () => $tpt() && $moteur()->brouillon($this->tournoi()))
            ->requiresConfirmation()->modalHeading('Publier le tirage ?')
            ->modalDescription('Les matchs sont créés, le tirage est publié sur le site et chaque président reçoit sa rencontre par e-mail. Ensuite, il ne pourra être refait qu’avec un motif public, avant le premier match.')
            ->action(function () use ($moteur, $essayer) {
                if ($p = $essayer(fn () => $moteur()->publier($moteur()->brouillon($this->tournoi()), auth()->user()))) {
                    Notification::make()->success()->title($p->nom.' publié.')->body('Programmez les matchs (date, heure, terrain) ci-dessous.')->send();
                }
            })->size('sm');
    }

    /** Bouton affiché dans la boîte du brouillon (et non en haut de page). */
    public function supprimerBrouillonTirageAction(): Action
    {
        $moteur = fn () => app(Moteur::class);
        $tpt = fn () => (bool) $this->tournoi()?->estParTours();
        $elim = fn () => (bool) $this->tournoi()?->estElimination();
        $essayer = function (callable $f) {
            try {
                return $f();
            } catch (ValidationException $e) {
                Notification::make()->danger()->title(collect($e->errors())->flatten()->first())->persistent()->send();

                return null;
            }
        };

        return Action::make('supprimerBrouillonTirage')->label('Supprimer le brouillon')->icon(Heroicon::OutlinedTrash)->color('danger')->outlined()
            ->visible(fn () => $tpt() && $moteur()->brouillon($this->tournoi()))
            ->requiresConfirmation()->modalDescription('Le tirage préparé (non publié) est abandonné : aucun match n’est créé, rien n’apparaît sur le site. Il reste dans le journal.')
            ->action(function () {
                $b = app(Moteur::class)->brouillon($this->tournoi());
                $b?->forceFill(['statut' => 'abandonne'])->save();
                JournalCompetition::create(['tournoi_id' => $this->tournoiId, 'user_id' => auth()->id(), 'action' => 'brouillon_supprime',
                    'details' => 'Brouillon du tirage du tour '.$b?->numero_tour.' supprimé avant publication.']);
                Notification::make()->success()->title('Brouillon supprimé.')->send();
            })->size('sm');
    }

    /** Bouton affiché dans la boîte du brouillon (et non en haut de page). */
    public function publierTableauAction(): Action
    {
        $moteur = fn () => app(Moteur::class);
        $tpt = fn () => (bool) $this->tournoi()?->estParTours();
        $elim = fn () => (bool) $this->tournoi()?->estElimination();
        $essayer = function (callable $f) {
            try {
                return $f();
            } catch (ValidationException $e) {
                Notification::make()->danger()->title(collect($e->errors())->flatten()->first())->persistent()->send();

                return null;
            }
        };

        return Action::make('publierTableau')->label('Publier le tableau final')->icon(Heroicon::OutlinedMegaphone)->color('success')
            ->visible(fn () => ! $elim() && $this->phaseBrouillon())
            ->requiresConfirmation()->modalDescription('Les affiches et leurs matchs deviennent visibles sur le site (Phase finale, Matchs).')
            ->action(function () {
                $p = $this->phaseBrouillon();
                $p->update(['regles' => Arr::except((array) $p->regles, 'brouillon')]);
                Fixture::where('phase_id', $p->id)->update(['est_publie' => true]);
                Notification::make()->success()->title('Tableau final publié.')->body('Programmez la date des matchs dans « Matchs et résultats ».')->send();
            })->size('sm');
    }

    /** Bouton affiché dans la boîte du brouillon (et non en haut de page). */
    public function supprimerBrouillonTableauAction(): Action
    {
        $moteur = fn () => app(Moteur::class);
        $tpt = fn () => (bool) $this->tournoi()?->estParTours();
        $elim = fn () => (bool) $this->tournoi()?->estElimination();
        $essayer = function (callable $f) {
            try {
                return $f();
            } catch (ValidationException $e) {
                Notification::make()->danger()->title(collect($e->errors())->flatten()->first())->persistent()->send();

                return null;
            }
        };

        return Action::make('supprimerBrouillonTableau')->label('Supprimer ce brouillon')->icon(Heroicon::OutlinedTrash)->color('danger')->outlined()
            ->visible(fn () => ! $elim() && $this->phaseBrouillon())
            ->requiresConfirmation()->modalDescription('Ce tour non publié, ses duels et ses matchs sont supprimés. Personne ne les a vus. Vous pourrez générer à nouveau les croisements.')
            ->action(function () {
                $p = $this->phaseBrouillon();
                DB::transaction(function () use ($p) {
                    Croisement::where('phase_id', $p->id)->delete();
                    Fixture::where('phase_id', $p->id)->delete();
                    $p->delete();
                });
                Notification::make()->success()->title('Brouillon supprimé.')->send();
            })->size('sm');
    }

    /** Tour du tableau final préparé mais pas encore publié (mode poules). */
    public function phaseBrouillon(): ?Phase
    {
        return $this->tournoiId ? Phase::where('tournoi_id', $this->tournoiId)->where('type', '!=', 'groupes')->get()
            ->first(fn ($p) => ($p->regles['brouillon'] ?? false)) : null;
    }

    /** Noms des équipes qualifiées par place (« 1A » => « Lions »), pour le dessin du tableau défini. */
    public function nomsParPlace(Tournoi $t): array
    {
        $places = app(SystemesCroisement::class)->places($t);
        $noms = Equipe::whereIn('id', array_column($places, 'id'))->pluck('nom', 'id');
        $codes = [];
        foreach ($places as $p) {
            $codes[$p['rang'].chr(65 + $p['ordrePoule'])] = $noms[$p['id']] ?? null;
        }
        // Repêchés « R1 »… : ceux que duelsReels place sur ces codes
        foreach (TableauPersonnalise::duels(TableauPersonnalise::config($t)['premier']) as $i => $d) {
            $reels = TableauPersonnalise::duelsReels($t, $places)[$i] ?? [];
            foreach ($d as $k => $code) {
                if (str_starts_with($code, 'R') && ($reels[$k] ?? null)) {
                    $codes[$code] = $noms[$reels[$k]] ?? null;
                }
            }
        }

        return array_filter($codes);
    }

    private function optionsQualifies(): array
    {
        return Qualification::where('tournoi_id', $this->tournoiId)->with('equipe')->get()->pluck('equipe.nom', 'equipe_id')->all();
    }

    /** Égalité parfaite (ou barrage nul) : l'administration choisit exactement le nombre d'équipes demandé. */
    public function choisir4eAction(): Action
    {
        $options = fn () => collect($this->aDepartager)->mapWithKeys(fn ($e) => [$e['equipe_id'] => ($e['equipe_nom'] ?? 'Équipe')
            .(($e['poule']['nom'] ?? '') !== '' ? ' ('.$e['poule']['nom'].', '.($e['points'] ?? 0).' pts)' : '')])->all();

        return Action::make('choisir4e')->modalHeading('Départager les équipes')
            ->modalDescription(fn () => $this->motifDepartage)
            ->schema(fn () => [$this->placesADepartager === 1
                ? Radio::make('equipes')->label('Équipe qualifiée')->required()->options($options)
                : CheckboxList::make('equipes')->label('Équipes qualifiées ('.$this->placesADepartager.' à cocher)')->required()->options($options)
                    ->minItems($this->placesADepartager)->maxItems($this->placesADepartager)])
            ->action(function (array $data) {
                $choisies = array_map('intval', (array) $data['equipes']);
                $this->choixQualif = array_values(array_unique([...$this->choixQualif, ...$choisies]));
                $this->aDepartager = [];
                $this->chargerQualifies();
            });
    }

    public function vainqueurAction(): Action
    {
        return Action::make('vainqueur')->label('Désigner le vainqueur')->size('sm')->link()
            ->modalWidth('sm')->modalDescription('En cas d’égalité (tirs au but) ou pour corriger.')
            ->schema(fn (array $arguments) => [Radio::make('equipe')->label('Vainqueur')->required()->options(function () use ($arguments) {
                $c = Croisement::with(['equipe1', 'equipe2'])->find($arguments['duel'] ?? 0);

                return $c ? [$c->equipe1_id => $c->equipe1?->nom, $c->equipe2_id => $c->equipe2?->nom] : [];
            })])
            ->action(function (array $data, array $arguments) {
                $c = Croisement::where('tournoi_id', $this->tournoiId)->findOrFail((int) $arguments['duel']);
                $this->service()->designerVainqueur($c, (int) $data['equipe']);
                Notification::make()->success()->title('Vainqueur enregistré.')->send();
            });
    }

    /** Programmation en masse des matchs d'un tour : date, heure du premier match, intervalle, terrains. */
    public function programmerAction(): Action
    {
        $matchs = fn (array $arguments) => Fixture::where('phase_id', (int) ($arguments['phase'] ?? 0))->where('tournoi_id', $this->tournoiId)
            ->whereNotIn('statut', ['encours', 'termine'])->orderBy('id')->get();

        return Action::make('programmer')->label('Programmer les matchs')->size('sm')->icon(Heroicon::OutlinedCalendarDays)->color('gray')
            ->modalWidth('2xl')->modalSubmitActionLabel('Programmer')
            ->schema(fn (array $arguments) => ProgrammationMatchs::champs($matchs($arguments)))
            ->action(function (array $data, array $arguments) use ($matchs) {
                $n = ProgrammationMatchs::appliquer($matchs($arguments), $data);
                Notification::make()->success()->title($n.' match(s) programmé(s).')->body(! empty($data['prevenir']) ? 'Les présidents ont reçu leur programme par e-mail.' : null)->send();
            });
    }

    public function creerMatchsAction(): Action
    {
        return Action::make('creerMatchs')->label('Créer les matchs de ce tour')->size('sm')->icon(Heroicon::OutlinedCalendarDays)
            ->action(function (array $arguments) {
                $phase = Phase::where('tournoi_id', $this->tournoiId)->findOrFail((int) $arguments['phase']);
                $n = $this->service()->creerMatchs($phase);
                Notification::make()->success()->title($n.' match(s) créé(s).')->send();
            });
    }

    protected function getViewData(): array
    {
        if (! $this->tournoiId) {
            return ['qualifies' => collect(), 'phases' => collect(), 'champion' => null, 'barrages' => collect(), 'systeme' => null, 'elimination' => false, 'plan' => null, 'tirage' => null,
                'tpt' => false, 'brouillon' => null, 'decisions' => collect(), 'journal' => collect(), 'planPrevu' => [], 'classementFinal' => collect()];
        }
        $t = $this->tournoi();
        foreach (Phase::where('tournoi_id', $t->id)->where('type', '!=', 'groupes')->get() as $p) {
            $this->service()->determinerVainqueurs($p);   // vainqueurs à jour d'après les scores
        }

        return [
            'qualifies' => Qualification::where('tournoi_id', $t->id)->with(['equipe', 'poule'])->get()->sortBy(fn ($q) => [$q->poule?->nom, $q->rang])->groupBy(fn ($q) => $q->poule?->nom ?? '-'),
            'phases' => Phase::where('tournoi_id', $t->id)->where('type', '!=', 'groupes')->orderBy('ordre')
                ->with(['croisements' => fn ($q) => $q->orderBy('position_croisement')->with(['equipe1', 'equipe2', 'gagnant', 'fixture'])])->get(),
            'champion' => $t->champion,
            'barrages' => (new QualificationService)->matchsBarrage($t),
            'systeme' => $t->choix_derniere_equipe,
            'urlMatch' => fn ($f) => FixtureResource::getUrl('feuille', ['record' => $f]),
            'elimination' => $t->estElimination(),
            'plan' => $t->estElimination() ? app(EliminationDirecteService::class)->plan(app(EliminationDirecteService::class)->equipes($t)->count()) : null,
            'tirage' => $t->tirage_tableau,
            'tpt' => $t->estParTours(),
            'brouillon' => app(Moteur::class)->brouillon($t),
            'decisions' => DecisionQualification::with('equipe')->where('tournoi_id', $t->id)->get()->groupBy('phase_id'),
            'journal' => JournalCompetition::with('auteur')->where('tournoi_id', $t->id)->latest('id')->limit(30)->get(),
            'planPrevu' => $t->estParTours()
                ? Moteur::plan($t, ($nb = app(EliminationDirecteService::class)->equipes($t)->count()) >= 2 ? $nb : max(2, (int) $t->max_equipe)) : [],
            'classementFinal' => $t->champion_id && $t->estParTours() ? app(Moteur::class)->classementFinal($t) : collect(),
        ];
    }
}
