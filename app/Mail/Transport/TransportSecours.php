<?php

namespace App\Mail\Transport;

use App\Models\EmailJournal;
use App\Support\DiagnosticEmails;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\RawMessage;

/**
 * Envoi de secours journalisé (remplace le « failover » de Laravel, qui avalait les erreurs et rangeait en dernier
 * recours les e-mails dans un fichier journal : personne ne les recevait et personne ne le savait).
 *
 * Essaie chaque moyen dans l'ordre (Brevo, boîte e-mail LWS en SMTP, sendmail du serveur), note dans journal_emails
 * celui qui a porté le message ou l'erreur exacte de chacun. Si tout échoue : aucune erreur 500 pour l'utilisateur,
 * mais une ligne « échec » visible dans Réglages → E-mails et dans le journal Laravel (sans le contenu du message).
 */
final class TransportSecours implements TransportInterface
{
    /** Moyen qui a porté le dernier e-mail (lu par App\Listeners\JournaliserEmail pour le journal). */
    public static ?string $dernierMoyen = null;

    /** @param  array<string, \Closure(): TransportInterface>  $moyens  nom => fabrique du transport */
    public function __construct(private array $moyens) {}

    public function send(RawMessage $message, ?Envelope $envelope = null): ?SentMessage
    {
        $erreurs = [];
        foreach ($this->moyens as $nom => $fabrique) {
            try {
                $envoye = $fabrique()->send($message, $envelope);
                self::$dernierMoyen = $nom;
                if ($erreurs) {
                    Log::warning('E-mail parti par '.$nom.' après échec des moyens précédents', ['erreurs' => $erreurs]);
                }

                return $envoye;
            } catch (\Throwable $e) {
                $erreurs[] = $nom.' : '.DiagnosticEmails::nettoyer($e->getMessage());
            }
        }
        $this->noterEchec($message, $erreurs ?: ['aucun moyen d’envoi configuré']);
        Log::error('E-mail non envoyé', ['sujet' => $message instanceof Email ? preg_replace('/\b\d{6}\b/', '••••••', (string) $message->getSubject()) : null, 'erreurs' => $erreurs]);

        return null;
    }

    private function noterEchec(RawMessage $message, array $erreurs): void
    {
        if (! $message instanceof Email) {
            return;
        }
        foreach ($message->getTo() as $a) {
            rescue(fn () => EmailJournal::create(['destinataire' => mb_substr($a->getAddress(), 0, 190), 'sujet' => EmailJournal::masquer((string) $message->getSubject()),
                'statut' => 'echec', 'erreur' => implode("\n", $erreurs)]), report: false);
        }
    }

    public function __toString(): string
    {
        return 'secours('.implode(', ', array_keys($this->moyens)).')';
    }
}
