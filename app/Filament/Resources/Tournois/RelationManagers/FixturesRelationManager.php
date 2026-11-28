<?php

namespace App\Filament\Resources\Tournois\RelationManagers;

use App\Filament\Resources\Fixtures\FixtureResource;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class FixturesRelationManager extends RelationManager
{
    /** Affiché tout de suite (le chargement différé restait bloqué sur « Chargement… »). */
    protected static bool $isLazy = false;

    protected static string $relationship = 'fixtures';

    protected static ?string $title = 'Matchs';

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['equipeDomicile', 'equipeExterieur', 'poule', 'phase', 'tournoi']))
            ->defaultSort(fn (Builder $query) => $query
                ->orderByRaw("case statut when 'encours' then 0 when 'planifie' then 1 when 'reporte' then 2 else 3 end")
                ->orderByRaw("case when statut in ('planifie','reporte','encours') then date_planifie end asc")
                ->orderByDesc('date_planifie'))
            ->columns(FixtureResource::colonnes())
            ->recordUrl(fn ($record) => FixtureResource::getUrl('feuille', ['record' => $record]))
            ->headerActions([Action::make('nouveau')->label('Nouveau match')->url(fn () => FixtureResource::getUrl('create'))])
            ->recordActions(FixtureResource::actions());
    }
}
