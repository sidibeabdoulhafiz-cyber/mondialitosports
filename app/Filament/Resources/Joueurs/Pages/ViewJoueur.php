<?php

namespace App\Filament\Resources\Joueurs\Pages;

use App\Filament\Resources\Joueurs\JoueurResource;
use Filament\Resources\Pages\ViewRecord;

class ViewJoueur extends ViewRecord
{
    protected static string $resource = JoueurResource::class;

    public function getTitle(): string
    {
        return trim($this->getRecord()->prenom.' '.$this->getRecord()->nom);
    }

    protected function getHeaderActions(): array
    {
        return [\Filament\Actions\EditAction::make()->label('Modifier')];
    }
}
