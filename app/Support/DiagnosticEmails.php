<?php

namespace App\Support;

use Illuminate\Support\Facades\Mail;

/**
 * Moyens d'envoi des e-mails et leur diagnostic (Réglages → E-mails, « php artisan mail:tester »).
 * Aucune clé ni aucun mot de passe n'est jamais affiché ou noté : seulement « configuré » ou non.
 */
final class DiagnosticEmails
{
    public const LIBELLES = [
        'brevo' => 'Brevo (API)',
        'smtp' => 'Boîte e-mail (SMTP)',
        'sendmail' => 'Serveur (sendmail)',
    ];

    /** Moyens utilisés, dans l'ordre, d'après la configuration du moment (.env + Réglages → E-mails). */
    public static function moyens(): array
    {
        return array_values(array_filter([
            filled(config('mail.mailers.brevo.key')) ? 'brevo' : null,
            filled(config('mail.mailers.smtp.host')) && filled(config('mail.mailers.smtp.username')) ? 'smtp' : null,
            config('mail.sendmail_secours', true) ? 'sendmail' : null,
        ]));
    }

    /** État lisible de la configuration, sans aucun secret. */
    public static function etat(): array
    {
        $smtp = config('mail.mailers.smtp');

        return [
            'principal' => (string) config('mail.default'),
            'expediteur' => (string) config('mail.from.address'),
            'nom' => (string) config('mail.from.name'),
            'brevo' => filled(config('mail.mailers.brevo.key')),
            'smtp' => filled($smtp['host'] ?? null) && filled($smtp['username'] ?? null) ? ($smtp['host'].':'.$smtp['port']) : null,
            'moyens' => self::moyens(),
        ];
    }

    /**
     * Envoie un e-mail d'essai par chaque moyen, séparément.
     *
     * @return list<array{moyen: string, libelle: string, ok: bool, erreur: ?string, conseil: ?string}>
     */
    public static function tester(string $adresse): array
    {
        $essais = [];
        if (filled(config('mail.mailers.brevo.key'))) {
            $essais['brevo'] = [self::LIBELLES['brevo'], null];
        }
        $smtp = config('mail.mailers.smtp');
        if (filled($smtp['host'] ?? null)) {
            $essais['essai_smtp'] = ['Boîte e-mail (SMTP '.$smtp['host'].':'.$smtp['port'].')', $smtp];
            foreach ([465 => 'smtps', 587 => 'smtp'] as $port => $scheme) {
                if ((int) $smtp['port'] !== $port) {
                    $essais['essai_'.$port] = ['Boîte e-mail (SMTP port '.$port.')', ['scheme' => $scheme, 'port' => $port] + $smtp];
                }
            }
        }
        $essais['sendmail'] = [self::LIBELLES['sendmail'], null];

        $resultats = [];
        foreach ($essais as $nom => [$libelle, $reglages]) {
            if ($reglages) {
                config(["mail.mailers.$nom" => ['transport' => 'smtp', 'timeout' => 20] + $reglages]);
                app('mail.manager')->purge($nom);
            }
            try {
                Mail::mailer($nom)->raw("E-mail d'essai Mondialito Sports\nMoyen d'envoi : $libelle\n".now()->format('d/m/Y H:i:s'),
                    fn ($m) => $m->to($adresse)->subject('Essai d’envoi · '.$libelle));
                $resultats[] = ['moyen' => $nom, 'libelle' => $libelle, 'ok' => true, 'erreur' => null,
                    'conseil' => $nom === 'sendmail' ? 'Accepté par le serveur, mais la livraison n’est pas garantie (souvent en indésirables ou perdu). Préférez Brevo.' : null];
            } catch (\Throwable $e) {
                $msg = self::nettoyer($e->getMessage());
                $resultats[] = ['moyen' => $nom, 'libelle' => $libelle, 'ok' => false, 'erreur' => $msg, 'conseil' => self::conseil($msg)];
            }
        }

        return $resultats;
    }

    /** Message d'erreur sur une ligne, sans clé API ni mot de passe. */
    public static function nettoyer(string $message): string
    {
        $m = preg_replace('/\s+/', ' ', $message);
        $m = preg_replace('/xkeysib-[A-Za-z0-9-]+/', 'xkeysib-•••', $m);
        foreach (array_filter([config('mail.mailers.smtp.password'), config('mail.mailers.brevo.key')]) as $secret) {
            $m = str_replace((string) $secret, '•••', $m);
        }

        return mb_substr(trim($m), 0, 400);
    }

    /** Ce qu'il faut faire, en français simple, selon l'erreur. */
    public static function conseil(string $erreur): ?string
    {
        $e = mb_strtolower($erreur);

        return match (true) {
            str_contains($e, 'ip address') || str_contains($e, 'unrecognised ip') || str_contains($e, 'unrecognized ip')
                => 'Brevo bloque l’adresse IP du serveur. Brevo → Paramètres → Sécurité → « IP autorisées » : désactivez le blocage (ou ajoutez l’IP indiquée).',
            str_contains($e, 'sender') && (str_contains($e, 'valid') || str_contains($e, 'not') || str_contains($e, 'verif'))
                => 'L’adresse d’expédition n’est pas validée chez Brevo. Brevo → Expéditeurs, domaines → ajoutez et validez l’adresse (ou le domaine mondialitosports.com), puis mettez la même adresse ici.',
            str_contains($e, 'key not found') || str_contains($e, 'unauthorized') || str_contains($e, '401') || str_contains($e, 'invalid api')
                => 'Clé Brevo refusée. Créez une clé « API » (pas une clé SMTP) : Brevo → SMTP & API → Clés API, puis collez-la ici.',
            str_contains($e, 'not activated') || str_contains($e, 'account') && str_contains($e, 'suspend')
                => 'Le compte Brevo n’est pas activé ou est suspendu : voir le tableau de bord Brevo.',
            str_contains($e, 'authenticate') || str_contains($e, 'authentication') || str_contains($e, '535')
                => 'Identifiant ou mot de passe de la boîte e-mail refusé : MAIL_USERNAME doit être l’adresse complète, MAIL_PASSWORD son mot de passe.',
            str_contains($e, 'connection could not be established') || str_contains($e, 'timed out') || str_contains($e, 'connection refused')
                => 'Le serveur n’arrive pas à joindre ce service (port bloqué ou mauvais hôte). Essayez un autre port, ou Brevo.',
            str_contains($e, 'sendmail') || str_contains($e, 'proc_open') || str_contains($e, 'mail()')
                => 'L’envoi direct par le serveur n’est pas disponible chez l’hébergeur.',
            default => null,
        };
    }
}
