<?php

namespace App\Filament\Resources\DemandesContact\Pages;

use App\Filament\Resources\DemandesContact\DemandeContactResource;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListDemandesContact extends ListRecords
{
    protected static string $resource = DemandeContactResource::class;

    public function getSubheading(): ?string
    {
        return 'Chaque demande du formulaire Contact, avec sa référence. Répondez depuis la demande : la réponse part par e-mail et reste dans l’historique.';
    }

    public function getTabs(): array
    {
        return [
            'a_traiter' => Tab::make('À traiter')->modifyQueryUsing(fn (Builder $query) => $query->whereIn('statut', ['nouvelle', 'en_cours'])),
            'en_attente' => Tab::make('En attente du demandeur')->modifyQueryUsing(fn (Builder $query) => $query->where('statut', 'en_attente')),
            'traitees' => Tab::make('Traitées')->modifyQueryUsing(fn (Builder $query) => $query->where('statut', 'traitee')),
            'archivees' => Tab::make('Archivées')->modifyQueryUsing(fn (Builder $query) => $query->where('statut', 'archivee')),
            'toutes' => Tab::make('Toutes'),
        ];
    }
}
