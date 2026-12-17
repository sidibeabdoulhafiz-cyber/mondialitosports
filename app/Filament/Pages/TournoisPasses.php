<?php

namespace App\Filament\Pages;

use App\Filament\Support\ChampImage;
use App\Filament\Support\ChampVille;
use App\Models\Croisement;
use App\Models\Equipe;
use App\Models\Fixture;
use App\Models\Joueur;
use App\Models\Poule;
use App\Models\Tournoi;
use App\Services\ArchiveTournoi;
use App\Services\FicheTournoi;
use App\Services\LectureAffiche;
use App\Services\LectureProgramme;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\View;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Url;
use UnitEnum;

/**
 * Éditions passées (avant la plateforme) : on les reconstitue avec des boutons, étape par étape —
 * poules et équipes, matchs de poule (toutes les affiches proposées), phase finale, buteurs — puis on publie.
 * Aucune alerte, aucun e-mail.
 */
class TournoisPasses extends Page
{
    protected string $view = 'filament.pages.tournois-passes';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static string|UnitEnum|null $navigationGroup = 'Compétition';

    protected static ?int $navigationSort = 9;

    protected static ?string $navigationLabel = 'Éditions passées';

    protected static ?string $title = 'Éditions passées';

    #[Url(as: 'tournoi')]
    public ?int $tournoiId = null;

    #[Url(as: 'etape')]
    public string $etape = 'poules';

    public string $nouvellePoule = '';

    /** Saisie en cours : nom de l'équipe à ajouter, par poule. */
    public array $nouvelleEquipe = [];

    /** Scores, tirs au but et dates saisis : clé « f{id} » (match existant) ou « p{poule}-{a}-{b} » (affiche de poule). */
    public array $saisie = [];

    /** Nouveau match du tableau final, par tour. */
    public array $nouveauKo = [];

    /** Écran d'import d'une fiche tournoi (« import ») ou null. */
    #[Url(as: 'vue')]
    public ?string $vue = null;

    /** Texte de la fiche collée ou déposée. */
    public string $fiche = '';

    /** Résultat de la dernière analyse de la fiche (rien n'est enregistré avant « Importer »). */
    public ?array $analyse = null;

    /** À l'import : les buts sans buteur connu vont au « joueur inconnu » de chaque équipe (classements complets). */
    public bool $inconnus = true;

    public const TOURS = ['barrage' => 'Barrages', 'huitieme_finale' => 'Huitièmes de finale', 'quart_finale' => 'Quarts de finale',
        'demi_finale' => 'Demi-finales', 'troisieme_place' => 'Match pour la 3e place', 'finale' => 'Finale'];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->estAdmin();
    }

    public function getTitle(): string
    {
        return $this->vue === 'import' ? 'Importer une fiche tournoi' : 'Éditions passées';
    }

    public function getSubheading(): ?string
    {
        if ($this->vue === 'import') {
            return $this->tournoi() ? 'La fiche complète « '.$this->tournoi()->nom.' » : équipes, joueurs et matchs sont retrouvés par leur nom, sans doublon.'
                : 'Une fiche texte remplie (à la main ou par une IA à partir des affiches) devient une édition complète : poules, équipes, joueurs, matchs, buteurs.';
        }

        return $this->tournoi() ? null : 'Les tournois joués avant la plateforme, reconstitués avec des boutons. Invisibles jusqu’à leur publication ; aucune alerte, aucun e-mail.';
    }

    public function tournoi(): ?Tournoi
    {
        return $this->tournoiId ? Tournoi::where('est_archive', true)->find($this->tournoiId) : null;
    }

    private function service(): ArchiveTournoi
    {
        return app(ArchiveTournoi::class);
    }

    public function mount(): void
    {
        $this->actualiser();
    }

    public function ouvrir(?int $id): void
    {
        $this->tournoiId = $id;
        $this->etape = 'poules';
        $this->saisie = [];
        $this->actualiser();
    }

    /**
     * Recalcule tout (poules des équipes réparées, classements, qualifiées, champion). Appelé à l'ouverture d'une édition
     * et après chaque saisie : le back-office montre toujours ce que verra le public.
     */
    private function actualiser(): bool
    {
        if (! ($t = $this->tournoi())) {
            return true;
        }
        try {
            $this->service()->finaliser($t);

            return true;
        } catch (\Throwable $e) {
            report($e);
            Notification::make()->danger()->title('Classement non recalculé')->body($e->getMessage())->persistent()->send();

            return false;
        }
    }

    public function updatedTournoiId(): void
    {
        $this->saisie = [];
    }

    // ── Fiche tournoi (import d'une édition entière) ───────────

    public function ouvrirImport(): void
    {
        $this->vue = 'import';
        $this->analyse = null;
    }

    public function fermerImport(): void
    {
        $this->vue = null;
        $this->fiche = '';
        $this->analyse = null;
    }

    public function exempleFiche(): void
    {
        $this->fiche = FicheTournoi::modele();
        $this->analyserFiche();
    }

    public function analyserFiche(): void
    {
        $this->validate(['fiche' => ['required', 'string', 'max:300000']], [
            'fiche.required' => 'Collez la fiche ou déposez le fichier .txt.', 'fiche.max' => 'Fiche trop longue (300 000 caractères au plus).']);
        $this->analyse = app(FicheTournoi::class)->analyser($this->fiche);
        // Nouvelle édition qui existe déjà (même nom ou même numéro) : proposer de la mettre à jour plutôt que d'en créer une seconde
        $info = $this->analyse['tournoi'];
        $this->analyse['doublon'] = $this->tournoi() ? null : Tournoi::where('est_archive', true)
            ->where(fn ($q) => $q->when(! empty($info['nom']), fn ($w) => $w->where('nom', $info['nom']))
                ->when(! empty($info['numero_edition']), fn ($w) => $w->orWhere('numero_edition', $info['numero_edition'])))
            ->when(empty($info['nom']) && empty($info['numero_edition']), fn ($q) => $q->whereRaw('1 = 0'))
            ->first(['id', 'nom', 'numero_edition'])?->only(['id', 'nom', 'numero_edition']);
    }

    /** Importer dans l'édition existante signalée par l'analyse (au lieu d'en créer une nouvelle). */
    public function importerDansExistante(): void
    {
        if ($id = $this->analyse['doublon']['id'] ?? null) {
            $this->tournoiId = (int) $id;
            $this->analyserFiche();
        }
    }

    public function importerFiche(): void
    {
        $this->analyserFiche();
        try {
            $t = app(FicheTournoi::class)->importer($this->analyse, $this->tournoi());
        } catch (\InvalidArgumentException $e) {
            Notification::make()->danger()->title('Import impossible')->body($e->getMessage())->send();

            return;
        }
        $s = $this->analyse['stats'];
        $places = $this->inconnus ? $this->service()->completerButsInconnus($t) : 0;
        $manque = $this->service()->butsAAttribuer($t)->sum('manque');
        Notification::make()->success()->title('Fiche importée : « '.$t->nom.' »')->persistent()
            ->body($s['equipes'].' équipe(s), '.$s['matchs'].' match(s), '.$s['buts'].' but(s) avec buteur.'
                .($places ? ' '.$places.' but(s) sans buteur connu attribué(s) au « joueur inconnu » de leur équipe.' : '')
                .($manque ? ' Il reste '.$manque.' but(s) sans buteur : à attribuer avant la publication.' : ' Vérifiez puis publiez.'))->send();
        $this->fermerImport();
        $this->tournoiId = $t->id;
        $this->etape = $manque ? 'publier' : 'poules';
        $this->saisie = [];
        $this->actualiser();
    }

    /** Étape Publier : tous les buts sans buteur vont au « joueur inconnu » de leur équipe. */
    public function completerInconnusAction(): Action
    {
        return Action::make('completerInconnus')->label('Attribuer à « Joueur 1 » de chaque équipe')->icon(Heroicon::OutlinedUserCircle)->color('warning')
            ->requiresConfirmation()->modalHeading('Buteurs inconnus')
            ->modalDescription('Chaque but sans buteur est attribué à un joueur « Joueur 1 » de son équipe (prénom : le nom de l’équipe). Scores, classements et statistiques d’équipe sont alors complets. Sur le site, ces buts s’affichent « Buteur inconnu » et ce joueur n’apparaît jamais parmi les buteurs. Vous pourrez remplacer ce joueur par les vrais buteurs plus tard (bouton « Buteurs » du match).')
            ->modalSubmitActionLabel('Attribuer')
            ->action(function () {
                $n = $this->service()->completerButsInconnus($this->tournoi());
                Notification::make()->success()->title($n.' but(s) attribué(s) au « joueur inconnu » de leur équipe.')->body('L’édition peut être publiée.')->send();
            });
    }

    // ── Poules et équipes ───────────────────────────────────────

    public function ajouterPoule(): void
    {
        $t = $this->tournoi();
        $nom = trim($this->nouvellePoule) ?: chr(65 + Poule::where('tournoi_id', $t->id)->count());
        $this->service()->poule($t, $nom);
        $this->nouvellePoule = '';
    }

    public function supprimerPoule(int $id): void
    {
        $p = Poule::where('tournoi_id', $this->tournoiId)->findOrFail($id);
        if (Fixture::where('poule_id', $p->id)->exists()) {
            Notification::make()->warning()->title('Cette poule a des matchs : supprimez-les d’abord (étape « Matchs de poule »).')->send();

            return;
        }
        Equipe::where('poule_id', $p->id)->update(['poule_id' => null]);
        $p->delete();
    }

    public function ajouterEquipe(int $pouleId): void
    {
        $nom = trim((string) ($this->nouvelleEquipe[$pouleId] ?? ''));
        if ($nom === '') {
            return;
        }
        $poule = Poule::where('tournoi_id', $this->tournoiId)->findOrFail($pouleId);
        foreach (preg_split('/\s*[,;\n]\s*/u', $nom) as $n) {   // plusieurs noms séparés par des virgules
            if ($n !== '') {
                $this->service()->equipe($this->tournoi(), $n, $poule);
            }
        }
        $this->nouvelleEquipe[$pouleId] = '';
    }

    public function retirerEquipe(int $id): void
    {
        $e = Equipe::where('tournoi_id', $this->tournoiId)->findOrFail($id);
        if (Fixture::where('equipe_domicile_id', $e->id)->orWhere('equipe_exterieur_id', $e->id)->exists()) {
            $e->update(['poule_id' => null]);
            Notification::make()->info()->title($e->nom.' a des matchs : retirée de la poule, mais gardée dans le tournoi.')->send();

            return;
        }
        $e->delete();
    }

    // ── Scores ──────────────────────────────────────────────────

    /** Enregistre la ligne « $cle » (affiche de poule ou match existant). */
    public function enregistrer(string $cle): void
    {
        $s = $this->saisie[$cle] ?? [];
        $t = $this->tournoi();
        $donnees = ['score_domicile' => $s['sd'] ?? null, 'score_exterieur' => $s['se'] ?? null,
            'tab_domicile' => filled($s['td'] ?? null) ? (int) $s['td'] : null, 'tab_exterieur' => filled($s['te'] ?? null) ? (int) $s['te'] : null,
            'date' => ! empty($s['jour']) ? $s['jour'].' '.(($s['heure'] ?? null) ?: '00:00') : null];
        if (filled($donnees['score_domicile']) xor filled($donnees['score_exterieur'])) {
            Notification::make()->warning()->title('Indiquez les deux scores (ou aucun si le score est inconnu).')->send();

            return;
        }
        if (preg_match('/^p(\d+)-(\d+)-(\d+)$/', $cle, $m)) {
            $f = $this->service()->match($t, ['phase' => 'groupes', 'poule_id' => (int) $m[1], 'equipe_domicile_id' => (int) $m[2], 'equipe_exterieur_id' => (int) $m[3]] + $donnees);
        } elseif (preg_match('/^f(\d+)$/', $cle, $m)) {
            $f = Fixture::where('tournoi_id', $t->id)->findOrFail((int) $m[1]);
            $f = $this->service()->match($t, ['id' => $f->id, 'phase' => $f->phase?->type?->value ?? 'groupes', 'poule_id' => $f->poule_id, 'gagnant_id' => $s['g'] ?? null,
                'equipe_domicile_id' => $f->equipe_domicile_id, 'equipe_exterieur_id' => $f->equipe_exterieur_id] + $donnees);
        } else {
            return;
        }
        $this->actualiser();
        unset($this->saisie[$cle]);
        Notification::make()->success()->title('Enregistré : '.$f->equipeDomicile?->nom.' '.($f->score_domicile ?? '?').' - '.($f->score_exterieur ?? '?').' '.$f->equipeExterieur?->nom)->send();
    }

    public function ajouterKo(string $type): void
    {
        $n = $this->nouveauKo[$type] ?? [];
        if (! array_key_exists($type, self::TOURS) || empty($n['a']) || empty($n['b']) || $n['a'] === $n['b']) {
            Notification::make()->warning()->title('Choisissez deux équipes différentes.')->send();

            return;
        }
        $this->service()->match($this->tournoi(), ['phase' => $type, 'equipe_domicile_id' => (int) $n['a'], 'equipe_exterieur_id' => (int) $n['b'],
            'score_domicile' => $n['sd'] ?? null, 'score_exterieur' => $n['se'] ?? null, 'gagnant_id' => $n['g'] ?? null,
            'tab_domicile' => filled($n['td'] ?? null) ? (int) $n['td'] : null, 'tab_exterieur' => filled($n['te'] ?? null) ? (int) $n['te'] : null,
            'date' => ! empty($n['jour']) ? $n['jour'].' '.(($n['heure'] ?? null) ?: '00:00') : null]);
        $this->actualiser();
        $this->nouveauKo[$type] = [];
        Notification::make()->success()->title('Match ajouté.')->send();
    }

    // ── Actions ─────────────────────────────────────────────────

    protected function getHeaderActions(): array
    {
        return [
            Action::make('retour')->label('Annuler l’import')->icon(Heroicon::OutlinedArrowUturnLeft)->color('gray')
                ->visible(fn () => $this->vue === 'import')->action(fn () => $this->fermerImport()),
            Action::make('importerFiche')->label('Importer une fiche tournoi')->icon(Heroicon::OutlinedDocumentArrowUp)->color('primary')
                ->visible(fn () => $this->vue !== 'import' && ! $this->tournoi())->action(fn () => $this->ouvrirImport()),
            Action::make('nouveau')->label('Ajouter une édition')->icon(Heroicon::OutlinedPlus)->color('gray')->visible(fn () => $this->vue !== 'import')
                ->modalDescription('L’édition est créée en brouillon : rien n’est visible sur le site avant sa publication.')
                ->fillForm(fn () => ['numero_edition' => (int) Tournoi::where('est_archive', true)->max('numero_edition') + 1 ?: null])
                ->schema([
                    Grid::make(3)->schema([
                        TextInput::make('numero_edition')->label('Édition n°')->numeric()->minValue(1)->maxValue(200),
                        TextInput::make('nom')->label('Nom du tournoi')->required()->maxLength(255)->placeholder('Tournoi Mondialito Toumodi 2025')->columnSpan(2),
                    ]),
                    Grid::make(2)->schema([
                        DatePicker::make('date_debut')->label('Début')->required()->native(false)->displayFormat('d/m/Y')->live()
                            ->afterStateUpdated(fn ($state, Set $set, Get $get) => $get('date_fin') ? null : $set('date_fin', $state)),
                        DatePicker::make('date_fin')->label('Fin')->required()->native(false)->displayFormat('d/m/Y')->afterOrEqual('date_debut'),
                    ]),
                    ChampVille::make(),
                    Select::make('format_competition')->label('Format')->options(['poules' => 'Poules puis phase finale', 'elimination' => 'Élimination directe (sans poules)'])->default('poules')->required(),
                    ChampImage::carre('logo', 'tournois'),
                ])
                ->action(function (array $data) {
                    $this->ouvrir($this->service()->creer($data)->id);
                    Notification::make()->success()->title('Édition créée. Ajoutez ses poules et ses équipes.')->send();
                }),
            Action::make('supprimerEdition')->label('Supprimer cette édition')->icon(Heroicon::OutlinedTrash)->color('danger')->outlined()
                ->visible(fn () => (bool) $this->tournoi() && $this->vue !== 'import')
                ->modalHeading(fn () => 'Supprimer « '.$this->tournoi()?->nom.' » ?')
                ->modalDescription('Toute l’édition est supprimée définitivement : poules, équipes, matchs, scores, buteurs, classements. Action irréversible.')
                ->schema([TextInput::make('confirmation')->label('Tapez SUPPRIMER pour confirmer')->required()
                    ->rule(fn () => fn ($attribute, $value, $fail) => mb_strtoupper(trim((string) $value)) === 'SUPPRIMER' ? null : $fail('Tapez SUPPRIMER pour confirmer.'))])
                ->modalSubmitActionLabel('Supprimer définitivement')
                ->action(function () {
                    $nom = $this->tournoi()->nom;
                    $this->service()->supprimer($this->tournoi(), auth()->user());
                    $this->ouvrir(null);
                    Notification::make()->success()->title('« '.$nom.' » supprimée.')->send();
                }),
            Action::make('fermer')->label('Toutes les éditions')->icon(Heroicon::OutlinedSquares2x2)->color('gray')
                ->visible(fn () => (bool) $this->tournoi() && $this->vue !== 'import')->action(fn () => $this->ouvrir(null)),
        ];
    }

    public function importerAfficheAction(): Action
    {
        return Action::make('importerAffiche')->label(fn () => $this->etape === 'poules' ? 'Lire une affiche (image ou PDF)' : 'Lire les scores (image ou PDF)')
            ->icon(Heroicon::OutlinedPhoto)->color('gray')->size('sm')
            ->modalHeading('Lire une affiche ou un PDF')
            ->modalDescription('Programme ou résultats : le texte est lu sur votre appareil (OCR pour les images et les PDF scannés), sans service extérieur. Vous relisez ensuite les matchs avant d’enregistrer.')
            ->schema([View::make('filament.tournois-passes.lecture-programme')])
            ->modalSubmitAction(false)->modalCancelActionLabel('Fermer');
    }

    /**
     * Texte lu dans le navigateur (OCR d'une image ou texte d'un PDF) → lignes de saisie rapide à relire.
     * Avec une clé ANTHROPIC_API_KEY (facultative) et une image, la lecture intelligente est tentée d'abord.
     */
    public function lireProgramme(?string $texte, ?string $image = null): bool
    {
        $lignes = ($image && LectureAffiche::iaDisponible() ? $this->service()->lireAffiche($image) : null)
            ?: app(LectureProgramme::class)->versSaisie((string) $texte, $this->tournoi()?->date_debut?->year);
        if (trim($lignes) === '') {
            Notification::make()->warning()->title('Aucun match reconnu sur ce document.')
                ->body('Essayez une image plus nette (bien droite, sans reflet), ou saisissez avec la saisie rapide.')->send();

            return false;
        }
        $this->replaceMountedAction('saisieRapide', ['texte' => $lignes]);

        return true;
    }

    public function saisieRapideAction(): Action
    {
        return Action::make('saisieRapide')->label('Saisie rapide (texte)')->icon(Heroicon::OutlinedBolt)->color('gray')->size('sm')
            ->modalWidth('3xl')->modalSubmitActionLabel('Enregistrer')
            ->modalDescription('Une ligne par match sous un titre entre crochets. « Lions 2-1 Aigles » (score connu) ou « Lions vs Aigles » (score inconnu). Date facultative après « | ».')
            ->fillForm(fn (array $arguments) => ['texte' => $arguments['texte'] ?? ''])
            ->schema([Textarea::make('texte')->label('Matchs')->required()->rows(16)->extraInputAttributes(['class' => 'font-mono'])
                ->placeholder("[Poule A]\nLions 2-1 Aigles | 12/05/2025 16:00\nPanthères vs Lions\n\n[Quarts de finale]\nLions 1-1 Éléphants (4-3 tab)\n\n[Finale]\nLions 2-0 Panthères")])
            ->action(function (array $data) {
                $r = $this->service()->importer($this->tournoi(), $data['texte']);
                $n = Notification::make()->title($r['matchs'].' match(s) enregistré(s), '.$r['equipes'].' équipe(s) créée(s).');
                $r['erreurs'] ? $n->warning()->persistent()->body(collect($r['erreurs'])->map(fn ($e, $l) => 'Ligne '.$l.' : '.$e)->implode("\n")) : $n->success();
                $n->send();
            });
    }

    public function publierAction(): Action
    {
        $manque = fn () => $this->tournoi() ? $this->service()->butsAAttribuer($this->tournoi())->sum('manque') : 0;

        return Action::make('publier')->label(fn () => $this->tournoi()?->statut?->value === 'brouillon' ? 'Publier cette édition' : 'Déjà publiée : recalculer')
            ->icon(Heroicon::OutlinedGlobeAlt)->color('success')->disabled(fn () => ! Fixture::where('tournoi_id', $this->tournoiId)->exists())
            ->requiresConfirmation()
            ->modalDescription('L’édition devient visible sur le site comme un tournoi terminé : poules, classements, tableau final, matchs, buteurs, statistiques. Elle entre dans l’historique et le palmarès (champion, finaliste, 3e, meilleur buteur). Aucune alerte et aucun e-mail ne sont envoyés.')
            // Buts sans buteur : l'administrateur choisit (rien d'imposé)
            ->schema(fn () => ($n = $manque()) ? [
                Radio::make('buteurs')->label($n.' but(s) n’ont pas encore de buteur. Que faire ?')->required()->default('inconnu')
                    ->options([
                        'inconnu' => 'Les attribuer au « joueur inconnu » de chaque équipe',
                        'laisser' => 'Publier quand même, sans buteur pour ces buts',
                        'exiger' => 'Ne pas publier : je complète d’abord les buteurs',
                    ])
                    ->descriptions([
                        'inconnu' => 'Recommandé : scores, classements et statistiques d’équipe complets ; le site affiche « Buteur inconnu ». Régularisation possible plus tard.',
                        'laisser' => 'Scores et classements complets ; ces buts n’apparaissent dans aucune statistique de joueur.',
                        'exiger' => 'La publication attend que chaque but ait son buteur.',
                    ]),
            ] : [])
            ->action(function (Action $action, array $data) {
                try {
                    $this->service()->publier($this->tournoi(), auth()->user(), $data['buteurs'] ?? 'exiger');
                } catch (\InvalidArgumentException $e) {
                    $this->etape = 'publier';
                    Notification::make()->danger()->title('Publication impossible')->body($e->getMessage())->persistent()->send();
                    $action->cancel();
                }
                Notification::make()->success()->title('Édition publiée.')->body('Elle est dans l’historique du site, avec son palmarès (champion, finaliste, 3e, meilleur buteur) tiré des résultats.')->send();
            });
    }

    public function evenementsAction(): Action
    {
        $equipesDuMatch = function (array $arguments) {
            $f = Fixture::with(['equipeDomicile', 'equipeExterieur'])->where('tournoi_id', $this->tournoiId)->find($arguments['match'] ?? 0);

            return $f ? [$f->equipe_domicile_id => $f->equipeDomicile?->nom, $f->equipe_exterieur_id => $f->equipeExterieur?->nom] : [];
        };

        return Action::make('evenements')->label('Buteurs')->size('sm')->link()->icon(Heroicon::OutlinedUserGroup)
            ->modalWidth('3xl')
            ->modalHeading(fn (array $arguments) => ($f = Fixture::with(['equipeDomicile', 'equipeExterieur'])->find($arguments['match'] ?? 0))
                ? $f->equipeDomicile?->nom.' '.($f->score_domicile ?? '?').' - '.($f->score_exterieur ?? '?').' '.$f->equipeExterieur?->nom : 'Buteurs')
            ->modalDescription('Nom du joueur tel qu’il était connu (« Koffi Yao ») : il est retrouvé dans l’équipe ou ajouté, et sa carrière est mise à jour. Minute facultative. Régularisation : remplacez « (équipe) Joueur 1 », le joueur inconnu, par le vrai buteur.')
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
                        Select::make('type')->label('Type')->options(['normal' => 'Normal', 'penalty' => 'Penalty', 'csc' => 'Contre son camp'])->default('normal')->required(),
                    ])]),
                Repeater::make('cartons')->label('Cartons')->defaultItems(0)->addActionLabel('Ajouter un carton')
                    ->schema([Grid::make(4)->schema([
                        Select::make('equipe_id')->label('Équipe')->options($equipesDuMatch($arguments))->required(),
                        TextInput::make('joueur')->label('Joueur')->required(),
                        TextInput::make('minute')->label('Minute')->numeric()->minValue(1)->maxValue(150),
                        Select::make('type')->label('Carton')->options(['jaune' => 'Jaune', 'jaune_rouge' => '2e jaune (rouge)', 'rouge' => 'Rouge'])->default('jaune')->required(),
                    ])]),
            ])
            ->action(function (array $data, array $arguments, Action $action) {
                $f = Fixture::where('tournoi_id', $this->tournoiId)->findOrFail((int) $arguments['match']);
                try {
                    $this->service()->evenements($f, $data['buts'] ?? [], $data['cartons'] ?? []);
                } catch (\InvalidArgumentException $e) {
                    Notification::make()->danger()->title('Trop de buteurs')->body($e->getMessage())->send();
                    $action->halt();
                }
                [$dom, $ext] = ArchiveTournoi::butsParCote($f->fresh());
                $manque = $f->score_domicile === null ? 0 : max(0, (int) $f->score_domicile - $dom) + max(0, (int) $f->score_exterieur - $ext);
                $n = Notification::make()->title('Buteurs et cartons enregistrés.');
                $manque ? $n->warning()->body('Encore '.$manque.' but(s) sans buteur pour ce match : à compléter avant de publier l’édition.') : $n->success();
                $n->send();
            });
    }

    public function supprimerMatchAction(): Action
    {
        return Action::make('supprimerMatch')->label('Supprimer')->size('sm')->iconButton()->color('danger')->icon(Heroicon::OutlinedTrash)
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

    // ── Données de la page ─────────────────────────────────────

    protected function getViewData(): array
    {
        $t = $this->tournoi();
        if (! $t) {
            return ['t' => null, 'editions' => Tournoi::where('est_archive', true)->with('champion')->withCount(['fixtures', 'equipes'])
                ->orderByDesc('numero_edition')->orderByDesc('date_debut')->get()];
        }
        $poules = Poule::where('tournoi_id', $t->id)->orderBy('nom')->with(['equipes' => fn ($q) => $q->orderBy('nom'), 'classements'])->get();
        $qualifiees = \App\Models\Qualification::where('tournoi_id', $t->id)->pluck('equipe_id')->all();
        $matchs = Fixture::with(['equipeDomicile', 'equipeExterieur', 'phase'])->withCount('buts')->where('tournoi_id', $t->id)->get();
        // Toutes les affiches de chaque poule (chacun contre chacun), avec le match s'il est déjà saisi
        $affiches = $poules->mapWithKeys(function ($p) use ($matchs) {
            $eq = $p->equipes->values();
            $liste = [];
            for ($i = 0; $i < $eq->count(); $i++) {
                for ($j = $i + 1; $j < $eq->count(); $j++) {
                    [$a, $b] = [$eq[$i], $eq[$j]];
                    $f = $matchs->first(fn ($m) => $m->poule_id === $p->id && in_array($m->equipe_domicile_id, [$a->id, $b->id], true) && in_array($m->equipe_exterieur_id, [$a->id, $b->id], true));
                    $liste[] = ['a' => $f?->equipeDomicile ?? $a, 'b' => $f?->equipeExterieur ?? $b, 'match' => $f, 'cle' => $f ? 'f'.$f->id : 'p'.$p->id.'-'.$a->id.'-'.$b->id];
                }
            }

            return [$p->id => collect($liste)->sortBy(fn ($l) => [$l['match']?->date_planifie?->timestamp ?? PHP_INT_MAX])->values()];
        });
        foreach ($affiches->flatten(1) as $l) {   // pré-remplissage des champs (sans écraser une saisie en cours)
            $f = $l['match'];
            $this->saisie[$l['cle']] ??= ['sd' => $f?->score_domicile, 'se' => $f?->score_exterieur, 'td' => $f?->tab_domicile, 'te' => $f?->tab_exterieur,
                'jour' => $f?->date_planifie?->toDateString(), 'heure' => $f?->date_planifie && $f->date_planifie->format('H:i') !== '00:00' ? $f->date_planifie->format('H:i') : null];
        }
        $ko = collect(self::TOURS)->map(fn ($nom, $type) => $matchs->filter(fn ($m) => $m->phase?->type?->value === $type)->sortBy('id')->values());
        $gagnants = \App\Models\Croisement::whereIn('fixture_id', $ko->flatten()->pluck('id'))->pluck('gagnant_id', 'fixture_id');
        foreach ($ko->flatten() as $f) {
            $this->saisie['f'.$f->id] ??= ['g' => $gagnants[$f->id] ?? null, 'sd' => $f->score_domicile, 'se' => $f->score_exterieur, 'td' => $f->tab_domicile, 'te' => $f->tab_exterieur,
                'jour' => $f->date_planifie?->toDateString(), 'heure' => $f->date_planifie && $f->date_planifie->format('H:i') !== '00:00' ? $f->date_planifie->format('H:i') : null];
        }
        $poulesMatchs = $matchs->whereNotNull('poule_id');
        $aAttribuer = $this->service()->butsAAttribuer($t);

        return [
            't' => $t, 'aAttribuer' => $aAttribuer, 'poules' => $poules,
            'butsInconnus' => \App\Models\But::whereIn('fixture_id', $matchs->pluck('id'))->whereHas('joueur', fn ($q) => $q->where('inconnu', true))->count(), 'affiches' => $affiches, 'ko' => $ko, 'gagnants' => $gagnants, 'qualifiees' => $qualifiees,
            // Classement de chaque poule (mis à jour à chaque score) : [poule_id => [['equipe', 'c' => Classement|null], …]]
            'classements' => $poules->mapWithKeys(fn ($p) => [$p->id => $p->equipes->map(fn ($e) => ['equipe' => $e, 'c' => $p->classements->firstWhere('equipe_id', $e->id)])
                ->sortBy(fn ($l) => [$l['c']?->rang ?? 99, $l['equipe']->nom])->values()]),
            'sansPoule' => Equipe::where('tournoi_id', $t->id)->whereNull('poule_id')->orderBy('nom')->get(),
            'equipes' => Equipe::where('tournoi_id', $t->id)->orderBy('nom')->pluck('nom', 'id'),
            'avancement' => [
                'poules' => $poules->count() ? $poules->count().' poule(s), '.$poules->sum(fn ($p) => $p->equipes->count()).' équipes' : 'à faire',
                'matchs' => $affiches->flatten(1)->count() ? $poulesMatchs->where('statut.value', 'termine')->count().' / '.$affiches->flatten(1)->count().' scores' : 'à faire',
                'finale' => $ko->flatten()->count() ? $ko->flatten()->count().' match(s)'.($t->champion ? ' · champion : '.$t->champion->nom : '') : 'à faire',
                'publier' => ($aAttribuer->sum('manque') ? $aAttribuer->sum('manque').' but(s) sans buteur · ' : '').($t->statut?->value === 'brouillon' ? 'non publiée' : 'publiée'),
            ],
        ];
    }

    public static function dateCourte(?\Carbon\CarbonInterface $d): string
    {
        return $d ? $d->translatedFormat('D j M Y').($d->format('H:i') !== '00:00' ? ' · '.$d->format('H\hi') : '') : 'sans date';
    }
}
