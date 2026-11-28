<?php

namespace App\Filament\Resources\Fixtures\Pages;

use App\Filament\Resources\Fixtures\FixtureResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListFixtures extends ListRecords
{
    protected static string $resource = FixtureResource::class;

    protected ?string $subheading = 'Saisissez les scores au fil de la journée : le classement se met à jour tout seul.';

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Nouveau match')];
    }

    public function getTabs(): array
    {
        return [
            'tous' => Tab::make('Tous'),
            'encours' => Tab::make('En cours')->modifyQueryUsing(fn (Builder $query) => $query->where('statut', 'encours')),
            'a_jouer' => Tab::make('À jouer')->modifyQueryUsing(fn (Builder $query) => $query->where('statut', 'planifie')),
            'joues' => Tab::make('Joués')->modifyQueryUsing(fn (Builder $query) => $query->where('statut', 'termine')),
            'autres' => Tab::make('Reportés / annulés')->modifyQueryUsing(fn (Builder $query) => $query->whereIn('statut', ['reporte', 'annule'])),
        ];
    }
}
