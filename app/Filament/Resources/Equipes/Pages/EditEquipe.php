<?php

namespace App\Filament\Resources\Equipes\Pages;

use App\Filament\Resources\Equipes\EquipeResource;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditEquipe extends EditRecord
{
    protected static string $resource = EquipeResource::class;

    protected function getHeaderActions(): array
    {
        return [ViewAction::make()->label('Fiche')];
    }

    protected function getRedirectUrl(): ?string
    {
        return EquipeResource::getUrl('view', ['record' => $this->record]);
    }
}
