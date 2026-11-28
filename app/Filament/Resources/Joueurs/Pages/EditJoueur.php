<?php

namespace App\Filament\Resources\Joueurs\Pages;

use App\Filament\Resources\Joueurs\JoueurResource;
use Filament\Resources\Pages\EditRecord;

class EditJoueur extends EditRecord
{
    protected static string $resource = JoueurResource::class;

    protected function getHeaderActions(): array
    {
        return [\Filament\Actions\ViewAction::make()->label('Fiche')];
    }
}
