#!/usr/bin/env bash
# ─────────────────────────────────────────────────────────────────────────────
# Première installation de Mondialito Sports sur LWS (cPanel).
# Dans le Terminal cPanel :   bash ~/mondialitosports/deploy/installer.sh
# Sans risque à relancer : chaque étape vérifie ce qui est déjà fait.
# ─────────────────────────────────────────────────────────────────────────────
source "$(dirname "${BASH_SOURCE[0]}")/commun.sh"

etape "1/8 PHP et extensions"
trouver_php
verifier_extensions

etape "2/8 Bibliothèques (Composer)"
trouver_composer
"${COMPOSER[@]}" install --no-dev --optimize-autoloader --no-interaction --no-progress

etape "3/8 Fichier .env"
if [ ! -f .env ]; then
    cp .env.production.example .env
    chmod 600 .env
    rouge "Le fichier .env vient d'être créé depuis le modèle."
    jaune "Ouvrez-le (cPanel > Gestionnaire de fichiers > mondialitosports > .env > Modifier) et remplissez :"
    jaune "  DB_DATABASE, DB_USERNAME, DB_PASSWORD (base MySQL créée dans cPanel), MAIL_PASSWORD, BREVO_API_KEY, SASPAY_SECRET_KEY…"
    jaune "Puis relancez : bash ~/mondialitosports/deploy/installer.sh"
    exit 0
fi
if grep -qE '=<[a-z]' .env; then
    rouge "Le .env contient encore des valeurs à remplacer (<…>) :"
    grep -nE '=<[a-z]' .env | sed 's/=.*/=<à remplir>/'
    exit 1
fi
chmod 600 .env
if [ -z "$(valeur_env APP_KEY)" ]; then
    artisan key:generate --force
fi
vert ".env : OK"

etape "4/8 Base de données"
artisan migrate --force
if [ ! -f storage/app/.installation-faite ]; then
    artisan db:seed --force        # postes, villes, types de tournoi (aucune donnée de démonstration en production)
fi

etape "5/8 Images et fichiers publics"
artisan storage:link 2>/dev/null || true
droits

etape "6/8 Clés des notifications"
if [ -z "$(valeur_env VAPID_PUBLIC_KEY)" ]; then
    artisan push:cles
else
    vert "Déjà créées (ne jamais les changer)."
fi

etape "7/8 Compte administrateur"
if [ ! -f storage/app/.installation-faite ]; then
    artisan mondialito:admin
fi

etape "8/8 Optimisation"
artisan optimize:clear >/dev/null
artisan optimize
touch storage/app/.installation-faite

# Le domaine doit afficher le dossier public/ du projet
if [ "${1:-}" = "--lier-public" ] && [ -d "$HOME/public_html" ] && [ ! -L "$HOME/public_html" ]; then
    mv "$HOME/public_html" "$HOME/public_html.ancien.$(date +%Y%m%d%H%M)"
    ln -s "$DOSSIER/public" "$HOME/public_html"
    vert "~/public_html affiche maintenant le site ($DOSSIER/public)."
elif [ -d "$HOME/public_html" ] && [ ! -L "$HOME/public_html" ]; then
    echo
    jaune "Le domaine affiche encore l'ancien dossier ~/public_html. Pour afficher le site, relancez :"
    echo  "   bash $DOSSIER/deploy/installer.sh --lier-public"
fi

echo
vert "Installation terminée."
echo "Tâche planifiée à créer dans cPanel > Tâches Cron (« Une fois par minute ») :"
echo
echo "   cd $DOSSIER && $PHP artisan schedule:run >> /dev/null 2>&1"
echo
