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
                IconColumn::make('email_verified_at')->label('E-mail vérifié')->boolean()->state(fn (User $u) => (bool) $u->email_verified_at),
                TextColumn::make('created_at')->label('Inscrit le')->date('d/m/Y')->sortable(),
            ])
            ->filters([SelectFilter::make('role')->label('Rôle')->options(RoleUser::class)])
            ->recordActions([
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
                        $u->forceFill(['role' => $nouveau])->save();
                        Notification::make()->success()->title($u->name.' : '.$nouveau->label().'.')->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListUtilisateurs::route('/')];
    }
}
