<?php

namespace App\Filament\Resources\Fixtures\Pages;

use App\Filament\Support\ChampImage;
use App\Enums\StatutFixture;
use App\Filament\Resources\Fixtures\FixtureResource;
use App\Models\Fixture;
use App\Models\Joueur;
use App\Services\FeuilleMatchService;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Feuille de match : un bouton par joueur pour un but ou un carton (minute facultative), score recalculé,
 * statut du match, image. Pensée pour le bord du terrain (téléphone).
 * Tout passe par FeuilleMatchService : une saisie = un identifiant unique (pas de doublon au double clic),
 * un seul opérateur à la fois, journal complet, validation officielle puis corrections motivées.
 */
class FeuilleMatch extends Page
{
    use InteractsWithRecord;

    protected static string $resource = FixtureResource::class;

    protected string $view = 'filament.matchs.feuille-match';

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
    }

    /** Transitions possibles : action => statuts de départ. */
    private const DEPUIS = [
        'demarrer' => ['planifie', 'reporte'],
        'terminer' => ['planifie', 'encours'],
        'rouvrir' => ['termine'],
    ];

    public function getTitle(): string|Htmlable
    {
        return 'Feuille de match';
    }

    public function getSubheading(): string|Htmlable|null
    {
        $f = $this->getMatch();

        return trim(($f->tournoi?->nom ?? '').' · '.($f->poule?->nom ?? $f->phase?->nom ?? '').' · '.($f->date_planifie?->translatedFormat('l j F à H\hi') ?? 'date à fixer').($f->terrain ? ' · '.$f->terrain : ''));
    }

    public function getMatch(): Fixture
    {
        return $this->record->loadMissing(['tournoi', 'phase', 'poule', 'equipeDomicile', 'equipeExterieur']);
    }

    protected function service(): FeuilleMatchService
    {
        return app(FeuilleMatchService::class);
    }

    protected function getHeaderActions(): array
    {
        $statut = fn (string $nom, string $libelle, string $valeur, Heroicon $icone, string $couleur, ?string $confirmer = null) => Action::make($nom)
            ->label($libelle)->icon($icone)->color($couleur)
            ->visible(fn () => in_array($this->record->statut?->value, self::DEPUIS[$nom], true))
            ->requiresConfirmation($confirmer !== null)->modalDescription($confirmer)
            ->schema(fn () => $nom === 'rouvrir' && $this->service()->feuilleValidee($this->record)
                ? [TextInput::make('motif')->label('Motif de la réouverture')->required()->maxLength(250)] : [])
            ->action(function (array $data) use ($valeur) {
                if (! $this->essayer(fn () => $this->service()->changerStatut($this->record, $valeur, motif: $data['motif'] ?? 'Réouverture pour correction'))) {
                    return;
                }
                Notification::make()->success()->title('Match '.mb_strtolower(StatutFixture::from($valeur)->label()).'.')->send();
            });

        // Match du tableau final ou barrage terminé sur un nul : les tirs au but désignent le vainqueur
        $tab = fn () => $this->record->exigeVainqueur() && $this->record->estNul();
        $champsTab = fn () => [
            \Filament\Schemas\Components\Grid::make(2)->schema([
                TextInput::make('tab_domicile')->label('Tirs au but : '.($this->record->equipeDomicile?->nom ?? 'domicile'))
                    ->numeric()->integer()->minValue(0)->maxValue(50)->required(),
                TextInput::make('tab_exterieur')->label('Tirs au but : '.($this->record->equipeExterieur?->nom ?? 'extérieur'))
                    ->numeric()->integer()->minValue(0)->maxValue(50)->required()->different('tab_domicile')
                    ->validationMessages(['different' => 'Il faut un vainqueur : les tirs au but ne peuvent pas être à égalité.']),
            ]),
        ];

        return [
            Action::make('main')->label(fn () => $this->libelleMain())->icon(Heroicon::OutlinedHandRaised)->color('gray')
                ->visible(fn () => ! $this->service()->feuilleValidee($this->record))
                ->requiresConfirmation(fn () => $this->autreOperateur() !== null)
                ->modalDescription(fn () => $this->autreOperateur() ? $this->autreOperateur()->name.' tient la feuille. La reprendre empêchera ses prochaines saisies.' : null)
                ->action(function () {
                    $op = $this->service()->operateurActif($this->record);
                    if ($op && $op->id === auth()->id()) {
                        $this->service()->rendreLaMain($this->record, auth()->user());
                        Notification::make()->success()->title('Main rendue : un autre opérateur peut saisir.')->send();

                        return;
                    }
                    if ($this->essayer(fn () => $this->service()->prendreLaMain($this->record, auth()->user(), transfert: true))) {
                        Notification::make()->success()->title('Vous avez la main sur la feuille.')->send();
                    }
                }),
            Action::make('valider')->label('Valider la feuille')->icon(Heroicon::OutlinedCheckBadge)->color('success')
                ->visible(fn () => $this->record->statut?->value === 'termine' && ! $this->service()->feuilleValidee($this->record))
                ->modalDescription('Validation officielle : le résultat est arrêté. Toute correction ensuite exigera un motif et restera tracée.')
                ->fillForm(fn () => ['rapport' => $this->record->feuilleMatch?->observations])
                ->schema([Textarea::make('rapport')->label('Rapport / observations (facultatif)')->rows(4)->maxLength(5000)])
                ->action(function (array $data) {
                    if ($this->essayer(fn () => $this->service()->valider($this->record, auth()->user(), $data['rapport'] ?? null))) {
                        Notification::make()->success()->title('Feuille validée.')->send();
                    }
                }),
            Action::make('remplacement')->label('Remplacement')->icon(Heroicon::OutlinedArrowsRightLeft)->color('gray')
                ->visible(fn () => in_array($this->record->statut?->value, ['encours', 'termine'], true) && ! $this->service()->feuilleValidee($this->record))
                ->modalWidth('md')
                ->schema(fn () => [
                    Hidden::make('uuid')->default(fn () => (string) Str::uuid()),
                    Select::make('sortant')->label('Joueur qui sort')->options($this->optionsJoueurs())->required()->searchable(),
                    Select::make('entrant')->label('Joueur qui entre')->options($this->optionsJoueurs())->required()->searchable()->different('sortant'),
                    TextInput::make('minute')->label('Minute (facultatif)')->numeric()->minValue(0)->maxValue(130),
                ])
                ->action(function (array $data) {
                    if ($this->essayer(fn () => $this->service()->remplacement($this->record, (int) $data['sortant'], (int) $data['entrant'], filled($data['minute'] ?? null) ? (int) $data['minute'] : null, $data['uuid'] ?? null))) {
                        Notification::make()->success()->title('Remplacement enregistré.')->send();
                    }
                }),
            Action::make('incident')->label('Incident')->icon(Heroicon::OutlinedExclamationTriangle)->color('gray')
                ->visible(fn () => ! $this->service()->feuilleValidee($this->record))
                ->modalWidth('md')
                ->schema(fn () => [
                    Hidden::make('uuid')->default(fn () => (string) Str::uuid()),
                    Select::make('equipe')->label('Équipe concernée (facultatif)')->options(array_filter([
                        $this->record->equipe_domicile_id => $this->record->equipeDomicile?->nom,
                        $this->record->equipe_exterieur_id => $this->record->equipeExterieur?->nom])),
                    TextInput::make('minute')->label('Minute (facultatif)')->numeric()->minValue(0)->maxValue(130),
                    Textarea::make('details')->label('Ce qui s’est passé')->required()->maxLength(500)->rows(3),
                ])
                ->action(function (array $data) {
                    if ($this->essayer(fn () => $this->service()->incident($this->record, $data['details'], filled($data['minute'] ?? null) ? (int) $data['minute'] : null, filled($data['equipe'] ?? null) ? (int) $data['equipe'] : null, $data['uuid'] ?? null))) {
                        Notification::make()->success()->title('Incident noté au rapport.')->send();
                    }
                }),
            \App\Filament\Resources\Fixtures\FixtureResource::actionForfait(fn () => $this->record),
            \App\Filament\Resources\Fixtures\FixtureResource::actionAnnulerForfait(fn () => $this->record),
            $statut('demarrer', 'Démarrer', 'encours', Heroicon::OutlinedPlay, 'success'),
            Action::make('terminer')->label('Terminer le match')->icon(Heroicon::OutlinedFlag)->color('primary')
                ->visible(fn () => in_array($this->record->statut?->value, self::DEPUIS['terminer'], true))
                ->requiresConfirmation()
                ->modalDescription(fn () => $tab()
                    ? 'Match nul : ce match doit avoir un vainqueur. Saisissez le résultat des tirs au but.'
                    : 'Le score affiché devient le résultat final et compte au classement.')
                ->fillForm(fn () => ['tab_domicile' => $this->record->tab_domicile, 'tab_exterieur' => $this->record->tab_exterieur])
                ->schema(fn () => $tab() ? $champsTab() : [])
                ->action(function (array $data) use ($tab) {
                    $nul = $tab();
                    if (! $this->essayer(fn () => $this->service()->changerStatut($this->record, 'termine', extra: [
                        'tab_domicile' => $nul ? (int) $data['tab_domicile'] : null, 'tab_exterieur' => $nul ? (int) $data['tab_exterieur'] : null]))) {
                        return;
                    }
                    Notification::make()->success()->title($nul ? 'Match terminé aux tirs au but ('.$this->record->texteTirsAuBut().').' : 'Match terminé.')->send();
                }),
            Action::make('tirsAuBut')->label('Tirs au but')->icon(Heroicon::OutlinedHandRaised)->color('warning')
                ->visible(fn () => $this->record->statut?->value === 'termine' && $tab())
                ->fillForm(fn () => ['tab_domicile' => $this->record->tab_domicile, 'tab_exterieur' => $this->record->tab_exterieur])
                ->modalDescription('Corrigez le résultat des tirs au but : il désigne le vainqueur du match.')
                ->schema($champsTab)
                ->action(function (array $data) {
                    $this->record->update(['tab_domicile' => (int) $data['tab_domicile'], 'tab_exterieur' => (int) $data['tab_exterieur']]);
                    Notification::make()->success()->title('Tirs au but enregistrés : '.$this->record->texteTirsAuBut().'.')->send();
                }),
            $statut('rouvrir', 'Rouvrir le match', 'encours', Heroicon::OutlinedArrowUturnLeft, 'gray', 'Le match repasse « en cours » pour corriger la feuille ; il ne compte plus au classement tant qu’il n’est pas terminé.'),
            Action::make('image')->label('Image')->icon(Heroicon::OutlinedPhoto)->color('gray')
                ->fillForm(fn () => ['image' => $this->record->image])
                ->schema([ChampImage::paysage('image', 'matchs')->label('Affiche ou photo du match')])
                ->action(function (array $data) {
                    $this->record->update(['image' => $data['image'] ?? null]);
                    Notification::make()->success()->title('Image du match enregistrée.')->send();
                }),
            Action::make('feuillePdf')->label('Feuille PDF à imprimer')->icon(Heroicon::OutlinedPrinter)->color('gray')
                ->url(fn () => route('gestion.match.pdf', $this->record), shouldOpenInNewTab: true),
            Action::make('ficheCocher')->label('Fiche à cocher (A4)')->icon(Heroicon::OutlinedTableCells)->color('gray')
                ->url(fn () => route('gestion.match.fiche', $this->record), shouldOpenInNewTab: true),
            Action::make('verifierFiche')->label('Vérifier la fiche (photo)')->icon(Heroicon::OutlinedCamera)->color('gray')
                ->url(fn () => route('gestion.match.verifier', $this->record)),
            Action::make('resume')->label('Résumé du match (PDF)')->icon(Heroicon::OutlinedDocumentText)->color('gray')
                ->visible(fn () => $this->record->statut?->value === 'termine')
                ->url(fn () => route('visuels.match.resume', $this->record), shouldOpenInNewTab: true),
            Action::make('visuel')->label('Visuel à partager')->icon(Heroicon::OutlinedShare)->color('gray')
                ->url(fn () => route('visuels.match', [$this->record->id, 'affiche', 'telecharger' => 1, 'v' => now()->timestamp])),
            Action::make('modifier')->label('Modifier')->icon(Heroicon::OutlinedPencil)->color('gray')
                ->url(fn () => FixtureResource::getUrl('edit', ['record' => $this->record])),
            Action::make('voirSite')->label('Voir sur le site')->icon(Heroicon::OutlinedArrowTopRightOnSquare)->color('gray')
                ->visible(fn () => $this->record->tournoi?->estPublic())
                ->url(fn () => route('tournois.match', [$this->record->tournoi, $this->record->id]), shouldOpenInNewTab: true),
        ];
    }

    /** Exécute une saisie ; un refus (main tenue par un autre, feuille validée, motif manquant) devient un message. */
    private function essayer(callable $saisie): bool
    {
        try {
            $saisie();
            $this->record->refresh();

            return true;
        } catch (ValidationException $e) {
            Notification::make()->danger()->title(collect($e->errors())->flatten()->first() ?? 'Saisie refusée.')->persistent()->send();
            $this->record->refresh();

            return false;
        }
    }

    private function autreOperateur(): ?\App\Models\User
    {
        $op = $this->service()->operateurActif($this->record);

        return $op && $op->id !== auth()->id() ? $op : null;
    }

    private function libelleMain(): string
    {
        $op = $this->service()->operateurActif($this->record);

        return match (true) {
            $op === null => 'Prendre la main',
            $op->id === auth()->id() => 'Rendre la main',
            default => 'Reprendre la main ('.$op->name.')',
        };
    }

    /** @return array<int, string> */
    private function optionsJoueurs(): array
    {
        return Joueur::whereIn('equipe_id', array_filter([$this->record->equipe_domicile_id, $this->record->equipe_exterieur_id]))
            ->with('equipe')->orderBy('equipe_id')->orderBy('dorsard')->get()
            ->mapWithKeys(fn ($j) => [$j->id => ($j->equipe?->nom ? $j->equipe->nom.' · ' : '').trim(($j->dorsard ? $j->dorsard.' · ' : '').$j->prenom.' '.$j->nom)])->all();
    }

    private function nomJoueur(?int $id): string
    {
        $j = $id ? Joueur::find($id) : null;

        return $j ? trim(($j->dorsard ? $j->dorsard.' · ' : '').$j->prenom.' '.$j->nom) : 'Joueur';
    }

    public function butAction(): Action
    {
        return Action::make('but')->label('But')->icon(Heroicon::OutlinedPlusCircle)->size('sm')->color('success')
            ->modalHeading(fn (array $arguments) => 'But de '.$this->nomJoueur($arguments['joueur'] ?? null))
            ->modalWidth('sm')->modalSubmitActionLabel('Enregistrer le but')
            ->schema([
                Hidden::make('uuid')->default(fn () => (string) Str::uuid()),
                ToggleButtons::make('type')->label('Type de but')->inline()->default('normal')->required()
                    ->options(['normal' => 'But', 'penalty' => 'Penalty', 'csc' => 'Contre son camp']),
                TextInput::make('minute')->label('Minute (facultatif)')->numeric()->minValue(0)->maxValue(130)->autofocus(),
            ])
            ->action(function (array $data, array $arguments) {
                if (! $this->essayer(fn () => $this->service()->ajouterBut($this->record, (int) $arguments['joueur'], filled($data['minute'] ?? null) ? (int) $data['minute'] : null, $data['type'], $data['uuid'] ?? null))) {
                    return;
                }
                Notification::make()->success()->title('But enregistré : '.$this->record->score_domicile.' – '.$this->record->score_exterieur)->send();
            });
    }

    public function cartonAction(): Action
    {
        return Action::make('carton')->label('Carton')->icon(Heroicon::OutlinedRectangleStack)->size('sm')->color('warning')
            ->modalHeading(fn (array $arguments) => 'Carton pour '.$this->nomJoueur($arguments['joueur'] ?? null))
            ->modalWidth('sm')->modalSubmitActionLabel('Enregistrer le carton')
            ->schema([
                Hidden::make('uuid')->default(fn () => (string) Str::uuid()),
                ToggleButtons::make('type')->label('Carton')->inline()->default('jaune')->required()
                    ->options(['jaune' => 'Jaune', 'jaune_rouge' => '2e jaune', 'rouge' => 'Rouge'])
                    ->colors(['jaune' => 'warning', 'jaune_rouge' => 'danger', 'rouge' => 'danger']),
                TextInput::make('minute')->label('Minute (facultatif)')->numeric()->minValue(0)->maxValue(130),
                TextInput::make('raison')->label('Motif (facultatif)')->maxLength(120),
            ])
            ->action(function (array $data, array $arguments) {
                if (! $this->essayer(fn () => $this->service()->ajouterCarton($this->record, (int) $arguments['joueur'], filled($data['minute'] ?? null) ? (int) $data['minute'] : null, $data['type'], $data['raison'] ?? null, $data['uuid'] ?? null))) {
                    return;
                }
                Notification::make()->success()->title('Carton enregistré.')->send();
            });
    }

    public function retirerButAction(): Action
    {
        return Action::make('retirerBut')->label('Retirer')->icon(Heroicon::OutlinedTrash)->iconButton()->color('danger')->size('sm')
            ->requiresConfirmation()->modalHeading('Retirer ce but ?')
            ->modalDescription('Le but reste visible dans le journal comme « annulé », avec son motif.')
            ->schema(fn () => [TextInput::make('motif')->label('Motif')->maxLength(250)->required($this->motifObligatoire())
                ->placeholder($this->motifObligatoire() ? '' : 'Erreur de saisie')])
            ->action(function (array $data, array $arguments) {
                if (! $this->essayer(fn () => $this->service()->supprimerBut($this->record, (int) $arguments['but'], $data['motif'] ?? null))) {
                    return;
                }
                Notification::make()->success()->title('But retiré.')->send();
            });
    }

    public function retirerCartonAction(): Action
    {
        return Action::make('retirerCarton')->label('Retirer')->icon(Heroicon::OutlinedTrash)->iconButton()->color('danger')->size('sm')
            ->requiresConfirmation()->modalHeading('Retirer ce carton ?')
            ->modalDescription('Le carton reste visible dans le journal comme « annulé », avec son motif.')
            ->schema(fn () => [TextInput::make('motif')->label('Motif')->maxLength(250)->required($this->motifObligatoire())
                ->placeholder($this->motifObligatoire() ? '' : 'Erreur de saisie')])
            ->action(function (array $data, array $arguments) {
                if (! $this->essayer(fn () => $this->service()->supprimerCarton($this->record, (int) $arguments['carton'], $data['motif'] ?? null))) {
                    return;
                }
                Notification::make()->success()->title('Carton retiré.')->send();
            });
    }

    private function motifObligatoire(): bool
    {
        return $this->record->statut?->value === 'termine' || $this->service()->feuilleValidee($this->record);
    }

    protected function getViewData(): array
    {
        $m = $this->getMatch()->load(['buts.joueur', 'cartons.joueur']);
        $equipe = fn ($e) => $e ? [
            'equipe' => $e,
            'joueurs' => $e->joueurs()->where(fn ($q) => $q->where('est_actif', true)->orWhereNull('est_actif'))->orderBy('dorsard')->orderBy('nom')->get(),
            'buts' => FeuilleMatchService::butsPour($m, $e->id),
            'cartons' => $m->cartons->where('equipe_id', $e->id),
        ] : null;

        return [
            'm' => $m,
            'cotes' => array_filter([$equipe($m->equipeDomicile), $equipe($m->equipeExterieur)]),
            'journal' => $m->evenements()->with(['auteur', 'joueur', 'joueurEntrant', 'equipe'])->latest('id')->limit(100)->get(),
            'operateur' => $this->service()->operateurActif($m),
            'validee' => $m->feuilleMatch?->validated_at ? $m->feuilleMatch : null,
        ];
    }
}
