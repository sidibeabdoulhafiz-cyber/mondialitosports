# Cahier des charges — SaaS de gestion de tournois (héritier de Mondialito Sports)

2 décembre 2026

## 1. Contexte, vision et objectifs

Le SaaS reprend tout ce que fait Mondialito Sports (MS) et l'ouvre, par abonnement, à tous les promoteurs de tournois de Côte d'Ivoire : chacun gère ses compétitions de bout en bout, sans développeur, avec son propre site et ses propres encaissements.

**Pourquoi.** MS sert un seul organisateur. Le rôle « promoteur » a été volontairement exclu de MS : il revient ici, comme raison d'être du produit. Les promoteurs locaux (tournois de quartier, de vacances, inter-entreprises, ligues de vétérans, maracanas) gèrent aujourd'hui leurs compétitions sur papier, WhatsApp et tableurs.

**Vision.** Devenir l'outil de référence en Côte d'Ivoire pour organiser, faire vivre et monétiser un tournoi : inscriptions, tirages tracés, matchs en direct, billetterie, licences, votes, statistiques et carrières qui suivent les joueurs d'un tournoi et d'un promoteur à l'autre.

**Objectifs mesurables (à valider).**

- Un promoteur crée et publie un tournoi complet en moins de 30 minutes, depuis son téléphone.
- Zéro saisie double : une équipe, un joueur ou un club déjà connus de la plateforme sont repris en un clic.
- Chaque décision sportive (tirage, qualification, exemption, repêchage) est expliquée publiquement et tracée.
- Le promoteur encaisse en mobile money sur son propre compte, avec le prix affiché égal au total payé par le public.
- Les pages publiques restent rapides et utilisables sur un réseau mobile lent.

**Principes hérités de MS** (exprimés au fil des demandes du porteur de projet) : professionnalisme visible le jour du tirage et devant les présidents d'équipe ; règles configurables sans développeur ; rien de modifié en silence ; mobile d'abord, comme une application ; textes simples, sans jargon.

## 2. Rôles et personas

Dix rôles, rattachés soit à la plateforme, soit à un espace promoteur. Un même compte peut cumuler plusieurs rôles, dans plusieurs espaces (ex. président d'équipe chez deux promoteurs). Les droits sont toujours vérifiés par le serveur, jamais par le seul masquage d'un bouton.

| Rôle | Portée | Ce qu'il fait | Ce qu'il ne peut pas faire |
| --- | --- | --- | --- |
| Super-administrateur plateforme | Toute la plateforme | Valide les promoteurs, gère offres et facturation, support, modération, fusion des carrières entre espaces, statistiques globales | Voir les données de paiement des clients d'un promoteur au-delà du nécessaire |
| Promoteur (propriétaire de l'espace) | Son espace | Crée tournois et formats, règle paiements, site, équipe staff, abonnement | Toucher aux autres espaces |
| Staff du promoteur (administrateur, secrétaire, communication) | Son espace, droits choisis | Selon les droits donnés : inscriptions, matchs, contenus, billetterie, finances | Ce que le promoteur ne lui a pas ouvert |
| Gestionnaire de match | Matchs confiés | Tient la feuille de match en direct sur téléphone, imprime la feuille PDF | Valider une feuille, les autres matchs |
| Arbitre / commissaire (V2) | Matchs confiés | Signe et complète le rapport de match | Modifier le score validé |
| Agent de contrôle | Événements confiés | Scanne billets et licences à l'entrée | Le reste |
| Président d'équipe | Ses équipes | Inscrit son équipe, gère effectif, photos, licences, entraîneur, paie, reçoit tirage et programme | Les autres équipes, l'administration |
| Entraîneur | Équipes entraînées | Fiche publique et bilan ; en V2 : composition et feuille de match d'avant-match | Administrer l'équipe sans délégation du président |
| Joueur | Sa carrière | En V2 : réclame et complète sa fiche de carrière (photo, poste), voit ses licences | Modifier ses statistiques |
| Supporter / visiteur | Public | Suit tournois, matchs en direct, alertes, achète billets, vote, consulte statistiques | — |

**Personas de référence.** Awa, promotrice d'un tournoi de vacances à Toumodi (24 équipes, téléphone Android, réseau 3G). Koffi, président d'un club qui joue trois tournois par an chez trois promoteurs. Moussa, gestionnaire de match bénévole qui saisit les buts depuis le bord du terrain. Fatou, supportrice qui veut le score sans ouvrir le site.

## 3. Multi-organisateurs : espaces, domaines, marque blanche, isolation

Chaque promoteur a un espace étanche (ses tournois, ses finances, son staff, son site) ; seules les identités sportives (comptes, joueurs, clubs, entraîneurs) sont partagées, pour que les carrières suivent les gens d'un promoteur à l'autre.

**Espace promoteur.**

- Création en libre-service : nom, logo, couleurs, ville, disciplines, contact. Validation par la plateforme avant la première publication (anti-usurpation).
- Adresse publique : `nom-du-promoteur.<domaine-plateforme>` (à choisir) ; domaine personnel (ex. `montournoi.ci`) dans les offres supérieures, certificat HTTPS automatique.
- Marque blanche selon l'offre : logo, couleurs, icône d'application, nom dans les e-mails ; mention « Propulsé par » retirée en offre Premium et Fédération.
- Plusieurs promoteurs peuvent co-organiser un tournoi (V2) : un propriétaire, des partenaires avec droits choisis.

**Isolation des données.**

- Toute donnée de compétition, de finance, de contenu et de journal porte l'identifiant de l'espace ; le serveur filtre systématiquement, et des tests automatiques vérifient qu'aucune page ni export ne fuit d'un espace à l'autre.
- Fichiers (photos, logos, PDF) rangés par espace ; liens privés pour les pièces sensibles (photos de joueurs mineurs, justificatifs).
- Clés de paiement et d'e-mail propres à chaque promoteur, chiffrées, jamais visibles après saisie, jamais dans les journaux.

**Identités partagées (registre commun).**

- Un compte utilisateur unique pour toute la plateforme (un président ou un supporter n'a qu'un mot de passe).
- Registre des sportifs, clubs et entraîneurs commun : la carrière d'un joueur agrège ses tournois chez tous les promoteurs, selon les règles anti-homonymes de MS (même nom ET même date de naissance, ou même club).
- Chaque promoteur voit et corrige ses propres fiches ; les fusions entre espaces passent par la plateforme (ou une demande du joueur, V2).
- Le public ne voit que les tournois publics ; un promoteur peut garder un tournoi privé (hors statistiques publiques).

## 4. Offres d'abonnement et limites (à valider)

Quatre offres, payables au mois ou à la saison, en FCFA. Tous les prix et toutes les limites ci-dessous sont des propositions indicatives **à valider** par le porteur de projet.

|  | Découverte | Pro | Premium | Fédération |
| --- | --- | --- | --- | --- |
| Pour qui | Premier tournoi, tournoi de quartier | Promoteur régulier | Grand tournoi, plusieurs événements par an | Ligue, district, fédération, grande entreprise |
| Prix indicatif (à valider) | 0 F | 15 000 F / mois | 40 000 F / mois | Sur devis |
| Tournois actifs en même temps | 1 | 3 | 10 | Illimité |
| Équipes par tournoi | 16 | 48 | 128 | Illimité |
| Comptes staff | 1 | 5 | 20 | Illimité |
| Formats | Poules + élimination, tour par tour | Tous, dont Challenge | Tous + formats personnalisés enregistrés comme modèles | Tous + championnats multi-divisions (V3) |
| Paiements en ligne | Commission plateforme plus élevée | Oui | Oui, commission réduite | Négociée |
| Billetterie, votes, licences | Billetterie seule | Oui | Oui | Oui |
| Site public | Sous-domaine, mention plateforme | Sous-domaine, couleurs | Domaine personnel, marque blanche | Domaine personnel, marque blanche, plusieurs sites |
| Alertes Web Push | Oui | Oui | Oui | Oui |
| SMS inclus par mois (V2) | 0 | 200 | 1 000 | Sur devis |
| Stockage photos et documents | 500 Mo | 5 Go | 20 Go | Sur devis |
| Exports, rapports, API | Exports simples | Exports | Exports + rapports sponsors | Exports, rapports, API |
| Support | Guide et FAQ | E-mail, WhatsApp | Prioritaire, aide au jour du tirage | Dédié |

**Règles d'usage proposées.**

- Essai gratuit de l'offre Pro pendant 30 jours (à valider).
- Tarif « à l'événement » possible pour un promoteur qui organise un seul tournoi par an (ex. un mois Premium payé une fois).
- Dépassement d'une limite : blocage doux (message clair, proposition de passer à l'offre au-dessus), jamais de perte de données ni de tournoi coupé en cours de route.
- Abonnement expiré : le site public reste en lecture seule ; aucune nouvelle inscription ni vente ; données conservées et exportables.

## 5. Modules fonctionnels

Vingt modules : les quinze premiers reprennent ce que fait déjà Mondialito Sports, ouvert à chaque promoteur ; les cinq derniers sont propres au SaaS. « (MS) » marque une fonctionnalité déjà en production chez MS, « (nouveau) » une extension.

### 5.1 Tournois et disciplines

- Création guidée d'un tournoi : nom, ville, dates, discipline et format, logo, photos, couverture, présentation, règlement PDF, parrain, organisateur (MS).
- Création à partir de l'affiche : le texte de l'affiche est lu et pré-remplit le formulaire, que le promoteur vérifie (MS).
- Statuts : brouillon, inscriptions ouvertes, en cours, terminé, annulé ; brouillons et annulés invisibles du public (MS).
- Dates reportées ou avancées avec motif, affichées « Reporté au… » avec la date d'origine (MS).
- Tournoi mis en avant (« Tournoi actif ») sur le site du promoteur, plusieurs tournois en parallèle (MS).
- Vue d'ensemble en 6 étapes : paramétrage, inscriptions, poules et tirage, matchs, phase finale, clôture (MS).
- Multi-sports (nouveau) : football, maracana, basket, handball, volley, eSport… avec leurs règles de score (buts, points, sets), durées et effectifs ; catalogue de disciplines géré par la plateforme, sans doublon.

### 5.2 Moteur de compétition et formats configurables sans développeur

- Poules puis phase finale ; élimination directe à tableau fixe (têtes de série, exemptions) ; tour par tour (tirage à chaque tour) ; Format Challenge ; format personnalisé par étapes (MS).
- Format Challenge 24 équipes : 1er tour (12 matchs), les 4 meilleurs vainqueurs qualifiés directement et protégés, barrages entre les 8 autres, quarts tirés avec protection, demi-finales fixes 1-4 et 2-3, finale, match pour la 3e place en option (MS).
- Éditeur d'étapes : d'où viennent les équipes (inscrites, vainqueurs, protégées, perdants), appariement (tirage, tirage protégé, tableau fixe), qualification directe et ses critères (MS).
- Validation mathématique en direct : nombres impairs, protégées trop nombreuses, finale absente ; jamais les réglages d'un 24 équipes appliqués à 16, 32 ou 48 sans configuration adaptée (MS).
- Nombre impair : exemption tirée au sort, meilleure équipe exemptée, ou meilleur perdant repêché (MS).
- Places libres après les poules : 7 systèmes (meilleurs suivants, tirage, meilleure attaque, meilleure défense, plus de victoires, fair-play, barrage) (MS).
- Affrontements après les poules : 8 systèmes (poule suivante, jumelées, miroir, classement général, tableau protégé, tirage avec têtes de série, tirage intégral, libre) ; jamais deux équipes de la même poule au premier tour (MS).
- Critères de départage ordonnés, généraux et par phase ; barème fair-play réglable ; confrontation directe ; tirage au sort de dernier recours conservé (MS).
- Match nul : tirs au but par défaut, prolongations puis tirs au but, ou critères ; forfaits simple et double (MS).
- Modèles de formats enregistrables et partageables par le promoteur (nouveau) ; bibliothèque de formats proposée par la plateforme (nouveau).
- Championnats aller-retour et ligues multi-divisions avec montées et descentes (nouveau, V3).

### 5.3 Tirages au sort tracés

- Brouillon, aperçu, puis publication ; refaire un tirage publié seulement si aucun match n'a commencé, avec motif obligatoire ; l'ancien tirage reste visible (MS).
- Date, heure et lieu du tirage visibles des seuls présidents concernés, rappel automatique la veille, compte à rebours (MS).
- Mode « jour du tirage » plein écran pour projeter le tirage en direct devant les présidents (nouveau).

### 5.4 Schéma « Comment se joue le tournoi »

- Dessin de tout le parcours à partir des règles, avant même le premier match : poules, places libres, croisements, étapes, qualifications directes, 3e place, critères dans l'ordre (MS).
- Imprimable pour la réunion des présidents et le jour du tirage (MS) ; export image et PDF à l'identité du promoteur (nouveau).

### 5.5 Matchs, programmation et feuille de match

- Programmation en masse (période, jours, créneaux, terrains, pas deux matchs le même jour pour une équipe) et individuelle ; e-mail du programme à chaque président (MS).
- Matchs privés ou publics ; noms lisibles (« 2e demi-finale ») ; résultats « Fin du match · Pen 3-2 » (MS).
- Gestionnaire de match sur téléphone : coup d'envoi, buts, cartons, remplacements, incidents, fin, tirs au but, rapport ; une seule personne saisit à la fois ; pas de but en double ; rien n'est effacé, chaque annulation est motivée et tracée (MS).
- Validation officielle de la feuille par le promoteur ; correction ensuite avec motif (MS).
- Feuille de match PDF 3 pages avec QR des licences ; liste des équipes PDF ; calendrier des poules en image et PDF envoyé aux présidents (MS).
- Mode hors-ligne du gestionnaire de match : saisie conservée sur le téléphone et envoyée au retour du réseau (nouveau, V2).
- Désignation des arbitres et rapport du commissaire signé (nouveau, V2).

### 5.6 Classements et phase finale publics

- Classements de poule expliqués place par place ; tableau final ; décisions de chaque tour (qualifiée, protégée, exemptée, repêchée, éliminée) et leur raison ; statistiques qui ont désigné les qualifiées directes ; historique des tirages (MS).
- Match en direct rafraîchi, page de match, visuels de partage générés automatiquement (miniature et affiche) (MS).

### 5.7 Inscriptions et effectifs

- Compte président validé par le promoteur ; inscription en ligne avec paiement des frais ; « cette équipe a déjà participé » pour garder l'historique (MS).
- Effectif : ajout, correction, photo recadrée sans données cachées, retrait sur demande motivée, plafond de joueurs, refus des doublons et des « mercenaires » d'une équipe encore en lice (MS).
- Reprise en un clic des joueurs des saisons précédentes avec leur carrière ; entraîneur de l'équipe (MS).
- Documents à fournir configurables par le promoteur (pièce d'identité, certificat médical, autorisation parentale) avec validation (nouveau).
- Équipes en liste d'attente et remplacement automatique d'une équipe qui se retire (nouveau).

### 5.8 Licences et contrôle à l'entrée

- Licences par tournoi, numéro unique et QR code ; licences offertes puis payantes avec plafond ; e-mail des licences ; vérification publique par numéro (MS).
- Contrôle à l'entrée par scan caméra (billets et licences), saisie en secours, usage unique (MS).
- Licence de saison valable chez plusieurs promoteurs partenaires (nouveau, V3).

### 5.9 Billetterie

- Offres par tournoi ou par match, quota, maximum par commande, fin de vente ; billets nominatifs avec un QR par personne, envoyés par e-mail (MS).
- Annulation d'un achat en attente par le client ; mise en avant « Billets en vente » (MS).
- Places numérotées, tarifs par catégorie, codes promo et invitations (nouveau, V2).

### 5.10 Votes

- Votes gratuits (une voix par compte) ou payants (voix achetées), candidats avec photos, partage (MS).
- Résultats publiés au moment choisi par le promoteur, anti-fraude (nouveau).

### 5.11 Paiements mobile money par promoteur, avec reversements

- Encaissement en ligne (Wave, Orange Money, MTN, Moov, carte) via un prestataire agréé ; livraison seulement après vérification « SUCCESS » auprès du prestataire ; notifications signées vérifiées ; idempotence ; montants en texte décimal (MS).
- Prix affiché = total payé par le public ; aide au calcul des frais et du net (MS).
- Parcours de secours : paiement Wave avec justificatif lu automatiquement et vérifié par le promoteur (MS).
- Chaque promoteur branche son propre compte marchand (encaissement direct) ou passe par le compte de la plateforme avec reversement (nouveau) : relevés, commission plateforme, calendrier de reversement, rapprochement.
- Remboursements tracés, avec motif (nouveau).

### 5.12 Statistiques et carrières inter-tournois et inter-promoteurs

- Carrière de chaque joueur : tournois, équipes, buts, cartons, matchs de l'équipe, titres, distinctions ; conservée quand il change d'équipe (MS).
- Bilan de chaque équipe (club) sur toutes ses participations, meilleurs buteurs ; bilan des présidents et des entraîneurs (MS).
- Rattachement prudent sans mélanger les homonymes ; fusion et détachement par l'administration (MS).
- Extension à toute la plateforme : un joueur garde une seule carrière chez tous les promoteurs ; classements nationaux par discipline (meilleurs buteurs, équipes les plus titrées) (nouveau).
- Joueur qui réclame sa fiche (vérifiée par son président) pour la compléter (nouveau, V2).

### 5.13 Palmarès et historique

- Édition publiée dans l'historique ; palmarès proposé depuis les résultats (champion, finaliste, 3e, meilleurs buteurs), complété à la main, validé ligne par ligne (MS).

### 5.14 Communication et alertes

- E-mails transactionnels à l'identité du promoteur (inscription, code de confirmation à 6 chiffres, tirage, programme, licences, billets) ; journal des e-mails envoyés (MS).
- Alertes Web Push sans application à télécharger : coup d'envoi, buts, cartons, score final, actualités ; durée de garde adaptée pour les téléphones hors connexion ; suivi d'un tournoi (MS).
- Centre d'alertes sur le site, cloche avec compteur, encadré des nouvelles alertes à l'ouverture et au retour du réseau (MS).
- Annonce proposée automatiquement après un changement de date, d'heure ou de lieu (MS).
- Contact en formulaires guidés et suivi des demandes (MS).
- SMS et WhatsApp pour les présidents et les supporters (nouveau, V2, selon l'offre).

### 5.15 Site public du promoteur et application installable

- Site public à l'identité du promoteur : accueil, actualités, tournois, statistiques, palmarès, historique, à propos, contact, pages légales modifiables (MS).
- Application installable (PWA) : onglets en bas sur téléphone avec icônes, bouton « Installer l'application », page hors connexion, jamais de vieux score ou de page de paiement en cache (MS).
- Annonces et carrousel (MS), SEO, plan du site, flux RSS, visuels de partage (MS).
- Guide d'utilisation et page « Bien démarrer » selon le rôle (MS).

### 5.16 Sponsoring et annonces (nouveau)

- Emplacements sponsor par tournoi (bandeau, feuille de match, visuels, e-mails) ; rapport de visibilité pour le sponsor (vues, clics).
- Annonceurs de la plateforme diffusés sur les sites des offres gratuites (à valider).

### 5.17 Espace promoteur et staff (nouveau)

- Tableau de bord : tournois, inscriptions à valider, paiements à vérifier, recettes, matchs du jour.
- Invitation du staff par e-mail, droits par module (inscriptions, matchs, contenus, finances).
- Assistant de démarrage : premier tournoi publié en moins de 30 minutes.

### 5.18 Rapports et exports (nouveau)

- Exports tableur et PDF : équipes, joueurs, licences, matchs, recettes par source, bilan de fin de tournoi.
- Bilan automatique de fin d'édition pour les sponsors et les autorités.

### 5.19 API et intégrations (nouveau, V3)

- API en lecture (scores en direct, classements) pour les médias partenaires ; widgets intégrables sur un autre site.
- Webhooks sortants (match terminé, inscription payée).

### 5.21 Fiche tournoi : importer une édition entière en un fichier (MS lot 81, étendu)

- Format texte à sections (TOURNOI, ÉQUIPES, JOUEURS, MATCHS, À VÉRIFIER) : tournoi, poules, effectifs, matchs, scores, tirs au but, forfaits, buteurs (penalty, contre son camp), cartons. Lisible et corrigeable dans un Bloc-notes ; modèle commenté téléchargeable (MS).
- Prompt fourni pour n'importe quelle IA grand public : à partir des affiches et des résultats, l'IA pose d'abord ses questions sur ce qui manque, puis écrit la fiche ; ce qui reste inconnu est listé dans « À VÉRIFIER ». Aucune clé ni abonnement IA côté plateforme (MS).
- Import en deux temps : analyse sans rien enregistrer (aperçu, erreurs numérotées par ligne, doublon d'édition signalé), puis import en une transaction ; réimporter met à jour sans doublon ; export de la fiche d'une édition existante pour la compléter et la réimporter (MS).
- Buteurs obligatoires : jamais plus de buteurs que de buts ; une édition passée n'est publiée que lorsque chaque but a son buteur (classement des buteurs et carrières justes) (MS).
- **SaaS (nouveau)** : chaque **promoteur** importe lui-même ses éditions et ses nouveaux tournois dans son espace (droits limités à ses tournois, journal de l'import, limite de taille et de fréquence selon l'offre) ; même format pour tous les promoteurs, pour alimenter le registre commun des joueurs et les classements nationaux (5.12).

### 5.20 Back-office plateforme

- Détaillé en section 7 : promoteurs, offres, facturation, support, modération, registre commun.

## 6. Exigences non fonctionnelles

Les règles de sécurité et de traçabilité de MS deviennent la base contractuelle du SaaS ; s'y ajoutent l'isolation entre promoteurs et la tenue en charge le jour d'un grand match.

**Sécurité.**

- Droits vérifiés par le serveur à chaque action ; tests automatiques d'accès pour chaque rôle et entre espaces.
- Clés API, mots de passe et secrets : jamais dans le navigateur, les journaux, les rapports ni le dépôt de code ; chiffrés en base pour les clés propres à chaque promoteur.
- Comptes : code de confirmation à 6 chiffres, double authentification proposée (obligatoire pour promoteurs et staff finances, à valider), limitation des tentatives, réponse neutre sur « mot de passe oublié ».
- Paiements : livraison uniquement après vérification serveur, signatures des notifications vérifiées sur le corps brut avec horodatage de moins de 5 minutes, clé d'idempotence, aucun endpoint de prestataire inventé.
- Photos : recadrées et réenregistrées sans données cachées (position GPS) ; photos de mineurs jamais indexées par les moteurs de recherche.
- Aucun test intrusif sur la production sans autorisation ; migrations destructives jamais déployées sans sauvegarde, plan de retour arrière et validation.

**Données personnelles.**

- Conformité à la loi ivoirienne n° 2013-450 relative à la protection des données à caractère personnel et aux exigences de l'ARTCI (déclaration ou autorisation à vérifier avec un juriste) ; inspiration RGPD pour les supporters de la diaspora.
- Rôles clairs : la plateforme est sous-traitante des données des promoteurs, responsable de traitement pour le registre commun (à valider juridiquement).
- Public : seuls les noms et les statistiques sportives ; jamais d'e-mail, de téléphone ni de date de naissance.
- Droits d'accès, de rectification, de suppression et d'export depuis le compte ; durées de conservation affichées ; consentement parental pour les mineurs.

**Performance et réseau mobile.**

- Page publique utile en moins de 3 secondes en 3G (objectif à mesurer) ; images compressées, polices embarquées, aucune dépendance externe lente.
- Tenue en charge : 5 000 supporters simultanés sur un match en direct (objectif à valider) ; scores servis depuis un cache court.
- Mode hors connexion : page dédiée ; saisie de feuille de match conservée sur le téléphone (V2) ; jamais de vieux score, classement ou page de paiement servis depuis le cache.

**Accessibilité et ergonomie.**

- Mobile d'abord, aucun débordement horizontal de 320 px à l'ordinateur ; cibles tactiles de 44 px ; contrastes suffisants ; navigation au clavier ; textes en français simple, sans jargon.
- Animations coupées si l'appareil le demande.

**Traçabilité.**

- Journal d'audit par espace : tirages, qualifications, corrections de feuille, changements de règles, remboursements, droits du staff ; qui, quand, quoi, pourquoi.
- « Ne jamais recalculer silencieusement une qualification déjà validée » : toute réouverture exige un motif et reste visible.

**Disponibilité et sauvegardes.**

- Sauvegarde automatique quotidienne, 14 jours minimum, restauration testée chaque mois ; export complet d'un espace à la demande du promoteur.
- Mises à jour sans interruption visible ; maintenance annoncée ; disponibilité cible 99,5 % (à valider).
- Hébergement adapté au multi-promoteurs (serveur dédié ou cloud) plutôt qu'un hébergement mutualisé comme pour MS.

## 7. Facturation de l'abonnement et back-office plateforme

La plateforme facture ses abonnements en mobile money comme les promoteurs encaissent leur public, et garde un back-office propre pour piloter promoteurs, offres, argent et support.

**Facturation de l'abonnement.**

- Paiement mensuel ou à la saison en mobile money ou carte, via le même prestataire agréé ; facture PDF numérotée avec les mentions légales ivoiriennes (à vérifier avec un comptable).
- Renouvellement : rappel 7 jours et 1 jour avant l'échéance (e-mail, alerte, SMS en V2) ; le mobile money ne permettant pas toujours le prélèvement automatique, paiement en un clic depuis le rappel.
- Délai de grâce de 7 jours (à valider), puis espace en lecture seule ; jamais de suppression de données sans préavis et export proposé.
- Changement d'offre immédiat avec prorata ; codes promotionnels et remises pour associations ou fédérations.
- Commission sur les ventes en ligne (billets, inscriptions, licences, voix) selon l'offre, affichée au promoteur avant chaque mise en vente ; relevé mensuel des commissions.

**Back-office plateforme (super-administrateur).**

- Promoteurs : demandes à valider, vérification d'identité (pièce, registre de commerce ou récépissé d'association), suspension motivée.
- Offres : prix, limites, fonctionnalités par offre, sans développeur.
- Finances : abonnements payés et impayés, commissions, reversements aux promoteurs, rapprochement avec le prestataire de paiement.
- Registre commun : doublons de sportifs, clubs et entraîneurs entre espaces, fusion et détachement tracés.
- Modération : signalements de contenus, photos, votes suspects.
- Support : tickets, accès « en lecture » à un espace avec l'accord du promoteur, journal de chaque accès.
- Pilotage : nombre de promoteurs actifs, tournois, matchs saisis, recettes encaissées, taux de renouvellement.
- Communication : annonces aux promoteurs, notes de version, état du service.

## 8. Feuille de route

Le MVP met en ligne tout ce que fait MS pour plusieurs promoteurs, avec abonnement ; V2 et V3 ajoutent le hors-ligne, les SMS, le sponsoring, puis les championnats et l'API. Les durées sont à estimer une fois les décisions de la section 9 prises.

| Phase | Contenu | Passage vers la suite |
| --- | --- | --- |
| MVP (lots 1 à 4) | Espaces promoteurs isolés ; comptes, rôles, staff ; tournois et tous les formats MS ; tirages tracés, schéma ; feuille de match, licences ; inscriptions, effectifs ; paiements par promoteur ; site public, PWA, alertes ; abonnements et back-office | 1er client payant |
| V2 (lots 5 à 8) | Feuille de match hors-ligne ; places numérotées ; SMS et WhatsApp ; arbitres et commissaire ; le joueur réclame sa fiche ; co-organisation ; sponsoring et rapports ; exports et bilans | 10 promoteurs actifs |
| V3 (lots 9 et suivants) | Championnats et divisions ; licence de saison ; classements nationaux ; API et widgets médias ; webhooks sortants ; offre Fédération complète | 1re ligue ou fédération |

Chaque phase ne s'ouvre que lorsque le passage de la précédente est atteint : premier client payant, puis dix promoteurs actifs, puis une première ligue ou fédération.

## 9. Décisions métier à valider

Quatorze décisions du porteur de projet conditionnent le lancement ; les six premières bloquent le MVP.

- [ ] Nom commercial du SaaS et domaine principal (lien avec la marque Mondialito Sports ou marque distincte).
- [ ] Prix, limites et commission de chaque offre (section 4), et durée de l'essai gratuit.
- [ ] Encaissement : compte marchand propre à chaque promoteur, compte de la plateforme avec reversement, ou les deux selon l'offre ; fréquence des reversements.
- [ ] Prestataire de paiement retenu pour le SaaS (celui de MS ou un autre) et conditions pour un usage multi-marchands.
- [ ] Critères de validation d'un promoteur (pièces exigées, délai) et politique de suspension.
- [ ] Disciplines du MVP (football et maracana seulement, ou d'autres dès le départ).
- [ ] Statut juridique des données du registre commun (responsable de traitement ou sous-traitant), avis d'un juriste et démarche ARTCI.
- [ ] Visibilité publique des bilans de présidents et d'entraîneurs (public ou membres connectés seulement) ; règle pour les mineurs.
- [ ] Fusion des carrières entre promoteurs : automatique avec les règles de MS, ou validation par la plateforme.
- [ ] Place de Mondialito Sports : premier client du SaaS (migration de ses données) ou plateforme qui reste à part.
- [ ] SMS et WhatsApp : fournisseur, coût unitaire, quotas inclus par offre.
- [ ] Publicité de la plateforme sur les sites des offres gratuites : oui ou non.
- [ ] Hébergement de production du SaaS (serveur dédié, cloud) et budget mensuel.
- [ ] Support : horaires, canaux (WhatsApp, e-mail, téléphone) et accompagnement payant le jour du tirage.

## Annexe — Fonctionnalités héritées de Mondialito Sports

62 fonctionnalités de MS (état au 2 décembre 2026, lots 1 à 73) ; colonne « Dans le SaaS » : repris tel quel, étendu, ou réservé à une offre.

| Domaine | Fonctionnalité MS | Lot MS | Dans le SaaS |
| --- | --- | --- | --- |
| Tournois | Création, statuts, brouillon invisible du public | 4, 6 | Repris, par espace |
| Tournois | Plusieurs tournois, tournoi mis en avant | 4, 6 | Repris, limite selon l'offre |
| Tournois | Création à partir de l'affiche (lecture du texte) | 50 | Repris |
| Tournois | Dates reportées ou avancées avec motif | 45 | Repris |
| Tournois | Vue d'ensemble en 6 étapes, tournoi en cours de gestion | 11 | Repris |
| Tournois | Règlement PDF téléchargeable | 25 | Repris |
| Tournois | Catalogue « Discipline / format » sans doublon | 60 bis | Étendu au multi-sports |
| Compétition | Poules, tirage des poules, calendrier | 2, 47 | Repris |
| Compétition | 7 systèmes pour les places libres après les poules | 33, 35 | Repris |
| Compétition | 8 systèmes d'affrontement après les poules | 36 | Repris |
| Compétition | Élimination directe à tableau fixe, têtes de série, exemptions | 62 | Repris |
| Compétition | Tour par tour avec tirage à chaque tour, impairs (exemption, repêchage) | 71 | Repris |
| Compétition | Format Challenge 24 équipes, format personnalisé par étapes | 72 | Repris, modèles enregistrables |
| Compétition | Validation mathématique de la configuration | 72 | Repris |
| Compétition | Critères de départage ordonnés, par phase, barème fair-play | 71 | Repris |
| Compétition | Tirs au but, forfaits simple et double, score de forfait | 36, 44 | Étendu aux règles de chaque sport |
| Compétition | Match pour la 3e place | 72 | Repris |
| Tirage | Brouillon, aperçu, publication, refaire avec motif, historique | 71 | Repris + mode plein écran |
| Tirage | Date et lieu réservés aux présidents, rappel J-1, compte à rebours | 48, 60 | Repris |
| Tirage | Décisions expliquées (qualifiée, protégée, exemptée, repêchée) | 71, 72 | Repris |
| Schéma | « Comment se joue le tournoi », imprimable, avant tout match | 34, 71 | Repris + export à l'identité du promoteur |
| Matchs | Programmation en masse et individuelle, terrains, créneaux | 44, 71 | Repris |
| Matchs | Programme envoyé aux présidents par e-mail | 71 | Repris |
| Matchs | Matchs privés, noms lisibles des tours | 44 | Repris |
| Matchs | Gestionnaire de match sur téléphone, une saisie à la fois, anti-doublon | 61 | Repris + hors-ligne (V2) |
| Matchs | Corrections motivées, rien d'effacé, validation officielle | 61 | Repris |
| Matchs | Feuille de match PDF 3 pages avec QR des licences | 63 | Repris |
| Matchs | Visuels de partage (miniature, affiche) | 46 | Repris aux couleurs du promoteur |
| Matchs | Annonce proposée après un changement | 52 | Repris |
| Public | Classements expliqués, tableau final, match en direct | 2, 34 | Repris |
| Public | Page Matchs (en direct, à venir, résultats) | 6 | Repris |
| Équipes | Président validé, inscription en ligne payante | 4, 32 | Repris |
| Équipes | Effectif, plafond, photos, retraits motivés, anti-mercenaires | 32, 63 | Repris |
| Équipes | Liste des équipes PDF, logos en .zip | 25, 63 | Repris |
| Équipes | « L'essentiel du règlement » pour le président | 34 | Repris |
| Licences | Licences par tournoi, QR, offertes puis payantes, plafond | 9, 32 | Repris + licence de saison (V3) |
| Contrôle | Scan caméra billets et licences, usage unique | 9, 25 | Repris |
| Billetterie | Offres, quotas, billets nominatifs avec QR par e-mail | 9, 25 | Repris + places numérotées (V2) |
| Billetterie | Annulation par le client, mise en avant « en vente » | 30, 43 | Repris |
| Votes | Votes gratuits ou payants, candidats, partage | 9, 21 | Repris |
| Paiements | Mobile money via prestataire, vérification « SUCCESS », webhooks signés | 53, 55 | Repris, compte par promoteur |
| Paiements | Wave avec justificatif lu automatiquement (secours) | 4, 25 | Repris |
| Paiements | Prix affiché = total payé, aide au calcul des frais | 45, 66 | Repris |
| Carrières | Carrière des joueurs inter-tournois, anti-homonymes | 73 | Étendu inter-promoteurs |
| Carrières | Bilan des clubs, présidents, entraîneurs, meilleurs buteurs | 73 | Étendu inter-promoteurs |
| Carrières | Reprise des anciens joueurs, entraîneur de l'équipe | 73 | Repris |
| Carrières | Fusion et détachement par l'administration | 73 | Repris + arbitrage plateforme |
| Palmarès | Historique des éditions, palmarès validé ligne par ligne | 67 | Repris |
| Palmarès | Fiche tournoi : import d'une édition entière (texte + prompt IA), export, buteurs obligatoires | 81 | Étendu : import en libre-service par chaque promoteur |
| Communication | E-mails à l'identité du site, journal des e-mails | 28, 64 | Repris par promoteur |
| Communication | Alertes Web Push, suivi d'un tournoi, durée de garde | 15, 25, 73 | Repris |
| Communication | Centre d'alertes, cloche, nouvelles alertes au retour du réseau | 73 | Repris |
| Communication | Contact en formulaires guidés, suivi des demandes | 64 | Repris |
| Site | Accueil, actualités, SEO, RSS, annonces, carrousel | 3, 6, 14 | Repris par promoteur |
| Site | Pages légales modifiables, pages d'erreur claires | 37, 41 | Repris + modèles plateforme |
| Site | Guide d'utilisation, « Bien démarrer » par rôle | 49 | Repris |
| Site | PWA, onglets avec icônes en bas, bouton « Installer » | 51, 69, 73 | Repris, icône par promoteur |
| Comptes | Code de confirmation à 6 chiffres, double authentification | 42, 57 | Repris |
| Comptes | Espace utilisateur par rôle (billets, paiements, équipes) | 31, 35, 38 | Repris, multi-espaces |
| Comptes | Rôles admin, président, gestionnaire de match, contrôleur, spectateur | 32, 61 | Étendu (promoteur, staff, entraîneur, joueur) |
| Sécurité | Droits centralisés, anti double clic, en-têtes de sécurité | 25, 60 | Repris + isolation entre espaces |
| Exploitation | Mise à jour avec sauvegarde, diagnostic, icônes servies par l'application | 54, 56, 73 | Remplacé par une exploitation SaaS |
| Exploitation | Tests automatisés (plus de 300) | tous | Repris et étendus aux tests d'isolation |


---

Version de travail : https://claude.ai/artifact/K2THVA6tKJqzvZjxjTR85c (document Claude Docs, source à jour).
