<?php

namespace App\Filament\Resources\Licences;

use App\Enums\StatutLicence;
use App\Filament\Resources\Licences\Pages\ListLicences;
use App\Filament\Support\ChampImage;
use App\Filament\Support\ColonnesDates;
use App\Filament\Support\FiltreTournoi;
use App\Models\Licence;
use App\Support\Avatar;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/** Licences des joueurs : créées pour les équipes inscrites, consultables sur le site. */
class LicenceResource extends Resource
{
    protected static ?string $model = Licence::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static string|UnitEnum|null $navigationGroup = 'Ventes et licences';

    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'licence';

    public static function canCreate(): bool
    {
        return false;
    }

    private static function changer(string $nom, string $label, StatutLicence $statut, Heroicon $icone, string $couleur, string $fait): Action
    {
        return Action::make($nom)->label($label)->icon($icone)->color($couleur)
            ->visible(fn (Licence $l) => $l->statut !== $statut)
            ->action(function (Licence $l) use ($statut, $fait) {
                $l->update(['statut' => $statut]);
                Notification::make()->title('Licence '.$l->numero_licence.' '.$fait.'.')->send();
            });
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make('Titulaire')->columnSpan(2)->columns(2)->schema([
                TextEntry::make('numero_licence')->label('N° de licence')->fontFamily('mono')->weight('bold')->copyable(),
                TextEntry::make('joueur')->label('Joueur')->state(fn (Licence $l) => trim(($l->joueur?->prenom ?? '').' '.($l->joueur?->nom ?? '')) ?: '-'),
                TextEntry::make('equipe.nom')->label('Équipe')->placeholder('-'),
                TextEntry::make('tournoi.nom')->label('Tournoi')->placeholder('-'),
            ]),
            Section::make('Photo sur la licence')->columnSpan(1)
                ->description('Vide = photo de la fiche du joueur.')
                ->schema([ChampImage::carre('photo', 'licences')->hiddenLabel()]),
            Section::make('Validité')->columnSpan(2)->columns(3)->schema([
                Select::make('statut')->options(StatutLicence::class)->required()->native(false),
                DatePicker::make('expire_at')->label('Valable jusqu’au')->native(false)->displayFormat('d/m/Y'),
                Toggle::make('est_gratuit')->label('Licence gratuite')->inline(false),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['joueur', 'equipe', 'tournoi']))
            ->recordUrl(fn (Licence $l) => static::getUrl('edit', ['record' => $l]))
            ->defaultSort('numero_licence')
            ->columns([
                ImageColumn::make('photo_affichee')->label('')->circular()->imageSize(36)
                    ->state(fn (Licence $l) => ($p = $l->photoAffichee()) ? asset('storage/'.$p) : null)
                    ->defaultImageUrl(fn (Licence $l) => Avatar::url(trim(($l->joueur?->prenom ?? '').' '.($l->joueur?->nom ?? '')))),
                TextColumn::make('numero_licence')->label('N°')->fontFamily('mono')->weight('semibold')->searchable()->copyable(),
                TextColumn::make('joueur.nom')->label('Joueur')
                    ->state(fn (Licence $l) => trim(($l->joueur?->prenom ?? '').' '.($l->joueur?->nom ?? '')) ?: '-')
                    ->searchable(query: fn (Builder $query, string $search) => $query->whereHas('joueur', fn ($j) => $j->where('nom', 'like', "%$search%")->orWhere('prenom', 'like', "%$search%"))),
                TextColumn::make('equipe.nom')->label('Équipe')->searchable(),
                TextColumn::make('est_gratuit')->label('Type')->badge()
                    ->formatStateUsing(fn ($state) => $state ? 'Offerte' : 'Payée')->color(fn ($state) => $state ? 'gray' : 'success'),
                TextColumn::make('expire_at')->label('Expire le')->date('d/m/Y')->placeholder('-'),
                TextColumn::make('statut')->badge(),
                ...ColonnesDates::make('Délivrée le'),
            ])
            ->filters([
                FiltreTournoi::make(),
                SelectFilter::make('statut')->options(StatutLicence::class),
                TernaryFilter::make('est_gratuit')->label('Type')->trueLabel('Offertes')->falseLabel('Payées'),
            ])
            ->recordActions([
                EditAction::make()->label('Modifier')->button()->color('gray'),
                Action::make('voir')->label('Voir')->icon(Heroicon::OutlinedEye)->color('gray')
                    ->url(fn (Licence $l) => route('licences.show', $l->numero_licence))->openUrlInNewTab(),
                ActionGroup::make([
                    static::changer('activer', 'Réactiver', StatutLicence::Active, Heroicon::OutlinedCheckCircle, 'success', 'réactivée'),
                    static::changer('suspendre', 'Suspendre', StatutLicence::Suspendus, Heroicon::OutlinedPauseCircle, 'warning', 'suspendue'),
                    static::changer('expirer', 'Marquer expirée', StatutLicence::Expire, Heroicon::OutlinedClock, 'gray', 'expirée'),
                ])])
            ->emptyStateHeading('Aucune licence')
            ->emptyStateDescription('Utilisez « Créer les licences » : chaque joueur des équipes inscrites reçoit la sienne.');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLicences::route('/'),
            'edit' => Pages\EditLicence::route('/{record}/edit'),
        ];
    }
}
