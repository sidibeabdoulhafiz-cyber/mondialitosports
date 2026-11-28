<?php

namespace App\Filament\Resources\Carrousel\Pages;

use App\Filament\Resources\Carrousel\CarrouselResource;
use App\Models\Carousel;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageCarrousel extends ManageRecords
{
    protected static string $resource = CarrouselResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Nouveau visuel')
            ->mutateDataUsing(fn (array $data) => $data + ['ordre' => (int) Carousel::max('ordre') + 1])];
    }
}
