<?php

namespace App\Filament\Resources\DiaposTournoi\Pages;

use App\Filament\Resources\DiaposTournoi\DiapoTournoiResource;
use App\Models\DiapoTournoi;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageDiaposTournoi extends ManageRecords
{
    protected static string $resource = DiapoTournoiResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Nouvelle diapositive')
            ->mutateDataUsing(fn (array $data) => $data + ['ordre' => (int) DiapoTournoi::max('ordre') + 1])];
    }
}
