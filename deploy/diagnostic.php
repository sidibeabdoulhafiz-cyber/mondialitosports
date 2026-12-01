<?php
/**
 * Diagnostic de la mise en ligne : php ~/mondialitosports/deploy/diagnostic.php
 * Copiez tout ce qui s'affiche et envoyez-le (aucun mot de passe n'est affiché).
 */
require __DIR__.'/outils.php';

$ligne = function ($k, $v) { printf("%-28s %s\n", $k, $v); };
echo "=== Diagnostic Mondialito Sports ===\n";
$ligne('PHP', PHP_VERSION.' ('.php_bin().')');
$ligne('Dossier personnel', maison());
$ligne('Projet', racine());
// Version du code en place : la dernière mise à jour est-elle bien arrivée ?
$version = trim((string) shell_exec('git -C '.escapeshellarg(racine()).' log -1 --format="%h %ci %s" 2>&1'));
$ligne('Version du site', $version !== '' ? mb_substr($version, 0, 110) : 'inconnue');

// Icône de l'onglet (favicon) : celle du projet et celle réellement servie dans le dossier web
$favProjet = racine().'/public/favicon.ico';
$ligne('Favicon du projet', is_file($favProjet) ? filesize($favProjet).' octets, '.substr(md5_file($favProjet), 0, 8) : 'ABSENT');
foreach (array('htdocs', 'public_html', 'www') as $nom) {
    $f = maison().'/'.$nom.'/favicon.ico';
    if (is_file($f)) {
        $meme = is_file($favProjet) && md5_file($f) === md5_file($favProjet);
        $ligne("  servi par $nom", filesize($f).' octets, '.substr(md5_file($f), 0, 8).($meme ? ' (identique : OK)' : '  (DIFFÉRENT : ancienne icône)'));
    }
}

// Dossiers web possibles et ce qu'ils contiennent
foreach (array('htdocs', 'public_html', 'www') as $nom) {
    $d = maison().'/'.$nom;
    if (! is_dir($d) && ! is_link($d)) {
        continue;
    }
    $cible = is_link($d) ? ' -> '.readlink($d).(strpos(readlink($d), '/') === 0 ? '  (LIEN ABSOLU : à corriger)' : '  (lien relatif)') : '';
    $ligne("Dossier web $nom", $d.$cible);
    $fichiers = @scandir($d) ?: array();
    $ligne('  contenu', implode(' ', array_slice(array_diff($fichiers, array('.', '..')), 0, 25)));
    // Un niveau plus bas : sous-dossiers et liens (avec leur cible)
    foreach (array_diff($fichiers, array('.', '..')) as $f) {
        $p = $d.'/'.$f;
        if (is_link($p)) {
            $ligne("  lien $f", '-> '.readlink($p).(file_exists($p) ? '' : '  (CASSÉ)'));
        } elseif (is_dir($p)) {
            $sous = array_slice(array_diff(@scandir($p) ?: array(), array('.', '..')), 0, 15);
            $ligne("  dossier $f", implode(' ', $sous));
            if (is_link($p.'/storage')) {
                $ligne("    $f/storage", '-> '.readlink($p.'/storage').(file_exists($p.'/storage') ? '' : '  (CASSÉ)'));
            }
        }
    }
    foreach (array('index.html', 'index.htm', 'index.php', '.htaccess') as $f) {
        if (is_file($d.'/'.$f)) {
            $ligne("  $f", filesize($d.'/'.$f).' octets'.($f === 'index.php' && strpos(file_get_contents($d.'/'.$f), 'handleRequest') !== false ? ' (site Mondialito)' : ''));
        }
    }
}
foreach (glob(maison().'/htdocs.ancien*') ?: array() as $a) {
    $ligne('Ancien dossier gardé', $a);
}
$ligne('Photos rangées dans', (lire_env()['FICHIERS_DANS_PUBLIC'] ?? '') === 'true' ? 'public/storage (vrai dossier)' : 'storage/app/public (par un lien)');
$img = racine().'/public/storage';
$ligne('Lien des images', is_link($img) ? readlink($img).(strpos(readlink($img), '/') === 0 ? '  (ABSOLU : à corriger)' : '  (relatif)') : 'absent');
$ligne('Mode de branchement', is_file(fichier_mode()) ? trim(file_get_contents(fichier_mode())) : '(aucun : --lier-public pas encore fait)');
$ligne('Installation faite', is_file(racine().'/storage/app/.installation-faite') ? 'oui' : 'non');

$env = lire_env();
$ligne('.env présent', is_file(racine().'/.env') ? 'oui' : 'NON');
$ligne('APP_URL', $env['APP_URL'] ?? '?');
$ligne('APP_KEY', empty($env['APP_KEY']) ? 'VIDE' : 'ok');
$ligne('DB_HOST', $env['DB_HOST'] ?? '?');
try {
    new PDO('mysql:host='.($env['DB_HOST'] ?? 'localhost').';port='.($env['DB_PORT'] ?? '3306').';dbname='.($env['DB_DATABASE'] ?? ''), $env['DB_USERNAME'] ?? '', $env['DB_PASSWORD'] ?? '');
    $ligne('Connexion à la base', 'ok');
} catch (Throwable $e) {
    $ligne('Connexion à la base', 'ÉCHEC : '.$e->getMessage());
}

// Le domaine pointe-t-il vers ce serveur ?
$ligne('Nom du serveur', gethostname());
$ligne('IP du serveur', @gethostbyname(gethostname()));
$ligne('IP de mondialitosports.com', @gethostbyname('mondialitosports.com'));
$ligne('IP de www.', @gethostbyname('www.mondialitosports.com'));

// Ce que le domaine renvoie vraiment
foreach (array('http://mondialitosports.com/', 'https://mondialitosports.com/') as $url) {
    $ctx = stream_context_create(array('http' => array('timeout' => 15, 'ignore_errors' => true, 'follow_location' => 0), 'ssl' => array('verify_peer' => false, 'verify_peer_name' => false)));
    $page = @file_get_contents($url, false, $ctx);
    $statut = isset($http_response_header[0]) ? $http_response_header[0] : 'pas de réponse';
    $titre = preg_match('/<title>(.*?)<\/title>/is', (string) $page, $m) ? trim($m[1]) : '';
    $ligne("Réponse $url", $statut.($titre ? " · titre : $titre" : ''));
    if (strpos($url, 'https') === 0) {
        $ligne('  icône dans la page', strpos((string) $page, 'favicon.svg?v=4') !== false ? 'nouvelle (favicon.svg?v=4)' : 'ANCIENNE ou absente');
    }
}

// L'icône telle que les visiteurs la reçoivent, comparée au fichier du projet
foreach (array('favicon.ico', 'favicon-32.png', 'favicon.svg') as $f) {
    $ctx = stream_context_create(array('http' => array('timeout' => 15, 'ignore_errors' => true), 'ssl' => array('verify_peer' => false, 'verify_peer_name' => false)));
    $recu = @file_get_contents('https://mondialitosports.com/'.$f.'?diagnostic='.time(), false, $ctx);
    $local = racine().'/public/'.$f;
    $ok = $recu !== false && is_file($local) && md5($recu) === md5_file($local);
    $ligne("Icône /$f", ($http_response_header[0] ?? 'pas de réponse').' · '.($ok ? 'identique au projet : OK' : 'DIFFÉRENTE du projet'));
}

// Images vues de l'extérieur : un fichier du site et une photo envoyée
$photo = null;
foreach (array('actualites', 'tournois', 'equipes', 'annonces', 'matchs', 'logos') as $dossier) {
    $base = (lire_env()['FICHIERS_DANS_PUBLIC'] ?? '') === 'true' ? racine().'/public/storage' : racine().'/storage/app/public';
    $liste = glob($base.'/'.$dossier.'/*.{jpg,jpeg,png,webp}', GLOB_BRACE) ?: array();
    if ($liste) {
        $photo = '/storage/'.$dossier.'/'.basename($liste[0]);
        break;
    }
}
$ligne('Photos envoyées (fichiers)', count(glob(racine().'/storage/app/public/*/*') ?: array()));
foreach (array_filter(array('/images/logo-blanc.png', $photo)) as $chemin) {
    $ctx = stream_context_create(array('http' => array('timeout' => 15, 'ignore_errors' => true, 'method' => 'GET'), 'ssl' => array('verify_peer' => false, 'verify_peer_name' => false)));
    $donnees = @file_get_contents('https://mondialitosports.com'.$chemin, false, $ctx);
    $type = '';
    foreach ($http_response_header ?? array() as $h) {
        if (stripos($h, 'Content-Type:') === 0) {
            $type = trim(substr($h, 13));
        }
    }
    $ligne("Image $chemin", ($http_response_header[0] ?? 'pas de réponse').' · '.$type.' · '.strlen((string) $donnees).' octets');
}

// Dernière erreur du site
$logs = glob(racine().'/storage/logs/laravel*.log') ?: array();
rsort($logs);
if ($logs) {
    $contenu = file_get_contents($logs[0]);
    if (preg_match_all('/^\[([^\]]+)\] \w+\.(ERROR|CRITICAL): ([^\n]{0,300})/m', $contenu, $m)) {
        $ligne('Dernière erreur', end($m[1]).' · '.end($m[3]));
    }
}
echo "=== Fin ===\n";
