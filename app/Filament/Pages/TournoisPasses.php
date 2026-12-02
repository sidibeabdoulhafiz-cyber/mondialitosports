<?php

namespace App\Filament\Pages;

use App\Filament\Support\ChampImage;
use App\Filament\Support\ChampVille;
use App\Models\But;
use App\Models\Croisement;
use App\Models\Equipe;
use App\Models\Fixture;
use App\Models\Joueur;
use App\Models\Phase;
use App\Models\Poule;
use App\Models\Tournoi;
use App\Models\TypeTournoi;
use App\Services\ArchiveTournoi;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;
use UnitEnum;

/**
 * Tournois déjà joués avant la plateforme : on les saisit tels qu'ils se sont déroulés (poules, phases, matchs, scores,
 * buteurs), sans contrainte ni alerte, puis on les publie quand tout est prêt.
 */
class TournoisPasses extends Page
{
    protected string $view = 'filament.pages.tournois-passes';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static string|UnitEnum|null $navigationGroup = 'Compétition';

    protected static ?int $navigationSort = 9;

    protected static ?string $navigationLabel = 'Tournois passés';

    protected static ?string $title = 'Tournois passés (saisie)';

    protected ?string $subheading = '1. Créer le tournoi  2. Saisir les matchs (saisie rapide ou un par un)  3. Buteurs  4. Publier. Aucune alerte, aucun e-mail.';

    #[Url(as: 'tournoi')]
    public ?int $tournoiId = null;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->estAdmin();
    }

    public function tournoi(): ?Tournoi
    {
        return $this->tournoiId ? Tournoi::where('est_archive', true)->find($this->tournoiId) : null;
    }

    public function listeTournois(): array
    {
        return Tournoi::where('est_archive', true)->orderByDesc('date_debut')->get()
            ->mapWithKeys(fn ($t) => [$t->id => $t->nom.($t->statut?->value === 'brouillon' ? ' · non publié' : ' · publié')])->all();
    }

    private function service(): ArchiveTournoi
    {
        return app(ArchiveTournoi::class);
    }

    /** Phases proposées dans les formulaires : chaque poule, puis les tours du tableau final. */
    private function optionsPhases(): array
    {
        $o = [];
        foreach (Poule::where('tournoi_id', $this->tournoiId)->orderBy('nom')->get() as $p) {
            $o['p'.$p->id] = $p->nom;
        }
        $o['nouvelle_poule'] = '+ Nouvelle poule…';
        foreach (['barrage' => 'Barrages', 'seizieme_finale' => 'Seizièmes de finale', 'huitieme_finale' => 'Huitièmes de finale', 'quart_finale' => 'Quarts de finale',
            'demi_finale' => 'Demi-finales', 'troisieme_place' => 'Match pour la 3e place', 'finale' => 'Finale'] as $k => $l) {
            $o[$k] = $l;
        }

        return $o;
    }

    private function optionsEquipes(): array
    {
        return Equipe::where('tournoi_id', $this->tournoiId)->orderBy('nom')->pluck('nom', 'id')->all();
    }

    private function schemaMatch(): array
    {
        $equipe = fn (string $nom, string $label) => Select::make($nom)->label($label)->required()->searchable()
            ->options(fn () => $this->optionsEquipes())
            ->createOptionForm([TextInput::make('nom')->label('Nom de l’équipe')->required()->maxLength(120)])
            ->createOptionUsing(fn (array $data) => $this->service()->equipe($this->tournoi(), $data['nom'])->id);

        return [
            Grid::make(2)->schema([
                Select::make('phase')->label('Phase')->required()->options(fn () => $this->optionsPhases())->live(),
                TextInput::make('nouvelle_poule')->label('Nom de la poule')->placeholder('A')->visible(fn (Get $get) => $get('phase') === 'nouvelle_poule')->required(),
            ]),
            Grid::make(2)->schema([$equipe('equipe_domicile_id', 'Équipe 1'), $equipe('equipe_exterieur_id', 'Équipe 2')->different('equipe_domicile_id')]),
            Grid::make(4)->schema([
                TextInput::make('score_domicile')->label('Buts équipe 1')->numeric()->minValue(0)->required()->extraInputAttributes(['inputmode' => 'numeric']),
                TextInput::make('score_exterieur')->label('Buts équipe 2')->numeric()->minValue(0)->required()->extraInputAttributes(['inputmode' => 'numeric']),
                TextInput::make('tab_domicile')->label('Tirs au but 1')->numeric()->minValue(0)->helperText('Seulement en cas de nul'),
                TextInput::make('tab_exterieur')->label('Tirs au but 2')->numeric()->minValue(0),
            ]),
            Grid::make(2)->schema([
                DatePicker::make('jour')->label('Date')->native(false)->displayFormat('d/m/Y')
                    ->extraAlpineAttributes(['x-on:change' => "\$nextTick(() => \$el.closest('form')?.querySelector('[data-champ-heure] input')?.focus())"]),
                TimePicker::make('heure')->label('Heure')->seconds(false)->extraAttributes(['data-champ-heure' => true]),
            ]),
        ];
    }

    private function donneesMatch(array $data): array
    {
        $phase = $data['phase'];
        $poule = null;
        if ($phase === 'nouvelle_poule') {
            $poule = $this->service()->poule($this->tournoi(), $data['nouvelle_poule']);
        } elseif (str_starts_with($phase, 'p')) {
            $poule = Poule::where('tournoi_id', $this->tournoiId)->find((int) substr($phase, 1));
        }
        if ($poule) {
            foreach ([$data['equipe_domicile_id'], $data['equipe_exterieur_id']] as $id) {
                Equipe::where('tournoi_id', $this->tournoiId)->whereKey($id)->whereNull('poule_id')->update(['poule_id' => $poule->id]);
            }
        }

        return ['phase' => $poule ? 'groupes' : $phase, 'poule_id' => $poule?->id,
            'equipe_domicile_id' => (int) $data['equipe_domicile_id'], 'equipe_exterieur_id' => (int) $data['equipe_exterieur_id'],
            'score_domicile' => (int) $data['score_domicile'], 'score_exterieur' => (int) $data['score_exterieur'],
            'tab_domicile' => filled($data['tab_domicile'] ?? null) ? (int) $data['tab_domicile'] : null,
            'tab_exterieur' => filled($data['tab_exterieur'] ?? null) ? (int) $data['tab_exterieur'] : null,
            'date' => ! empty($data['jour']) ? $data['jour'].' '.($data['heure'] ?? '00:00') : null];
    }

    protected function getHeaderActions(): array
    {
        $sans = fn () => ! $this->tournoi();

        return [
            Action::make('nouveau')->label('Nouveau tournoi passé')->icon(Heroicon::OutlinedPlus)->color('primary')
                ->modalDescription('Le tournoi est créé en brouillon : rien n’est visible sur le site avant « Publier ce tournoi ».')
                ->schema([
                    TextInput::make('nom')->label('Nom du tournoi')->required()->maxLength(255)->placeholder('Mondialito Toumodi 2024'),
                    Grid::make(2)->schema([
                        DatePicker::make('date_debut')->label('Début')->required()->native(false)->displayFormat('d/m/Y')->live()
                            ->afterStateUpdated(fn ($state, Set $set, Get $get) => $get('date_fin') ? null : $set('date_fin', $state)),
                        DatePicker::make('date_fin')->label('Fin')->required()->native(false)->displayFormat('d/m/Y')->afterOrEqual('date_debut'),
                    ]),
                    ChampVille::make(),
                    Select::make('type_tournoi_id')->label('Discipline / format')->options(fn () => TypeTournoi::orderBy('nom')->pluck('nom', 'id')),
                    Select::make('format_competition')->label('Format')->options(['poules' => 'Poules puis phase finale', 'elimination' => 'Élimination directe (sans poules)'])->default('poules')->required(),
                    ChampImage::carre('logo', 'tournois'),
                    Textarea::make('description')->label('Bilan en quelques lignes (facultatif)')->rows(3),
                ])
                ->action(function (array $data) {
                    $t = $this->service()->creer($data);
                    $this->tournoiId = $t->id;
                    Notification::make()->success()->title('Tournoi créé en brouillon. Saisissez maintenant ses matchs.')->send();
                }),
            Action::make('saisieRapide')->label('Saisie rapide des matchs')->icon(Heroicon::OutlinedBolt)->color('gray')->disabled($sans)
                ->modalWidth('3xl')->modalSubmitActionLabel('Enregistrer les matchs')
                ->modalDescription('Une ligne par match, sous un titre de phase entre crochets. Les équipes inconnues sont créées. Ressaisir un match le met à jour.')
                ->schema([Textarea::make('texte')->label('Matchs')->required()->rows(16)->extraInputAttributes(['class' => 'font-mono'])
                    ->placeholder("[Poule A]\nLions 2-1 Aigles | 12/05/2025 16:00\nPanthères 0-0 Lions\n\n[Poule B]\nÉléphants 3-0 Buffles\n\n[Quarts de finale]\nLions 1-1 Éléphants (4-3 tab)\n\n[Demi-finales]\n…\n\n[3e place]\n…\n\n[Finale]\nLions 2-0 Panthères")])
                ->action(function (array $data) {
                    $r = $this->service()->importer($this->tournoi(), $data['texte']);
                    $n = Notification::make()->title($r['matchs'].' match(s) enregistré(s), '.$r['equipes'].' équipe(s) créée(s).');
                    $r['erreurs'] ? $n->warning()->persistent()->body(collect($r['erreurs'])->map(fn ($e, $l) => 'Ligne '.$l.' : '.$e)->implode("\n")) : $n->success();
                    $n->send();
                }),
            Action::make('ajouterMatch')->label('Ajouter un match')->icon(Heroicon::OutlinedPlusCircle)->color('gray')->disabled($sans)
                ->modalWidth('2xl')->schema(fn () => $this->schemaMatch())
                ->action(function (array $data) {
                    $this->service()->match($this->tournoi(), $this->donneesMatch($data));
                    $this->service()->finaliser($this->tournoi());
                    Notification::make()->success()->title('Match enregistré.')->send();
                }),
            Action::make('publier')->label(fn () => $this->tournoi()?->statut?->value === 'brouillon' ? 'Publier ce tournoi' : 'Recalculer (déjà publié)')
                ->icon(Heroicon::OutlinedGlobeAlt)->color('success')->disabled(fn () => ! $this->tournoi() || ! Fixture::where('tournoi_id', $this->tournoiId)->exists())
                ->requiresConfirmation()
                ->modalDescription('Le tournoi devient visible sur le site comme un tournoi terminé : poules, classements, tableau final, matchs, buteurs et statistiques. Aucune alerte et aucun e-mail ne sont envoyés.')
                ->action(function () {
                    $this->service()->publier($this->tournoi(), auth()->user());
                    Notification::make()->success()->title('Tournoi publié.')->body('Pour l’historique et le palmarès : Compétition → Palmarès → « Proposer depuis les résultats ».')->send();
                }),
        ];
    }

    public function evenementsAction(): Action
    {
        $equipesDuMatch = function (array $arguments) {
            $f = Fixture::with(['equipeDomicile', 'equipeExterieur'])->where('tournoi_id', $this->tournoiId)->find($arguments['match'] ?? 0);

            return $f ? [$f->equipe_domicile_id => $f->equipeDomicile?->nom, $f->equipe_exterieur_id => $f->equipeExterieur?->nom] : [];
        };

        return Action::make('evenements')->label('Buteurs et cartons')->size('sm')->link()->icon(Heroicon::OutlinedUserGroup)
            ->modalWidth('3xl')
            ->modalDescription('Nom du joueur tel qu’il était connu (« Koffi Yao ») : il est retrouvé dans l’équipe ou ajouté, et sa carrière est mise à jour. Minute facultative.')
            ->fillForm(function (array $arguments) {
                $f = Fixture::with(['buts.joueur', 'cartons.joueur'])->where('tournoi_id', $this->tournoiId)->find($arguments['match'] ?? 0);
                $nom = fn ($j) => trim(($j?->prenom ?? '').' '.($j?->nom ?? ''));

                return [
                    'buts' => $f?->buts->map(fn ($b) => ['equipe_id' => ($b->type?->value ?? $b->type) === 'csc'
                        ? ($b->equipe_id === $f->equipe_domicile_id ? $f->equipe_exterieur_id : $f->equipe_domicile_id) : $b->equipe_id,
                        'joueur' => $nom($b->joueur), 'minute' => $b->minute, 'type' => $b->type?->value ?? $b->type])->all() ?? [],
                    'cartons' => $f?->cartons->map(fn ($c) => ['equipe_id' => $c->equipe_id, 'joueur' => $nom($c->joueur), 'minute' => $c->minute, 'type' => $c->type?->value ?? $c->type])->all() ?? [],
                ];
            })
            ->schema(fn (array $arguments) => [
                Repeater::make('buts')->label('Buts')->defaultItems(0)->addActionLabel('Ajouter un but')
                    ->schema([Grid::make(4)->schema([
                        Select::make('equipe_id')->label('Pour l’équipe')->options($equipesDuMatch($arguments))->required(),
                        TextInput::make('joueur')->label('Buteur')->required()->datalist(fn () => Joueur::whereHas('equipe', fn ($q) => $q->where('tournoi_id', $this->tournoiId))
                            ->get()->map(fn ($j) => trim($j->prenom.' '.$j->nom))->unique()->values()->all()),
                        TextInput::make('minute')->label('Minute')->numeric()->minValue(1)->maxValue(150),
                        Select::make('type')->label('Type')->options(['normal' => 'Normal', 'penalty' => 'Penalty', 'csc' => 'Contre son camp'])->default('normal')->required()
                            ->helperText('Contre son camp : « Pour l’équipe » = celle qui profite du but.'),
                    ])]),
                Repeater::make('cartons')->label('Cartons')->defaultItems(0)->addActionLabel('Ajouter un carton')->collapsed(false)
                    ->schema([Grid::make(4)->schema([
                        Select::make('equipe_id')->label('Équipe')->options($equipesDuMatch($arguments))->required(),
                        TextInput::make('joueur')->label('Joueur')->required(),
                        TextInput::make('minute')->label('Minute')->numeric()->minValue(1)->maxValue(150),
                        Select::make('type')->label('Carton')->options(['jaune' => 'Jaune', 'jaune_rouge' => '2e jaune (rouge)', 'rouge' => 'Rouge'])->default('jaune')->required(),
                    ])]),
            ])
            ->action(function (array $data, array $arguments) {
                $f = Fixture::where('tournoi_id', $this->tournoiId)->findOrFail((int) $arguments['match']);
                $this->service()->evenements($f, $data['buts'] ?? [], $data['cartons'] ?? []);
                $pour = fn ($id) => collect($data['buts'] ?? [])->where('equipe_id', $id)->count();
                $ecart = $pour($f->equipe_domicile_id) !== (int) $f->score_domicile || $pour($f->equipe_exterieur_id) !== (int) $f->score_exterieur;
                $n = Notification::make()->title('Buteurs et cartons enregistrés.');
                $ecart ? $n->warning()->body('Le nombre de buts saisis ne correspond pas au score ('.$f->score_domicile.'-'.$f->score_exterieur.'). C’est permis si certains buteurs sont inconnus.') : $n->success();
                $n->send();
            });
    }

    public function modifierMatchAction(): Action
    {
        return Action::make('modifierMatch')->label('Modifier')->size('sm')->link()->icon(Heroicon::OutlinedPencilSquare)->modalWidth('2xl')
            ->fillForm(function (array $arguments) {
                $f = Fixture::where('tournoi_id', $this->tournoiId)->find($arguments['match'] ?? 0);
                $type = $f?->phase?->type?->value;

                return $f ? ['phase' => $type === 'groupes' && $f->poule_id ? 'p'.$f->poule_id : $type, 'equipe_domicile_id' => $f->equipe_domicile_id,
                    'equipe_exterieur_id' => $f->equipe_exterieur_id, 'score_domicile' => $f->score_domicile, 'score_exterieur' => $f->score_exterieur,
                    'tab_domicile' => $f->tab_domicile, 'tab_exterieur' => $f->tab_exterieur,
                    'jour' => $f->date_planifie?->toDateString(), 'heure' => $f->date_planifie?->format('H:i')] : [];
            })
            ->schema(fn () => $this->schemaMatch())
            ->action(function (array $data, array $arguments) {
                $this->service()->match($this->tournoi(), ['id' => (int) $arguments['match']] + $this->donneesMatch($data));
                $this->service()->finaliser($this->tournoi());
                Notification::make()->success()->title('Match modifié.')->send();
            });
    }

    public function supprimerMatchAction(): Action
    {
        return Action::make('supprimerMatch')->label('Supprimer')->size('sm')->link()->color('danger')->icon(Heroicon::OutlinedTrash)
            ->requiresConfirmation()->modalDescription('Le match, ses buts et ses cartons sont supprimés.')
            ->action(function (array $arguments) {
                $f = Fixture::where('tournoi_id', $this->tournoiId)->findOrFail((int) $arguments['match']);
                Croisement::where('fixture_id', $f->id)->delete();
                $f->buts()->delete();
                $f->cartons()->delete();
                $f->delete();
                $this->service()->finaliser($this->tournoi());
                Notification::make()->success()->title('Match supprimé.')->send();
            });
    }

    protected function getViewData(): array
    {
        $t = $this->tournoi();
        if (! $t) {
            return ['t' => null, 'phases' => collect(), 'stats' => []];
        }
        $phases = Phase::where('tournoi_id', $t->id)->orderBy('ordre')->get()->map(function ($p) use ($t) {
            $matchs = Fixture::with(['equipeDomicile', 'equipeExterieur', 'poule'])->withCount('buts')->where('tournoi_id', $t->id)->where('phase_id', $p->id)
                ->orderBy('poule_id')->orderBy('date_planifie')->orderBy('id')->get();

            return ['phase' => $p, 'groupes' => $matchs->groupBy(fn ($f) => $f->poule?->nom ?? $p->nom)];
        });

        return ['t' => $t, 'phases' => $phases, 'stats' => [
            'Équipes' => Equipe::where('tournoi_id', $t->id)->count(),
            'Poules' => Poule::where('tournoi_id', $t->id)->count(),
            'Matchs' => Fixture::where('tournoi_id', $t->id)->count(),
            'Buts saisis' => But::whereIn('fixture_id', Fixture::where('tournoi_id', $t->id)->select('id'))->count(),
        ]];
    }
}
