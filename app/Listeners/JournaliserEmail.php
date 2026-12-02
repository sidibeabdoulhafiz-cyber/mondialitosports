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
        // Moyen réel : celui du secours (brevo, smtp, sendmail) ; « log » = écrit dans un fichier, personne ne le reçoit
        $moyen = \App\Mail\Transport\TransportSecours::$dernierMoyen ?? (string) config('mail.default');
        \App\Mail\Transport\TransportSecours::$dernierMoyen = null;
        foreach (array_merge($m->getTo(), $m->getCc(), $m->getBcc()) as $adresse) {
            rescue(fn () => EmailJournal::create([
                'destinataire' => mb_substr($adresse->getAddress(), 0, 190),
                'sujet' => EmailJournal::masquer((string) $m->getSubject()),
                'modele' => $modele ? class_basename($modele) : null,
                'statut' => $moyen === 'log' ? 'non_envoye' : 'envoye',
                'moyen' => $moyen,
                'demande_contact_id' => is_numeric($demande) ? (int) $demande : null,
            ]), report: false);
        }
    }
}
