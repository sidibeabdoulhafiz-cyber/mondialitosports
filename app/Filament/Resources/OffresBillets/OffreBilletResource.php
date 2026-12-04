<?php

namespace App\Filament\Resources\OffresBillets;

use App\Filament\Resources\OffresBillets\Pages\CreateOffreBillet;
use App\Filament\Resources\OffresBillets\Pages\EditOffreBillet;
use App\Filament\Resources\OffresBillets\Pages\ListOffresBillets;
use App\Filament\Resources\OffresBillets\RelationManagers\CommandesRelationManager;
use App\Filament\Support\AideFrais;
use App\Filament\Support\ChampImage;
use App\Filament\Support\ColonnesDates;
use App\Filament\Support\FiltreTournoi;
use App\Models\Fixture;
use App\Models\OffreBillet;
use App\Models\Tournoi;
use App\Support\TournoiCourant;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/** Offres de billets (tribune, entrée générale…) d'un tournoi ou d'un match. */
class OffreBilletResource extends Resource
{
    protected static ?string $model = OffreBillet::class;

    protected static ?string $slug = 'billetterie';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static string|UnitEnum|null $navigationGroup = 'Ventes et licences';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Billetterie';

    protected static ?string $modelLabel = 'offre de billets';

    protected static ?string $pluralModelLabel = 'offres de billets';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Offre')->columns(2)->schema([
                Select::make('tournoi_id')->label('Tournoi')->required()->live()
                    ->options(fn () => Tournoi::orderByDesc('date_debut')->pluck('nom', 'id'))
                    ->default(fn () => TournoiCourant::id() ?? Tournoi::actif()?->id)
                    ->afterStateUpdated(fn (Set $set) => $set('fixture_id', null))->native(false),
                Select::make('fixture_id')->label('Match précis (facultatif)')->placeholder('Tout le tournoi')
                    ->options(fn (Get $get) => Fixture::with(['equipeDomicile', 'equipeExterieur'])->where('tournoi_id', $get('tournoi_id'))
                        ->orderBy('date_planifie')->get()
                        ->mapWithKeys(fn ($f) => [$f->id => ($f->equipeDomicile?->nom ?? 'À définir').' – '.($f->equipeExterieur?->nom ?? 'À définir').($f->date_planifie ? ' ('.$f->date_planifie->format('d/m H:i').')' : '')]))
                    ->searchable(),
                TextInput::make('libelle')->label('Nom de l’offre')->required()->maxLength(120)->placeholder('Ex. : Tribune – finale')->columnSpanFull(),
                Textarea::make('description')->maxLength(500)->rows(2)->columnSpanFull(),
            ]),
            Section::make('Image')->description('Affiche ou photo : en tête de la page de l’offre, sur sa carte et sur les billets.')->schema([
                ChampImage::paysage('image', 'billetterie')->hiddenLabel(),
            ]),
            Section::make('Prix et places')->columns(3)->schema([
                TextInput::make('prix')->rule(fn () => \App\Support\PrixPaiement::regle())->label('Prix')->numeric()->required()->minValue(0)->maxValue(1000000)->suffix('F CFA')->live(debounce: 500)
                    ->helperText('0 = entrée gratuite sur réservation.'),
                TextInput::make('quota')->label('Places disponibles')->numeric()->minValue(1)->maxValue(100000)->placeholder('Illimité')
                    ->rule(fn (?OffreBillet $record) => function ($attr, $value, $fail) use ($record) {
                        if ($record && $value !== null && $value !== '' && (int) $value < $record->placesPrises()) {
                            $fail('Déjà '.$record->placesPrises().' places réservées : le quota ne peut pas être plus bas.');
                        }
                    }),
                TextInput::make('max_par_commande')->label('Maximum par commande')->numeric()->required()->default(10)->minValue(1)->maxValue(50),
                DateTimePicker::make('vente_fin_at')->label('Fin de la vente')->seconds(false)->native(false)->displayFormat('d/m/Y H:i'),
                Toggle::make('est_active')->label('Vente ouverte')->default(true)->inline(false),
                AideFrais::sous('prix'),
                Toggle::make('visible_autres_tournois')->label('Exception : proposer aussi dans la billetterie des autres tournois')->default(false)->inline(false)
                    ->helperText('Par défaut, une offre n’apparaît que dans la billetterie de son tournoi.'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['tournoi', 'fixture.equipeDomicile', 'fixture.equipeExterieur'])
                ->withSum(['commandes as vendus' => fn ($q) => $q->where('statut', 'payee')], 'quantite')
                ->withSum(['commandes as recette' => fn ($q) => $q->where('statut', 'payee')], 'montant')
                ->withCount(['tickets as entres' => fn ($q) => $q->where('statut', 'utilise')]))
            ->defaultSort('created_at', 'desc')
            ->columns([
                ImageColumn::make('image')->label('')->disk('public')->imageHeight(40)->imageWidth(64)->toggleable(),
                TextColumn::make('libelle')->label('Offre')->weight('semibold')->searchable()
                    ->description(fn (OffreBillet $o) => $o->fixture ? ($o->fixture->equipeDomicile?->nom ?? '?').' – '.($o->fixture->equipeExterieur?->nom ?? '?') : $o->tournoi?->nom),
                TextColumn::make('prix')->state(fn (OffreBillet $o) => $o->prixFormate()),
                TextColumn::make('vendus')->label('Vendus')->state(fn (OffreBillet $o) => (int) $o->vendus.($o->quota ? ' / '.$o->quota : ''))->alignCenter(),
                TextColumn::make('entres')->label('Entrés')->alignCenter(),
                TextColumn::make('recette')->label('Recette')->numeric(thousandsSeparator: ' ')->suffix(' F')->placeholder('0 F')->alignEnd(),
                TextColumn::make('vente_fin_at')->label('Fin de vente')->dateTime('d/m H:i')->placeholder('-')->toggleable(),
                ToggleColumn::make('est_active')->label('En vente'),
                ...ColonnesDates::make('Créée le'),
            ])
            ->filters([FiltreTournoi::make()])
            ->recordActions([
                Action::make('lien')->label('Lien de vente')->icon(Heroicon::OutlinedLink)->color('gray')
                    ->url(fn (OffreBillet $o) => route('tournois.billets', $o->tournoi?->slug ?? $o->tournoi_id))->openUrlInNewTab(),
                EditAction::make()->label('Modifier')->button()->color('gray'),
                DeleteAction::make()->visible(fn (OffreBillet $o) => ! $o->commandes()->exists())
                    ->modalDescription('L’offre n’a aucune commande : elle peut être supprimée.'),
            ])
            ->emptyStateHeading('Aucune offre de billets')
            ->emptyStateDescription('Créez une offre (ex. : Tribune – finale) : elle apparaît dans l’onglet Billetterie du tournoi.');
    }

    public static function getRelations(): array
    {
        return [CommandesRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOffresBillets::route('/'),
            'create' => CreateOffreBillet::route('/create'),
            'edit' => EditOffreBillet::route('/{record}/edit'),
        ];
    }

    public static function notifierEnregistrement(): void
    {
        Notification::make()->success()->title('Offre enregistrée.')->send();
    }
}
