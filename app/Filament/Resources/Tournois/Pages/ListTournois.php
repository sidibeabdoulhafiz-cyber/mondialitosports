<?php

namespace App\Filament\Resources\Tournois\Pages;

use App\Filament\Resources\Tournois\TournoiResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListTournois extends ListRecords
{
    protected static string $resource = TournoiResource::class;

    protected ?string $subheading = 'Ouvrez un tournoi pour suivre ses étapes : inscriptions, poules, matchs, phase finale.';

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Créer un tournoi')];
    }

    public function getTabs(): array
    {
        return [
            'tous' => Tab::make('Tous'),
            'actifs' => Tab::make('En cours / ouverts')->modifyQueryUsing(fn (Builder $query) => $query->whereIn('statut', ['en_cours', 'ouvert'])),
            'epingles' => Tab::make('Compétitions épinglées')->modifyQueryUsing(fn (Builder $query) => $query->where('est_epingle', true)),
            'brouillons' => Tab::make('Brouillons')->modifyQueryUsing(fn (Builder $query) => $query->where('statut', 'brouillon')),
            'termines' => Tab::make('Terminés / annulés')->modifyQueryUsing(fn (Builder $query) => $query->whereIn('statut', ['termine', 'annule'])),
        ];
    }
}
