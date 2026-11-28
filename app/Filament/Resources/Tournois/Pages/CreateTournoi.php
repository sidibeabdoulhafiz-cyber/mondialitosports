<?php

namespace App\Filament\Resources\Tournois\Pages;

use App\Filament\Resources\Tournois\TournoiResource;
use Filament\Resources\Pages\CreateRecord;

class CreateTournoi extends CreateRecord
{
    protected static string $resource = TournoiResource::class;

    protected function getRedirectUrl(): string
    {
        return TournoiResource::getUrl('view', ['record' => $this->record]);
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (! empty($data['est_mondialito'])) {
            $data['organisateur'] = null;
        }

        return $data;
    }
}
