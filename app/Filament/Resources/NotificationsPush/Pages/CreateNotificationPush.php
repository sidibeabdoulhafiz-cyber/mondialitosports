<?php

namespace App\Filament\Resources\NotificationsPush\Pages;

use App\Filament\Resources\NotificationsPush\NotificationPushResource;
use App\Models\NotificationPush;
use App\Services\Push\Notificateur;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateNotificationPush extends CreateRecord
{
    protected static string $resource = NotificationPushResource::class;

    protected static ?string $title = 'Nouvelle notification';

    protected static bool $canCreateAnother = false;

    public function mount(): void
    {
        abort_unless(app(Notificateur::class)->estPret(), 403, 'Clés des notifications absentes : lancez « php artisan push:cles ».');
        parent::mount();

        // « Renvoyer » : on repart d'une notification existante
        if ($depuis = NotificationPush::find(request()->integer('depuis'))) {
            $this->form->fill($depuis->only(['titre', 'corps', 'url', 'image', 'cible', 'theme', 'cible_user_id', 'cible_abonnement_id', 'cible_tournoi_id']));
        }
        // Envoi individuel depuis la liste des abonnés
        if ($abonnement = request()->integer('abonnement')) {
            $this->form->fill(['cible' => 'abonnement', 'cible_abonnement_id' => $abonnement]);
        }
    }

    protected function handleRecordCreation(array $data): Model
    {
        return app(Notificateur::class)->programmer($data + ['declencheur' => 'manuel', 'envoye_par' => auth()->id()]);
    }

    protected function getCreateFormAction(): \Filament\Actions\Action
    {
        return parent::getCreateFormAction()->label('Envoyer')->icon('heroicon-o-paper-airplane')
            ->requiresConfirmation()->modalHeading('Envoyer cette notification ?')
            ->modalDescription('Elle part immédiatement et ne pourra pas être annulée.');
    }

    protected function getCreatedNotification(): ?Notification
    {
        return Notification::make()->success()->title('Notification en cours d’envoi.')->body('Le résultat s’affiche dans l’historique.');
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
