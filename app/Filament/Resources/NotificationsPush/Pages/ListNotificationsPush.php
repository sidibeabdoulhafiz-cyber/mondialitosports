<?php

namespace App\Filament\Resources\NotificationsPush\Pages;

use App\Filament\Resources\NotificationsPush\NotificationPushResource;
use App\Models\AbonnementPush;
use App\Services\Push\Notificateur;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListNotificationsPush extends ListRecords
{
    protected static string $resource = NotificationPushResource::class;

    public function getSubheading(): ?string
    {
        if (! app(Notificateur::class)->estPret()) {
            return 'Les clés des notifications ne sont pas encore créées : lancez « php artisan push:cles » sur le serveur.';
        }
        $n = AbonnementPush::count();

        return $n.' navigateur'.($n > 1 ? 's abonnés' : ' abonné').' aux alertes.';
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Nouvelle notification')->visible(fn () => app(Notificateur::class)->estPret())];
    }
}
