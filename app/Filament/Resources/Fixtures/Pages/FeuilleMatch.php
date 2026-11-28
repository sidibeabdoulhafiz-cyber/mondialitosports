<?php

namespace App\Filament\Resources\Fixtures\Pages;

use App\Enums\StatutFixture;
use App\Filament\Resources\Fixtures\FixtureResource;
use App\Models\Fixture;
use App\Models\Joueur;
use App\Services\FeuilleMatchService;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Feuille de match : un bouton par joueur pour un but ou un carton (minute facultative), score recalculé,
 * statut du match, image. Pensée pour le bord du terrain (téléphone).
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
            ->action(function () use ($valeur) {
                $this->record->update(['statut' => $valeur]);
                Notification::make()->success()->title('Match '.mb_strtolower(StatutFixture::from($valeur)->label()).'.')->send();
            });

        return [
            $statut('demarrer', 'Démarrer', 'encours', Heroicon::OutlinedPlay, 'success'),
            $statut('terminer', 'Terminer le match', 'termine', Heroicon::OutlinedFlag, 'primary', 'Le score affiché devient le résultat final et compte au classement.'),
            $statut('rouvrir', 'Rouvrir le match', 'encours', Heroicon::OutlinedArrowUturnLeft, 'gray', 'Le match repasse « en cours » pour corriger la feuille ; il ne compte plus au classement tant qu’il n’est pas terminé.'),
            Action::make('image')->label('Image')->icon(Heroicon::OutlinedPhoto)->color('gray')
                ->fillForm(fn () => ['image' => $this->record->image])
                ->schema([FileUpload::make('image')->label('Affiche ou photo du match')->image()->disk('public')->directory('matchs')->imageEditor()->maxSize(4096)])
                ->action(function (array $data) {
                    $this->record->update(['image' => $data['image'] ?? null]);
                    Notification::make()->success()->title('Image du match enregistrée.')->send();
                }),
            Action::make('modifier')->label('Modifier')->icon(Heroicon::OutlinedPencil)->color('gray')
                ->url(fn () => FixtureResource::getUrl('edit', ['record' => $this->record])),
            Action::make('voirSite')->label('Voir sur le site')->icon(Heroicon::OutlinedArrowTopRightOnSquare)->color('gray')
                ->visible(fn () => $this->record->tournoi?->estPublic())
                ->url(fn () => route('tournois.match', [$this->record->tournoi, $this->record->id]), shouldOpenInNewTab: true),
        ];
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
                ToggleButtons::make('type')->label('Type de but')->inline()->default('normal')->required()
                    ->options(['normal' => 'But', 'penalty' => 'Penalty', 'csc' => 'Contre son camp']),
                TextInput::make('minute')->label('Minute (facultatif)')->numeric()->minValue(0)->maxValue(130)->autofocus(),
            ])
            ->action(function (array $data, array $arguments) {
                $this->service()->ajouterBut($this->record, (int) $arguments['joueur'], filled($data['minute'] ?? null) ? (int) $data['minute'] : null, $data['type']);
                $this->record->refresh();
                Notification::make()->success()->title('But enregistré : '.$this->record->score_domicile.' – '.$this->record->score_exterieur)->send();
            });
    }

    public function cartonAction(): Action
    {
        return Action::make('carton')->label('Carton')->icon(Heroicon::OutlinedRectangleStack)->size('sm')->color('warning')
            ->modalHeading(fn (array $arguments) => 'Carton pour '.$this->nomJoueur($arguments['joueur'] ?? null))
            ->modalWidth('sm')->modalSubmitActionLabel('Enregistrer le carton')
            ->schema([
                ToggleButtons::make('type')->label('Carton')->inline()->default('jaune')->required()
                    ->options(['jaune' => 'Jaune', 'jaune_rouge' => '2e jaune', 'rouge' => 'Rouge'])
                    ->colors(['jaune' => 'warning', 'jaune_rouge' => 'danger', 'rouge' => 'danger']),
                TextInput::make('minute')->label('Minute (facultatif)')->numeric()->minValue(0)->maxValue(130),
                TextInput::make('raison')->label('Motif (facultatif)')->maxLength(120),
            ])
            ->action(function (array $data, array $arguments) {
                $this->service()->ajouterCarton($this->record, (int) $arguments['joueur'], filled($data['minute'] ?? null) ? (int) $data['minute'] : null, $data['type'], $data['raison'] ?? null);
                Notification::make()->success()->title('Carton enregistré.')->send();
            });
    }

    public function retirerButAction(): Action
    {
        return Action::make('retirerBut')->label('Retirer')->icon(Heroicon::OutlinedTrash)->iconButton()->color('danger')->size('sm')
            ->requiresConfirmation()->modalHeading('Retirer ce but ?')
            ->action(function (array $arguments) {
                $this->service()->supprimerBut($this->record, (int) $arguments['but']);
                $this->record->refresh();
                Notification::make()->success()->title('But retiré.')->send();
            });
    }

    public function retirerCartonAction(): Action
    {
        return Action::make('retirerCarton')->label('Retirer')->icon(Heroicon::OutlinedTrash)->iconButton()->color('danger')->size('sm')
            ->requiresConfirmation()->modalHeading('Retirer ce carton ?')
            ->action(function (array $arguments) {
                $this->service()->supprimerCarton($this->record, (int) $arguments['carton']);
                Notification::make()->success()->title('Carton retiré.')->send();
            });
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
        ];
    }
}
