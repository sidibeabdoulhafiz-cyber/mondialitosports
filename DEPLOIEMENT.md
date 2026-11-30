# Mise en ligne de Mondialito Sports — LWS (hébergement cPanel)

Adresse du site : **https://mondialitosports.com** · Back-office : **https://mondialitosports.com/admin**

Les mots de passe et les clés se mettent **uniquement dans le fichier `.env` du serveur**, jamais dans le code ni sur GitHub
(le dépôt GitHub est public : tout ce qui y est envoyé est visible).

Tout se fait depuis **cPanel LWS** (Espace client LWS → votre hébergement → « Accès cPanel »).

---

## Étape 1 — Préparer cPanel (une seule fois, ~15 min)

1. **Version de PHP** : cPanel → *Sélectionner une version de PHP* (ou *MultiPHP Manager*) → **8.3** ou **8.4**.
   Dans l'onglet *Extensions*, cochez : `gd`, `intl`, `mbstring`, `pdo_mysql`, `zip`, `curl`, `fileinfo`, `openssl`, `bcmath`.
   Dans *Options* : `upload_max_filesize` = **16M**, `post_max_size` = **16M**, `memory_limit` = **256M**, `max_execution_time` = **120**.
2. **Base de données** : cPanel → *Bases de données MySQL* :
   - créez la base `mondialito` (cPanel ajoute votre préfixe : par ex. `abcd1234_mondialito`) ;
   - créez un utilisateur avec un mot de passe solide ;
   - ajoutez l'utilisateur à la base avec **TOUS LES PRIVILÈGES**.
   Notez : nom de la base, utilisateur, mot de passe.
3. **Boîte e-mail** : cPanel → *Comptes de messagerie* → créez `contact@mondialitosports.com`. Notez son mot de passe.
4. **Certificat SSL (https)** : cPanel → *SSL/TLS Status* → *Run AutoSSL* pour `mondialitosports.com` et `www.mondialitosports.com`.
   (Si le domaine vient d'être relié à l'hébergement, attendez qu'il pointe vers LWS : jusqu'à 24 h.)

## Étape 2 — Installer le site (~10 min)

cPanel → **Terminal**, puis copiez ces lignes une par une :

```bash
cd ~
git clone https://github.com/sidibeabdoulhafiz-cyber/mondialitosports.git
bash ~/mondialitosports/deploy/installer.sh
```

Le script vérifie PHP, installe les bibliothèques, puis **crée le fichier `.env` et s'arrête** pour que vous le remplissiez.

### Remplir le `.env`

cPanel → *Gestionnaire de fichiers* → dossier `mondialitosports` (cochez « Afficher les fichiers cachés » dans *Paramètres*) → `.env` → *Modifier*.

| Ligne | Ce que vous mettez |
|---|---|
| `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | les informations de l'étape 1.2 (`DB_HOST=localhost` ne change pas) |
| `MAIL_PASSWORD` | le mot de passe de `contact@mondialitosports.com` |
| `BREVO_API_KEY` | clé Brevo (Brevo → SMTP & API → Clés API). Facultatif : sans elle, la boîte LWS envoie les e-mails |
| `SASPAY_SECRET_KEY` | `sk_test_…` pour les essais, puis `sk_live_…` pour les vrais paiements (SasPay → Développeur) |
| `SASPAY_WEBHOOK_SECRET` | à remplir à l'étape 4 |
| `MONDIALITO_*` | téléphone, WhatsApp, e-mail et réseaux sociaux affichés sur le site (modifiables ensuite dans Admin → Paramètres) |

Ne touchez pas à `APP_KEY` ni aux `VAPID_…` : le script les remplit tout seul.

### Terminer l'installation

De nouveau dans le Terminal :

```bash
bash ~/mondialitosports/deploy/installer.sh --lier-public
```

Le script crée les tables, les listes de base (postes, villes, types de tournoi — **aucune donnée de démonstration**),
les clés des notifications, puis vous demande **l'e-mail et le mot de passe de votre compte administrateur**.
`--lier-public` fait afficher le site par le domaine (l'ancien dossier `public_html` est gardé sous le nom `public_html.ancien…`).

À la fin, le script affiche une ligne qui commence par `cd /home/…`. **Copiez-la.**

## Étape 3 — Tâche planifiée (indispensable)

cPanel → *Tâches Cron* → *Paramètres courants* : **Une fois par minute** → collez la ligne copiée, par exemple :

```
cd /home/abcd1234/mondialitosports && /usr/local/bin/php artisan schedule:run >> /dev/null 2>&1
```

Elle fait tourner : les articles programmés, les rappels du tirage au sort la veille, la vérification des paiements SasPay en attente.

## Étape 4 — Paiement en ligne SasPay

1. Tableau de bord SasPay → *Webhooks* → nouveau webhook :
   adresse **`https://mondialitosports.com/webhooks/saspay`**, événement **`transaction.success`**.
2. Copiez le secret affiché (il n'est montré qu'une fois) dans `.env` → `SASPAY_WEBHOOK_SECRET=`.
3. Terminal : `cd ~/mondialitosports && php artisan optimize`, puis `php artisan saspay:test` : la clé est vérifiée et les réseaux du compte s'affichent.
4. Tableau de bord SasPay → Webhooks → envoyer l'événement **`webhook.test`** : il doit être marqué livré (réponse 200).
5. Admin → Paramètres → « Paiement en ligne SasPay » doit afficher **Activé · mode test** → « Faire un paiement de test (100 F) ».
6. Parcours complet en test : acheter un billet sur le site, payer sur la page SasPay, vérifier que le billet arrive tout seul.
7. Quand tout marche : remplacez la clé par `sk_live_…` (et le secret du webhook de production), puis `php artisan optimize`.
   Premier paiement réel : un petit montant (offre à 100 F).

> **Non vérifié à ce jour** : l'intégration est testée avec des réponses SasPay simulées (création de la page, statut, vérification finale,
> webhook signé, échec, clé refusée). Le premier vrai essai en mode test (étapes 3 à 6) reste à faire avec votre clé `sk_test_…`.

## Étape 5 — E-mails fiables (Brevo, facultatif mais conseillé)

Brevo → *Expéditeurs, domaines et IP dédiées* → *Domaines* → ajoutez `mondialitosports.com`, puis copiez les enregistrements proposés
dans cPanel → *Zone Editor* (code Brevo, DKIM, et `include:spf.brevo.com` dans l'enregistrement SPF existant).
Testez : Admin → Paramètres → « Envoyer un e-mail d'essai ».

---

## Mettre à jour le site (après chaque lot)

Quand un nouveau lot est sur GitHub, dans le Terminal cPanel :

```bash
bash ~/mondialitosports/deploy/mettre-a-jour.sh
```

Le script : sauvegarde la base (`~/sauvegardes`, 14 dernières gardées), met le site en maintenance une minute au plus,
récupère le code, met à jour les bibliothèques et la base, puis remet le site en ligne — **même si une étape échoue**.

## Vérifications après la mise en ligne

- [ ] `https://mondialitosports.com` s'ouvre avec le cadenas ; `http://` et `www.` redirigent vers `https://mondialitosports.com`.
- [ ] Créer un compte : le code à 6 chiffres arrive par e-mail ; page « Bien démarrer ».
- [ ] Connexion admin → https://mondialitosports.com/admin.
- [ ] Créer un tournoi (essayer « Déposer l'affiche »), une offre de billet à 100 F, puis l'acheter : paiement SasPay de test, billet à QR code reçu par e-mail.
- [ ] Scanner le QR code du billet : Mon espace → Contrôle → « Scanner avec la caméra » (« Entrée OK », puis « Refusé » au second scan).
- [ ] Partager un match et une actualité sur WhatsApp : la belle image s'affiche.
- [ ] Formulaire de contact : le message arrive dans `MONDIALITO_EMAIL`.
- [ ] Android : touchez la cloche d'un tournoi → l'alerte arrive au prochain but saisi.
- [ ] `https://mondialitosports.com/sitemap.xml` s'affiche → le déclarer dans Google Search Console.
- [ ] Lendemain : Admin → Paramètres, aucun paiement SasPay bloqué « en attente » ; dossier `~/sauvegardes` présent après une mise à jour.

## En cas de problème

| Ce que vous voyez | Que faire |
|---|---|
| « 500 — Erreur du serveur » | Terminal : `tail -50 ~/mondialitosports/storage/logs/laravel-$(date +%F).log` et envoyez-moi le texte |
| Page LWS par défaut au lieu du site | relancez `bash ~/mondialitosports/deploy/installer.sh --lier-public` |
| Les images ne s'affichent pas | Terminal : `cd ~/mondialitosports && php artisan storage:link` |
| « PHP 8.3 ou plus introuvable » | cPanel → Sélectionner une version de PHP → 8.3 ou 8.4 |
| Les e-mails n'arrivent pas | vérifier `MAIL_PASSWORD`, puis Admin → Paramètres → e-mail d'essai ; regarder les indésirables |
| Après une modification du `.env` | Terminal : `cd ~/mondialitosports && php artisan optimize` |

## Utilisation au quotidien

Tout se gère dans **https://mondialitosports.com/admin** : tournois, poules et tirage, matchs (programmation, forfaits, reports),
billetterie, votes, licences, actualités, annonces, pages légales, paramètres (contacts, réseaux sociaux, SasPay).
Le guide pour les supporters et les présidents est sur **https://mondialitosports.com/guide**.
