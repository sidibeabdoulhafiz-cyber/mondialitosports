<?php

namespace App\Filament\Resources\OffresBillets\Pages;

use App\Filament\Resources\OffresBillets\OffreBilletResource;
use Filament\Resources\Pages\CreateRecord;

class CreateOffreBillet extends CreateRecord
{
    protected static string $resource = OffreBilletResource::class;

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Offre créée. Elle apparaît dans l’onglet Billetterie du tournoi.';
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
