<?php

namespace App\Filament\Resources\Distinctions\Pages;

use App\Filament\Resources\Distinctions\DistinctionResource;
use Filament\Resources\Pages\CreateRecord;

class CreateDistinction extends CreateRecord
{
    protected static string $resource = DistinctionResource::class;

    protected function getRedirectUrl(): string
    {
        return DistinctionResource::getUrl('index');
    }
}
