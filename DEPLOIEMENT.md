# Mise en ligne de Mondialito Sports (hébergement LWS)

Ce guide sert à la première mise en ligne sur https://mondialitosports.com, puis à chaque mise à jour.
Les mots de passe et le lien Wave se mettent **uniquement dans le fichier `.env` du serveur**, jamais dans le code ni sur GitHub.

## 1. Avant la mise en ligne (une seule fois)

1. **Base MySQL** : créez-la dans le panneau LWS et notez le nom, l’utilisateur et le mot de passe.
2. **Boîte e-mail** : créez `contact@mondialitosports.com` (ou l’adresse de votre choix) dans le panneau LWS. Ses réglages SMTP (serveur, port 465, SSL) servent aux e-mails du site : vérification de compte, mot de passe oublié, contact, paiements.
3. **Lien Wave** : dans Wave Business, copiez votre lien de paiement marchand (il commence par `https://pay.wave.com/m/`).

## 2. Fichier `.env` du serveur

Partez de `.env.production.example` (copiez-le en `.env`) et remplissez :

| Réglage | Valeur |
|---|---|
| `APP_URL` | `https://mondialitosports.com` |
| `APP_KEY` | générée par `php artisan key:generate` |
| `DB_*` | les informations de la base MySQL |
| `MAIL_MAILER` | `failover` : Brevo d’abord, puis la boîte LWS en secours, puis le journal |
| `BREVO_API_KEY` | clé API Brevo (Brevo → SMTP & API → Clés API) |
| `MAIL_*` | les réglages SMTP de la boîte LWS (secours) |
| `VAPID_PUBLIC_KEY` / `VAPID_PRIVATE_KEY` | créées par `php artisan push:cles` (notifications) ; ne plus jamais les changer |
| `MONDIALITO_EMAIL` | l’adresse qui reçoit les messages du formulaire de contact et les justificatifs Wave |
| `WAVE_LINK` | facultatif : le lien Wave se colle désormais dans **Admin → Réglages → Paramètres** (il remplace la valeur du `.env`) |

`APP_ENV=production` et `APP_DEBUG=false` sont obligatoires en ligne : ils cachent les erreurs techniques et autorisent Google à indexer le site.

## 3. Commandes à lancer sur le serveur

```
composer install --no-dev --optimize-autoloader
php artisan key:generate          # première fois seulement
php artisan migrate --force
php artisan db:seed --force       # première fois : postes, villes, types de tournoi (aucune donnée de démonstration en production)
php artisan storage:link          # photos, logos, images d'articles
php artisan mondialito:admin      # crée votre compte administrateur (mot de passe solide)
php artisan filament:assets       # fichiers du back-office (déjà dans le dépôt, sans risque de relancer)
php artisan push:cles             # première fois : clés des notifications, écrites dans le .env
php artisan optimize
```

Les fichiers compilés (`public/build`, `public/js/filament`, `public/css/filament`) sont déjà dans le dépôt : `npm` n’est pas nécessaire sur le serveur.
**PHP 8.3 minimum** (Laravel 13, Filament 5). Vérifiez la version dans le panneau LWS avant la mise à jour.

**Tâche planifiée (cron LWS)**, chaque minute : `php /chemin/du/site/artisan schedule:run`. Elle envoie les alertes des articles à publication programmée.

**PHP** : `upload_max_filesize` et `post_max_size` à 8M au moins (images jusqu’à 3 Mo), dans le panneau LWS.

**Brevo (e-mails)** : dans Brevo, Expéditeurs, domaines et IP dédiées → Domaines → ajoutez `mondialitosports.com`, puis copiez chez LWS (zone DNS) les enregistrements proposés (code Brevo, DKIM, et `include:spf.brevo.com` dans le SPF existant). Validez l’adresse d’envoi (`MAIL_FROM_ADDRESS`). Testez avec Admin → Paramètres → « Envoyer un e-mail d’essai ».

**Notifications** : elles exigent le HTTPS (certificat SSL actif chez LWS). Sur iPhone, le visiteur doit d’abord ajouter le site à son écran d’accueil.

Le site doit être servi depuis le dossier **`public/`**. Si l’hébergement ne permet pas de choisir ce dossier, demandez au support LWS comment faire pointer le domaine vers `public/`.

## 4. Vérifications après la mise en ligne

- [ ] Créer un compte : l’e-mail de vérification arrive.
- [ ] Formulaire de contact : le message arrive dans `MONDIALITO_EMAIL`.
- [ ] Admin → Paramètres → « Envoyer un e-mail d’essai » : il arrive (sinon vérifier la clé Brevo et le domaine).
- [ ] Sur un téléphone Android : « Recevoir les alertes » en bas du site, puis Notifications → Nouvelle notification vers ce navigateur.
- [ ] Paiement réel de faible montant (offre de billet à 100 F CFA, par exemple) : lien Wave au bon montant, justificatif, validation dans Admin → Paiements, billet à QR code dans « Mon espace ».
- [ ] Sur la page de paiement, ajouter la capture du reçu Wave : les champs se remplissent et deviennent gris (« Lu sur la capture »). Tester sur un iPhone (Safari) et sur un Android (Chrome).
- [ ] Scanner le QR code du billet depuis Mon espace → Contrôle → « Scanner avec la caméra » (https obligatoire pour la caméra) : « Entrée OK », puis « Refusé » au second scan. Même essai avec le QR code d’une licence.
- [ ] Acheter 2 billets avec deux noms : 2 billets, 2 QR codes, et l’e-mail les contient (extension PHP « gd » nécessaire pour les images).
- [ ] iPhone : Safari → Partager → « Sur l’écran d’accueil », ouvrir Mondialito depuis l’icône, puis « Suivre » dans un tournoi : l’alerte arrive au prochain but saisi.
- [ ] `https://mondialitosports.com/sitemap.xml` et `/robots.txt` s’affichent ; déclarer le sitemap dans Google Search Console.
- [ ] Partager une actualité sur WhatsApp et Facebook : l’aperçu (titre, image) s’affiche.

## 5. Utilisation au quotidien

Le back-office est sur **https://mondialitosports.com/admin** (connexion par la page « Se connecter » du site, compte administrateur). Mode clair par défaut ; mode sombre dans le menu du compte (avatar en haut à droite).

| Je veux… | Où |
|---|---|
| Voir ce qui m’attend | Tableau de bord : justificatifs à vérifier, inscriptions à valider, matchs du jour, étapes du tournoi en cours |
| Coller le lien Wave, régler les réseaux sociaux, les contacts | Réglages → Paramètres (un réseau vidé disparaît du pied de page) |
| Choisir le tournoi affiché comme « Tournoi actif » | Tournois → ⋯ → Tournoi actif du site (seulement « ouvert » ou « en cours ») |
| Garder un tournoi Mondialito toujours visible | Tournois → Modifier → « Épingler dans Nos compétitions » |
| Suivre un tournoi étape par étape | Tournois → Gérer (6 étapes, chacune avec son bouton) |
| Saisir un score | Matchs et résultats → Score : boutons But / Carton à côté de chaque joueur |
| Vérifier un paiement Wave | Ventes et licences → Paiements → À vérifier (comparer avec Wave Business avant de valider) |
| Vendre des billets | Billetterie → Nouvelle offre ; elle apparaît dans l’onglet Billetterie du tournoi |
| Donner l’accès au contrôle à l’entrée | Billetterie → Agents de contrôle (la personne crée d’abord son compte) ; ou Réglages → Utilisateurs → Changer le rôle |
| Lancer un vote | Votes → Nouveau vote, ajouter au moins deux candidats, Publier |
| Licences offertes et prix des licences | Tournois → Modifier → Inscriptions (« Licences offertes par équipe », « Prix d’une licence supplémentaire ») |
| Créer les licences offertes | Licences → Créer les licences offertes ; les présidents paient les autres depuis l’onglet Licences du tournoi, et vous validez dans Paiements |
| Publier une actualité | Site public → Actualités ; cocher « À la une » pour qu’elle passe dans le carrousel de l’accueil |
| Ajouter une ville ou un village | Réglages → Villes et villages |
| Envoyer une notification | Notifications → Envois et historique → Nouvelle notification (tous, un sujet, un compte ou un navigateur) |
| Voir qui reçoit les alertes | Notifications → Abonnés (désabonner, écrire à un navigateur) |
| Couper une alerte automatique | Paramètres → Alertes automatiques |
| Changer une image | La croix retire l’image actuelle, puis déposez la nouvelle et enregistrez (l’ancienne est effacée du serveur) |

## 6. Mises à jour suivantes

Chaque lot livré (`mondialito-lotN.bat`) se lance sur votre ordinateur : il sauvegarde, installe, compile et envoie sur GitHub.
Sur le serveur, récupérez ensuite le code puis lancez `composer install --no-dev --optimize-autoloader`, `php artisan migrate --force` et `php artisan optimize`.
