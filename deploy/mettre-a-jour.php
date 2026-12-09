<?php

/**
 * Mise à jour du site depuis GitHub (après chaque lot) :
 *
 *   php ~/mondialitosports/deploy/mettre-a-jour.php
 *
 * Sauvegarde la base, met le site en maintenance une minute au plus, récupère le code, met à jour
 * les bibliothèques et la base, puis remet le site en ligne, même si une étape échoue.
 */
require __DIR__.'/outils.php';
chdir(racine());
verifier_php();

register_shutdown_function(function () {
    artisan('up', false);   // le site revient toujours en ligne
});

// « --suite » : 2e passage lancé par ce script lui-même, avec ses propres fichiers déjà à jour
$suite = in_array('--suite', array_slice($_SERVER['argv'], 1), true);
if (! $suite) {
    etape('Sauvegarde de la base');
    sauvegarder_base();

    etape('Récupération du code');
    artisan('down --retry=60 --refresh=30', false);
    // Empreinte des scripts de mise en ligne : PHP les a déjà chargés, une nouvelle version ne servirait qu'au prochain passage
    $empreinte = function () {
        return md5(implode('', array_map('md5_file', glob(racine().'/deploy/*.php') ?: array())));
    };
    $avant = $empreinte();
    // Hébergement mutualisé : un seul fil de calcul pour Git (sinon « unable to create thread » chez LWS)
    lancer('git -C '.escapeshellarg(racine()).' config pack.threads 1', false);
    lancer('git -C '.escapeshellarg(racine()).' -c pack.threads=1 -c index.threads=1 pull --ff-only');
    if ($empreinte() !== $avant) {
        ok('Les scripts de mise en ligne ont changé : la suite tourne avec leur nouvelle version.');
        $arguments = array_map('escapeshellarg', array_slice($_SERVER['argv'], 1));
        passthru(escapeshellarg(php_bin()).' '.escapeshellarg(__FILE__).' --suite '.implode(' ', $arguments), $code);
        exit($code);
    }
}

etape('Bibliothèques');
composer('install --no-dev --optimize-autoloader --no-interaction --no-progress');

etape('Base de données');
artisan('migrate --force');

if (in_array('--fichiers-dans-public', array_slice($_SERVER['argv'], 1), true)) {
    etape('Photos');
    fichiers_dans_public();
}

// Cache en fichiers plutôt qu'en base : évite les blocages (« Deadlock ») de la table cache sous MySQL
if (in_array('--cache-fichiers', array_slice($_SERVER['argv'], 1), true)) {
    etape('Cache');
    ecrire_env('CACHE_STORE', 'file', 'Cache en fichiers (évite les blocages de la table cache)');
    @mkdir(racine().'/storage/framework/cache/data', 0775, true);
    ok('Cache en fichiers.');
}

etape('Optimisation');
artisan('optimize:clear');
artisan('optimize');
droits();
if (empty(lire_env()['FICHIERS_DANS_PUBLIC'])) {
    lier_images();
}
reparer_lien_web();
ecarter_index_html();

// Icônes : si le dossier web est un vrai dossier distinct de public/ et garde d'anciennes icônes (Laravel),
// on les remplace par celles du projet.
$web = dossier_web();
if ($web && ! is_link($web) && realpath($web) !== realpath(racine().'/public')) {
    foreach (['favicon.ico', 'favicon.svg', 'favicon-32.png', 'apple-touch-icon.png'] as $f) {
        $ancien = $web.'/'.$f;
        $neuf = racine().'/public/'.$f;
        if (is_file($ancien) && is_file($neuf) && md5_file($ancien) !== md5_file($neuf) && @copy($neuf, $ancien)) {
            ok("Icône $f remplacée dans ".$web);
        }
    }
}

// Mode « copie » : le dossier web reçoit les nouveaux fichiers publics (styles, scripts, images)
$mode = is_file(fichier_mode()) ? trim(file_get_contents(fichier_mode())) : '';
// Copie faite autrefois sans que le mode soit noté : le dossier web est un vrai dossier qui affiche le site
// (son index.php charge le projet). Sans recopie, il garderait d'anciens styles et scripts (build/).
if ($mode === '' && $web && ! is_link($web) && realpath($web) !== realpath(racine().'/public')
    && (is_file($web.'/build/manifest.json')
        || (is_file($web.'/index.php') && strpos((string) file_get_contents($web.'/index.php'), 'usePublicPath') !== false))) {
    $mode = 'copie:'.$web;
    file_put_contents(fichier_mode(), $mode);
    ok("$web est une copie du dossier public : elle sera désormais tenue à jour.");
}
if (strpos($mode, 'copie:') === 0) {
    copier_public(substr($mode, 6));
    ok('Fichiers publics recopiés dans '.substr($mode, 6));
}

artisan('up', false);
ok('Site à jour.');

/** Sauvegarde SQL compressée dans ~/sauvegardes (14 dernières gardées), sans outil externe. */
function sauvegarder_base()
{
    $e = lire_env();
    if (($e['DB_CONNECTION'] ?? 'mysql') !== 'mysql' || empty($e['DB_DATABASE'])) {
        alerte('Pas de base MySQL configurée : sauvegarde ignorée.');

        return;
    }
    try {
        $pdo = new PDO('mysql:host='.($e['DB_HOST'] ?? 'localhost').';port='.($e['DB_PORT'] ?? '3306').';dbname='.$e['DB_DATABASE'].';charset=utf8mb4',
            $e['DB_USERNAME'] ?? '', $e['DB_PASSWORD'] ?? '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $dossier = maison().'/sauvegardes';
        if (! is_dir($dossier)) {
            mkdir($dossier, 0700, true);
        }
        $fichier = $dossier.'/base-'.date('Ymd-Hi').'.sql.gz';
        $gz = gzopen($fichier, 'w6');
        gzwrite($gz, "SET FOREIGN_KEY_CHECKS=0;\nSET NAMES utf8mb4;\n");
        foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $table) {
            $creation = $pdo->query('SHOW CREATE TABLE `'.$table.'`')->fetch(PDO::FETCH_NUM)[1];
            gzwrite($gz, "\nDROP TABLE IF EXISTS `$table`;\n$creation;\n");
            $req = $pdo->query('SELECT * FROM `'.$table.'`');
            while ($ligne = $req->fetch(PDO::FETCH_ASSOC)) {
                $valeurs = array_map(function ($v) use ($pdo) {
                    return $v === null ? 'NULL' : $pdo->quote($v);
                }, array_values($ligne));
                gzwrite($gz, 'INSERT INTO `'.$table.'` VALUES ('.implode(',', $valeurs).");\n");
            }
        }
        gzwrite($gz, "SET FOREIGN_KEY_CHECKS=1;\n");
        gzclose($gz);
        $toutes = glob($dossier.'/base-*.sql.gz');
        rsort($toutes);
        foreach (array_slice($toutes, 14) as $vieille) {
            @unlink($vieille);
        }
        ok('Sauvegarde : '.$fichier);
    } catch (Throwable $ex) {
        alerte('Sauvegarde impossible ('.$ex->getMessage().') : on continue.');
    }
}
