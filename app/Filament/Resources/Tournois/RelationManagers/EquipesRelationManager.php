<?php

namespace App\Filament\Resources\Tournois\RelationManagers;

use App\Enums\StatutEquipe;
use App\Filament\Resources\Equipes\EquipeResource;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class EquipesRelationManager extends RelationManager
{
    /** Affiché tout de suite (le chargement différé restait bloqué sur « Chargement… »). */
    protected static bool $isLazy = false;

    protected static string $relationship = 'equipes';

    protected static ?string $title = 'Équipes';

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['ville', 'userPresident', 'poule', 'paiements']))
            ->defaultSort(fn (Builder $query) => $query->orderByRaw("case statut when 'en_attente' then 0 when 'approuve' then 1 else 2 end")->orderBy('nom'))
            ->columns(EquipeResource::colonnes(avecTournoi: false))
            ->recordUrl(fn ($record) => EquipeResource::getUrl('view', ['record' => $record]))
            ->headerActions([
                Action::make('inscrire')->label('Inscrire une équipe')->url(fn () => EquipeResource::getUrl('create')),
            ])
            ->recordActions(EquipeResource::actionsDecision());
    }

    public function getTabs(): array
    {
        return [
            'toutes' => Tab::make('Toutes'),
            'a_valider' => Tab::make('À valider')->modifyQueryUsing(fn (Builder $query) => $query->where('statut', StatutEquipe::EnAttente)),
            'inscrites' => Tab::make('Inscrites')->modifyQueryUsing(fn (Builder $query) => $query->where('statut', StatutEquipe::Approuve)),
        ];
    }
}
