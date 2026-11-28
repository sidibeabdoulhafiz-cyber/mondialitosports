<?php

namespace App\Filament\Resources\Equipes\Pages;

use App\Filament\Resources\Equipes\EquipeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListEquipes extends ListRecords
{
    protected static string $resource = EquipeResource::class;

    protected ?string $subheading = 'Les inscriptions en ligne arrivent « À valider » : vérifiez le paiement avant d’inscrire.';

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Inscrire une équipe')];
    }

    public function getTabs(): array
    {
        return [
            'toutes' => Tab::make('Toutes'),
            'a_valider' => Tab::make('À valider')->modifyQueryUsing(fn (Builder $query) => $query->where('statut', 'en_attente')),
            'inscrites' => Tab::make('Inscrites')->modifyQueryUsing(fn (Builder $query) => $query->where('statut', 'approuve')),
            'refusees' => Tab::make('Refusées')->modifyQueryUsing(fn (Builder $query) => $query->where('statut', 'rejete')),
        ];
    }
}
