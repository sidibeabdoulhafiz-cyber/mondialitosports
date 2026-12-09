<?php
/**
 * Outils communs aux scripts d'installation et de mise à jour.
 * Écrits en PHP seul (compatible PHP 7) : ils fonctionnent dans les terminaux restreints des hébergements
 * mutualisés (LWS), où des commandes Linux comme dirname, grep ou find n'existent pas.
 */

error_reporting(E_ALL);
ini_set('display_errors', '1');

const RACINE = __DIR__.'/..';

function couleur($code, $texte) { return "\033[".$code.'m'.$texte."\033[0m"; }
function etape($t) { echo "\n".couleur('1;34', '▶ '.$t)."\n"; }
function ok($t) { echo couleur('32', $t)."\n"; }
function alerte($t) { echo couleur('33', $t)."\n"; }
function erreur($t) { echo couleur('31', $t)."\n"; exit(1); }

function racine() { return realpath(RACINE) ?: RACINE; }

/** Dossier personnel : variable HOME, sinon le dossier qui contient le projet. */
function maison() {
    $h = getenv('HOME');

    return ($h && is_dir($h)) ? rtrim($h, '/') : dirname(racine());
}

function fonction_permise($f) {
    $interdites = array_map('trim', explode(',', (string) ini_get('disable_functions')));

    return function_exists($f) && ! in_array($f, $interdites, true);
}

/** PHP utilisé pour lancer artisan et Composer : celui qui exécute ce script (8.3 minimum). */
function php_bin() {
    $b = PHP_BINARY;
    if ($b === '' || stripos(basename($b), 'fpm') !== false || stripos(basename($b), 'cgi') !== false) {
        $b = 'php';
    }

    return $b;
}

/** Autres PHP 8.3+ installés (quand le terminal démarre sur une version plus ancienne). */
function autres_php() {
    $liste = array();
    foreach (array('8.4', '8.3') as $v) {
        $court = str_replace('.', '', $v);
        foreach (array("/usr/bin/php$v", "/usr/local/bin/php$v", "/usr/local/php$v/bin/php", "/opt/php$v/bin/php",
            "/opt/alt/php$court/usr/bin/php", "/opt/cpanel/ea-php$court/root/usr/bin/php", "/usr/bin/php$court", "/usr/local/bin/php$court") as $c) {
            if (@is_executable($c)) {
                $liste[] = $c;
            }
        }
    }

    return array_values(array_unique($liste));
}

function verifier_php() {
    if (version_compare(PHP_VERSION, '8.3.0', '>=')) {
        ok('PHP '.PHP_VERSION.' : OK');

        return;
    }
    $autres = autres_php();
    if ($autres) {
        alerte('Ce terminal utilise PHP '.PHP_VERSION.'. Relancez avec PHP 8.3 ou plus, par exemple :');
        echo '   '.$autres[0].' '.$_SERVER['argv'][0].' '.implode(' ', array_slice($_SERVER['argv'], 1))."\n";
        exit(1);
    }
    erreur('PHP '.PHP_VERSION.' : il faut PHP 8.3 ou plus. Dans le panneau LWS, « Configuration PHP » ou « Version PHP », choisissez 8.3 ou 8.4 (site et ligne de commande), puis relancez.');
}

function verifier_extensions() {
    $manque = array();
    foreach (array('ctype', 'curl', 'dom', 'fileinfo', 'gd', 'intl', 'mbstring', 'openssl', 'pdo_mysql', 'tokenizer', 'xml', 'zip') as $e) {
        if (! extension_loaded($e)) {
            $manque[] = $e;
        }
    }
    if (extension_loaded('gd') && ! function_exists('imagettftext')) {
        $manque[] = 'gd avec FreeType (images de partage)';
    }
    foreach (array('proc_open', 'passthru') as $f) {
        if (! fonction_permise($f)) {
            $manque[] = "fonction $f (désactivée)";
        }
    }
    if ($manque) {
        erreur('Il manque : '.implode(', ', $manque).". Activez-les dans le panneau LWS (Configuration PHP > extensions), puis relancez.");
    }
    if (! extension_loaded('bcmath') && ! extension_loaded('gmp')) {
        alerte('Conseil : activez bcmath ou gmp (notifications plus rapides).');
    }
    ok('Extensions PHP : OK');
}

/** Lance une commande et arrête tout en cas d'échec. */
function lancer($commande, $obligatoire = true) {
    echo couleur('90', '$ '.$commande)."\n";
    passthru($commande, $code);
    if ($code !== 0 && $obligatoire) {
        erreur("La commande a échoué (code $code). Envoyez une capture de ce qui est affiché au-dessus.");
    }

    return $code === 0;
}

function artisan($args, $obligatoire = true) {
    return lancer(escapeshellarg(php_bin()).' '.escapeshellarg(racine().'/artisan').' '.$args, $obligatoire);
}

/** Composer : téléchargé une fois dans le projet (composer.phar), lancé avec le même PHP. */
function composer($args) {
    $phar = racine().'/composer.phar';
    if (! is_file($phar)) {
        alerte('Téléchargement de Composer…');
        $setup = racine().'/storage/composer-setup.php';
        if (! @copy('https://getcomposer.org/installer', $setup)) {
            erreur('Impossible de télécharger Composer (accès internet sortant bloqué ?). Contactez le support LWS.');
        }
        lancer(escapeshellarg(php_bin()).' '.escapeshellarg($setup).' --install-dir='.escapeshellarg(racine()).' --filename=composer.phar --quiet');
        @unlink($setup);
    }
    if (! getenv('COMPOSER_HOME')) {
        putenv('COMPOSER_HOME='.racine().'/storage/composer');
    }
    lancer(escapeshellarg(php_bin()).' '.escapeshellarg($phar).' '.$args.' --working-dir='.escapeshellarg(racine()));
}

function lire_env() {
    $valeurs = array();
    $f = racine().'/.env';
    if (! is_file($f)) {
        return $valeurs;
    }
    foreach (file($f, FILE_IGNORE_NEW_LINES) as $ligne) {
        if (preg_match('/^\s*([A-Z0-9_]+)\s*=\s*(.*)$/', $ligne, $m)) {
            $valeurs[$m[1]] = trim($m[2], " \t\"'");
        }
    }

    return $valeurs;
}

function droits() {
    foreach (array('storage', 'bootstrap/cache') as $d) {
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(racine().'/'.$d, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
        @chmod(racine().'/'.$d, 0775);
        foreach ($it as $f) {
            @chmod($f->getPathname(), $f->isDir() ? 0775 : 0664);
        }
    }
}

/**
 * Dossiers web possibles du domaine (htdocs chez LWS, public_html chez cPanel), dans le dossier personnel, au-dessus,
 * ou à la racine. Chez LWS, le dossier personnel est /home et le site est servi depuis /htdocs : /home/htdocs n'y est
 * qu'un lien vers lui-même (vu au diagnostic du 09/12/2026).
 */
function dossiers_web_possibles() {
    $bases = array_unique(array(maison(), dirname(maison()), dirname(racine()), ''));
    $liste = array();
    foreach ($bases as $base) {
        foreach (array('htdocs', 'public_html', 'www') as $nom) {
            $d = rtrim($base, '/').'/'.$nom;
            if ((is_dir($d) || is_link($d)) && ! in_array($d, $liste, true)) {
                $liste[] = $d;
            }
        }
    }

    return $liste;
}

/** Le dossier contient-il un site (le nôtre ou une copie) ? */
function affiche_un_site($d) {
    return is_file($d.'/index.php') || is_file($d.'/build/manifest.json') || is_file($d.'/favicon.ico');
}

/** Dossier web du domaine : celui qui affiche réellement un site, sinon le premier trouvé. */
function dossier_web() {
    $liste = dossiers_web_possibles();
    foreach ($liste as $d) {
        if (affiche_un_site($d)) {
            return $d;
        }
    }

    return $liste ? $liste[0] : null;
}

function fichier_mode() { return racine().'/storage/app/.mode-public'; }

/** Copie récursive (mode « copie » : le dossier web reçoit le contenu de public/). */
function copier_dossier($de, $vers, $sauf = array()) {
    if (! is_dir($vers)) {
        mkdir($vers, 0755, true);
    }
    foreach (scandir($de) as $f) {
        if ($f === '.' || $f === '..' || in_array($f, $sauf, true)) {
            continue;
        }
        $a = $de.'/'.$f;
        $b = $vers.'/'.$f;
        if (is_dir($a) && ! is_link($a)) {
            copier_dossier($a, $b);
        } else {
            copy($a, $b);
        }
    }
}

/** index.php du dossier web en mode copie : il charge le projet situé à côté. */
function ecrire_index_copie($web) {
    $source = file_get_contents(racine().'/public/index.php');
    // Chemin relatif au dossier web : le serveur web ne voit pas forcément les mêmes chemins que le terminal
    $source = str_replace("__DIR__.'/../", "__DIR__.'/".chemin_relatif($web, racine())."/", $source);
    $source = str_replace('$app->handleRequest(', '$app->usePublicPath(__DIR__);'."\n\n".'$app->handleRequest(', $source);
    file_put_contents($web.'/index.php', $source);
}

function copier_public($web) {
    // Première recopie dans ce dossier : l'index.php qui affiche le site aujourd'hui est gardé (retour arrière possible)
    if (is_file($web.'/index.php') && ! is_file($web.'/index.php.avant-copie')) {
        @copy($web.'/index.php', $web.'/index.php.avant-copie');
    }
    copier_dossier(racine().'/public', $web, array('index.php', 'storage', 'hot'));
    ecrire_index_copie($web);
    if (! lier_relatif(racine().'/storage/app/public', $web.'/storage')) {
        alerte('Lien des images impossible : les photos envoyées ne s’afficheront pas. Contactez-moi avec ce message.');
    }
}

/** Le dossier web ne peut pas être remplacé : son ancien contenu part dans _ancien/ (la page LWS par défaut ne masque plus le site). */
function ranger_ancien_contenu($web) {
    $garde = $web.'/_ancien';
    foreach (scandir($web) as $f) {
        if (in_array($f, array('.', '..', '_ancien', '.well-known'), true)) {
            continue;
        }
        if (! is_dir($garde)) {
            mkdir($garde, 0755);
        }
        @rename($web.'/'.$f, $garde.'/'.$f);
    }
    // Personne ne doit pouvoir lire l'ancien contenu depuis le navigateur
    file_put_contents($garde.'/.htaccess', "Require all denied\n");
    alerte("Ancien contenu de $web rangé dans $garde");
}

/**
 * Chemin relatif de $dossier vers $cible (ex. « mondialitosports/public »).
 * Chez LWS, le terminal voit /home/… mais le serveur web voit un autre chemin : un lien absolu
 * (/home/mondialitosports/public) ne mène nulle part pour lui. Un lien relatif marche des deux côtés.
 */
function chemin_relatif($dossier, $cible) {
    $a = explode('/', trim($dossier, '/'));
    $b = explode('/', trim($cible, '/'));
    while ($a && $b && $a[0] === $b[0]) {
        array_shift($a);
        array_shift($b);
    }

    return str_repeat('../', count($a)).implode('/', $b);
}

/** Crée (ou remplace) un lien relatif $lien → $cible. */
function lier_relatif($cible, $lien) {
    if (is_link($lien)) {
        @unlink($lien);
    }

    return @symlink(chemin_relatif(dirname($lien), $cible), $lien);
}

/** Lien des images (public/storage) en relatif : remplace celui, absolu, que crée « artisan storage:link ». */
function lier_images() {
    $lien = racine().'/public/storage';
    if (is_link($lien) && strpos(readlink($lien), '/') !== 0) {
        return true;
    }
    if (file_exists($lien) && ! is_link($lien)) {
        return false;
    }

    return lier_relatif(racine().'/storage/app/public', $lien);
}

/** Dossier web branché par un lien absolu (ancienne installation) : on le remplace par un lien relatif. */
function reparer_lien_web() {
    $web = dossier_web();
    if ($web && is_link($web) && strpos(readlink($web), '/') === 0 && realpath($web) === realpath(racine().'/public')) {
        if (lier_relatif(racine().'/public', $web)) {
            ok("Lien du dossier web corrigé : $web → ".readlink($web));
        }
    }
}

/** Page index.html laissée par l'hébergeur (page « Bravo ! Votre domaine… ») : elle masquerait l'accueil du site. */
function ecarter_index_html() {
    foreach (array_unique(array_filter(array(racine().'/public', dossier_web()))) as $d) {
        foreach (array('index.html', 'index.htm', 'default.html') as $f) {
            if (is_file($d.'/'.$f)) {
                @rename($d.'/'.$f, $d.'/'.$f.'.hebergeur');
                ok("Page de l’hébergeur écartée : $d/$f (renommée $f.hebergeur)");
            }
        }
    }
}

/** Écrit (ou remplace) une ligne CLE=valeur dans le .env. */
function ecrire_env($cle, $valeur, $commentaire = "Photos rangées dans public/storage (l'hébergeur ne suit pas les liens)") {
    $f = racine().'/.env';
    $contenu = (string) file_get_contents($f);
    $ligne = $cle.'='.$valeur;
    if (preg_match('/^'.preg_quote($cle, '/').'=.*$/m', $contenu)) {
        $contenu = preg_replace('/^'.preg_quote($cle, '/').'=.*$/m', $ligne, $contenu);
    } else {
        $contenu = rtrim($contenu)."\n\n# ".$commentaire."\n".$ligne."\n";
    }
    file_put_contents($f, $contenu);
}

/**
 * Photos et documents envoyés rangés dans un vrai dossier public/storage (au lieu du lien vers storage/app/public) :
 * pour les hébergeurs dont le serveur web ne suit pas ce lien. Les fichiers existants sont recopiés.
 */
function fichiers_dans_public() {
    $lien = racine().'/public/storage';
    $source = racine().'/storage/app/public';
    if (is_link($lien)) {
        unlink($lien);
    }
    if (! is_dir($lien)) {
        mkdir($lien, 0755, true);
    }
    if (is_dir($source)) {
        copier_dossier($source, $lien, array('.gitignore'));
    }
    ecrire_env('FICHIERS_DANS_PUBLIC', 'true');
    ok('Photos rangées dans '.$lien.' (vrai dossier, plus de lien).');
}
