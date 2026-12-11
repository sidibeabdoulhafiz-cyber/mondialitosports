<?php

namespace App\Filament\Resources\Tournois;

use App\Enums\ChoixDerniereEquipe;
use App\Enums\StatutTournoi;
use App\Enums\SystemeCroisement;
use App\Filament\Resources\Tournois\Pages\CreateTournoi;
use App\Filament\Resources\Tournois\Pages\EditTournoi;
use App\Filament\Resources\Tournois\Pages\ListTournois;
use App\Filament\Resources\Tournois\Pages\ViewTournoi;
use App\Filament\Resources\Tournois\RelationManagers\EquipesRelationManager;
use App\Filament\Resources\Tournois\RelationManagers\FixturesRelationManager;
use App\Filament\Support\AideFrais;
use App\Filament\Support\ChampImage;
use App\Filament\Support\ChampVille;
use App\Filament\Support\ColonnesDates;
use App\Models\Croisement;
use App\Models\Tirage;
use App\Models\Tournoi;
use App\Services\Competition\Criteres;
use App\Services\Competition\Etapes;
use App\Services\Competition\Regles;
use App\Services\EliminationDirecteService;
use App\Services\TableauPersonnalise;
use App\Support\FormatTournoi;
use App\Support\PrixPaiement;
use App\Support\SchemaTournoi;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
use UnitEnum;

class TournoiResource extends Resource
{
    protected static ?string $model = Tournoi::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTrophy;

    protected static string|UnitEnum|null $navigationGroup = 'Compétition';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'tournoi';

    protected static ?string $pluralModelLabel = 'tournois';

    protected static ?string $recordTitleAttribute = 'nom';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            // Création : pré-remplir le formulaire à partir de l'affiche du tournoi
            View::make('filament.tournois.lecture-affiche')->columnSpanFull()->visibleOn('create'),
            Grid::make(1)->columnSpan(['lg' => 2])->schema([
                Section::make('Présentation')->schema([
                    TextInput::make('nom')->label('Nom du tournoi')->required()->maxLength(255)
                        ->placeholder('Ex. : Mondialito Toumodi 2027'),
                    Textarea::make('description')->required()->maxLength(300)->rows(3)
                        ->helperText('Deux ou trois phrases : affichées sur la page Tournois et partagées sur les réseaux.'),
                    Grid::make(2)->schema([
                        Select::make('type_tournoi_id')->label('Discipline / format')->relationship('typeTournoi', 'nom')->required()->preload()->searchable(),
                        ChampVille::make()->required(),
                        DatePicker::make('date_debut')->label('Début')->required()->native(false)->displayFormat('d/m/Y'),
                        DatePicker::make('date_fin')->label('Fin')->required()->native(false)->displayFormat('d/m/Y')->afterOrEqual('date_debut'),
                        TextInput::make('motif_report')->label('Motif du changement de dates (facultatif)')->maxLength(255)->columnSpanFull()
                            ->placeholder('Ex. : report à la demande de la mairie')
                            ->helperText(fn (?Tournoi $record) => $record?->changementDate() ? 'Affiché sur le site : « '.$record->changementDate()['texte'].' ».' : 'Si vous changez la date de début, le site affiche « Reporté » ou « Avancé » avec ce motif.')
                            ->visible(fn (?Tournoi $record) => (bool) $record),
                    ]),
                ]),

                Section::make('Format sportif')
                    ->description('Poules puis tableau final, ou élimination directe dès le premier tour.')
                    ->schema([
                        ToggleButtons::make('format_competition')->label('Format de la compétition')->inline()->live()
                            ->options(['poules' => 'Poules puis phase finale', 'elimination' => 'Élimination directe (sans poules)'])
                            ->default('poules')->required()
                            ->disabled(fn (?Tournoi $record) => $record && ($record->poules()->exists() || Croisement::where('tournoi_id', $record->id)->exists()))
                            ->helperText(fn (?Tournoi $record) => $record && ($record->poules()->exists() || Croisement::where('tournoi_id', $record->id)->exists())
                                ? 'Le tirage a eu lieu : le format ne peut plus changer.' : null),
                        TextInput::make('max_equipe')->label('Équipes au maximum')->numeric()->minValue(2)->maxValue(64)->default(16)->required()->live(onBlur: true)
                            ->visible(fn (Get $get) => $get('format_competition') === 'elimination'),
                        Text::make(function (Get $get) {
                            $p = app(EliminationDirecteService::class)->plan(max(2, (int) $get('max_equipe')));

                            return "Aperçu : tableau de {$p['taille']} places, premier tour : {$p['premier_tour']}, {$p['matchs']} matchs au total."
                                .($p['exemptions'] ? " S’il y a {$p['equipes']} équipes, {$p['exemptions']} tête(s) de série passent directement au 2e tour." : '');
                        })->color('gray')->visible(fn (Get $get) => $get('format_competition') === 'elimination'),
                        Textarea::make('regles_elimination')->label('Règles affichées sur le site avant le début')->rows(5)->maxLength(3000)
                            ->placeholder(fn (?Tournoi $record) => app(EliminationDirecteService::class)->regles($record ?? new Tournoi(['max_equipe' => 16])))
                            ->helperText('Laissez vide pour afficher les règles standard ci-dessus.')
                            ->visible(fn (Get $get) => $get('format_competition') === 'elimination'),
                        Grid::make(3)->visible(fn (Get $get) => $get('format_competition') !== 'elimination')->schema([
                            TextInput::make('max_equipe')->label('Équipes au maximum')->numeric()->minValue(2)->default(16)->required()->live(onBlur: true),
                            TextInput::make('max_equipe_poule')->label('Équipes par poule')->numeric()->minValue(2)->default(4)->required()->live(onBlur: true),
                            TextInput::make('nbr_equipe_qualifie_poule')->label('Qualifiés par poule')->numeric()->minValue(1)->maxValue(4)->default(2)->required()->live(onBlur: true),
                        ]),
                        Select::make('choix_derniere_equipe')->label('Places libres du tableau final : comment les attribuer')
                            ->options(ChoixDerniereEquipe::class)->native(false)->live()
                            ->default(ChoixDerniereEquipe::Best4e->value)->required()
                            ->visible(fn (Get $get) => $get('format_competition') !== 'elimination')
                            ->helperText(fn (Get $get) => ($c = $get('choix_derniere_equipe')) ? (ChoixDerniereEquipe::tryFrom($c instanceof ChoixDerniereEquipe ? $c->value : (string) $c)?->explication()) : null),
                        Select::make('systeme_croisement')->label('Affrontements après les poules (premier tour du tableau final)')
                            ->options(SystemeCroisement::class)->native(false)->live()
                            ->default(SystemeCroisement::Rotation->value)->required()
                            ->visible(fn (Get $get) => $get('format_competition') !== 'elimination')
                            ->helperText(fn (Get $get) => ($c = $get('systeme_croisement')) ? SystemeCroisement::tryFrom($c instanceof SystemeCroisement ? $c->value : (string) $c)?->explication() : null),
                        // Tableau défini par l'organisation : premier tour et appariements des tours suivants
                        TextInput::make('tableau_final.premier')->label('Premier tour du tableau final (duels)')
                            ->placeholder('1A-2B, 1B-2A, 1C-2D, 1D-2C')->visible(fn (Get $get) => $get('format_competition') !== 'elimination' && (($c = $get('systeme_croisement')) instanceof SystemeCroisement ? $c->value : (string) $c) === 'personnalise')->live(onBlur: true)
                            ->helperText('Dans l’ordre des matchs : le 1er duel est QF1, le 2e QF2… « 1A » = 1er de la poule A, « 2B » = 2e de la poule B, « R1 » = 1er repêché.')
                            ->hintAction(Action::make('modelesTableau')->label('Charger un modèle')->icon('heroicon-o-sparkles')
                                ->schema([Select::make('modele')->label('Modèle')->required()->options([
                                    '4' => '4 poules : QF1 1er A–2e B, QF2 1er B–2e A, QF3 1er C–2e D, QF4 1er D–2e C ; DF1 QF1–QF3, DF2 QF2–QF4',
                                    '2' => '2 poules : DF1 1er A–2e B, DF2 1er B–2e A',
                                    '8' => '8 poules : huitièmes croisés A/B, C/D, E/F, G/H',
                                ])])
                                ->action(function (array $data, Set $set) {
                                    $m = ['4' => TableauPersonnalise::MODELE_4_POULES, '2' => TableauPersonnalise::MODELE_2_POULES,
                                        '8' => TableauPersonnalise::MODELE_8_POULES][$data['modele']];
                                    $set('tableau_final.premier', $m['premier']);
                                    $set('tableau_final.suivants', array_map(fn ($p) => ['paires' => $p], $m['suivants']));
                                }))
                            ->rules([fn (Get $get) => function ($attribute, $value, $fail) use ($get) {
                                if (($c = $get('systeme_croisement')) instanceof SystemeCroisement ? $c !== SystemeCroisement::Personnalise : $c !== 'personnalise') {
                                    return;
                                }
                                foreach (TableauPersonnalise::erreurs(['premier' => (string) $value, 'suivants' => (array) $get('tableau_final.suivants')]) as $e) {
                                    $fail($e);
                                }
                            }]),
                        Repeater::make('tableau_final.suivants')->label('Tours suivants (vainqueurs)')
                            ->visible(fn (Get $get) => $get('format_competition') !== 'elimination' && (($c = $get('systeme_croisement')) instanceof SystemeCroisement ? $c->value : (string) $c) === 'personnalise')->live()
                            ->schema([TextInput::make('paires')->hiddenLabel()->placeholder('1-3, 2-4')->required()])
                            ->addActionLabel('Ajouter un tour')->reorderable(false)->defaultItems(0)
                            ->helperText('« 1-3, 2-4 » : vainqueur du match 1 contre vainqueur du match 3, vainqueur du 2 contre vainqueur du 4. Dernier tour : « 1-2 » (finale).'),
                        Text::make(function (Get $get) {
                            $config = ['premier' => (string) $get('tableau_final.premier'), 'suivants' => (array) $get('tableau_final.suivants')];
                            $erreurs = TableauPersonnalise::erreurs($config);
                            if ($erreurs) {
                                return new HtmlString('<span style="color:#b91c1c;font-weight:600">À corriger : '.e(implode(' ', $erreurs)).'</span>');
                            }
                            $t = new Tournoi(['tableau_final' => $config]);
                            $lignes = collect(SchemaTournoi::toursPersonnalises($t))
                                ->map(fn ($tour) => '<strong>'.e($tour['nom']).'</strong> : '.collect($tour['matchs'])->map(fn ($m) => e($m['libelle'].' '.$m['a'].' – '.$m['b']))->implode(' · '));

                            return new HtmlString('<span style="color:#15803d;font-weight:600">Tableau valable.</span><br>'.$lignes->implode('<br>'));
                        })->visible(fn (Get $get) => $get('format_competition') !== 'elimination' && (($c = $get('systeme_croisement')) instanceof SystemeCroisement ? $c->value : (string) $c) === 'personnalise'),
                        Text::make(function (Get $get) {
                            $max = max(0, (int) $get('max_equipe'));
                            $parPoule = max(1, (int) $get('max_equipe_poule'));
                            $q = max(0, (int) $get('nbr_equipe_qualifie_poule'));
                            $poules = (int) ceil($max / $parPoule);
                            $qualifies = $poules * $q;
                            $places = FormatTournoi::placesPour($qualifies);
                            $tour = FormatTournoi::premierTour($places);
                            $libres = max(0, $places - $qualifies);

                            return "Aperçu : {$poules} poule(s) de {$parPoule}, {$qualifies} qualifié(s) direct(s), tableau de {$places}, premier tour : {$tour}."
                                .($libres ? " {$libres} place(s) libre(s) à attribuer selon le système choisi ci-dessus." : '');
                        })->color('gray')->visible(fn (Get $get) => $get('format_competition') !== 'elimination'),
                    ]),

                Section::make('Règlement de la compétition')->icon('heroicon-o-scale')->collapsible()
                    ->description('Départage des égalités, matchs nuls, nombre impair d’équipes. Ces règles sont publiées sur la page « Comment se joue le tournoi » avant le premier match.')
                    ->schema([
                        ToggleButtons::make('mode_elimination')->label('Tournoi sans poules : format')->inline()
                            ->options(['tableau' => 'Élimination directe classique', 'tour_par_tour' => 'Tour par tour (24 → 12 → 6 → 3…)',
                                'challenge' => 'Format Challenge', 'personnalise' => 'Format personnalisé'])
                            ->default('tableau')->live()
                            ->afterStateUpdated(function ($state, Set $set, Get $get) {
                                if ($state === 'challenge' && blank($get('etapes'))) {
                                    $set('etapes', Etapes::challenge24());
                                }
                            })
                            ->helperText('Classique : un tableau fixe avec têtes de série. Tour par tour : un tirage entre les qualifiées à chaque tour. Challenge : 1er tour, les meilleures qualifiées directement pour les quarts, les autres en barrages. Personnalisé : vous construisez les étapes.')
                            ->visible(fn (Get $get) => $get('format_competition') === 'elimination')
                            ->disabled(fn (?Tournoi $record) => $record && Croisement::where('tournoi_id', $record->id)->exists()),
                        Select::make('regle_impair')->label('Nombre impair d’équipes à un tour')->options(Regles::IMPAIRS)->native(false)->default('exemption_tirage')
                            ->helperText('Exemple : 3 équipes restantes. Jamais d’équipe inventée ni de match impossible.')
                            ->visible(fn (Get $get) => $get('format_competition') === 'elimination' && $get('mode_elimination') === 'tour_par_tour'),

                        Repeater::make('etapes')->label('Étapes de la compétition, dans l’ordre')
                            ->visible(fn (Get $get) => $get('format_competition') === 'elimination' && in_array($get('mode_elimination'), ['challenge', 'personnalise'], true))
                            ->disabled(fn (?Tournoi $record) => $record && Tirage::where('tournoi_id', $record->id)->where('statut', 'publie')->exists())
                            ->schema([
                                Grid::make(3)->schema([
                                    TextInput::make('nom')->label('Nom')->required()->maxLength(60),
                                    Select::make('type')->label('Type de phase')->options(Etapes::TYPES)->default('auto')->native(false),
                                    Select::make('appariement')->label('Confrontations')->options(Etapes::APPARIEMENTS)->default('tirage')->required()->native(false)->live(),
                                ]),
                                CheckboxList::make('entrantes')->label('Équipes qui jouent cette étape')->options(Etapes::ENTRANTES)->columns(2)->required(),
                                TextInput::make('paires')->label('Paires du tableau fixe')->placeholder('1-4, 2-3')
                                    ->helperText('« 1-4 » = vainqueur du match 1 contre vainqueur du match 4 de l’étape précédente.')
                                    ->visible(fn (Get $get) => $get('appariement') === 'tableau'),
                                Toggle::make('qualification_directe')->label('Après cette étape, les meilleurs vainqueurs sont qualifiés directement (protégés)')->live(),
                                Grid::make(3)->visible(fn (Get $get) => (bool) $get('qualification_directe'))->schema([
                                    TextInput::make('nombre_directes')->label('Combien')->numeric()->integer()->minValue(1)->maxValue(32)->default(4),
                                    Select::make('performances')->label('Performances prises en compte')->options(['etape' => 'Cette étape seulement', 'cumul' => 'Tous les matchs joués'])->default('etape')->native(false),
                                    Select::make('dernier_recours')->label('Si égalité parfaite')->options(['tirage_au_sort' => 'Tirage au sort', 'aucun' => 'Aucun (ordre d’inscription)'])->default('tirage_au_sort')->native(false),
                                ]),
                                Select::make('criteres_directes')->label('Critères de sélection, dans l’ordre choisi')->multiple()->options(Criteres::options())
                                    ->visible(fn (Get $get) => (bool) $get('qualification_directe')),
                            ])
                            ->reorderable()->collapsible()->addActionLabel('Ajouter une étape')->maxItems(10)->live()
                            ->itemLabel(fn (array $state) => $state['nom'] ?? null)
                            ->hintAction(Action::make('modeleChallenge')->label('Charger le modèle Challenge (24 équipes)')
                                ->requiresConfirmation()->modalDescription('Remplace les étapes par le modèle Challenge prévu pour 24 équipes : 1er tour, 4 qualifiées directement, barrages, quarts protégés, demi-finales 1-4 et 2-3, finale.')
                                ->action(fn (Set $set) => $set('etapes', Etapes::challenge24())))
                            ->rules([fn (Get $get) => function (string $attribute, $value, \Closure $fail) use ($get) {
                                $v = Etapes::valider((array) $value, (int) $get('max_equipe'), (bool) $get('petite_finale'));
                                if (! $v['ok']) {
                                    $fail('Configuration incohérente pour '.(int) $get('max_equipe').' équipes : '.implode(' ', $v['erreurs']));
                                }
                            }]),
                        Toggle::make('petite_finale')->label('Match pour la 3e place (entre les perdants des demi-finales)')
                            ->visible(fn (Get $get) => $get('format_competition') === 'elimination' && in_array($get('mode_elimination'), ['challenge', 'personnalise'], true))->live(),
                        Text::make(function (Get $get) {
                            $v = Etapes::valider((array) ($get('etapes') ?? []), (int) $get('max_equipe'), (bool) $get('petite_finale'));
                            if (! $v['ok']) {
                                return 'À corriger pour '.(int) $get('max_equipe').' équipes : '.implode(' ', $v['erreurs']);
                            }

                            return 'Vérifié pour '.(int) $get('max_equipe').' équipes : '.collect($v['plan'])->map(fn ($p) => $p['nom'].' ('.$p['equipes'].' équipes, '.$p['matchs'].' match'.($p['matchs'] > 1 ? 's' : '').($p['directes'] ? ', '.$p['directes'].' qualifiées directement' : '').')')->implode(' → ').'.';
                        })->color(fn (Get $get) => Etapes::valider((array) ($get('etapes') ?? []), (int) $get('max_equipe'), (bool) $get('petite_finale'))['ok'] ? 'success' : 'danger')
                            ->visible(fn (Get $get) => $get('format_competition') === 'elimination' && in_array($get('mode_elimination'), ['challenge', 'personnalise'], true)),
                        Select::make('regle_nul')->label('Match nul en élimination directe')->options(Regles::NULS)->native(false)->default('tirs_au_but')
                            ->helperText('Les critères (attaque, défense, fair-play…) ne décident d’un match que si vous choisissez la 3e option.'),
                        Repeater::make('criteres')->label('Critères de départage (règle générale), dans l’ordre')
                            ->simple(Select::make('critere')->options(Criteres::options())->required()->distinct()->native(false))
                            ->default(Criteres::DEFAUT)->reorderable()->addActionLabel('Ajouter un critère')->maxItems(8)
                            ->helperText('Si deux équipes sont à égalité sur le 1er critère, le 2e est examiné, et ainsi de suite. En poule, les points passent toujours d’abord. Terminez par « Tirage au sort » pour qu’il n’y ait jamais d’égalité parfaite.'),
                        Grid::make(3)->schema([
                            TextInput::make('bareme_fair_play.jaune')->label('Fair-play : carton jaune')->numeric()->integer()->minValue(0)->maxValue(20)->default(1)->suffix('pt'),
                            TextInput::make('bareme_fair_play.jaune_rouge')->label('2e jaune (exclusion)')->numeric()->integer()->minValue(0)->maxValue(20)->default(3)->suffix('pts'),
                            TextInput::make('bareme_fair_play.rouge')->label('Carton rouge direct')->numeric()->integer()->minValue(0)->maxValue(20)->default(3)->suffix('pts'),
                        ]),
                        Repeater::make('regles_phases')->label('Règles particulières par phase (facultatif)')
                            ->schema([
                                Grid::make(2)->schema([
                                    Select::make('phase')->label('Phase')->required()->native(false)->options([
                                        'groupes' => 'Phase de groupes', 'tour_1' => '1er tour', 'tour_2' => '2e tour', 'tour_3' => '3e tour', 'tour_4' => '4e tour', 'tour_5' => '5e tour',
                                        'huitieme_finale' => 'Huitièmes de finale', 'quart_finale' => 'Quarts de finale', 'demi_finale' => 'Demi-finales', 'barrage' => 'Barrage', 'finale' => 'Finale',
                                    ]),
                                    Select::make('mode')->label('Cette phase')->options(Regles::MODES)->default('propres')->required()->native(false)->live(),
                                ]),
                                Select::make('criteres')->label('Ses critères, dans l’ordre choisi')->multiple()->options(Criteres::options())
                                    ->visible(fn (Get $get) => $get('mode') !== 'herite'),
                            ])->addActionLabel('Ajouter une règle de phase')->collapsible()->defaultItems(0)->maxItems(12)
                            ->itemLabel(fn (array $state) => filled($state['phase'] ?? null) ? ($state['phase'].' · '.(Regles::MODES[$state['mode'] ?? 'herite'] ?? '')) : null)
                            ->helperText('Exemple : 1er tour → meilleure attaque ; 2e tour → fair-play. Ces critères servent à classer les équipes de la phase (exemption, repêchage, égalités) et remplacent ou complètent la règle générale.'),
                    ]),

                Section::make('Historique et palmarès')->icon('heroicon-o-trophy')->collapsible()->collapsed(fn (?Tournoi $record) => $record?->statut?->value !== 'termine')
                    ->description('À la fin du tournoi : publiez l’édition dans la page « Historique » et validez son palmarès (menu Compétition → Palmarès).')
                    ->schema([
                        Toggle::make('historique_publie')->label('Publier cette édition dans l’historique du site')
                            ->helperText('Possible seulement pour un tournoi terminé. Seules les distinctions validées apparaissent.')
                            ->disabled(fn (?Tournoi $record) => $record?->statut?->value !== 'termine'),
                        Textarea::make('bilan')->label('Bilan de l’édition (facultatif)')->rows(3)->maxLength(1000)
                            ->placeholder('Ex. : 24 équipes, une finale à guichets fermés, et un premier titre pour…'),
                    ])->visible(fn (?Tournoi $record) => (bool) $record),

                Section::make('Tirage au sort')->icon('heroicon-o-sparkles')
                    ->description('Étape phare du tournoi : tant qu’il n’a pas eu lieu, sa date est rappelée en haut des pages du tournoi.')
                    ->collapsible()->schema([
                        Grid::make(2)->schema([
                            DateTimePicker::make('tirage_at')->label('Date et heure du tirage')->native(false)->seconds(false)->displayFormat('d/m/Y H:i'),
                            TextInput::make('tirage_lieu')->label('Lieu')->maxLength(150)->placeholder('Ex. : Salle de la mairie de Toumodi'),
                            TextInput::make('tirage_infos')->label('Message aux équipes (facultatif)')->maxLength(300)->columnSpanFull()
                                ->placeholder('Ex. : Présence obligatoire d’un représentant par équipe.'),
                            Toggle::make('tirage_rappel_auto')->label('Rappel automatique par e-mail la veille (J-1) aux présidents')->default(true)->columnSpanFull()
                                ->helperText(fn (?Tournoi $record) => $record?->tirage_rappel_envoye_at
                                    ? 'Rappel déjà envoyé le '.$record->tirage_rappel_envoye_at->format('d/m/Y à H\hi').'. Changer la date le renverra.'
                                    : 'Parti automatiquement 24 h avant le tirage. Vous pouvez aussi l’envoyer tout de suite avec le bouton « Envoyer le rappel du tirage ».'),
                        ]),
                    ]),

                Section::make('Inscriptions')->schema([
                    Grid::make(2)->schema([
                        TextInput::make('montant_inscription')->rule(fn () => PrixPaiement::regle())->label('Frais d’inscription')->numeric()->minValue(0)->suffix('F CFA')->default(0)->live(debounce: 500)
                            ->helperText('Payés au moment de l’inscription en ligne. 0 = gratuit.'),
                        AideFrais::sous('montant_inscription'),
                        TextInput::make('licences_gratuites')->label('Licences offertes par équipe')->numeric()->minValue(0)->default(10)
                            ->helperText('Données gratuitement à chaque équipe inscrite.'),
                        TextInput::make('prix_licence')->rule(fn () => PrixPaiement::regle())->label('Prix d’une licence supplémentaire')->numeric()->minValue(0)->maxValue(100000)->suffix('F CFA')->default(0)->live(debounce: 500)
                            ->helperText('Au-delà des licences offertes, le président paie depuis l’onglet Licences du tournoi. 0 = pas de vente.'),
                        AideFrais::sous('prix_licence'),
                        TextInput::make('licences_supplementaires_max')->label('Licences payantes au maximum par équipe')->numeric()->minValue(0)->maxValue(500)->nullable()
                            ->helperText('Nombre de licences supplémentaires que chaque équipe peut acheter après les licences offertes. Vide = pas de plafond.'),
                        TextInput::make('score_forfait')->label('Score d’un forfait')->numeric()->minValue(1)->maxValue(20)->default(3)->required()->suffix('-0')
                            ->helperText('L’équipe qui déclare forfait perd sur ce score.'),
                        TextInput::make('max_joueurs_equipe')->label('Joueurs au maximum par équipe')->numeric()->minValue(1)->maxValue(500)->nullable()
                            ->helperText('Plafond de joueurs dans l’effectif (offerts et payants confondus). Vide = pas de plafond.'),
                    ]),
                    FileUpload::make('reglement_pdf')->label('Règlement du tournoi (PDF)')
                        ->acceptedFileTypes(['application/pdf'])->maxSize(10240)
                        ->disk('public')->directory('reglements')->visibility('public')
                        ->preserveFilenames(false)->openable()->downloadable()
                        ->helperText('PDF de 10 Mo au plus. Les équipes le téléchargent depuis le formulaire d’inscription. Pour le changer : la croix retire l’actuel, puis déposez le nouveau.'),
                ]),
            ]),

            Grid::make(1)->columnSpan(['lg' => 1])->schema([
                Section::make('Statut')->schema([
                    Select::make('statut')->options(StatutTournoi::class)->default(StatutTournoi::Brouillon->value)->required()->native(false)
                        ->helperText('Brouillon et Annulé : invisible sur le site. Inscriptions ouvertes ou En cours : mis en avant sur l’accueil.'),
                ]),

                Section::make('Appartenance')->schema([
                    Toggle::make('est_mondialito')->label('Appartient à Mondialito Sports')->default(true)->live(),
                    TextInput::make('organisateur')->label('Propriétaire du tournoi')->placeholder('Ex. : KOG')
                        ->visible(fn (Get $get) => ! $get('est_mondialito'))->required(fn (Get $get) => ! $get('est_mondialito'))->maxLength(120),
                    TextInput::make('parrain')->label('Parrain (facultatif)')->maxLength(120),
                    Toggle::make('est_epingle')->label('Compétition Mondialito épinglée')->live()
                        ->helperText('Toujours affichée sur la page Tournois et sur l’accueil (Mondialito, KO Mondialito, Veteran Ligue…).'),
                    TextInput::make('ordre_epingle')->label('Ordre d’affichage')->numeric()->minValue(0)->default(0)->visible(fn (Get $get) => (bool) $get('est_epingle')),
                    Toggle::make('mis_en_avant')->label('Tournoi actif du site')
                        ->helperText('Prioritaire pour le bouton « Tournoi actif » quand plusieurs tournois sont en cours ou ouverts.'),
                ]),

                Section::make('Images')->schema([
                    ChampImage::carre('logo', 'logos/tournois')->label('Logo'),
                    ChampImage::paysage('photo_couverture', 'tournois')->label('Image de couverture'),
                    Select::make('theme_tournoi_id')->label('Thème de l’édition')->placeholder('Aucun : affichage standard')
                        ->relationship('theme', 'nom')->preload()->native(false)
                        ->helperText('Cadre des écussons, symbole « VS », élément tournant : Compétition › Thèmes des éditions.'),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('ville')->withCount([
                'equipes as approuvees' => fn ($e) => $e->where('statut', 'approuve'),
                'equipes as en_attente' => fn ($e) => $e->where('statut', 'en_attente'),
                'fixtures as matchs',
                'fixtures as joues' => fn ($f) => $f->where('statut', 'termine'),
            ]))
            ->defaultSort(fn (Builder $query) => $query->orderByRaw("case statut when 'en_cours' then 0 when 'ouvert' then 1 when 'brouillon' then 2 else 3 end")->orderByDesc('date_debut'))
            ->columns([
                ImageColumn::make('logo')->label('')->disk('public')->circular()->defaultImageUrl(asset('images/logo-noir.png'))->imageSize(40),
                TextColumn::make('nom')->searchable()->weight('semibold')
                    ->description(fn (Tournoi $t) => ($t->date_debut?->translatedFormat('j M') ?? '').' → '.($t->date_fin?->translatedFormat('j M Y') ?? '').' · '.($t->ville?->nom ?? '-')),
                TextColumn::make('statut')->badge()->sortable(),
                IconColumn::make('est_epingle')->label('Épinglé')->boolean()->trueIcon(Heroicon::Star)->falseIcon(null)->trueColor('warning')->toggleable(),
                TextColumn::make('approuvees')->label('Équipes')->formatStateUsing(fn ($state, Tournoi $t) => $state.' / '.$t->max_equipe)
                    ->color(fn ($state, Tournoi $t) => $state > $t->max_equipe ? 'warning' : null),
                TextColumn::make('en_attente')->label('À valider')->badge()->color(fn ($state) => $state ? 'warning' : 'gray'),
                TextColumn::make('joues')->label('Matchs joués')->formatStateUsing(fn ($state, Tournoi $t) => $state.' / '.$t->matchs),
                TextColumn::make('est_mondialito')->label('Appartient à')->formatStateUsing(fn ($state, Tournoi $t) => $t->est_mondialito ? 'Mondialito Sports' : ($t->organisateur ?: '-'))->toggleable(isToggledHiddenByDefault: true),
                ...ColonnesDates::make('Créé le'),
            ])
            ->filters([
                SelectFilter::make('statut')->options(StatutTournoi::class),
            ])
            ->recordUrl(fn (Tournoi $t) => static::getUrl('view', ['record' => $t]))
            ->recordActions([
                ViewAction::make()->label('Gérer')->button(),
                EditAction::make()->label('Modifier'),
                ActionGroup::make(static::actionsStatut()),
            ])
            ->emptyStateHeading('Aucun tournoi')
            ->emptyStateDescription('Créez un tournoi : il reste en brouillon (invisible sur le site) jusqu’à l’ouverture des inscriptions.');
    }

    /** Actions de statut proposées selon la situation du tournoi (liste et vue d'ensemble). */
    public static function actionsStatut(): array
    {
        $changer = fn (string $nom, string $libelle, string $statut, Heroicon $icone, array $depuis, ?string $message = null) => Action::make($nom)
            ->label($libelle)->icon($icone)
            ->visible(fn (Tournoi $record) => in_array($record->statut->value, $depuis, true))
            ->requiresConfirmation($message !== null)->modalDescription($message)
            ->action(function (Tournoi $record) use ($statut) {
                $record->update(['statut' => $statut]);
                Notification::make()->success()->title($record->nom.' : '.mb_strtolower(StatutTournoi::from($statut)->label()))->send();
            });

        return [
            $changer('ouvrir', 'Ouvrir les inscriptions', 'ouvert', Heroicon::OutlinedLockOpen, ['brouillon'], null),
            $changer('demarrer', 'Démarrer le tournoi', 'en_cours', Heroicon::OutlinedPlay, ['brouillon', 'ouvert'], null),
            $changer('terminer', 'Terminer le tournoi', 'termine', Heroicon::OutlinedFlag, ['en_cours'], 'Le tournoi passe en « Terminé » : résultats et classements restent consultables.'),
            $changer('rouvrir', 'Remettre en cours', 'en_cours', Heroicon::OutlinedArrowUturnLeft, ['termine'], null),
            $changer('brouillon', 'Repasser en brouillon', 'brouillon', Heroicon::OutlinedEyeSlash, ['ouvert', 'annule'], 'Le tournoi disparaîtra du site.'),
            $changer('annuler', 'Annuler le tournoi', 'annule', Heroicon::OutlinedXCircle, ['brouillon', 'ouvert', 'en_cours'], 'Le tournoi n’apparaîtra plus sur le site (sauf s’il est épinglé, avec la mention « Annulé »). Les données sont conservées.'),
            Action::make('mettreEnAvant')->label('Tournoi actif du site')->icon(Heroicon::OutlinedStar)
                ->visible(fn (Tournoi $record) => in_array($record->statut->value, ['ouvert', 'en_cours'], true) && ! $record->mis_en_avant)
                ->action(function (Tournoi $record) {
                    $record->update(['mis_en_avant' => true]);
                    Notification::make()->success()->title('C’est maintenant le tournoi actif du site.')->send();
                }),
            Action::make('voirSite')->label('Voir sur le site')->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->visible(fn (Tournoi $record) => $record->estPublic())
                ->url(fn (Tournoi $record) => route('tournois.show', $record), shouldOpenInNewTab: true),
            Action::make('supprimer')->label('Supprimer')->icon(Heroicon::OutlinedTrash)->color('danger')
                ->visible(fn (Tournoi $record) => ! $record->equipes()->exists() && ! $record->fixtures()->exists())
                ->requiresConfirmation()->modalDescription('Possible seulement pour un tournoi sans équipe ni match.')
                ->action(fn (Tournoi $record) => $record->delete())->successRedirectUrl(fn () => static::getUrl('index')),
        ];
    }

    public static function getRelations(): array
    {
        return [EquipesRelationManager::class, FixturesRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTournois::route('/'),
            'create' => CreateTournoi::route('/create'),
            'view' => ViewTournoi::route('/{record}'),
            'edit' => EditTournoi::route('/{record}/edit'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        $n = Tournoi::whereIn('statut', ['ouvert', 'en_cours'])->count();

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Tournois en cours ou aux inscriptions ouvertes';
    }
}
