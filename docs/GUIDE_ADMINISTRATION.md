# Guide d'administration · Mondialito Sports

Ce guide ne contient ni clé, ni mot de passe, ni donnée personnelle. Les secrets restent uniquement dans le fichier
`.env` du serveur.

Autres guides :

- [E-mails (Brevo) et demandes de contact](GUIDE_EMAILS_ET_CONTACT.md)
- [Prix et frais des paiements en ligne](GUIDE_PAIEMENTS_FRAIS.md)
- [Formats de tournoi, tirages et critères](GUIDE_FORMATS_TOURNOIS.md)

---

## 1. Rôles et droits

| Rôle | Ce qu'il peut faire | Ce qu'il ne peut pas faire |
| --- | --- | --- |
| Administrateur | Tout le back-office (/admin) : tournois, équipes, matchs, paiements, contact, palmarès, réglages. | — |
| Président d'équipe | Inscrire son équipe, gérer son effectif (photos comprises) et ses licences, payer. Il voit le rappel du tirage de ses tournois. | Toucher aux autres équipes, voir l'administration. |
| Gestionnaire de match | Tenir la feuille des matchs qui lui sont confiés (« Mes matchs à gérer »), imprimer leur feuille PDF. | Les autres matchs, l'administration, valider une feuille. |
| Agent de contrôle | Scanner billets et licences à l'entrée (« Contrôle à l'entrée »). | Le reste. |
| Spectateur | Acheter des billets, voter, suivre les tournois. | — |

Changer un rôle : Administration → Utilisateurs → « Changer le rôle ».

**Fiche d'un utilisateur** (cliquer sur un compte) : nom, e-mail, téléphone, rôle, date d'inscription, date de
confirmation de l'e-mail, dernière activité, double authentification, équipes présidées, paiements, billets, licences
et votes, chacun avec sa date.

**Supprimer un compte** (bouton rouge, taper SUPPRIMER pour confirmer) :
- compte sans historique : supprimé définitivement ;
- compte avec achats, paiements, votes, équipes ou articles : ces traces doivent rester (comptabilité, résultats). Le
  compte est donc anonymisé : nom, e-mail, téléphone, photo et mot de passe effacés, plus aucune connexion possible.
  Filtre « Comptes supprimés » pour les retrouver ;
- impossible de supprimer son propre compte ou le dernier administrateur.

**Dates partout** : chaque liste du back-office a une colonne « Créé le » (inscription, paiement, licence…) et une
colonne « Modifié le » (à afficher par le menu des colonnes), triables. Paiements : envoyé le, payé le, vérifié le.
Filtre « Période » (du … au …) sur les paiements, les équipes et les utilisateurs. Les droits sont vérifiés par le serveur à chaque
action ; masquer un bouton ne suffit jamais. Le rôle « promoteur » n'existe pas sur cette plateforme (il est prévu
pour un futur outil dédié à l'organisation de tournois).

## 2. Formats de tournoi

Dans la fiche du tournoi, section « Format sportif » :

- **Poules puis phase finale** : poules (Compétition → Poules), puis qualifiés et tableau final (Compétition → Phases
  finales).
- **Élimination directe (sans poules)** : un tableau dès le premier tour.
  1. Fixez les éventuelles têtes de série dans la fiche des équipes (« Tête de série » : 1 = la meilleure).
  2. Approuvez les inscriptions.
  3. Phases finales → « Tirer le tableau ». Le tableau a la taille de la puissance de 2 suivante (12 équipes → 16
     places). Les places en trop sont des exemptions données aux meilleures têtes de série. Les autres équipes sont
     placées par tirage au sort. Les têtes de série 1 et 2 ne peuvent se rencontrer qu'en finale.
  4. Le résultat du tirage (qui, quand, ordre, exemptions) est publié sur la page du tournoi, avec les règles.
  5. « Refaire le tableau » reste possible tant qu'aucun match n'a commencé. Le motif est conservé.

Le format ne peut plus changer une fois le tirage fait.

## 3. Le rappel du tirage au sort

La date, l'heure et le lieu du tirage ne sont visibles que par l'administration et par les présidents des équipes
inscrites au tournoi (en attente ou approuvées). Un rappel leur est envoyé par e-mail la veille. Changer la date du
tirage ne propose plus d'annonce publique.

## 4. Matchs : gestionnaire de match et feuille de match

1. Dans la fiche du match, choisissez le **Gestionnaire de match**.
2. Le jour du match, il ouvre « Mes matchs à gérer » sur son téléphone : coup d'envoi, buts, cartons, remplacements,
   incidents, fin du match (tirs au but si nécessaire) et rapport.
3. **Une seule personne saisit à la fois.** Celle qui saisit « a la main » pendant 10 minutes, prolongées à chaque
   saisie. L'administration peut reprendre la main ; c'est noté au journal.
4. **Pas de but en double.** Un double appui ou une connexion qui renvoie la demande n'enregistre qu'une fois. Deux
   vrais buts restent deux buts.
5. **Rien n'est effacé.** Retirer un but ou un carton l'annule et garde la trace de qui l'a annulé, quand et pourquoi
   (motif obligatoire une fois le match terminé).
6. **Validation officielle.** Match terminé → l'administration ouvre la feuille (Matchs → Feuille de match) et clique sur
   « Valider la feuille ». Ensuite, seule l'administration peut corriger, avec un motif. Rouvrir le match annule la
   validation.

Le journal complet du match est en bas de la feuille de match (administration) et dans la page du gestionnaire.

## 5. Documents imprimables

| Document | Où | Contenu |
| --- | --- | --- |
| Feuille de match (PDF, 3 pages A4) | Feuille de match → « Feuille PDF à imprimer » (administration et gestionnaire du match) | 1. Les deux équipes (jusqu'à 20 joueurs chacune) avec numéro, nom, numéro et QR code de licence, et le score. 2. Contrôle des joueurs (présent, identité vérifiée). 3. Rapport des officiels : buts, cartons, remplacements, incidents, rapports de l'arbitre et du commissaire, signatures. |
| Équipes inscrites (PDF) | Fiche du tournoi → « Équipes inscrites (PDF) » | Équipe, ville, statut, poule ou tête de série, nombre de joueurs et de licences, date d'inscription. Aucune donnée privée. |
| Calendrier des poules (PDF / image) | Compétition → Poules | Matchs de poule par date. |

Le QR code de chaque licence se lit avec « Contrôle à l'entrée » : il affiche la licence et sa validité.

## 6. Joueurs

- Le président ajoute ses joueurs. La date de naissance est facultative, mais conseillée pour distinguer les homonymes.
- Photo : JPG, PNG ou WebP, 5 Mo au plus. Le site la recadre en carré et la réenregistre, ce qui supprime les
  informations cachées comme la position GPS.
- Refusés : le même joueur deux fois dans l'équipe, deux joueurs avec le même numéro de maillot, un joueur déjà inscrit
  dans une autre équipe encore en lice du même tournoi.

## 7. Historique et palmarès

1. Tournoi terminé : dans sa fiche, section « Historique et palmarès », cochez « Publier cette édition dans
   l'historique ». Ajoutez si vous voulez un bilan de quelques lignes.
2. Compétition → Palmarès → « Proposer depuis les résultats » : le site propose le champion, le finaliste, le 3e et le
   ou les meilleurs buteurs.
3. Ajoutez à la main les autres distinctions (meilleur joueur, meilleur gardien, fair-play, intitulé libre).
4. Validez chaque ligne. Seules les distinctions validées d'une édition publiée apparaissent sur le site (pages
   « Historique » et « Palmarès », liens en pied de page). Une distinction modifiée doit être validée à nouveau.

## 7 bis. Carrières et statistiques (joueurs, équipes, présidents, entraîneurs)

Page publique « Statistiques » (menu du site) : chaque joueur garde sa carrière d'un tournoi à l'autre, même s'il change
d'équipe ; chaque équipe garde son bilan d'une participation à l'autre ; les présidents et entraîneurs ont leur bilan.
Seuls les noms sont publiés (jamais d'e-mail ni de téléphone), et seulement pour les tournois publics.

- **Rattachement automatique, prudent** :
  - une nouvelle inscription rejoint le club du même président portant le même nom (le président peut aussi choisir,
    à l'inscription, « Cette équipe a déjà participé » même s'il change de nom) ;
  - une fiche joueur rejoint une carrière existante seulement si nom et prénom sont identiques (accents et majuscules
    ignorés) **et** la date de naissance est la même, ou si le joueur est déjà passé par le même club. Deux homonymes
    ne sont jamais fusionnés au hasard.
- **Reprendre un joueur** : dans l'effectif d'une nouvelle équipe, le président voit « Reprendre un joueur de vos
  équipes précédentes » : un clic, et le joueur rejoint l'effectif avec sa carrière.
- **Entraîneur** : le président l'indique en bas de l'effectif ; l'administration peut le choisir dans la fiche de
  l'équipe (champ « Entraîneur »), ainsi que le « Club (historique) ».
- **Corriger** : Compétition → Carrières des joueurs → « Fusionner un doublon » (refusé si les deux carrières ont une
  fiche dans un même tournoi) ou « Détacher une fiche » (homonyme rattaché par erreur).
- Les chiffres sont calculés à partir des matchs terminés, buts et cartons enregistrés : buts contre son camp, buts et
  cartons annulés exclus ; un match gagné aux tirs au but compte comme une victoire.
- `php artisan carrieres:rattacher` rattache ce qui ne l'est pas encore (sans créer de doublon).

## 7 ter. Alertes

- **Hors du site** (téléphone verrouillé, navigateur fermé) : les alertes Web Push arrivent dès que l'appareil se
  reconnecte à Internet. Le service d'alertes les garde 3 heures pour le direct (coup d'envoi, but, carton), 2 jours
  pour un score final et 4 semaines pour le reste (annonces, actualités, inscriptions). Le visiteur doit avoir activé
  les alertes une fois sur cet appareil. Sur iPhone, Apple ne les permet que si le site est installé sur l'écran
  d'accueil.
- **Sur le site** : une cloche (menu) et un encadré « Nouvelle alerte » montrent les alertes reçues depuis la dernière
  visite, à l'ouverture du site et dès que la connexion revient. Page « Alertes » : l'historique complet ; un compte
  connecté y voit aussi les alertes qui lui sont adressées.

## 8. Application installable (PWA)

- Sur téléphone, « Ajouter à l'écran d'accueil » installe « Mondialito Sports » avec le logo officiel.
- Sans connexion, l'application affiche une page « Pas de connexion ». Elle n'affiche jamais de vieux scores, de vieux
  classements ou une page de paiement en cache : chaque page est demandée au serveur.
- Sont gardés en mémoire seulement les styles, scripts, polices et images du thème.
- Après une modification de `public/sw.js`, changez sa `VERSION` pour effacer les anciens caches des téléphones.

## 9. Mise à jour, sauvegarde et retour arrière

Mettre le site à jour (depuis le terminal LWS) :

```
cd ~/mondialitosports && php deploy/mettre-a-jour.php
```

Cette commande :

1. sauvegarde la base dans `~/sauvegardes` (les 14 dernières sont gardées) ;
2. met le site en maintenance ;
3. récupère le code ;
4. met à jour les bibliothèques et la base ;
5. remet le site en ligne, même si une étape échoue.

Vérifier : `php deploy/diagnostic.php`.

**Retour arrière** :

- **Code :** `git log --oneline` pour trouver la version voulue, `git revert <commit>`, puis la commande de mise à jour.
  Ne modifiez pas les fichiers directement sur le serveur.
- **Base :** restaurer une sauvegarde est une opération destructive (elle remplace toutes les données). Faites-la
  seulement après accord, avec la sauvegarde choisie : `gunzip -c ~/sauvegardes/base-AAAAMMJJ-HHMM.sql.gz | mysql …`
  (identifiants du `.env`), ou par phpMyAdmin dans le panneau LWS.

Les migrations des lots 60 à 69 ne font qu'ajouter des tables ou des colonnes. Seule celle du 1er décembre
« fusionner_doublons » supprime des lignes : les copies en double de « Discipline / format » et des postes, après y
avoir rattaché tournois et joueurs.

Tâches planifiées : le cron LWS doit lancer chaque minute
`/usr/base/opt/php8.5/bin/php /home/mondialitosports/artisan schedule:run`.

## E-mails qui n'arrivent pas (codes d'inscription, mots de passe oubliés)

Réglages → **E-mails** :

1. « Comment partent les e-mails » : mode d'envoi, Brevo (clé présente ou non), boîte e-mail LWS, expéditeur. En rouge,
   le nombre d'e-mails qui ne sont pas partis ces 7 derniers jours.
2. « Envoyer un e-mail d'essai » : un e-mail par moyen (Brevo, boîte e-mail en 465 et 587, serveur), avec l'erreur
   exacte de chacun et **quoi faire** (IP bloquée chez Brevo, expéditeur non validé, clé refusée, mot de passe…).
3. Clé API Brevo et adresse d'expédition se saisissent ici (clé chiffrée, jamais réaffichée) : plus besoin du .env.
4. « Derniers e-mails » : pour chaque e-mail, le moyen qui l'a porté ou pourquoi il n'est pas parti.

Avant, quand tous les moyens échouaient, l'e-mail était écrit dans un fichier du serveur et le journal disait
« envoyé ». C'est fini : un e-mail non parti apparaît en rouge. Utilisateurs → « Renvoyer le code » ou « Confirmer
l'e-mail à la main » pour débloquer une personne qui attend son code.

Réglage Brevo conseillé : Brevo → Expéditeurs, domaines → ajouter et authentifier **mondialitosports.com** (SPF,
DKIM), puis expéditeur contact@mondialitosports.com ; Brevo → Paramètres → Sécurité → IP autorisées : désactiver le
blocage (l'IP de l'hébergement mutualisé peut changer).
