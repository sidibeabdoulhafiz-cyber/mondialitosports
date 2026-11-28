<?php

namespace App\Filament\Resources\Actualites\Pages;

use App\Filament\Resources\Actualites\ActualiteResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditActualite extends EditRecord
{
    protected static string $resource = ActualiteResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('voir')->label('Voir sur le site')->icon(Heroicon::OutlinedArrowTopRightOnSquare)->color('gray')
                ->visible(fn () => $this->getRecord()->est_publie)
                ->url(fn () => route('actualites.show', $this->getRecord()->slug))->openUrlInNewTab(),
            DeleteAction::make(),
        ];
    }
}
