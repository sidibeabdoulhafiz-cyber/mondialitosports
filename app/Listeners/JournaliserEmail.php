<?php

namespace App\Listeners;

use App\Models\EmailJournal;
use Illuminate\Mail\Events\MessageSent;

/** Chaque e-mail réellement remis au service d'envoi (Brevo, SMTP…) est noté dans le journal des e-mails. */
class JournaliserEmail
{
    public function handle(MessageSent $event): void
    {
        $m = $event->message;
        $modele = $event->data['__laravel_mailable'] ?? null;
        $demande = $event->data['demandeId'] ?? null;
        foreach (array_merge($m->getTo(), $m->getCc(), $m->getBcc()) as $adresse) {
            rescue(fn () => EmailJournal::create([
                'destinataire' => mb_substr($adresse->getAddress(), 0, 190),
                'sujet' => mb_substr((string) $m->getSubject(), 0, 255),
                'modele' => $modele ? class_basename($modele) : null,
                'statut' => 'envoye',
                'demande_contact_id' => is_numeric($demande) ? (int) $demande : null,
            ]), report: false);
        }
    }
}
