<?php

namespace App\Filament\Resources\Tournois\Pages;

use App\Filament\Resources\Tournois\TournoiResource;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditTournoi extends EditRecord
{
    protected static string $resource = TournoiResource::class;

    protected function getHeaderActions(): array
    {
        return [ViewAction::make()->label('Vue d’ensemble')];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (! empty($data['est_mondialito'])) {
            $data['organisateur'] = null;
        }

        return $data;
    }

    protected function getRedirectUrl(): ?string
    {
        return TournoiResource::getUrl('view', ['record' => $this->record]);
    }
}
