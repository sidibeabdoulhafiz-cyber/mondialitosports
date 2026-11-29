<?php

namespace App\Filament\Resources\Utilisateurs;

use App\Enums\RoleUser;
use App\Filament\Resources\Utilisateurs\Pages\ListUtilisateurs;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * Comptes du site. Chacun crée son compte lui-même ; l'administration ne fait que changer les rôles.
 * On ne peut ni changer son propre rôle ni retirer le dernier administrateur.
 */
class UtilisateurResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $slug = 'utilisateurs';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Réglages';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'utilisateur';

    /** Pastille du menu : demandes de présidence à traiter. */
    public static function getNavigationBadge(): ?string
    {
        $n = User::where('demande_president', true)->whereNotIn('role', [RoleUser::Admin->value, RoleUser::President->value])->count();

        return $n > 0 ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Demandes de présidence à traiter';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('equipe'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->label('Nom')->weight('semibold')->searchable()->description(fn (User $u) => $u->email),
                TextColumn::make('telephone')->label('Téléphone')->placeholder('-')->searchable(),
                TextColumn::make('equipe.nom')->label('Équipe')->placeholder('-')->toggleable(),
                TextColumn::make('role')->label('Rôle')->badge(),
                TextColumn::make('demande')->label('Demande')->badge()->color('warning')
                    ->state(fn (User $u) => $u->demandePresidenceEnCours() ? 'Président demandé' : null)->placeholder('-'),
                IconColumn::make('email_verified_at')->label('E-mail vérifié')->boolean()->state(fn (User $u) => (bool) $u->email_verified_at),
                TextColumn::make('created_at')->label('Inscrit le')->date('d/m/Y')->sortable(),
            ])
            ->filters([
                SelectFilter::make('role')->label('Rôle')->options(RoleUser::class),
                Filter::make('demande')->label('Demandes de présidence')
                    ->query(fn (Builder $q) => $q->where('demande_president', true)->whereNotIn('role', [RoleUser::Admin->value, RoleUser::President->value])),
            ])
            ->recordActions([
                Action::make('accepterPresident')->label('Accepter comme président')->icon(Heroicon::OutlinedCheckCircle)->color('success')
                    ->visible(fn (User $u) => $u->demandePresidenceEnCours())
                    ->requiresConfirmation()->modalDescription('Ce compte pourra inscrire une équipe, gérer ses joueurs et acheter des licences.')
                    ->action(function (User $u) {
                        $u->forceFill(['role' => RoleUser::President, 'demande_president' => false])->save();
                        Notification::make()->success()->title($u->name.' est maintenant président d’équipe.')->send();
                    }),
                Action::make('refuserPresident')->label('Refuser la demande')->icon(Heroicon::OutlinedXCircle)->color('danger')
                    ->visible(fn (User $u) => $u->demandePresidenceEnCours())
                    ->requiresConfirmation()->modalDescription('Le compte reste spectateur. La personne pourra refaire une demande depuis son espace.')
                    ->action(function (User $u) {
                        $u->forceFill(['demande_president' => false])->save();
                        Notification::make()->success()->title('Demande refusée.')->send();
                    }),
                Action::make('role')->label('Changer le rôle')->icon(Heroicon::OutlinedKey)->color('gray')
                    ->visible(fn (User $u) => $u->id !== auth()->id())
                    ->fillForm(fn (User $u) => ['role' => $u->role])
                    ->schema([Select::make('role')->label('Rôle')->options(RoleUser::class)->required()->native(false)
                        ->helperText('Administrateur : accès complet. Contrôleur : scanne les billets à l’entrée. Président : gère son équipe.')])
                    ->action(function (User $u, array $data) {
                        $nouveau = RoleUser::from($data['role'] instanceof RoleUser ? $data['role']->value : $data['role']);
                        if ($u->estAdmin() && $nouveau !== RoleUser::Admin && User::where('role', RoleUser::Admin)->count() <= 1) {
                            Notification::make()->danger()->title('Il faut garder au moins un administrateur.')->send();

                            return;
                        }
                        $u->forceFill(['role' => $nouveau, 'demande_president' => false])->save();
                        Notification::make()->success()->title($u->name.' : '.$nouveau->label().'.')->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListUtilisateurs::route('/')];
    }
}
