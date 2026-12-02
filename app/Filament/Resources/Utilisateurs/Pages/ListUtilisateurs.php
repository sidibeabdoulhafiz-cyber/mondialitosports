<?php

namespace App\Filament\Resources\Utilisateurs\Pages;

use App\Filament\Resources\Utilisateurs\UtilisateurResource;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListUtilisateurs extends ListRecords
{
    protected static string $resource = UtilisateurResource::class;

    public function getSubheading(): ?string
    {
        return 'Chacun crée son compte sur le site. Cliquez sur un compte pour voir toutes ses informations ; vous pouvez changer son rôle ou le supprimer.';
    }

    public function getTabs(): array
    {
        return [
            'tous' => Tab::make('Tous'),
            'admins' => Tab::make('Administrateurs')->modifyQueryUsing(fn (Builder $query) => $query->where('role', 'admin')),
            'presidents' => Tab::make('Présidents')->modifyQueryUsing(fn (Builder $query) => $query->where('role', 'president')),
            'controleurs' => Tab::make('Contrôleurs')->modifyQueryUsing(fn (Builder $query) => $query->where('role', 'controleur')),
        ];
    }
}
