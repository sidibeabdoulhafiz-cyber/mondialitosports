<?php

namespace App\Filament\Resources\AbonnementsPush;

use App\Filament\Resources\AbonnementsPush\Pages\ListAbonnementsPush;
use App\Filament\Resources\NotificationsPush\Pages\CreateNotificationPush;
use App\Filament\Support\ColonnesDates;
use App\Models\AbonnementPush;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\DeleteAction;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use UnitEnum;

/** Navigateurs abonnés aux alertes : sujets choisis, compte éventuel, santé de l'abonnement. */
class AbonnementPushResource extends Resource
{
    protected static ?string $model = AbonnementPush::class;

    protected static ?string $slug = 'abonnes';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDevicePhoneMobile;

    protected static string|UnitEnum|null $navigationGroup = 'Notifications';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Abonnés';

    protected static ?string $modelLabel = 'abonné';

    public static function canCreate(): bool
    {
        return false;   // on s'abonne depuis le site, avec l'accord du visiteur
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('user'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('navigateur')->weight('semibold')->description(fn (AbonnementPush $a) => 'n° '.$a->id),
                TextColumn::make('user.name')->label('Compte')->placeholder('Visiteur')->searchable(),
                TextColumn::make('themes')->label('Sujets')->badge()->formatStateUsing(fn ($state) => AbonnementPush::THEMES[$state] ?? $state),
                TextColumn::make('dernier_envoi_at')->label('Dernière alerte reçue')->since()->placeholder('Aucune')->sortable(),
                TextColumn::make('echecs')->label('Échecs')->badge()->color(fn ($state) => $state ? 'warning' : 'gray')->alignCenter(),
                TextColumn::make('created_at')->label('Abonné le')->date('d/m/Y')->sortable(),
                ...ColonnesDates::make(avecCree: false),
            ])
            ->filters([
                SelectFilter::make('theme')->label('Sujet')->options(AbonnementPush::THEMES)
                    ->query(fn (Builder $query, array $data) => $query->when($data['value'] ?? null, fn ($q, $t) => $q->whereJsonContains('themes', $t))),
                TernaryFilter::make('compte')->label('Avec un compte')
                    ->queries(true: fn (Builder $query) => $query->whereNotNull('user_id'), false: fn (Builder $query) => $query->whereNull('user_id')),
            ])
            ->recordActions([
                Action::make('ecrire')->label('Envoyer une notification')->icon(Heroicon::OutlinedPaperAirplane)->color('gray')
                    ->url(fn (AbonnementPush $a) => CreateNotificationPush::getUrl(['abonnement' => $a->id])),
                DeleteAction::make()->label('Désabonner')->modalHeading('Désabonner ce navigateur ?')
                    ->modalDescription('Il ne recevra plus aucune alerte. La personne pourra se réabonner depuis le site.'),
            ])
            ->toolbarActions([
                BulkAction::make('desabonner')->label('Désabonner la sélection')->icon(Heroicon::OutlinedTrash)->color('danger')
                    ->requiresConfirmation()->action(fn (Collection $records) => $records->each->delete())->deselectRecordsAfterCompletion(),
            ])
            ->emptyStateHeading('Aucun abonné pour l’instant')
            ->emptyStateDescription('Les visiteurs s’abonnent avec le bouton « Recevoir les alertes » du site (pied de page et accueil).');
    }

    public static function getPages(): array
    {
        return ['index' => ListAbonnementsPush::route('/')];
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) AbonnementPush::count() ?: null;
    }
}
