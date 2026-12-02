<?php

namespace App\Filament\Pages;

use App\Filament\Support\ChoixTournoi;
use App\Models\Equipe;
use App\Models\Fixture;
use App\Models\Phase;
use App\Models\Poule;
use App\Services\ClassementService;
use App\Services\GenerateurMatchsService;
use App\Services\TiragePouleService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/** Poules et tirage : créer les poules, répartir les équipes (tirage ou à la main), générer les matchs. */
class Poules extends Page
{
    use ChoixTournoi;

    protected string $view = 'filament.pages.poules';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static string|UnitEnum|null $navigationGroup = 'Compétition';

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Poules et tirage';

    protected static ?string $title = 'Poules et tirage';

    protected ?string $subheading = 'Créez les poules, faites le tirage au sort (ou placez les équipes à la main), puis générez tous les matchs de poule en une fois.';

    private function phaseGroupes(): Phase
    {
        return Phase::firstOrCreate(
            ['tournoi_id' => $this->tournoiId, 'type' => 'groupes'],
            ['nom' => 'Phase de groupes', 'ordre' => 1, 'statut' => 'en_attente'],
        );
    }

    public function mount(): void
    {
        $this->actualiserClassements();
    }

    public function updatedTournoiId(): void
    {
        \App\Support\TournoiCourant::definir((int) $this->tournoiId);
        $this->actualiserClassements();
    }

    /** Classements recalculés avec les scores déjà saisis dès qu'un tournoi est choisi (édition passée comprise). */
    private function actualiserClassements(): void
    {
        $t = $this->tournoi();
        if (! $t || $t->estElimination()) {
            return;
        }
        $t->est_archive ? app(\App\Services\ArchiveTournoi::class)->finaliser($t) : $this->recalculer();
    }

    private function recalculer(): void
    {
        foreach (Poule::where('tournoi_id', $this->tournoiId)->get() as $p) {
            (new ClassementService)->recalculer($p);
        }
    }

    private function matchsDejaJoues(): bool
    {
        return Fixture::where('tournoi_id', $this->tournoiId)->whereNotNull('poule_id')->whereIn('statut', ['encours', 'termine'])->exists();
    }

    protected function getHeaderActions(): array
    {
        // Pas de tournoi choisi, ou tournoi à élimination directe (pas de poules : le tableau se tire dans « Phases finales »)
        $sansTournoi = fn () => ! $this->tournoiId || (bool) $this->tournoi()?->estElimination();

        return [
            Action::make('creerPoules')->label('Créer les poules')->icon(Heroicon::OutlinedPlus)->color('gray')->disabled($sansTournoi)
                ->modalWidth('sm')
                ->fillForm(function () {
                    $t = $this->tournoi();

                    return ['nombre' => $t ? max(1, (int) ceil($t->max_equipe / max(1, $t->max_equipe_poule))) : 4];
                })
                ->schema([TextInput::make('nombre')->label('Nombre de poules à ajouter')->numeric()->minValue(1)->maxValue(16)->required()
                    ->helperText('Nommées automatiquement Poule A, Poule B…')])
                ->action(function (array $data) {
                    $phase = $this->phaseGroupes();
                    $existantes = Poule::where('tournoi_id', $this->tournoiId)->pluck('nom')->all();
                    $ajoutees = 0;
                    foreach (range('A', 'Z') as $lettre) {
                        if ($ajoutees >= (int) $data['nombre']) {
                            break;
                        }
                        if (! in_array('Poule '.$lettre, $existantes, true)) {
                            Poule::create(['tournoi_id' => $this->tournoiId, 'phase_id' => $phase->id, 'nom' => 'Poule '.$lettre]);
                            $ajoutees++;
                        }
                    }
                    Notification::make()->success()->title($ajoutees.' poule(s) créée(s).')->send();
                }),
Action::make('rappelTirage')->label('Envoyer le rappel du tirage')->icon('heroicon-o-envelope')->color('gray')
                ->visible(fn () => $this->tournoiId && \App\Models\Tournoi::find($this->tournoiId)?->tirageAVenir())
                ->requiresConfirmation()->modalHeading('Envoyer le rappel du tirage au sort')
                ->modalDescription(fn () => 'Un e-mail part tout de suite à chaque président d’équipe inscrite, avec la date, l’heure et le lieu du tirage.')
                ->modalSubmitActionLabel('Envoyer')
                ->action(function () {
                    $r = app(\App\Services\RappelTirage::class)->envoyer(\App\Models\Tournoi::findOrFail($this->tournoiId));
                    \Filament\Notifications\Notification::make()->{$r['envoyes'] ? 'success' : 'warning'}()
                        ->title($r['envoyes'] ? 'Rappel envoyé à '.$r['envoyes'].' président(s).' : 'Aucun président à prévenir pour ce tournoi.')->send();
                }),
            Action::make('tirage')->label('Tirage au sort')->icon(Heroicon::OutlinedSparkles)->color('primary')->disabled($sansTournoi)
                ->requiresConfirmation()->modalHeading('Tirage au sort des poules')
                ->modalDescription('Toutes les équipes inscrites sont réparties au hasard dans les poules existantes (les placements actuels sont remplacés).')
                ->action(function () {
                    if ($this->matchsDejaJoues()) {
                        Notification::make()->danger()->title('Des matchs de poule ont déjà été joués : le tirage ne peut plus être refait.')->send();

                        return;
                    }
                    if (! Poule::where('tournoi_id', $this->tournoiId)->exists()) {
                        Notification::make()->warning()->title('Créez d’abord les poules.')->send();

                        return;
                    }
                    (new TiragePouleService)->tirerAleatoire($this->tournoi());
                    $this->recalculer();
                    Notification::make()->success()->title('Tirage effectué.')->send();
                }),
            Action::make('generer')->label('Générer les matchs')->icon(Heroicon::OutlinedCalendarDays)->color('success')->disabled($sansTournoi)
                ->requiresConfirmation()->modalHeading('Générer les matchs de poule')
                ->modalDescription('Chaque équipe rencontre une fois toutes les équipes de sa poule. Les matchs de poule déjà créés (non joués) sont remplacés. Vous fixerez ensuite dates et terrains dans « Matchs et résultats ».')
                ->action(function () {
                    if ($this->matchsDejaJoues()) {
                        Notification::make()->danger()->title('Des matchs de poule ont déjà été joués : la génération est bloquée pour ne pas effacer de résultats.')->send();

                        return;
                    }
                    $r = (new GenerateurMatchsService)->genererMatchs((int) $this->tournoiId);
                    $this->recalculer();
                    Notification::make()->{$r['success'] ? 'success' : 'danger'}()->title($r['message'])->send();
                }),
            \Filament\Actions\ActionGroup::make([
                Action::make('calendrierPdf')->label('Télécharger en PDF')->icon(Heroicon::OutlinedDocumentArrowDown)
                    ->url(fn () => $this->tournoiId ? route('tournois.calendrier.pdf', [\App\Models\Tournoi::find($this->tournoiId), 'telecharger' => 1]) : null, shouldOpenInNewTab: true),
                Action::make('calendrierImage')->label('Voir l’image')->icon(Heroicon::OutlinedPhoto)
                    ->url(fn () => $this->tournoiId ? route('tournois.calendrier.image', \App\Models\Tournoi::find($this->tournoiId)) : null, shouldOpenInNewTab: true),
                Action::make('calendrierEnvoyer')->label('Envoyer aux présidents')->icon(Heroicon::OutlinedEnvelope)
                    ->requiresConfirmation()->modalHeading('Envoyer le calendrier des poules')
                    ->modalDescription(fn () => 'Chaque président d’une équipe approuvée reçoit par e-mail le calendrier en PDF et en image ('
                        .\App\Models\Equipe::where('tournoi_id', $this->tournoiId)->where('statut', 'approuve')->whereNotNull('president_id')->count().' équipe(s)).')
                    ->modalSubmitActionLabel('Envoyer')
                    ->action(function () {
                        $r = app(\App\Services\EnvoiCalendrier::class)->envoyer(\App\Models\Tournoi::findOrFail($this->tournoiId));
                        Notification::make()->{$r['envoyes'] ? 'success' : 'warning'}()
                            ->title($r['envoyes'] ? 'Calendrier envoyé à '.$r['envoyes'].' président(s).' : 'Aucun e-mail envoyé.')
                            ->body(collect([$r['echecs'] ? $r['echecs'].' envoi(s) en échec.' : null, $r['sansAdresse'] ? $r['sansAdresse'].' président(s) sans adresse e-mail.' : null])->filter()->implode(' ') ?: null)
                            ->send();
                    }),
            ])->label('Calendrier des poules')->icon(Heroicon::OutlinedCalendar)->button()->color('gray')
                ->visible(fn () => $this->tournoiId && \App\Models\Fixture::where('tournoi_id', $this->tournoiId)->whereNotNull('poule_id')->exists()),
            Action::make('vider')->label('Vider les poules')->icon(Heroicon::OutlinedArrowPath)->color('gray')->disabled($sansTournoi)
                ->requiresConfirmation()->modalDescription('Les équipes sont retirées des poules (les poules restent).')
                ->action(function () {
                    if ($this->matchsDejaJoues()) {
                        Notification::make()->danger()->title('Des matchs de poule ont déjà été joués.')->send();

                        return;
                    }
                    Equipe::where('tournoi_id', $this->tournoiId)->update(['poule_id' => null]);
                    $this->recalculer();
                    Notification::make()->success()->title('Poules vidées.')->send();
                }),
        ];
    }

    public function placerAction(): Action
    {
        return Action::make('placer')->label('Ajouter une équipe')->icon(Heroicon::OutlinedPlus)->size('sm')->link()
            ->disabled(fn (array $arguments) => ($max = (int) \App\Models\Tournoi::find($this->tournoiId)?->max_equipe_poule) > 0
                && Equipe::where('poule_id', (int) ($arguments['poule'] ?? 0))->count() >= $max)
            ->tooltip(fn (array $arguments) => Equipe::where('poule_id', (int) ($arguments['poule'] ?? 0))->count() >= (int) \App\Models\Tournoi::find($this->tournoiId)?->max_equipe_poule ? 'Poule complète selon le règlement' : null)
            ->modalWidth('sm')
            ->schema(fn (array $arguments) => [
                Select::make('equipe_id')->label('Équipe')->required()->searchable()
                    ->options(Equipe::where('tournoi_id', $this->tournoiId)->where('statut', 'approuve')->whereNull('poule_id')->orderBy('nom')->pluck('nom', 'id')),
            ])
            ->action(function (array $data, array $arguments) {
                // Passe par le modèle : une poule ne dépasse jamais le nombre d'équipes du règlement
                $e = Equipe::where('tournoi_id', $this->tournoiId)->findOrFail($data['equipe_id']);
                try {
                    $e->update(['poule_id' => (int) $arguments['poule']]);
                } catch (\Illuminate\Validation\ValidationException $ex) {
                    Notification::make()->danger()->title(collect($ex->errors())->flatten()->first())->send();

                    return;
                }
                $this->recalculer();
            });
    }

    public function retirerAction(): Action
    {
        return Action::make('retirer')->label('Retirer de la poule')->icon(Heroicon::OutlinedXMark)->iconButton()->size('sm')->color('gray')
            ->action(function (array $arguments) {
                Equipe::where('tournoi_id', $this->tournoiId)->whereKey((int) $arguments['equipe'])->update(['poule_id' => null]);
                $this->recalculer();
            });
    }

    public function supprimerPouleAction(): Action
    {
        return Action::make('supprimerPoule')->label('Supprimer la poule')->icon(Heroicon::OutlinedTrash)->iconButton()->size('sm')->color('danger')
            ->requiresConfirmation()->modalDescription('Les équipes de cette poule redeviennent « sans poule ».')
            ->action(function (array $arguments) {
                $p = Poule::where('tournoi_id', $this->tournoiId)->findOrFail((int) $arguments['poule']);
                if (Fixture::where('poule_id', $p->id)->exists()) {
                    Notification::make()->danger()->title('Cette poule a des matchs : supprimez-les d’abord.')->send();

                    return;
                }
                Equipe::where('poule_id', $p->id)->update(['poule_id' => null]);
                $p->delete();
            });
    }

    protected function getViewData(): array
    {
        if (! $this->tournoiId) {
            return ['poules' => collect(), 'sansPoule' => collect(), 'stats' => null, 'qualifiees' => []];
        }

        return [
            'poules' => Poule::where('tournoi_id', $this->tournoiId)->with(['equipes' => fn ($q) => $q->orderBy('nom'), 'classements'])->withCount('fixtures')->orderBy('nom')->get()
                // Équipes dans l'ordre du classement (calculé avec les scores), avec leur ligne de classement
                ->each(fn ($p) => $p->setRelation('equipes', $p->equipes->each(fn ($e) => $e->setAttribute('ligne', $p->classements->firstWhere('equipe_id', $e->id)))
                    ->sortBy(fn ($e) => [$e->ligne?->rang ?? 99, $e->nom])->values())),
            'qualifiees' => \App\Models\Qualification::where('tournoi_id', $this->tournoiId)->pluck('equipe_id')->all(),
            'sansPoule' => Equipe::where('tournoi_id', $this->tournoiId)->where('statut', 'approuve')->whereNull('poule_id')->orderBy('nom')->get(),
            'stats' => [
                'inscrites' => Equipe::where('tournoi_id', $this->tournoiId)->where('statut', 'approuve')->count(),
                'matchs' => Fixture::where('tournoi_id', $this->tournoiId)->whereNotNull('poule_id')->count(),
            ],
        ];
    }
}
