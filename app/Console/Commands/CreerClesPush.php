<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Minishlink\WebPush\VAPID;

/**
 * php artisan push:cles
 * Crée les clés VAPID des notifications et les écrit dans le .env, une seule fois.
 * Si des clés existent déjà, rien ne change : les changer rendrait tous les abonnements inutilisables.
 */
class CreerClesPush extends Command
{
    protected $signature = 'push:cles {--afficher : Affiche les clés au lieu de les écrire dans le .env}';

    protected $description = 'Crée les clés VAPID des notifications Web Push (une seule fois)';

    public function handle(): int
    {
        if (filled(config('mondialito.push.cle_publique')) && filled(config('mondialito.push.cle_privee'))) {
            $this->info('Les clés des notifications existent déjà : rien à faire.');

            return self::SUCCESS;
        }

        \App\Support\OpensslWindows::configurer();
        try {
            $cles = VAPID::createVapidKeys();
        } catch (\Throwable $e) {
            $this->error('OpenSSL n’a pas pu créer les clés : '.$e->getMessage());
            $this->line('Sous Windows, indiquez le fichier openssl.cnf de PHP : variable OPENSSL_CONF (ex. C:\\wamp64\\bin\\php\\php8.4.0\\extras\\ssl\\openssl.cnf).');

            return self::FAILURE;
        }

        if ($this->option('afficher')) {
            $this->line('VAPID_PUBLIC_KEY='.$cles['publicKey']);
            $this->line('VAPID_PRIVATE_KEY='.$cles['privateKey']);

            return self::SUCCESS;
        }

        $chemin = $this->laravel->environmentFilePath();
        if (! is_file($chemin) || ! is_writable($chemin)) {
            $this->error('Fichier .env introuvable ou protégé. Relancez avec --afficher et copiez les deux lignes dans le .env.');

            return self::FAILURE;
        }

        $contenu = (string) file_get_contents($chemin);
        foreach (['VAPID_PUBLIC_KEY' => $cles['publicKey'], 'VAPID_PRIVATE_KEY' => $cles['privateKey']] as $cle => $valeur) {
            $ligne = $cle.'='.$valeur;
            $contenu = preg_match("/^{$cle}=.*$/m", $contenu)
                ? preg_replace("/^{$cle}=.*$/m", $ligne, $contenu)
                : rtrim($contenu)."\n".$ligne."\n";
        }
        file_put_contents($chemin, $contenu);
        $this->call('config:clear');

        $this->info('Clés des notifications créées et enregistrées dans le .env. Ne les changez plus.');

        return self::SUCCESS;
    }
}
