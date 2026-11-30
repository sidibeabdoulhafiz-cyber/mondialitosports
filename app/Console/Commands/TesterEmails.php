<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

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
        $a = $this->argument('adresse');
        $this->line('MAIL_MAILER='.config('mail.default').' · expéditeur '.config('mail.from.address'));
        $hote = (string) config('mail.mailers.smtp.host');
        $essais = [];
        if (config('mail.mailers.brevo.key')) {
            $essais['brevo'] = ['Brevo (API)', null];
        }
        if ($hote) {
            $base = config('mail.mailers.smtp');
            $essais['essai_actuel'] = ['SMTP actuel ('.$hote.':'.$base['port'].', '.($base['scheme'] ?: 'auto').')', $base];
            $essais['essai_465'] = ['SMTP '.$hote.':465 (SSL)', ['scheme' => 'smtps', 'port' => 465] + $base];
            $essais['essai_587'] = ['SMTP '.$hote.':587 (STARTTLS)', ['scheme' => 'smtp', 'port' => 587] + $base];
        }
        $essais['sendmail'] = ['sendmail du serveur (fonction mail de PHP)', null];

        $reussis = [];
        foreach ($essais as $nom => [$libelle, $reglages]) {
            if ($reglages) {
                config(["mail.mailers.$nom" => ['transport' => 'smtp', 'timeout' => 20] + $reglages]);
            }
            try {
                Mail::mailer($nom)->raw("E-mail d'essai Mondialito Sports\nMoyen d'envoi : $libelle\n".now()->format('d/m/Y H:i:s'),
                    fn ($m) => $m->to($a)->subject('Essai d’envoi · '.$libelle));
                $this->info("OK      $libelle");
                $reussis[$nom] = $reglages;
            } catch (\Throwable $e) {
                $this->error("ÉCHEC   $libelle");
                $this->line('        '.mb_substr(preg_replace('/\s+/', ' ', $e->getMessage()), 0, 300));
            }
        }

        $this->newLine();
        if (! $reussis) {
            $this->error('Aucun moyen d’envoi ne marche. Vérifiez MAIL_USERNAME / MAIL_PASSWORD (adresse complète et mot de passe de la boîte), ou ajoutez une clé Brevo.');

            return self::FAILURE;
        }
        $this->info('Regardez votre boîte (et les indésirables) : un e-mail par « OK ».');
        if (isset($reussis['essai_465']) || isset($reussis['essai_587'])) {
            $r = $reussis['essai_465'] ?? $reussis['essai_587'];
            if (! isset($reussis['essai_actuel'])) {
                $this->warn("Dans le .env, mettez : MAIL_SCHEME={$r['scheme']} et MAIL_PORT={$r['port']}, puis : php artisan optimize");
            }
        } elseif (isset($reussis['sendmail']) && ! isset($reussis['brevo'])) {
            $this->warn('Seul sendmail marche : il est utilisé automatiquement en secours (MAIL_MAILER=failover).');
        }

        return self::SUCCESS;
    }
}
