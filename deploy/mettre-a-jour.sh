#!/usr/bin/env bash
# ─────────────────────────────────────────────────────────────────────────────
# Mise à jour du site depuis GitHub (après chaque lot).
# Dans le Terminal cPanel :   bash ~/mondialitosports/deploy/mettre-a-jour.sh
# Le site affiche « Maintenance en cours » une minute au plus, puis revient tout seul,
# même si une étape échoue.
# ─────────────────────────────────────────────────────────────────────────────
source "$(dirname "${BASH_SOURCE[0]}")/commun.sh"
trouver_php
trouver_composer

retour_en_ligne() { artisan up >/dev/null 2>&1 || true; }
trap retour_en_ligne EXIT

etape "Sauvegarde de la base"
mkdir -p "$HOME/sauvegardes"
if command -v mysqldump >/dev/null 2>&1; then
    MYSQL_PWD="$(valeur_env DB_PASSWORD)" mysqldump -h "$(valeur_env DB_HOST)" -u "$(valeur_env DB_USERNAME)" "$(valeur_env DB_DATABASE)" \
        --single-transaction --quick | gzip > "$HOME/sauvegardes/base-$(date +%Y%m%d-%H%M).sql.gz" \
        && vert "Sauvegarde : ~/sauvegardes" || jaune "Sauvegarde impossible (on continue)."
    ls -1t "$HOME"/sauvegardes/base-*.sql.gz 2>/dev/null | tail -n +15 | xargs -r rm -f   # on garde les 14 dernières
fi

etape "Récupération du code"
artisan down --retry=60 --refresh=30 || true
git pull --ff-only

etape "Bibliothèques"
"${COMPOSER[@]}" install --no-dev --optimize-autoloader --no-interaction --no-progress

etape "Base de données"
artisan migrate --force

etape "Optimisation"
artisan optimize:clear >/dev/null
artisan optimize
droits

retour_en_ligne
vert "Site à jour : $(git log -1 --format='%s')"
