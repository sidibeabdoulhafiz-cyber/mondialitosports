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
    foreach (array('index.html', 'index.htm', 'index.php', '.htaccess') as $f) {
        if (is_file($d.'/'.$f)) {
            $ligne("  $f", filesize($d.'/'.$f).' octets'.($f === 'index.php' && strpos(file_get_contents($d.'/'.$f), 'handleRequest') !== false ? ' (site Mondialito)' : ''));
        }
    }
}
foreach (glob(maison().'/htdocs.ancien*') ?: array() as $a) {
    $ligne('Ancien dossier gardé', $a);
}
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
}

// Dernière erreur du site
$logs = glob(racine().'/storage/logs/laravel*.log') ?: array();
rsort($logs);
if ($logs) {
    $contenu = file_get_contents($logs[0]);
    if (preg_match_all('/^\[[^\]]+\] \w+\.(ERROR|CRITICAL): ([^\n]{0,300})/m', $contenu, $m)) {
        $ligne('Dernière erreur', end($m[2]));
    }
}
echo "=== Fin ===\n";
