<?php

namespace App\Filament\Resources\Joueurs\Pages;

use App\Filament\Resources\Joueurs\JoueurResource;
use Filament\Resources\Pages\ListRecords;
use Filament\Actions\CreateAction;

class ListJoueurs extends ListRecords
{
    protected static string $resource = JoueurResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Ajouter un joueur')];
    }
}
