<?php

namespace App\Jobs;

use App\Models\NotificationPush;
use App\Services\Push\Notificateur;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class EnvoyerNotificationPush implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public int $notificationId) {}

    public function handle(Notificateur $notificateur): void
    {
        $n = NotificationPush::find($this->notificationId);
        if ($n && $n->statut === 'en_attente') {
            $notificateur->envoyer($n);
        }
    }
}
