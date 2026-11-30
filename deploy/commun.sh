#!/usr/bin/env bash
# Outils communs aux scripts d'installation et de mise à jour (hébergement LWS cPanel).
set -euo pipefail

DOSSIER="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$DOSSIER"

vert() { printf '\033[32m%s\033[0m\n' "$*"; }
jaune() { printf '\033[33m%s\033[0m\n' "$*"; }
rouge() { printf '\033[31m%s\033[0m\n' "$*"; }
etape() { printf '\n\033[1;34m▶ %s\033[0m\n' "$*"; }

# PHP 8.3 ou plus : celui du terminal, sinon les versions installées par cPanel / CloudLinux
trouver_php() {
    local c
    for c in "${PHP_BIN:-}" php /usr/local/bin/php \
        /opt/cpanel/ea-php84/root/usr/bin/php /opt/cpanel/ea-php83/root/usr/bin/php \
        /opt/alt/php84/usr/bin/php /opt/alt/php83/usr/bin/php /usr/bin/php8.4 /usr/bin/php8.3; do
        [ -n "$c" ] || continue
        command -v "$c" >/dev/null 2>&1 || [ -x "$c" ] || continue
        if "$c" -r 'exit(version_compare(PHP_VERSION, "8.3.0", ">=") ? 0 : 1);' 2>/dev/null; then
            PHP="$(command -v "$c" || echo "$c")"
            return 0
        fi
    done
    rouge "PHP 8.3 ou plus introuvable. Dans cPanel > « Sélectionner une version de PHP » (ou MultiPHP), choisissez 8.3 ou 8.4, puis relancez."
    exit 1
}

verifier_extensions() {
    local manque=()
    for e in ctype curl dom fileinfo gd intl mbstring openssl pdo_mysql tokenizer xml zip; do
        "$PHP" -m | grep -qi "^$e$" || manque+=("$e")
    done
    "$PHP" -r 'exit(function_exists("imagettftext") ? 0 : 1);' || manque+=("gd avec FreeType (images de partage)")
    "$PHP" -m | grep -qiE '^(bcmath|gmp)$' || jaune "Conseil : activez l'extension bcmath ou gmp (notifications plus rapides)."
    if [ ${#manque[@]} -gt 0 ]; then
        rouge "Extensions PHP manquantes : ${manque[*]}"
        jaune "Activez-les dans cPanel > « Sélectionner une version de PHP » > Extensions, puis relancez."
        exit 1
    fi
    vert "PHP $("$PHP" -r 'echo PHP_VERSION;') et extensions : OK"
}

# Composer : celui du serveur, sinon téléchargé une fois dans ~/bin/composer.phar
trouver_composer() {
    if command -v composer >/dev/null 2>&1; then
        COMPOSER=("$PHP" "$(command -v composer)")
    else
        if [ ! -f "$HOME/bin/composer.phar" ]; then
            jaune "Composer absent : téléchargement dans ~/bin/composer.phar"
            mkdir -p "$HOME/bin"
            "$PHP" -r "copy('https://getcomposer.org/installer', '$HOME/bin/composer-setup.php');"
            "$PHP" "$HOME/bin/composer-setup.php" --install-dir="$HOME/bin" --filename=composer.phar --quiet
            rm -f "$HOME/bin/composer-setup.php"
        fi
        COMPOSER=("$PHP" "$HOME/bin/composer.phar")
    fi
}

artisan() { "$PHP" artisan "$@"; }

valeur_env() { grep -E "^$1=" .env 2>/dev/null | head -1 | cut -d= -f2- | tr -d '"' || true; }

droits() {
    chmod -R u+rwX,go+rX storage bootstrap/cache
    find storage bootstrap/cache -type d -exec chmod 775 {} + 2>/dev/null || true
}
