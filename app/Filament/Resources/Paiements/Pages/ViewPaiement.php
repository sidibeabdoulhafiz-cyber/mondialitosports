<?php

namespace App\Filament\Resources\Paiements\Pages;

use App\Filament\Resources\Paiements\PaiementResource;
use Filament\Resources\Pages\ViewRecord;

class ViewPaiement extends ViewRecord
{
    protected static string $resource = PaiementResource::class;

    public function getTitle(): string
    {
        return 'Paiement '.$this->getRecord()->reference;
    }

    protected function getHeaderActions(): array
    {
        return PaiementResource::actionsVerification();
    }
}
