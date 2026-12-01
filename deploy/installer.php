<?php
/**
 * Première installation de Mondialito Sports sur l'hébergement LWS.
 *
 *   php ~/mondialitosports/deploy/installer.php                  (1er passage : crée le .env et s'arrête)
 *   php ~/mondialitosports/deploy/installer.php --lier-public     (2e passage : installe et branche le domaine)
 *
 * Sans risque à relancer : chaque étape vérifie ce qui est déjà fait.
 */
require __DIR__.'/outils.php';

$options = array_slice($_SERVER['argv'], 1);
chdir(racine());

etape('1/8 PHP et extensions');
verifier_php();
verifier_extensions();

etape('2/8 Bibliothèques (Composer)');
composer('install --no-dev --optimize-autoloader --no-interaction --no-progress');

etape('3/8 Fichier .env');
if (! is_file('.env')) {
    copy('.env.production.example', '.env');
    @chmod('.env', 0600);
    alerte('Le fichier .env vient d’être créé à partir du modèle.');
    alerte('Remplissez-le (gestionnaire de fichiers LWS > dossier mondialitosports > .env) : DB_HOST, DB_DATABASE, DB_USERNAME,');
    alerte('DB_PASSWORD, MAIL_HOST, MAIL_USERNAME, MAIL_PASSWORD, SASPAY_SECRET_KEY… puis relancez :');
    echo '   '.php_bin().' '.racine()."/deploy/installer.php --lier-public\n";
    exit(0);
}
$a_remplir = array();
foreach (file('.env', FILE_IGNORE_NEW_LINES) as $n => $ligne) {
    if (preg_match('/^([A-Z0-9_]+)=<[a-z]/', $ligne, $m)) {
        $a_remplir[] = $m[1].' (ligne '.($n + 1).')';
    }
}
if ($a_remplir) {
    erreur("Le .env contient encore des valeurs à remplacer : ".implode(', ', $a_remplir));
}
@chmod('.env', 0600);
$env = lire_env();
if (empty($env['APP_KEY'])) {
    artisan('key:generate --force');
}
ok('.env : OK');

etape('4/8 Base de données');
$premiere = ! is_file('storage/app/.installation-faite');
artisan('migrate --force');
if ($premiere) {
    artisan('db:seed --force');   // postes, villes, types de tournoi : aucune donnée de démonstration en production
}

etape('5/8 Images et fichiers publics');
if (! lier_images()) {
    alerte('Lien des images (public/storage) impossible : les photos envoyées ne s’afficheront pas.');
}
droits();

etape('6/8 Clés des notifications');
$env = lire_env();
if (empty($env['VAPID_PUBLIC_KEY'])) {
    artisan('push:cles');
} else {
    ok('Déjà créées (ne jamais les changer).');
}

etape('7/8 Compte administrateur');
if ($premiere) {
    artisan('mondialito:admin');
} else {
    ok('Déjà créé.');
}

etape('8/8 Optimisation');
artisan('optimize:clear');
artisan('optimize');
touch('storage/app/.installation-faite');

// Le domaine doit afficher le dossier public/ du projet
$web = dossier_web();
$public = racine().'/public';
if (! $web) {
    alerte('Dossier web (htdocs) introuvable : dites-moi quel dossier votre domaine affiche.');
} elseif (is_link($web) && realpath($web) === realpath($public) && ! in_array('--copier-public', $options, true)) {
    reparer_lien_web();
    ok("Le dossier web mène au site ($web → ".readlink($web).').');
} elseif (in_array('--lier-public', $options, true) || in_array('--copier-public', $options, true)) {
    $ancien = $web.'.ancien.'.date('Ymd-His');
    $libre = false;   // le dossier web a-t-il pu être remplacé ?
    if (is_link($web)) {
        $libre = @unlink($web);
    } elseif (@rename($web, $ancien)) {
        $libre = true;
        ok("Ancien contenu de $web gardé dans $ancien");
    }
    if ($libre && ! in_array('--copier-public', $options, true) && lier_relatif($public, $web)) {
        file_put_contents(fichier_mode(), 'lien');
        ok("$web affiche maintenant le site (lien vers $public).");
    } else {
        // Hébergement qui refuse de remplacer le dossier web ou les liens : on copie public/ dedans.
        if (! $libre && is_dir($web)) {
            ranger_ancien_contenu($web);
        }
        copier_public($web);
        file_put_contents(fichier_mode(), 'copie:'.$web);
        ok("$web affiche maintenant le site (copie du dossier public, tenue à jour par mettre-a-jour.php).");
    }
} else {
    echo "\n";
    alerte("Le domaine affiche encore l’ancien dossier $web. Pour afficher le site, relancez :");
    echo '   '.php_bin().' '.racine()."/deploy/installer.php --lier-public\n";
}

ecarter_index_html();

echo "\n";
ok('Installation terminée.');
echo "Tâche planifiée à créer dans le panneau LWS (Tâches cron), toutes les minutes :\n\n";
echo '   '.php_bin().' '.racine()."/artisan schedule:run > /dev/null 2>&1\n\n";
