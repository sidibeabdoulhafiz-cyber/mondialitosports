<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * Diagnostic des e-mails : php artisan mail:tester votre@adresse.com
 * Essaie chaque moyen d'envoi séparément (Brevo, SMTP de la boîte LWS en 465 et 587, sendmail du serveur)
 * et affiche l'erreur exacte de chacun, puis les lignes du .env qui marchent.
 * (En production, les envois passent par « failover » : en cas d'échec, le message finit dans le journal, sans erreur visible.)
 */
class TesterEmails extends Command
{
    protected $signature = 'mail:tester {adresse : où envoyer les e-mails d’essai}';

    protected $description = 'Teste chaque moyen d’envoi d’e-mails et affiche les erreurs';

    public function handle(): int
    {
        $etat = \App\Support\DiagnosticEmails::etat();
        $this->line('MAIL_MAILER='.$etat['principal'].' · expéditeur '.$etat['expediteur'].' · Brevo '.($etat['brevo'] ? 'configuré' : 'absent'));
        $ok = 0;
        foreach (\App\Support\DiagnosticEmails::tester($this->argument('adresse')) as $r) {
            $r['ok'] ? $this->info('OK      '.$r['libelle']) : $this->error('ÉCHEC   '.$r['libelle']);
            $ok += (int) $r['ok'];
            if ($r['erreur']) {
                $this->line('        '.$r['erreur']);
            }
            if ($r['conseil']) {
                $this->warn('        À faire : '.$r['conseil']);
            }
        }
        $this->newLine();
        $ok ? $this->info('Regardez votre boîte (et les indésirables) : un e-mail par « OK ».') : $this->error('Aucun moyen d’envoi ne marche.');

        return $ok ? self::SUCCESS : self::FAILURE;
    }
}
