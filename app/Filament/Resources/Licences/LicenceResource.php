<?php

namespace App\Filament\Resources\Licences;

use App\Enums\StatutLicence;
use App\Filament\Resources\Licences\Pages\ListLicences;
use App\Filament\Support\FiltreTournoi;
use App\Models\Licence;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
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

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['joueur', 'equipe', 'tournoi']))
            ->defaultSort('numero_licence')
            ->columns([
                TextColumn::make('numero_licence')->label('N°')->fontFamily('mono')->weight('semibold')->searchable()->copyable(),
                TextColumn::make('joueur.nom')->label('Joueur')
                    ->state(fn (Licence $l) => trim(($l->joueur?->prenom ?? '').' '.($l->joueur?->nom ?? '')) ?: '—')
                    ->searchable(query: fn (Builder $query, string $search) => $query->whereHas('joueur', fn ($j) => $j->where("nom", "like", "%$search%")->orWhere("prenom", "like", "%$search%"))),
                TextColumn::make('equipe.nom')->label('Équipe')->searchable(),
                TextColumn::make('expire_at')->label('Expire le')->date('d/m/Y')->placeholder('—'),
                TextColumn::make('statut')->badge(),
            ])
            ->filters([
                FiltreTournoi::make(),
                SelectFilter::make('statut')->options(StatutLicence::class),
            ])
            ->recordActions([ActionGroup::make([
                static::changer('activer', 'Réactiver', StatutLicence::Active, Heroicon::OutlinedCheckCircle, 'success', 'réactivée'),
                static::changer('suspendre', 'Suspendre', StatutLicence::Suspendus, Heroicon::OutlinedPauseCircle, 'warning', 'suspendue'),
                static::changer('expirer', 'Marquer expirée', StatutLicence::Expire, Heroicon::OutlinedClock, 'gray', 'expirée'),
            ])])
            ->emptyStateHeading('Aucune licence')
            ->emptyStateDescription('Utilisez « Créer les licences » : chaque joueur des équipes inscrites reçoit la sienne.');
    }

    public static function getPages(): array
    {
        return ['index' => ListLicences::route('/')];
    }
}
