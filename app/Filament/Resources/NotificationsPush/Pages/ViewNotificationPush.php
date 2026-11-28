<?php

namespace App\Filament\Resources\NotificationsPush\Pages;

use App\Filament\Resources\NotificationsPush\NotificationPushResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewNotificationPush extends ViewRecord
{
    protected static string $resource = NotificationPushResource::class;

    public function getTitle(): string
    {
        return $this->getRecord()->titre;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('renvoyer')->label('Renvoyer')->icon(Heroicon::OutlinedArrowPath)->color('gray')
                ->url(fn () => CreateNotificationPush::getUrl(['depuis' => $this->getRecord()->id])),
        ];
    }
}
