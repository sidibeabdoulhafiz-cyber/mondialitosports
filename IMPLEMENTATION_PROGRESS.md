# MONDIALITO SPORTS — Suivi de mission

> Fichier de reprise. À lire en premier après toute interruption.
> Dernière mise à jour : 29/11/2026 — **Lot 4 livré : paiement Wave (étape 5), inscription en ligne, plusieurs tournois.**

## 0. Contexte technique (constaté)

| Élément | Valeur |
|---|---|
| Framework | Laravel 13, PHP ^8.3 |
| UI | Livewire 4 (composants classiques + composants « ⚡ » mono-fichier), Flux 2 (version gratuite), Tailwind 4 via Vite |
| Auth | Fortify (login, inscription, 2FA, reset) |
| Tests | Pest 4 (seulement les tests du kit de démarrage) |
| BD locale | SQLite (`database/database.sqlite`) ; MySQL prévu en production. **Aucune donnée réelle (confirmé 29/11)** → migrations corrigées sur place. |
| Domaine | **mondialitosports.com** (e-mail d’envoi : contact@mondialitosports.com) |
| Dossier PC | `C:\Users\Admin\Desktop\Mondialito\MondialitoSports` — **pas de dépôt Git** |
| GitHub | `sidibeabdoulhafiz-cyber/mondialitosports` — **dépôt vide** |
| Identité | Jaune `#FEF503`, bleu `#0C00FF`, navy `#000A67` / `#000d7d`, gris `#2C3134`, blanc. Titres Bebas Neue, texte DM Sans. Logo « bonhomme + MONDIALITO SPORTS » (SVG fourni). |

### Modules existants
- **Site vitrine public** (`layouts.public`) : Accueil (carrousel, actualités, tournois), Actualités (liste + détail), À propos, Contact.
- **Module tournoi public** (`layouts.tournoi`, thème sombre) : Bienvenue, Matchs, Équipes, Classements par poule, Phase finale (`/tournoi/{tournoi}/phase-finale`).
- **Back-office** (sidebar Flux) : Dashboard, Tournois, Équipes, Joueurs, Matchs (+ feuille de match : buts, cartons), Poules (tirage), Classements, Phases & croisements (tirage / classement / poules / libre), Arbre des croisements, Actualités, Carrousel.
- **Services métier** : ClassementService, CroisementService, GenerateurMatchsService, MatchCroisementService, QualificationService, TiragePouleService, TournoiService, TypeCroisementService.
- **Tables prévues mais non utilisées** : `paiements` (polymorphe), `tickets`, `licences`, `galeries`, `joueur_tournois`.

## 1. Diagnostic (audit)

### ✅ Ce qui fonctionne / est solide
- Le cœur sportif : poules, génération des matchs, feuille de match (buts, cartons), calcul des classements, qualifications, croisements de phases finales (4 modes). C'est la partie la plus aboutie et elle doit être **préservée**.
- Le découpage en services est une bonne base.
- Les enums PHP pour les statuts.
- L'identité visuelle est déjà posée dans les layouts publics (variables CSS jaune / bleu / navy).

### 🔴 Critique — sécurité
1. **Le back-office n'est protégé que par `auth` + `verified`.** Aucun contrôle de rôle. L'inscription Fortify est ouverte, et `User` n'implémente pas `MustVerifyEmail`, donc `verified` laisse tout passer. **N'importe qui peut créer un compte et gérer tous les tournois.** → À corriger en tout premier (middleware `admin` + routes préfixées `/admin`).
2. Les URL admin et publiques se chevauchent : `/tournois`, `/equipes`, `/joueurs` et `/matchs` sont des pages admin sans préfixe.

### 🟠 À corriger — bogues et incohérences BD ↔ code
3. **`phases.type_croisement`** : la migration accepte `tirage|poules|classement|libre`, mais l'enum PHP (et `CroisementService::nomCroisement`) écrit `Tirage au sort|Par poules|Classement|Libre`. En MySQL strict, l'enregistrement échoue.
4. **`tickets`** : la migration a `type standard|vip` et `statut en_attente|paye|used|annule`, alors que les enums ont `tribune|pelouse|famille` et `reserve|paye|utilise|annule|expire`. Incompatible.
5. **`licences.statut`** : la migration a `suspendu`, l'enum a `suspendus`.
6. **`tournois`** : le modèle déclare `photo1`, `photo2` et `photo_couverture`, mais ces colonnes n'existent pas en base.
7. **`TournoiService`** filtre sur une colonne `fixtures.termine` qui n'existe pas (la colonne s'appelle `statut`), et sa comparaison enum ↔ chaîne ne fonctionne jamais.
8. **`use App\services\TournoiService`** (minuscule) dans `⚡create-tournoi` : cela marche sous Windows mais **plante sur un hébergeur Linux**.
9. **Public Matchs / Bienvenue** filtrent par `poule.phase`, donc les matchs de phase finale (`poule_id` nul) n'apparaissent jamais. Ils filtrent aussi sur un statut `reporte` qui n'existe pas, et `where('statut', ['planifie'])` est mal formé.
10. **Accueil** n'affiche que les tournois au statut `brouillon`.
11. **`Tournoi::paiements()`** est un `hasMany`, alors que `paiements` est polymorphe (`payable`).
12. `User` a `image` dans ses fillable mais la colonne s'appelle `photo`. `Poule::tounoi()` (faute de frappe). `JoueurTournoi` a des relations incohérentes.
13. `equipes.president_id` est obligatoire et en cascade : supprimer un compte supprime l'équipe et ses joueurs.
14. Police `TT First Neue` déclarée sur l'accueil mais jamais chargée (repli sur une police système).

### 🟡 À moderniser
- **Mobile** : aucune gestion du débordement horizontal sur les brackets, les classements et les matchs ; les tableaux sont larges.
- **Brackets** : affichage linéaire par phase ; pas de navigation par tour sur mobile.
- **Dashboard** : 4 chiffres + équipes en attente + actualités. Pas de matchs à venir ni de résultats récents. « Paiements » affiche 0 en permanence (aucun paiement n'est jamais créé).
- **Navigation admin** : menus à plat ; certains libellés et routes sont incohérents (`datail_match`, etc.).
- **Tests** : aucun test métier ; le calcul des classements et les croisements ne sont pas couverts.

### ➕ À ajouter
- Paiement Wave réutilisable (inscriptions, tickets, votes payants).
- Billetterie : types de tickets, quotas, QR, contrôle à l'entrée.
- Votes / distinctions (gratuits ou payants).
- Inscription des équipes en ligne par les présidents (le rôle `president` existe déjà).

### ⚠️ Risques techniques
- **Pas de sauvegarde Git** : une erreur ne peut pas être annulée. → Script `mondialito-sauvegarde.bat` fourni (étape 0).
- La correction des enums touche des colonnes existantes. Il faut vérifier les données réelles avant de migrer (prévoir une migration de conversion, jamais de `migrate:fresh` sur des données réelles).
- Les composants « ⚡ » et Flux v2/Livewire 4 sont récents : chaque changement doit être testé en local.

## 2. Analyse du paiement Wave de CotaTrans (référence)

Ce n'est **pas une API Wave**. Le mécanisme réel est le suivant :
1. Un **lien marchand Wave** (`https://pay.wave.com/m/…`) est configuré dans les réglages ou le `.env`. `Wave::avecMontant()` y ajoute `?amount=<montant exact>` (après avoir retiré l'ancien montant avec `Wave::nettoyer()`).
2. Le client paie dans l'app Wave (bouton sur mobile, QR code sur ordinateur, renvoi du lien par WhatsApp ou copie).
3. Le client soumet un **justificatif** : identifiant de transaction, montant lu sur le reçu et capture d'écran.
4. `SubmitPaymentProof` applique ces contrôles :
   - limite de 10 envois par minute par utilisateur ;
   - verrou `lockForUpdate` sur la commande ;
   - la commande doit être au statut « à payer » ;
   - **l'identifiant de transaction doit être unique** ;
   - **le hash SHA-256 de la capture doit être unique** (sauf si le paiement précédent a été refusé) ;
   - **le montant déclaré doit être égal au montant attendu**.
5. La capture est stockée sur le disque `local` (privé) et n'est accessible que via un contrôleur réservé à l'admin.
6. Le paiement passe à `en_verification`. L'admin **valide ou refuse** (avec un motif). On enregistre `verifie_par` et `verifie_at`. Le billet n'est émis qu'après la validation.
7. Statuts : la commande passe de *à payer* → *en vérification* → *confirmée* (ou *refusée*, avec possibilité de renvoyer un justificatif).

**Ce qu'on reprend pour Mondialito** : `Wave` (le lien avec montant), le flux justificatif et les contrôles anti-doublon. On l'adapte à la table `paiements` existante (polymorphe `payable`), ce qui permet un seul service pour les inscriptions, les tickets et les votes.

## 3. Plan d'action (priorité et dépendances)

| # | Tâche | Dépend de | Risque |
|---|---|---|---|
| 0 | ✅ Sauvegarde Git + push GitHub (intégrée au .bat du lot 1) | — | nul |
| 1 | ✅ Sécurité : middleware `admin`, préfixe `/admin`, inscription limitée aux spectateurs/présidents, accès refusé aux non-admins | 0 | faible (URL admin changées) |
| 2 | ✅ Correctifs bloquants : casse `App\Services`, TournoiService, filtres Matchs/Bienvenue/Accueil, relations | 0 | faible |
| 3 | ✅ Mise en cohérence des enums (`type_croisement`, `tickets`, `licences`) (aucune donnée : corrigé directement dans les migrations) + colonnes photos de `tournois` | 0 | fait |
| 4 | ✅ Composants publics mobile-first : carte match, ligne résultat, tableau de classement compact, **bracket** (desktop en arbre, mobile par tour avec onglets) | 2 | faible |
| 5 | ✅ Back-office : navigation regroupée, dashboard réel (matchs à venir, résultats récents, inscriptions en attente, paiements à vérifier) | 1 | faible |
| 6 | ✅ Paiement Wave : `App\Support\Wave` + `PaiementService` + justificatif privé + écran admin « Paiements à vérifier » | 3 | moyen |
| 7 | Inscriptions d'équipes payantes (président) | 6 | moyen |
| 8 | Billetterie (types, quotas, QR, scan) | 6 | moyen |
| 9 | Votes / distinctions (campagnes, candidats, gratuits ou payants) | 6 | moyen |
| 10 | Tests Pest métier + recette mobile | tout | — |

## 4. Journal

### 29/11/2026 — Étape 1 : audit
- Analyse : routes, 24 modèles, 27 migrations, 8 services, ~40 composants Livewire, layouts, CSS.
- Comparaison avec le code CotaTrans (Wave et justificatifs).
- Aucun fichier du projet modifié.
- Livré : ce fichier + `mondialito-sauvegarde.bat`.

### 29/11/2026 — Lot 1 : sécurité, authentification, correctifs, SEO
Décisions utilisateur : pas de données à préserver ; e-mails via la boîte LWS ; SEO soigné ; partage WhatsApp/Facebook de tout élément public.

**Sécurité / authentification**
- Middleware `admin` (`app/Http/Middleware/EstAdmin.php`) + toutes les pages de gestion sous `/admin/…` (noms de routes inchangés).
- `User implements MustVerifyEmail` : e-mail à confirmer avant tout accès.
- Inscription → toujours « spectateur » (le rôle n'est plus « fillable ») ; téléphone facultatif ; e-mail en minuscules.
- `/dashboard` : admin → tableau de bord ; autres comptes → retour au site. Menu admin masqué aux non-admins.
- Commande `php artisan mondialito:admin` (compte admin avec mot de passe solide).
- Seeders : données de démo (mot de passe « password ») uniquement en local/test.
- Pages de connexion/inscription aux couleurs Mondialito, en français, toujours en mode clair, `noindex`.

**E-mails (LWS)**
- `.env.production.example` : SMTP LWS (smtps, port 465). Thème `mondialito` (logo blanc sur navy, liseré jaune, bouton bleu). Textes FR (`lang/fr.json`, `lang/fr/*`). Locale forcée `fr`, fuseau `Africa/Abidjan`.

**Base de données (aucune donnée → corrigé sur place)**
- Ordre des migrations (villes, type_tournois avant tournois ; `champion_id` ajouté après `equipes`) → `migrate:fresh` fonctionne en SQLite **et MySQL**.
- `joueur_tournois` (timestamps en double), `tournois` (photos, slug unique, description texte), `equipes` (président/ville facultatifs, sans suppression en cascade), `arbitres` (photo/tél facultatifs), `tickets` & `licences` alignés sur les enums, `phases.type_croisement` aligné (`TypeCroisementEliminatoire` : valeurs courtes + `label()`).
- Slug de tournoi toujours unique (`Tournoi::booted`).

**Correctifs**
- `App\services` → `App\Services` (plantage sur Linux). `new X()->` → `(new X())->`.
- TournoiService (colonne `termine` inexistante). Pages publiques Matchs/Bienvenue filtrées par `tournoi_id` (les matchs de phase finale apparaissent). Accueil : tournois ouverts/en cours/terminés.
- Page actualité : layout inexistant + route `actualite` inexistante (plantait toujours). Liens morts (`href=""`) reliés. GestionPhases sans tournoi. Image vide du tournoi.

**SEO & partage**
- `App\Support\Seo` + `partials/seo` : description, canonical, Open Graph, Twitter, JSON-LD (SportsOrganization, SportsEvent, NewsArticle), `noindex` hors production et sur l'admin.
- `/sitemap.xml` et `/robots.txt` dynamiques (public/robots.txt supprimé). Image de partage par défaut `public/images/partage-defaut.jpg` (1200×630).
- Composant `<x-partage>` : menu natif du téléphone, sinon WhatsApp, Facebook, X, Telegram, copier le lien (panneau en bas d'écran sur mobile). Placé sur : actualité, tournoi, phase finale. **À réutiliser pour votes, licences, tickets.**

**Tests** : `tests/Feature/SecuriteEtSeoTest.php` + tests du kit traduits → **40/40**. RefreshDatabase activé dans Pest.

**Déploiement** : `public/build` désormais versionné (LWS ne compile pas le CSS).

### 29/11/2026 — Lot 2 : interface publique (étapes 3 du plan)
Demande : partie publique (site + module tournoi) « aussi pro qu’ergonomique, couleurs douces, identifiable ».

**Système visuel** (`resources/css/app.css`) : jetons `ms-*` — navy #000A67 (texte/en-têtes), bleu #0C00FF (actions), jaune #FEF503 (scores/direct, avec parcimonie), fond doux #F3F5FC, ligne #DDE2F3, gris #5B6488. Bebas Neue (titres, scores) + DM Sans (texte), **hébergées sur le site** (@fontsource, plus d’appel Google Fonts). Une seule animation automatique : le point « en direct ». `prefers-reduced-motion` respecté.
Principe : fonds clairs (lecture en plein soleil), l’élément signature est le « tableau d’affichage » navy/jaune (comme les affiches Facebook).

**Composants** (`resources/views/components/ms/`) : `equipe-logo` (logo ou initiales colorées stables), `statut-match` (À venir / En direct / Terminé / Reporté / Annulé), `carte-match` (équipes empilées, score à droite, vainqueur en gras), `tableau-affichage`, `classement` (compact mobile, colonnes en plus sur tablette, qualifiés marqués en jaune), `bracket` (arbre relié sur ordinateur, onglets par tour sur mobile ouverts sur le tour en cours, champion mis en avant) + `partials/duel`.

**Module tournoi** : en-tête navy + onglets collants (Accueil, Matchs, Classements, Phase finale, Équipes). Accueil = match du moment + à venir + résultats + meilleurs buteurs. Matchs = filtres (Tous/À venir/Résultats, puces par poule/phase) gardés dans l’URL, regroupés par jour. Équipes = recherche + effectifs dépliables, **seulement les équipes validées**.

**Site vitrine** : en-tête navy unifié avec le vrai logo et point « en direct » sur « Tournoi » ; accueil réécrit (bandeau de marque ou carrousel admin, match du moment relié au module tournoi, actualités, tournois réels, services repris des affiches) ; pied de page avec coordonnées (`config/mondialito.php`, réseaux masqués tant que non renseignés).
Retirés : chiffres non vérifiables (« 9 éditions », « 200+ équipes ») et l’annonce « 9e édition — 11 juillet 2026 » (date passée) — à remettre si l’utilisateur fournit des chiffres sûrs.

**Corrigés** : formulaire de contact qui n’envoyait rien (→ e-mail réel `App\Mail\MessageContact`, réponse directe à l’expéditeur, limite 5/10 min, champ piège anti-robots) ; e-mail et ville faux sur la page contact ; liens d’articles de la liste vers la mauvaise page ; images d’articles cassées sans photo.

**Données** : statut de match « reporté » ajouté (enum + migration). `DemoCompetitionSeeder` (local uniquement) : 4 poules jouées, quarts, demies, finale, match en direct, match reporté, buteurs.

**Tests** : `tests/Feature/PagesPubliquesTest.php` → **46/46**.

### 29/11/2026 — Lot 3 : vitrine (fenêtre tournoi, annonces), SEO actualités, back-office
Demandes : fenêtre sur le tournoi actif dans la vitrine ; encarts façon « pub » pour les autres tournois/sport, sans gâcher l’expérience ; actualités trouvables sur Google par mots-clés.

**Fenêtre « Tournoi actif »** — `Livewire\Public\FenetreTournoi` (+ vue) : étape en cours, match du moment (rafraîchi toutes les 30 s seulement pendant un direct, `wire:poll.30s.visible`), équipes encore en course, raccourcis Matchs/Classements/Tableau final, partage. Placée dans l’ouverture de l’accueil et (format compact) dans la colonne des articles.

**Annonces** — table `annonces` (titre, texte, image, lien, bouton, annonceur, emplacements JSON accueil/actualites/tournoi, période, ordre, active, clics), modèle `Annonce::visibles()`, composant `<x-ms.annonces emplacement="…" format="bande|colonne">` : signalées « Annonces », défilement au doigt, bouton « Masquer » (7 jours, localStorage), liens `rel="sponsored"` via `/annonce/{id}` (clic compté, limité 30/min). Admin : `/admin/annonces` (création, programmation, image, masquer, supprimer, compteur de clics).

**SEO actualités** — colonnes `resume` + `mots_cles` ; slug unique automatique ; auteur rempli automatiquement (corrige la création d’article qui échouait : `user_id` manquant) ; contenu en texte simple mis en forme (`## intertitre`, `**gras**`, listes) converti en HTML sûr (`contenu_html`), anciens contenus HTML nettoyés (scripts et `javascript:` neutralisés) ; plugin `@tailwindcss/typography` (les classes `prose` n’avaient aucun effet) ; pages sujet `/actualites/sujet/{mot}` ; JSON-LD NewsArticle (keywords, articleSection, inLanguage fr-CI) + BreadcrumbList ; « À lire aussi » par mots-clés communs ; flux RSS `/actualites/flux.xml` ; sitemap avec images et pages sujet. Recherche, catégorie gardées dans l’URL ; pages filtrées en `noindex`.

**Back-office (étape 4)** — menu regroupé (Compétition / Site public), liens morts retirés (Galerie, Paiements, Tickets, Utilisateurs pointaient vers le tableau de bord), badges « résultats à saisir » et « inscriptions à valider » ; mode clair par défaut (le sombre forcé est retiré, réglable par l’utilisateur), bleu Mondialito comme couleur d’action, vrai logo. Tableau de bord réel : tournoi et étape, 4 chiffres, résultats à saisir (bouton Saisir → feuille de match), inscriptions à valider (Valider/Refuser direct), programme 48 h, derniers résultats, état du site (brouillons, annonces, clics).

**Tests** → **49/49** (dont : mise en forme sûre, mots-clés, pages sujet, RSS, annonces par emplacement/période et clics, accès admin).

### 29/11/2026 — Lot 4 : paiement Wave, inscription en ligne, plusieurs tournois
**Positionnement (précisé par l’utilisateur)** : Mondialito Sports est une structure de **promotion du sport ivoirien** ; organiser des tournois est UNE de ses activités. Ses tournois : **Mondialito Toumodi** (tournoi du porteur du projet, pour réunir les jeunes de Toumodi), **KO Mondialito** (format court à élimination directe), **Veteran League** (vétérans) ; elle accompagne aussi des tournois d’autres propriétaires (ex. un challenge appartenant à **KOG**, décembre 2026). Services : promotion du sport, **rédaction des documents de tournoi**, aide à l’organisation, tournoi en ligne. Ne pas mélanger les tournois entre eux.

**Plusieurs tournois** — colonnes `tournois.est_mondialito`, `organisateur`, `parrain` (+ champs dans le formulaire admin). `/tournois` (en cours / inscriptions ouvertes / terminés, carte `<x-ms.carte-tournoi>` indiquant « Un tournoi Mondialito Sports » ou « Organisé par X — accompagné par Mondialito Sports »). Espace par tournoi : `/tournois/{slug}`, `/matchs`, `/classements`, `/phase-finale`, `/equipes`, `/inscription` (en-tête, onglets et pied de page propres au tournoi ; brouillons en 404 sauf admin). Bouton **« Tournoi actif »** (`/tournoi-actif/{rubrique?}`, `Tournoi::actif()`) = porte d’entrée ; anciennes adresses `/tournoi/...` redirigées. Accueil recentré sur la promotion du sport + section « Ce que fait Mondialito Sports » (4 services). Sitemap : espace de chaque tournoi.

**Paiement Wave (étape 5)** — table `paiements` refaite (référence MS-XXXXXX, polymorphe, objet inscription/ticket/vote, montants attendu/déclaré, n° de transaction unique, capture privée + hash, statuts en_attente/en_verification/valide/refuse/annule, motif, vérifié par/le). `App\Support\Wave` (lien marchand `WAVE_LINK` + montant exact), `App\Services\PaiementService` (demander, soumettreJustificatif avec limite d’envois, verrou, montant exact, anti-doublon transaction/capture ; valider/refuser réservés aux admins et tracés), interface `App\Contracts\Payable` (Equipe : validation → équipe approuvée). E-mails : `JustificatifRecu` (à l’admin), `PaiementTraite` (au client). Pages : inscription d’équipe, `/paiement/{reference}` (étapes, bouton Wave, lien WhatsApp/copie, justificatif), `/mon-espace` (équipes, paiements), admin `/admin/paiements` (onglets, capture visible admin seulement, valider/refuser avec motif) + carte « Paiements à vérifier » au tableau de bord + pastille au menu. Le compte devient « président » à sa première inscription.

**Tests** → **55/55** (parcours complet, fraudes : montant, transaction/capture déjà vues ; accès interdits ; refus puis renvoi ; liste des tournois, tournoi actif, isolation des données).

### 29/11/2026 — Lot 5 : recentrage « promotion du sport »
Retour utilisateur : Mondialito organise seulement 3 tournois ; le site ne doit pas passer pour une plateforme de tournois. Page Facebook : https://www.facebook.com/MondialitoToumodi.
- Accueil réordonné : 1) message promotion du sport + article « À la une », 2) actualités, 3) fenêtre « Le tournoi en ce moment » (plus dans l’ouverture), 4) « Ce que fait Mondialito Sports », 5) nos tournois, annonces.
- Titre/description de l’accueil et description par défaut : « Promotion du sport en Côte d’Ivoire » (plus « tournois de football »). JSON-LD de l’organisation : description + `sameAs` (Facebook).
- Page Tournois : une seule liste triée (en cours, inscriptions ouvertes, terminés) ; les étiquettes de statut suffisent (les blocs par statut faisaient doublon). La ligne « Organisé par X — accompagné par Mondialito Sports » distingue les tournois des partenaires.
- Facebook ajouté par défaut (`MONDIALITO_FACEBOOK`), affiché au pied de page et sur la page contact.
- Tests : 55/55.

### 29/11/2026 — Lot 6 : vitrine d'actualités, présentation des tournois, tournoi actif unique, page Matchs
Retours utilisateur (à respecter) :
- **Onglet Tournois** = présentation des tournois gérés par Mondialito. Chaque carte porte une **signature** « Géré par Mondialito Sports — Appartient à Mondialito Sports / à X ». Le statut n'est qu'une mention discrète (En cours / À venir / Terminé).
- **Accueil (vitrine)** = actualités de tout le sport (Côte d'Ivoire, Ligue des champions, basket…) : **carrousel d'actualités en ouverture** (5 dernières + visuels du carrousel admin), glissement au doigt, pause au survol ; bandeau « Mondialito Sports — l'excellence… » ; plus d'actualités ; fenêtre « Le tournoi en ce moment » ; services ; tournois ; annonces.
- **Tournoi actif = un seul**, choisi dans l'admin (Tournois → menu ⋯ → « Mettre en avant ») : colonne `tournois.mis_en_avant`, `Tournoi::actif()` la privilégie (brouillon refusé).
- **Page Matchs** : trois boîtes séparées avec en-tête de couleur — En direct (jaune), À venir (bleu, par jour, du plus proche), Résultats (navy, du plus récent) ; raccourcis en haut avec compteurs ; filtre par poule/phase conservé.
- À propos et Contact : plus tard (contact déjà relié à l'e-mail LWS via `MAIL_*` + `MONDIALITO_EMAIL`).
- Corrigé : la colonne « frais » de la liste admin des tournois lisait un champ inexistant.
- Tests : 56/56.

### 29/11/2026 — Lot 7 : page Contact refaite
- En-tête navy ; colonne « Nous joindre » : gros bouton WhatsApp (message pré-rempli), téléphone (appel direct), e-mail, Facebook, siège — depuis `config/mondialito.php`.
- Formulaire : objet à toucher (Organiser un tournoi, Documents de tournoi, Partenariat ou publicité, Inscrire une équipe, Presse ou actualité, Autre) ; texte d'exemple qui s'adapte à l'objet ; nom, e-mail, téléphone facultatif, message (compteur 1500) ; erreurs en clair ; confirmation « Message envoyé ».
- E-mail reçu : sujet « [Objet] Message de Nom », téléphone inclus, réponse directe à l'expéditeur (Reply-To). Envoi via la boîte LWS (`MAIL_*`), destinataire `MONDIALITO_EMAIL`. Anti-spam : champ piège + 5 envois / 10 min par IP.
- Tests : 56/56.

### 29/11/2026 — Lot 8 : page À propos refaite
- En-tête navy ; histoire (« Une idée, un terrain, une ambition. ») ; mission en 6 piliers ; fondateur (BAMBA Karim, photo via `MONDIALITO_FONDATEUR_PHOTO`, sinon initiales « BK ») ; valeurs ; disciplines ; appel à rejoindre l’aventure.
- Les chiffres 8+ / 40+ / 350+ / 6 ne sont pas affichés tant que l’utilisateur ne les a pas confirmés.
- JSON-LD de l’organisation : `founder`. Tests : 57/57.

### 29/11/2026 — Lot 9 : étape 6 (billetterie à QR code, votes, licences)
**Billetterie** — tables `offres_billets` (tournoi, match facultatif, prix, quota, max par commande, fin de vente), `commandes_billets` (Payable, statut non modifiable par le client), `tickets` refaite (numéro lisible B-XXXXXX, code secret de 40 caractères dans le QR, statut valide/utilise/annule, contrôlé par/le). `BilletterieService` : commande sous verrou (quota, fin de vente, une commande en attente par offre), places bloquées 24 h ou tant que le reçu est à vérifier ; paiement par `PaiementService` (objet « ticket ») ; billets émis **seulement** à la validation admin (entrée gratuite : tout de suite). Pages : `/billetterie`, `/billetterie/{id}` (partage, JSON-LD SportsEvent + Offer), `/mes-billets/{code}` (QR, impression/PDF, visible du seul acheteur), « Mes billets » dans Mon espace, e-mail « Voir mes billets ».
**Contrôle à l’entrée** — le QR contient l’adresse `/controle/{code}` : l’agent le scanne avec l’appareil photo de son téléphone, voit le titulaire et valide ; un billet ne passe qu’une fois (verrou en base) ; recherche par numéro. Nouveau rôle `controleur` (colonne `users.role` passée en texte) : nommé depuis Admin → Billetterie → « Agents de contrôle », sans accès au reste de l’administration.
**Votes** — tables `votes`, `vote_candidats`, `vote_participations` (Payable). Gratuit : une voix par compte, garantie par un index unique ; payant : nombre de voix × prix, comptées seulement après validation du paiement (objet « vote »). Ouverture/clôture programmables, résultats publics ou non. Pages `/votes`, `/votes/{slug}` (partage, barres de résultats). Admin `/admin/votes` : création, candidats (photo), publication (2 candidats minimum), clôture, résultats.
**Licences** — `Licence::genererPourTournoi()` (joueurs actifs des équipes approuvées, sans doublon, numéro MS-AAAA-XXXXX, expiration = fin du tournoi). Page publique de vérification `/licence/{numero}` (QR, partage, impression ; `noindex` car données personnelles). Admin `/admin/licences` : tournoi, recherche, création des licences manquantes, activer/suspendre/expirer.
**QR codes** — générés dans le navigateur (paquet npm `qrcode`, chargé seulement sur les pages qui en ont besoin) : pas de nouvelle dépendance PHP.
Liens ajoutés : pieds de page, bloc « Billets et votes » sur la page du tournoi, menu admin « Ventes et licences ». Sitemap : offres en vente et votes publiés.
**Tests** : `tests/Feature/BilletterieVotesLicencesTest.php` → **68/68** au total (parcours billet complet, quota, entrée gratuite, contrôle unique et rôle agent, vote gratuit unique, vote payant compté après validation, vote clos, admin votes, licences sans doublon et suspension, sitemap, accès admin).

### 29/11/2026 — Étape 7 : tests et finalisation
- Suite complète : **68/68 tests** (413 vérifications), compilation Vite propre.
- `DEPLOIEMENT.md` : mise en ligne LWS (.env, commandes, vérifications après mise en ligne, utilisation quotidienne de l’admin).
- Les 7 étapes de la mission sont livrées (lots 1 à 9). Restent des données à fournir par l’utilisateur (voir ci-dessous).

### 29/11/2026 — Lot 10 : réseaux sociaux en icônes
- Pied de page : Facebook, Instagram, TikTok en icônes rondes (survol jaune), nom lu par les lecteurs d’écran et affiché au survol ; un réseau sans adresse dans le `.env` n’apparaît pas. Composant `<x-ms.icone-reseau nom="…">`.
- Tests : 69/69.

### 29/11/2026 — Audit général (livré dans le lot 10)
Méthode : 74 tests ; migrations + données de démo sur **MariaDB** (équivalent du MySQL de LWS) ; navigation automatique de 101 pages (visiteur, client, admin) avec relevé des codes HTTP, des erreurs JavaScript et des liens internes ; revue sécurité (sorties non échappées, envois de fichiers, .env de production) ; état du dépôt sur le PC (lots 1 à 9 installés et envoyés sur GitHub).
Corrigés :
- **Classement de poule** : il n'était recalculé qu'à la saisie d'un but ou d'un carton ; un match passé à « terminé » (surtout un 0-0) n'était pas compté. Désormais recalculé automatiquement à chaque changement de statut ou de score d'un match de poule, et à sa suppression.
- **Feuille de match** : une minute **inventée au hasard** était enregistrée quand le champ restait vide → minute laissée vide ; validation (buteur obligatoire, minute 0-130, type) ; seuls les joueurs des deux équipes du match peuvent marquer ou être sanctionnés.
- **Phases finales** : le bouton « Supprimer les croisements » ne faisait rien (erreur JavaScript) → corrigé, avec confirmation.
- **Envois de fichiers admin** (photo de joueur, logo d'équipe, logo de tournoi) : contrôle « image, 2 Mo maximum » ajouté (un fichier quelconque pouvait être déposé dans le dossier public).
- **Polices** : l'admin et les pages de connexion chargeaient des polices depuis Google/Bunny (lent, dépendance extérieure) → DM Sans embarquée partout.
- Fichiers inutiles du kit de départ retirés (`welcome.blade.php`, `layouts/app/header.blade.php` avec liens vers la doc Laravel).
Vérifié sans anomalie : toutes les pages publiques et admin (200), accès refusés là où il faut (403/404), aucune erreur dans les journaux, sitemap/robots, paiement → billets → contrôle sur MariaDB.
Tests : **74/74**.

### 29/11/2026 — Lot 11 : ergonomie du back-office (tournois)
Retour utilisateur : « l’ergonomie n’est pas au rendez-vous dans le backend, surtout au niveau des tournois ».
Problèmes constatés : chaque page Compétition redemandait le tournoi (et prenait par défaut un « en cours » au hasard) ; page Poules vide à l’ouverture (bug) ; aucune indication de l’ordre des étapes ; colonne « Actions » vide dans le détail ; liste des équipes tous tournois mélangés avec une colonne « Inscription : FCFA » vide ; tableau des matchs illisible (colonnes écrasées, actions coupées), alerte rouge à chaque ouverture, bouton « Terminé les matchs » qui ouvrait « Nouveau match » ; pagination en anglais ; titres sans accents.
Changements :
- **Tournoi en cours de gestion** (`App\Support\TournoiCourant`, session) : choisi dans le menu (liste déroulante), ou automatiquement en ouvrant un tournoi ; Équipes, Joueurs, Poules, Matchs, Classements, Phases finales s’ouvrent dessus (et `?tournoi=ID` dans les liens). Menu Compétition réordonné dans l’ordre du travail ; pastilles « à valider » / « à saisir » limitées à ce tournoi.
- **Liste des tournois** : une fiche par tournoi (signature d’appartenance, statut, « Tournoi actif du site »), avancement (équipes, à valider, matchs joués + barre), bouton « Gérer », menu ⋯ qui ne propose que les changements de statut possibles ; filtres avec compteurs ; suppression refusée si le tournoi a des équipes ou des matchs.
- **Vue d’ensemble d’un tournoi** : 6 étapes (paramétrage, inscriptions, poules et tirage, matchs de poule, phase finale, clôture) avec état, chiffres et bouton vers l’outil ; « Étape actuelle » mise en évidence ; résultats à saisir, prochains matchs, inscriptions à valider (Inscrire / Refuser, alerte si le paiement n’est pas validé) ; onglets Équipes, Matchs (par phase), Classement.
- **Matchs et résultats** : ordre de travail (en cours, à jouer, joués) ; ligne compacte (date, rencontre, score, poule/terrain) ; bouton « Score » ; filtres par statut avec compteurs ; bandeau discret pour les matchs commencés depuis plus de 2 h ; « Terminer » demande confirmation du score ; « Reporter » ajouté ; mise en page empilée sur téléphone.
- **Équipes** : filtre par tournoi + recherche + statut avec compteurs ; statut du paiement visible ; « Inscrire » en un clic ; suppression refusée si l’équipe a des matchs ; création pré-remplie avec le tournoi en cours.
- Poules : chargées dès l’ouverture ; libellés clarifiés. Pagination en français.
Tests : `tests/Feature/ErgonomieAdminTest.php` → **79/79**.

### 29/11/2026 — Lot 12 : site public, vitesse, back-office Filament
Demandes : plateforme de marque (« Le média qui fait vivre le sport »), tournoi actif conditionnel, Toumodi et villages, vitesse (pages chargées deux fois, police lente), statut « annulé » qui plantait, mode clair, feuilles de match, carrousel sur accord de l’admin, tournois épinglés, navigation du tournoi (Retour au site, Billetterie, Votes, Licences), lien Wave dans le back-office, réseaux sociaux en icônes, page Matchs simplifiée avec images, puis « Met le Backend en filament ».
**Mises à jour** : Laravel 13.44, Livewire 4.4, Flux 2.22, Fortify 1.44, **Filament 5.12** ; `composer.json` fixe la plateforme PHP 8.3.6 (compatible LWS 8.3/8.4).
**Vitesse** : un seul chargement par page (plus de redirection `/tournoi-actif` dans les liens, `wire:navigate` retiré vers les pages hors Livewire) ; polices DM Sans et Bebas Neue auto-hébergées en police variable, préchargées ; `.htaccess` : compression et cache long des fichiers compilés.
**Site public** : bandeau de l’accueil = image du tournoi ouvert ou en cours (invitation à s’inscrire), rien sur les matchs sans tournoi actif ; carrousel = visuels admin + articles cochés « À la une » ; page Tournois : « Nos compétitions » (épinglées, toujours visibles) puis « Organisés par Mondialito Sports » (masquée si vide) ; espace tournoi : Retour au site, onglets Billetterie / Votes / Licences s’ils existent, fiche de match, images de match, pied de page avec réseaux ; À propos réécrit selon la plateforme de marque ; Toumodi + villages des sous-préfectures de Toumodi, Kokumbo, Kpouèbo, Angoda.
**Back-office Filament (/admin)**, remplace l’ancien back-office (supprimé) :
- Tableau de bord : chiffres réels (justificatifs, inscriptions, matchs du jour, paiements validés du mois) et étapes du tournoi en cours.
- Compétition : Tournois (liste, formulaire en sections, vue d’ensemble en 6 étapes, actions de statut selon la situation, épinglage, tournoi actif, suppression protégée), Équipes (onglets, Inscrire avec alerte paiement, actions groupées), Joueurs (fiche avec buts, cartons, licence), Poules et tirage, Matchs et résultats (onglets, transitions de statut cohérentes), **Feuille de match** (boutons But / Carton par joueur, CSC, retrait, aucune minute inventée), Classements, Phases finales.
- Ventes et licences : Paiements (onglet « À vérifier », capture du justificatif réservée aux admins sur `/justificatifs/{référence}`, Valider / Refuser avec motif), Billetterie (offres, commandes, annulation, agents de contrôle), Votes (candidats et résultats, publication refusée sous 2 candidats), Licences (création, suspension).
- Site public : Actualités (éditeur, « À la une »), Carrousel (ordre par glisser-déposer), Annonces.
- Réglages : **Paramètres** (lien Wave contrôlé + exemple au montant, contacts, réseaux, photo du fondateur), Utilisateurs (rôles uniquement ; impossible de changer son propre rôle ou de retirer le dernier admin), Villes et villages.
- Couleurs de la marque (bleu #0C00FF en nuance principale), DM Sans locale, mode clair par défaut et mode sombre, accès : connecté + e-mail vérifié + administrateur.
**Bugs corrigés en route** : un **contre son camp était compté pour l’équipe du buteur** (priorité de `xor` en PHP) ; erreurs du statut « annulé » ; widget « en direct » qui ne comptait rien (mauvais statut).
Tests : anciens tests admin réécrits pour Filament (feuille de match, CSC, statut annulé, édition de tournoi, inscriptions, poules, phases finales, paiements, billetterie, votes, licences, Paramètres) → **86/86**.

### 29/11/2026 — Lot 13 : police Barlow, page À propos épurée
- Police unique **Barlow** (texte et titres, en minuscules) à la place de DM Sans + Bebas Neue, auto-hébergée (400 à 800) ; 400 et 700 préchargées. Titres réduits d’un cran (Barlow est plus large que Bebas). Même police dans le back-office.
- **À propos** réécrit : une colonne, titres courts, texte simple (qui sommes-nous, ce que nous faisons, valeurs, sports couverts, compétitions, contact). **Partie fondateur retirée** (page, données structurées, Paramètres, configuration).
- Tests : 86/86.

### 29/11/2026 — Lot 14 : section Actualité sur l’accueil
- Section « L’actualité » placée juste après la présentation du média, avant le tournoi : article principal (grande image, rubrique, date, résumé), trois suivants en liste, quatre autres en titres ; lien « Toutes les actualités ».
- Toujours affichée : sans article publié, message « Les premières actualités arrivent bientôt » (et bouton « Publier un article » pour un administrateur connecté).
- Tests : 87/87.

### 29/11/2026 — Lot 15 : notifications Web Push, images, Brevo
**Notifications Web Push (VAPID, sans Firebase)** — `minishlink/web-push` 11 :
- Tables `abonnements_push` (endpoint haché unique, clés, sujets, compte éventuel, canal « webpush » prêt pour FCM plus tard, échecs) et `notifications_push` (historique : message, cible, origine, auteur, compteurs, statut).
- `App\Contracts\EnvoiPush` → `EnvoiWebPush` ; `Notificateur` (programmer après la réponse, envoi par lots, abonnements expirés supprimés, retrait après 5 échecs, une seule alerte automatique par événement) ; tâche `EnvoyerNotificationPush`.
- Abonnement / sujets / désabonnement : `POST|DELETE /notifications/abonnement`, `/etat`, `/renouveler` (service worker, hors CSRF, exige l’ancienne adresse). `public/sw.js` (affichage, clic, renouvellement). Composant `<x-ms.alertes>` (pied de page public et tournoi, section Actualité de l’accueil), boutons synchronisés, cas iPhone et autorisation bloquée.
- Événements Laravel : `ActualitePubliee`, `MatchCommence`, `MatchTermine`, `InscriptionsOuvertes` (après validation de la transaction) → écouteur `AlertesPush` ; articles programmés : `push:articles-programmes` toutes les 5 min (cron). Coupure par type dans Paramètres.
- Filament, groupe « Notifications » : Envois et historique (composer : tous, sujet, compte, navigateur, nombre de destinataires affiché ; renvoyer ; résultat détaillé), Abonnés (sujets, compte, dernière alerte, échecs, envoi individuel, désabonnement).
- `php artisan push:cles` : crée les clés VAPID dans le .env une seule fois.
**Images** : l’erreur « validation.dimensions » venait du contrôle strict du rapport largeur/hauteur de Filament → retiré ; champ commun `ChampImage` (JPG, PNG, WebP, GIF, AVIF, BMP, 3 Mo, recadrage facultatif, réduction dans le navigateur) ; remplacer/retirer une image efface l’ancien fichier (trait `NettoieImages`) ; adresse des images construite sur le site ouvert (avec APP_URL=localhost et `php artisan serve` sur 127.0.0.1, les images existantes restaient « en chargement » et ne pouvaient pas être retirées) ; messages de validation français complets.
**Brevo** : transport API (`symfony/brevo-mailer`), `MAIL_MAILER=failover` = Brevo → SMTP LWS → journal ; mode affiché et e-mail d’essai dans Paramètres.
Tests : **107/107**.

### 29/11/2026 — Lot 16 : clés des notifications sous Windows
- Sous WAMP, `push:cles` échouait (« Unable to create the key ») : OpenSSL Windows a besoin de son `openssl.cnf`. `App\Support\OpensslWindows` le désigne automatiquement (fichier `extras/ssl/openssl.cnf` livré avec PHP), à la création des clés comme à chaque envoi. Sans effet sous Linux.
- L’encadré « Soyez prévenu… » de l’accueil n’apparaît que si les clés existent (il s’affichait vide).

### 29/11/2026 — Lot 17 : adresse d’expédition protégée
- Une adresse invalide dans `MAIL_FROM_ADDRESS` (ex. le serveur `smtp-relay.brevo.com` collé à la place) provoquait une erreur 500 à l’inscription. L’adresse de contact du site est désormais utilisée à la place, avec un avertissement dans le journal et dans Admin → Paramètres (qui affiche aussi l’adresse d’expédition).
- Windows : `putenv` ne suffit pas (OpenSSL lit `OPENSSL_CONF` au démarrage de PHP) ; le .bat du lot 17 règle la variable d’environnement Windows (`setx OPENSSL_CONF …\extras\ssl\openssl.cnf`) puis crée les clés.
- Tests : 108/108.

### 29/11/2026 — Lot 18 : page d’accueil du tournoi en mode debug
- Erreur 500 « Multiple root elements detected for component: [tournoi.bienvenue] » quand le tournoi a une image de couverture (Livewire ne le signale qu’avec APP_DEBUG=true, donc sur le PC) : la vue a maintenant un seul élément racine.
- Les tests tournent désormais avec APP_DEBUG=true, et un test parcourt toutes les pages publiques avec un tournoi qui a une couverture et un logo. 109/109.

### 29/11/2026 — Lot 19 : phases mises en valeur, finale dorée
- Cartes de match : bandeau de tête avec la phase (Poule A · Phase de groupes ; Quarts, Demi-finales en bleu nuit ; 3e place en bronze ; Finale en or avec trophée) et l’heure en gros avec la date, pour tous les matchs (joués ou non). Pied : terrain et statut.
- Finale : toujours bordée d’or ; dans les 7 jours (ou en cours), toute la carte passe en or avec « Aujourd’hui / Demain / Dans N jours » ; le vainqueur porte l’étiquette « Champion ».
- Tableau d’affichage (direct, fiche de match) : phase en pastille (dorée pour la finale, cadre or), date et heure aussi sous le score.
- `Fixture` : `typePhase()`, `niveauPhase()`, `libellesPhase()`, `finaleProche()`, `compteARebours()`. Tests : 110/110.

### 29/11/2026 — Lot 20 : révision complète du back-office Filament
- **Erreur 500 sur Équipes → Modifier / Créer** (« qualifyColumn() on null ») : Filament fournit la requête aux fonctions par le nom `$query` ; une fonction nommée `$q` recevait une requête vide. Corrigé (liste des poules de l’équipe, recherche des matchs) et vérifié partout.
- **Joueurs → Créer** : la liste des équipes se limitait au tournoi en cours de gestion (équipe d’un autre tournoi refusée) ; toutes les équipes sont proposées, celles du tournoi en cours d’abord, avec le nom du tournoi.
- **Carrousel** : créer un visuel sans image provoquait une erreur SQL ; l’image est désormais obligatoire dans le formulaire.
- **Textes non traduits** dans le back-office (« filament-forms::components.toggle_buttons.required_description »…) : 150 traductions françaises ajoutées (`lang/vendor/filament-*/fr`).
- Nouveau test `BackOfficeCompletTest` : ouvre TOUTES les pages Filament (listes, créations, modifications, fiches, outils) avec de vrais enregistrements en mode debug, refuse tout texte non traduit, et enregistre les formulaires principaux (tournoi avec couverture, équipe avec logo, joueur avec photo, match avec image affichée ensuite sur la carte du site, ville, visuel, annonce). Parcours réel dans Chromium : aucune erreur JavaScript. Tests : 112/112.

### 29/11/2026 — Lot 21 : images et modification des votes, billets, licences ; partage d’un vote
- Migration : `votes.image`, `offres_billets.image`, `licences.photo` (effacées du disque quand on les remplace).
- **Votes** : image (en fond de la page du vote, sur sa carte, dans l’aperçu WhatsApp/Facebook) ; bouton « Modifier » visible ; « Publier sur le site » ; **« Partager »** : lien à copier, boutons WhatsApp, Facebook, X, Telegram, et option pour prévenir les abonnés aux alertes.
- **Billetterie** : affiche de l’offre (page, carte, billet à QR code, aperçu de partage) ; bouton « Modifier » visible.
- **Licences** : page de modification (photo propre à la licence, sinon celle du joueur ; statut ; date de fin ; gratuite), clic sur une ligne pour l’ouvrir, bouton « Voir ».
- Tests : 114/114 (édition avec image et affichage public, partage et notification, toutes les pages du back-office dont la modification des licences).

### 29/11/2026 — Lot 22 : vente de licences, votes réparés
**Vente de licences** :
- Chaque équipe reçoit « Licences offertes par équipe » (réglage du tournoi) ; au-delà, chaque licence coûte « Prix d’une licence supplémentaire » (nouveau champ `tournois.prix_licence`, 0 = pas de vente).
- `Licence::genererPourTournoi` respecte ce quota ; `gratuitesRestantes()`, `offrirAEquipe()`.
- `CommandeLicence` (Payable, objet « licence ») : licences créées seulement quand l’administration valide le paiement Wave.
- Onglet Licences du tournoi : le **président** voit SES joueurs (licencié offert/payé, paiement en cours, sans licence), coche un joueur ou toute l’équipe, voit le total (offertes d’abord, puis N × prix) et paie avec Wave ; le **public** ne voit plus les listes des équipes, seulement la vérification par numéro ; l’**administration** voit tout. Onglet visible dès qu’une licence existe ou qu’un prix est fixé. « Mon espace » : nombre de licenciés et lien « Licences de mes joueurs ».
- Back-office : prix dans le tournoi, colonne et filtre Offerte/Payée, action « Créer les licences offertes » ; les paiements de licences se valident dans Paiements.
**Votes** : impossible d’ouvrir « Modifier » (404) et d’ajouter des candidats : les liens utilisaient l’adresse du vote (slug) mais la page cherchait son numéro → corrigé ; la liste des candidats (et celles des équipes, matchs, joueurs, commandes sur les autres fiches) restait bloquée sur « Chargement… » → affichée directement.
- Le test du back-office suit maintenant les liens réellement produits par Filament. Anciens composants d’administration inutilisés supprimés. Tests : 120/120.

### 29/11/2026 — Lot 23 : accueil sur téléphone
- Bandeau du tournoi : titre adapté à la largeur (débordait de 3 px en 360 px), boutons pleine largeur et de même taille, marges réduites.
- « Plus qu’un média » et « Nos compétitions » : cartes en défilement horizontal sur téléphone (glisser du doigt), grille inchangée sur tablette et ordinateur ; page d’accueil ~30 % moins longue sur téléphone.
- Contrôle automatique de 17 pages publiques à 360 px : aucun débordement horizontal. Tests : 120/120.

## 5. Prochain objectif précis
1. Étape 7 — recette sur le serveur LWS : `.env` (MAIL_*, WAVE_LINK, APP_URL https://mondialitosports.com), `php artisan migrate --force`, `php artisan storage:link`, `php artisan mondialito:admin`, test d’un paiement Wave réel de faible montant, test d’un scan de billet sur téléphone.
2. À obtenir de l’utilisateur : lien marchand Wave (à coller dans Admin → Paramètres), nom exact du challenge de KOG, liste confirmée des 3 tournois Mondialito, adresses Instagram/TikTok, confirmation des chiffres (8+ éditions, 40+ équipes, 350+ joueurs, 6 disciplines).
3. Pages légales (confidentialité, mentions) ; licences payantes si besoin (la table a déjà `est_gratuit`).

## Lot 24 : tirets longs supprimés
- Tous les « — » retirés des vues, composants, classes, traductions, e-mails et tests.
- Titres d'onglet : « Page | Mondialito Sports ».
- Séparateurs dans le texte : « · » ; valeurs vides : « - ».
- Tests : 120/120.

## Lot 25 : paiement sécurisé, billets nominatifs, scanner, suivi des tournois
- Paiement : la capture Wave est lue dans le navigateur (Tesseract, servi par le site : public/vendor/tesseract, français).
  N° de transaction, date et heure, numéro et montant trouvés sont remplis et grisés (#[Locked] côté serveur : les valeurs lues priment).
  Champs saisis à la main signalés à l'admin, texte lu visible dans la fiche du paiement.
- Contrôles serveur ajoutés : vraie image d'au moins 200 px, date du reçu cohérente avec la commande, IP de l'envoi.
- En-têtes de sécurité (EnTetesSecurite) : pas d'affichage dans un cadre, pas de cache sur paiement/compte/billets, caméra limitée au site.
- Bouton Retour / Fermer (x-ms.retour) sur paiement, offre de billets, billet, contrôle.
- Billets : un nom et un QR code par personne ; e-mail BilletsEmis (QR intégrés + pièces jointes PNG, extension GD).
- Licences : e-mail LicencesEmises (un QR par licence) pour les licences offertes et payées.
- Contrôle : scanner caméra (BarcodeDetector ou jsQR), billets et licences ; saisie du numéro en secours.
- Tournoi : règlement PDF (back-office, téléchargeable à l'inscription et sur la page du tournoi).
- Équipes : télécharger le logo d'une équipe ou un .zip des logos cochés.
- Villes : clé sans accents ni majuscules, doublons fusionnés par la migration, ChampVille (toutes les villes, Toumodi en tête, « + » réutilise l'existante).
- Espace tournoi : une seule barre (Site officiel, nom, Suivre, rubriques).
- Suivre un tournoi : table suivis_tournois, alertes buts / cartons (match en cours), coup d'envoi et fin de match ; réglage dans Paramètres ; cible « Qui suit un tournoi » pour les envois manuels.
- iPhone / Safari : champs à 16 px (pas de zoom), dates et heures, min-h-dvh, manifeste d'application (alertes sur iPhone après ajout à l'écran d'accueil).
- Tests : 129/129.

## Lot 27 : envoi du justificatif bloqué seulement par le montant
- Date du reçu éloignée de la commande et capture très petite : envoi accepté, signalé à l'admin (« À vérifier : … »).
- Date et numéro facultatifs ; restent bloquants : montant différent, fichier qui n'est pas une image, n° de transaction ou capture déjà utilisés.

## Lot 28 : connexion et inscription, e-mails
- Inscription : connecté tout de suite (Fortify) et renvoyé vers la page d'origine (InscriptionReussie), sinon Mon espace.
- Mon espace, paiements, inscription d'équipe, profil : accessibles sans attendre la confirmation de l'e-mail
  (bandeau « Confirmez votre adresse » + renvoi du lien). Restent exigés : back-office et votes.
- Mot de passe : 8 caractères, une lettre, un chiffre (avant en production : 12, majuscules, symboles…).
- Pages de connexion refaites : panneau de marque, bascule Se connecter / Créer un compte, champs larges,
  œil pour le mot de passe, critères en direct, bouton qui se grise pendant l'envoi (x-auth.champ, x-auth.bouton, x-auth.onglets).
- E-mails : thème refait (carte unique, en-tête navy + filets jaune/bleu, pied navy avec liens), signature
  « L'équipe Mondialito Sports » (resources/views/vendor/notifications/email.blade.php), e-mails de bienvenue et de mot de passe en français.
- Modèle de campagne Brevo : docs/brevo/modele-campagne-mondialito.html (à coller dans Brevo).
- À faire ensuite : intégration du paiement SasPay (documentation API à fournir).

## Lot 29 : corrections de l'audit
- Inscriptions limitées à 5 par heure et par adresse IP (CreateNewUser).
- https forcé en production (URL::forceScheme).
- Outils de compilation mis à jour (npm audit : 8 alertes → 2 mineures).
- .env.production.example : journal par jour (14 jours), clés VAPID.
- Audit complet et étude SasPay rédigés en documents (claude.ai).

## Lot 30 : annulation d'un achat par le client
- Bouton « Annuler cet achat » (avec confirmation) sur la page de paiement et dans Mon espace, pour les paiements en attente ou refusés.
- Effets (Payable::apresAnnulation) : billets → commande annulée, places libérées ; licences → commande annulée ;
  votes payants → voix annulées ; inscription d'équipe → équipe retirée (si en attente et sans match), réinscription possible.
- Impossible une fois le justificatif envoyé (en vérification) ou validé ; seul le propriétaire peut annuler.
- Paiement::libelle() : libellé affiché même si l'achat a été retiré.

## Lot 31 : espace utilisateur, annulation vérifiée, tournoi mobile first, déconnexion
- Annulation : Paiement::motifNonAnnulable() + Payable::motifNonAnnulable() (billets émis, licences actives, équipe inscrite,
  en poule, avec matchs ou licences, tournoi commencé, reçu envoyé, autre paiement en vérification…). Même règle pour afficher
  le bouton et pour accepter (revérifiée sous verrou).
- Espace utilisateur : layouts.espace (menu latéral sur ordinateur, onglets en bas sur téléphone), distinct du site et de la connexion.
  Pages : Accueil (à régler, billet, raccourcis), Mes billets, Mes paiements, Équipes et licences, Profil (photo, coordonnées,
  déconnexion, suppression), Sécurité (mot de passe, double authentification). Billet, paiement et contrôle dans cette mise en page.
- Masquer / réafficher billets, paiements, licences (table elements_masques) ; recherche et filtres ; pagination.
- Anciennes adresses /settings/... redirigées vers /mon-espace/...
- Déconnexion : menu de l'espace, page Profil, menu compte du site (ordinateur et téléphone).
- Tournoi : en-tête sur l'image de couverture (nom, description, dates, ville, inscription, règlement) ; bandeau court
  sur les autres rubriques ; barre d'une seule ligne sans le nom du tournoi (Site, rubriques, cloche).
- Tests : 135/135.

## Lot 32 : rôles, effectif du président, plafonds de joueurs et de licences
- Rôles : case « Je suis président d'une équipe » à l'inscription et bouton « Demander à être président d'équipe »
  dans Mon espace (users.demande_president). L'admin accepte ou refuse (Utilisateurs : colonne Demande, filtre, pastille).
  Inscription d'équipe et achat de licences réservés aux présidents validés et aux admins ; un spectateur voit « Réservé aux présidents d'équipe ».
  Espace selon le rôle : rôle affiché, menu « Mon équipe et licences » seulement pour présidents et admins.
- Effectif (Compte\Effectif, /mon-espace/equipes/{equipe}/effectif, EffectifService) : le président voit ses joueurs et leurs licences,
  ajoute et corrige ; « Les règles de l'effectif » en clair. Retrait = demande avec motif ; l'admin accepte ou refuse
  (Joueurs : colonne, filtre, pastille ; aussi sur la fiche équipe). Joueur avec but ou carton désactivé et licence suspendue, sinon supprimé.
- Plafonds du tournoi : max_joueurs_equipe (effectif) et licences_supplementaires_max (licences payantes, Licence::payantesRestantes,
  contrôlé à l'achat et affiché dans Licences).
- Mercenaires : joueur d'une autre équipe encore en lice refusé (nom et prénom sans accents ni majuscules, date de naissance si connue) ;
  accepté si son équipe est disqualifiée (nouveau statut « disqualifiée », action admin Disqualifier), refusée ou éliminée.
- Migration 2026_12_01_090000 : colonnes ci-dessus, fixtures.est_barrage (pour le lot 33), statut d'équipe et choix_derniere_equipe en texte.
- Tests : 143/143.
- À suivre : lot 33 (5 systèmes de qualification), lot 34 (schéma du tournoi et tableau vide expliqués).

## Lot 33 : qualification, 5 systèmes pour les places libres
- Le tableau final est toujours complété à 2, 4, 8, 16 ou 32 places (App\Support\FormatTournoi::placesPour) ;
  les places libres vont aux équipes classées juste après la ligne de qualification (rang N+1 de chaque poule, puis N+2 s'il en faut).
- 5 systèmes (enum ChoixDerniereEquipe, avec explication) : meilleurs suivants (points, différence, buts, cartons), tirage au sort
  (tiré une seule fois : même résultat à chaque calcul), meilleure attaque, fair-play (jaune = 1, rouge = 3, le moins gagne),
  barrage (matchs créés meilleur contre moins bon, fixtures.est_barrage ; vainqueur qualifié ; nul = l'admin désigne le vainqueur).
- Moyennes par match quand les poules n'ont pas la même taille ou le même nombre de matchs joués.
- Égalité parfaite à la limite : l'admin choisit, une ou plusieurs places (Phases finales : bouton radio ou cases, nombre exact demandé).
- Admin : réglage avec explication dans la fiche du tournoi, aperçu « tableau de N, X places libres », section « Matchs de barrage »,
  badges du système sur les qualifiés. Matchs de barrage affichés « Barrage » sur le site.
- QualificationService réécrit (types enregistrés : direct, système, admin_choix, barrage).
- Tests : 155/155.

## Lot 34 : schéma du tournoi, tableau vide expliqué, essentiel du règlement
- App\Support\SchemaTournoi : poules (réelles ou prévues), qualifiés, places libres, tableau numéroté M1…Mn (1 contre n,
  jamais deux équipes de la même poule au premier tour), tours jusqu'au champion ; essentiel() pour l'espace président.
- Composant x-ms.schema-tournoi : « Le parcours » en 4 étapes, « Les poules » (Qualifié / Peut être repêché / Éliminé, règles de points),
  encadré du système des places libres, « Le tableau final » vide et numéroté (« 1er A », « Repêché 1 », « Vainqueur M1 »), champion,
  « Questions fréquentes » (pourquoi 8 équipes, qui est repêché, pourquoi pas la même poule, match nul, égalité de points, quand les affiches).
- Page Matchs sans aucun match : schéma complet ; sinon « Comment se joue le tournoi » repliable en haut de la page.
- Phase finale tant qu'aucun tour n'existe : « Le tableau est prêt : il attend ses équipes. » + tableau vide.
- Mon espace (présidents) : « L'essentiel du règlement » par tournoi en cours (format, repêchage, points, licences, effectif)
  avec liens Gérer mes joueurs, Comment se joue le tournoi, Règlement complet (PDF).
- Vérifié à l'écran sur ordinateur et téléphone. Tests : 160/160.

## Lot 35 : 2 systèmes simples de plus, un espace par rôle, inscription cachée aux spectateurs
- Qualification : 7 systèmes. Ajout de « meilleure défense » (le moins de buts encaissés ; égalité : points, différence)
  et « le plus de victoires » (égalité : différence, buts marqués) : calculés automatiquement, aucune action des joueurs.
- Liens « Inscrire une équipe » (onglet Inscription du tournoi, en-tête, fenêtre et promo de l'accueil, pieds de page, Mon espace)
  cachés aux spectateurs connectés (App\Support\Acces::voitInscription) ; visibles des présidents, des admins et des visiteurs non connectés
  (la page vérifie ensuite le rôle).
- Mon espace selon le rôle : spectateur (billets, paiements, demande de présidence), président (équipe, essentiel du règlement),
  contrôleur (« Contrôle à l'entrée » en premier, onglet Contrôle sur téléphone), administrateur (« À traiter » : demandes de présidence,
  retraits de joueurs, paiements à vérifier, lien vers l'administration). Demande de présidence réservée aux spectateurs.
- Tests : 166/166.

## Lot 36 : tirs au but, 8 systèmes d'affrontement après les poules
- Tirs au but (fixtures.tab_domicile / tab_exterieur) pour les matchs qui exigent un vainqueur (tableau final, barrages : Fixture::exigeVainqueur).
  Feuille de match : « Terminer le match » sur un nul demande les tirs au but (obligatoires, pas d'égalité) ; action « Tirs au but » pour corriger.
  Fixture::vainqueurId() : au score, sinon aux tirs au but ; utilisé par la phase finale (vainqueur automatique) et les barrages.
  Affichage « Tirs au but : 4 tab 3 » : feuille admin, Phases finales, cartes de match, tableau, fiche du match. Match de poule nul : rien de demandé.
- Systèmes d'affrontement (enum SystemeCroisement, App\Services\SystemesCroisement), réglage tournois.systeme_croisement avec explication :
  poule suivante (1er A - 2e B…), poules jumelées (A avec B, retours dans l'autre moitié), poules en miroir (A avec la dernière),
  classement général (meilleur contre moins bon), tableau protégé (les 2 meilleurs ne se croisent qu'en finale), tirage avec têtes de série
  (1ers contre non-1ers), tirage intégral, libre. Jamais deux équipes de la même poule au premier tour (ni en barrage). Repêchés gérés.
  Phases finales : choix du système avec sa règle, duels calculés puis enregistrés dans l'ordre du tableau.
- Schéma du tournoi : premier tour selon le système (ou « Adversaire tiré au sort »), encadré « Affrontements » et questions fréquentes mises à jour ;
  « L'essentiel du règlement » indique le système.
- Migration 2026_12_02_090000. Tests : 175/175.

## Lot 37 : navigation entre l'espace utilisateur et le tournoi, pages légales, pied de page en 4 colonnes
- Barre de l'espace du tournoi : menu du compte (avatar) avec Mon espace, Mon équipe et licences (présidents), Mes billets, Mes paiements,
  Mon profil, Sécurité et mot de passe, Contrôle (contrôleurs), Administration (admins) et Se déconnecter ; « Connexion » pour les visiteurs.
- Espace utilisateur : « Tournoi en cours » (menu latéral et icône trophée sur téléphone).
- Mon profil et Sécurité : « Mon espace » (retour) et bouton × « Fermer cette page » (page précédente, sinon Mon espace).
- Pages légales (Public\PageLegale) : /confidentialite (loi n° 2013-450, ARTCI, données, durées, droits, mineurs), /conditions-utilisation
  (rôles, effectif, paiements Wave, billets, votes), /cookies (aucun traceur publicitaire ni mesure d'audience, cookies nécessaires).
  Ajoutées au plan du site. Modèle à faire relire par un juriste.
- Pied de page commun x-ms.pied-de-page (site et tournoi), sur le modèle de Tikewa : marque et réseaux, « Mondialito »,
  « Équipes et tournois » (selon le rôle), « Confiance et support » (WhatsApp, e-mail, support, pages légales), ligne © en bas.
- Tests : 178/178.

## Lot 38 : back-office du président dans son espace, connexion et déconnexion depuis le tournoi
- Équipe = back-office : en-tête commun x-espace.equipe (retour « Mes équipes », carte de l'équipe, statut, « Page du tournoi »)
  et 3 onglets : Joueurs (compte.effectif), Licences (compte.licences, Compte\LicencesEquipe : licences offertes puis achat Wave,
  plafond, paiements de licences de l'équipe), Règles (compte.regles : essentiel, règles de l'effectif, schéma complet, PDF).
  Mes équipes : accès direct aux 3 onglets depuis chaque carte. Menu de l'espace allumé sur toutes ces pages.
- Licences publiques du tournoi : vérification par numéro et vue admin seulement ; le président y trouve « Gérer les licences de mon équipe ».
- Inscription d'une équipe dans l'espace (compte.inscription, layout espace, retour « Mes équipes ») ; /tournois/{slug}/inscription y renvoie.
- Paiements d'inscription et de licences : « Retour » vers Mes équipes et l'onglet Licences.
- Connexion depuis le tournoi (/se-connecter?retour=…) : retour à la même page après connexion ; page de connexion « Retour au tournoi ».
  Déconnexion depuis le menu du tournoi : on reste sur la page (DeconnexionReussie ; jamais vers une page privée ni un autre site).
- Vérifié dans un vrai navigateur (ordinateur et téléphone). Tests : 181/181.

## Lot 39 : Licences réservées aux présidents, rôle de président retiré sans page d'erreur
- Rubrique Licences d'un tournoi (onglet et page) : présidents validés et administrateurs seulement (Acces::voitLicences).
  Visiteur : renvoyé vers la connexion (retour à la page) ; spectateur, même enregistré comme président d'une équipe : renvoyé à l'accueil du tournoi.
  L'e-mail des licences pointe vers l'onglet Licences de l'espace.
- Rôle de président retiré par l'admin : plus aucun bouton de président (menu, pied de page, accueil de l'espace, inscription, tournoi).
  Pages Joueurs, Licences, Règles (Concerns\AccesEquipe) : au lieu d'une page 403, retour à Mon espace avec l'explication,
  y compris en cliquant sur un bouton d'une page restée ouverte. Mon espace affiche « Vous n'êtes plus président d'équipe ».
- Espace spectateur : la demande de présidence n'est plus un encart en haut ; lien discret replié tout en bas de Mon espace.
- Tests : 182/182.

## Lot 40 : responsive téléphone corrigé (débordement horizontal)
- Cause : sur téléphone, une grille sans largeur de colonne s'élargit au texte le plus long (titre tronqué « … », nom d'équipe,
  mot sans espace comme un nom d'organisateur collé ou une adresse web) ; la page devenait plus large que l'écran.
- 28 grilles corrigées (grid-cols-1 sur téléphone, mise en page inchangée sur tablette et ordinateur) : accueil et rubriques du tournoi,
  pied de page, schéma, tableau final, inscription, licences, billetterie, votes, contact, tournois, accueil du site, espace.
- resources/css/app.css : les mots trop longs passent à la ligne (overflow-wrap: anywhere), images et SVG limités à la largeur de l'écran,
  et filet de sécurité html/body overflow-x: clip (les en-têtes « sticky » et les zones qui défilent exprès restent intactes).
- Vérifié dans un navigateur à 320, 360 et 390 px sur toutes les pages publiques, du tournoi et de l'espace (visiteur et président),
  avec des textes extrêmes. Tests : 182/182.

## Lot 41 : textes légaux simples et modifiables, pages d'erreur, hero du tournoi épuré
- Pages légales en langage simple (sans termes techniques ni noms d'outils ou de prestataires), stockées en base (table pages_legales,
  App\Support\TextesLegaux pour les textes par défaut) et modifiables dans l'admin : Site public > Pages légales
  (éditeur de texte, aperçu, « Texte par défaut »). Repères {email}, {ville}, {contact}.
- Pages d'erreur (401, 402, 403, 404, 405, 410, 419, 429, 500, 503 et toutes les 4xx/5xx) autonomes : message clair,
  boutons Réessayer / Se connecter, Tournoi en cours, Accueil du site, Mon espace, Page précédente, lien Contact.
- Hero du tournoi : couverture seulement sur l'accueil du tournoi (bandeau uni ailleurs), plus de logo, dates et ville en texte
  sous le nom (plus de pastilles), plus de mention « Organisé / Géré par Mondialito Sports » ni « Appartient à » (hero, cartes, pied de page, page Tournois).
- Sécurité : boutons « Mon profil » et « Tournoi en cours » (Profil : « Mon espace » et « Tournoi en cours »), plus la croix.
- Pied de page : vraies icônes YouTube, X et WhatsApp.
- Tests : 187/187.

## Lot 42 : inscription confirmée par un code à 6 chiffres
- À l'inscription : compte créé et connecté, code à 6 chiffres envoyé par e-mail (CodeVerificationService, mail CodeVerification),
  page « Dernière étape » (/confirmer-mon-adresse, Auth\VerifierCode) ; plus de lien à cliquer.
- Code chiffré en base, valable 30 minutes, 5 essais, renvoi après 60 secondes, limite de tentatives par appareil.
- Code juste : adresse confirmée, connexion automatique (même depuis un autre appareil, via le lien de l'e-mail qui pré-remplit l'adresse),
  bandeau « Merci et bienvenue {prénom} ! Votre compte est confirmé. » (x-ms.bienvenue, sur le site, le tournoi et l'espace)
  et retour à la page d'origine (billet, vote…), sinon Mon espace.
- Cas rare où la connexion échoue : page de connexion avec l'adresse pré-remplie (le mot de passe n'est jamais pré-rempli, par sécurité).
- Mon espace et Mon profil : « Saisir mon code » / « Recevoir un nouveau code » à la place de « Renvoyer le lien ».
- Vérifié dans un navigateur (téléphone). Tests : 191/191.

## Lot 43 : billets et votes mis en avant, billetterie dans le tournoi
- Mise en avant (App\Support\AVendre) : bandeaux « Billets en vente » (icône billet) et « Vote ouvert » (icône urne) avec icône qui « respire »
  et point rouge qui clignote, sous la une du site et sous le hero du tournoi (x-ms.a-vendre). Rien s'il n'y a ni billets ni vote.
- Barre du site : liens Billetterie et Votes (icône + point clignotant) quand le tournoi en cours vend des billets ou a un vote ouvert.
- Barre du tournoi : onglets Billetterie et Votes avec icône et point clignotant, placés juste après Accueil quand il y a des billets ou un vote.
  Animations coupées si l'appareil demande moins d'animations.
- Billetterie rattachée au tournoi : /billetterie ouvre celle du tournoi en cours ; chaque billetterie ne montre que les offres de son tournoi,
  sauf exception cochée par l'admin (offres_billets.visible_autres_tournois, section « Aussi en vente »).
  La page d'une offre s'ouvre dans l'espace de son tournoi (barre, onglets, retour vers sa billetterie). Bouton « Mes billets ».
- Tests : 193/193.

## Lot 44 : matchs dans l'administration
- Forfait (simple ou double) avec vainqueur facultatif, obligatoire en phase finale ; score de forfait réglable par tournoi (3-0 par défaut) ; annulation possible.
- Matchs privés (« Sur le site ») : masqués partout sur le site public, visibles par l'admin ; action « Rendre privés les matchs sans date ».
- Programmation en masse : période, jours de match, plusieurs heures par jour, terrain, une équipe ne joue pas deux fois le même jour.
- Suppression en masse des matchs ; publication / masquage en masse.
- Poules : impossible de dépasser le nombre maximum d'équipes, y compris dans l'administration.
- Noms des matchs : « 2e demi-finale », « 1er quart de finale », « Match pour la 3e place » au lieu des numéros.
- Scores de phase finale : « Fin du match · Pen 3-2 ».

## Lot 45 : aide aux frais Mobile Money et dates reportées
- Sous chaque montant de l'admin (billet, inscription, licence, voix) : frais d'encaissement et de retrait, net retiré, prix conseillé pour recevoir le montant voulu, 2 prix ronds applicables d'un clic, alerte petit montant, conseil.
- Taux réglables dans config/mondialito.php (« frais »).
- Match ou tournoi dont la date change : « Reporté au… », « Avancé au… », « Horaire modifié », « nouvelle date à venir », avec la date d'origine et un motif facultatif. Revenir à la date d'origine efface la mention.

## Lot 46 : visuels de partage (matchs et actualités)
- Visuels JPEG générés automatiquement aux couleurs Mondialito (GD + police Barlow embarquée dans resources/fonts) :
  miniature des liens 1200×630 (Facebook, WhatsApp, X) et affiche 1080×1350 à télécharger.
- Match : équipes (logo ou initiales), phase, score ou heure, « Fin du match · Pen », forfait, report, terrain. Photo des adversaires / joueur phare + légende facultatives (admin > match > Visuel à partager).
- Actualité : photo, catégorie, titre, date.
- Bouton « Télécharger le visuel » sur la page du match et de l'actualité ; action « Visuel à partager » sur la feuille de match.
- Cache disque (storage/app/public/visuels), régénéré dès que le match ou l'article change.

## Lot 47 : affiche du calendrier des poules (image, PDF, e-mail)
- Affiche A4 épurée aux couleurs Mondialito : en-tête bleu, matchs groupés par poule (date, heure, équipes, score si joué, terrain, mention Reporté). Plusieurs pages si besoin.
- Téléchargement en image (JPEG) et en PDF (générateur PDF maison, sans dépendance) : page Matchs du tournoi et admin > Poules et tirage > Calendrier des poules.
- « Envoyer aux présidents » : e-mail à chaque président d'équipe approuvée avec le PDF et l'image en pièces jointes.

## Lot 48 : tirage au sort mis en avant
- Admin > Tournoi > section « Tirage au sort » : date et heure, lieu, message aux équipes, rappel automatique J-1 (activé par défaut).
- Tant que le tirage n'a pas eu lieu (aucune équipe placée dans une poule) : grande boîte sur l'accueil du tournoi, bande jaune en haut des autres pages, avec compte à rebours.
- Rappel par e-mail aux présidents des équipes inscrites (en attente ou approuvées) : automatique la veille (commande tirage:rappels, chaque heure, via la tâche planifiée déjà en place) ou à la main (bouton « Envoyer le rappel du tirage » sur le tournoi et sur Poules et tirage). Changer la date relance le rappel.

## Lot 49 : guide d'utilisation et accompagnement à l'inscription
- Page /guide (lien « Guide d'utilisation » dans le pied de page) : 11 chapitres en étapes numérotées, filtre Tout / Supporters / Présidents, sommaire, astuces. Aucun terme technique (contrôlé par un test).
- Guide PDF téléchargeable (couverture + chapitres, A4), régénéré automatiquement si le texte change (app/Support/Guide.php).
- Après la confirmation du compte : page « Bien démarrer » (Je suis supporter / Je suis président) avec les étapes clés et un bouton vers la bonne page. La bannière de bienvenue propose « Être guidé pas à pas ».

## Lot 50 : créer un tournoi à partir de son affiche
- Admin > Tournois > Créer : bloc « Déposer l'affiche ». Le texte est lu dans le navigateur (deux lectures : normale et inversée, pour le texte clair ou jaune sur fond foncé), sans service extérieur.
- Champs remplis : nom, présentation (proposée si absente), ville, début, fin, frais d'inscription, prix de la licence, nombre d'équipes, parrain, propriétaire, date du tirage. L'admin vérifie et complète.
- Facultatif : lecture intelligente de l'image si ANTHROPIC_API_KEY est renseignée dans le .env (ANTHROPIC_MODEL réglable). En cas d'échec, retour automatique à la lecture du texte.

## Lot 51 : partie tournoi pensée d'abord pour le téléphone
- Sur téléphone : barre d'onglets fixe en bas (Accueil, Matchs, Classements, Tableau + « Plus »), comme une application. Billets en vente ou vote ouvert prennent la 4e place, avec un point rouge qui clignote.
- « Plus » ouvre une feuille avec les autres rubriques (Équipes, Inscription, Votes, Licences…).
- En haut sur téléphone : retour au site, nom de la rubrique ouverte, cloche, compte. Sur tablette et ordinateur, les onglets restent en haut.

## Lot 52 : annonce proposée après la modification d'un tournoi ou d'un match
- Après « Sauvegarder » sur un tournoi ou un match, si une information utile a changé (date, heure, lieu, équipes, statut, tirage…), une fenêtre demande : « Voulez-vous créer une annonce pour informer les utilisateurs de cette modification ? » [Oui, créer l'annonce] [Non, passer].
- Formulaire déjà rempli : type (Actualité ou Annonce), titre (« Changement de date – … »), texte (ancienne et nouvelle date, lieu, motif, « Merci de prendre note »), élément concerné, anciennes et nouvelles dates, statut Publié / Brouillon, image facultative.
- Sans image : visuel Mondialito créé automatiquement. Actualité (catégorie Communiqués) ou annonce (encart accueil + tournoi, jusqu'au lendemain du match), liées au tournoi et au match.
- Côté public : bloc « Information sur ce match » sur la page du match, « Information du tournoi » sur l'accueil du tournoi. Une annonce liée à un tournoi n'apparaît jamais sur un autre tournoi.

## Lot 53 : paiement en ligne SasPay
- Page de paiement SasPay (Wave, Orange Money, MTN, Moov, carte) pour billets, inscriptions, licences et voix : bouton « Payer », le client paie, l'achat est confirmé automatiquement (billets, licences, voix délivrés une seule fois), sans reçu à vérifier.
- Sécurité : clé secrète seulement sur le serveur ; chaque confirmation est revérifiée auprès de SasPay ; notifications signées (HMAC-SHA256, 5 minutes de tolérance) sur /webhooks/saspay ; vérification automatique toutes les 5 minutes des paiements en attente.
- Réglages .env : SASPAY_SECRET_KEY (sk_test_… = bac à sable, sk_live_… = réel), SASPAY_WEBHOOK_SECRET, SASPAY_FRAIS (ADD_ON / DEDUCTED). Sans clé, l'ancien parcours Wave + justificatif reste actif.
- Test : admin > Paramètres > « Faire un paiement de test (100 F) », ou « php artisan saspay:test 100 ».

## Lot 54 : prêt pour la production (LWS cPanel, mondialitosports.com)
- Installation testée de bout en bout sur une base MariaDB vide, en mode production : 51 migrations, données de base, compte admin, pages publiques et admin sans erreur.
- Corrigé : la première installation plantait (« table cache introuvable ») avant même la création des tables ; la tâche planifiée SasPay échouait quand SasPay n'était pas configuré ; https forcé seulement si APP_URL est en https.
- scripts de déploiement (remplacés au lot 56 par des scripts PHP).
- .env.production.example à jour (SasPay, base cPanel, lecture d'affiche facultative) ; public/.htaccess : redirection vers https://mondialitosports.com (sans www) et en-têtes de sécurité.
- DEPLOIEMENT.md réécrit pas à pas pour cPanel ; mettre-a-jour-pc.bat pour mettre à jour le PC depuis GitHub. cal.pdf et guide.pdf retirés du dépôt.

## Lot 55 : SasPay renforcé (fiche d'intégration officielle)
- Livraison seulement si la transaction est SUCCESS à la vérification finale (GET /payments/{id}/verify/), une seule fois (verrou en base).
- Webhook : réponse 200 immédiate, traitement juste après ; transaction.failed traité ; webhook.test accepté.
- Erreurs : relance automatique seulement en cas de coupure réseau ; 401/403 signalés dans le journal (message neutre au client), 429 « réessayez dans une minute », 422 message de SasPay.
- Page de paiement expirée ou échouée : oubliée, le client peut payer à nouveau.
- Comptabilité : montants payé / net et frais de SasPay gardés avec le paiement.
- saspay:test vérifie la clé et liste les réseaux du compte (OTP compris). SASPAY_API_KEY accepté comme nom de variable.

## Lot 56 : scripts de déploiement en PHP pour le terminal restreint de LWS
- Le terminal LWS n'a pas les commandes Linux de base (dirname, grep, head…) : deploy/installer.php et deploy/mettre-a-jour.php remplacent les scripts .sh, en PHP seul (compatible PHP 7 pour pouvoir annoncer une version trop ancienne).
- Dossier web détecté (htdocs chez LWS, public_html chez cPanel). Branchement par lien ; si l'hébergeur refuse, copie du dossier public dans htdocs avec un index.php adapté, ancien contenu rangé dans htdocs/_ancien (interdit au public), recopie à chaque mise à jour.
- Composer téléchargé au besoin dans le projet ; sauvegarde de la base en PHP (sans mysqldump), 14 gardées, restauration vérifiée.
- Testé dans un terminal simulé sans commandes Linux : installation, lien, copie, mise à jour, sauvegarde et restauration.

## Lot 57 : code e-mail obligatoire et diagnostic des e-mails
- Espace personnel, billets, paiements, équipes, contrôle : fermés tant que l'adresse n'est pas confirmée par le code ; la page du code s'ouvre et un code part tout seul s'il n'y en a pas de valide (sans renvoi à chaque visite). La page d'origine est gardée pour après.
- php artisan mail:tester adresse@… : essaie Brevo (API), le SMTP actuel, SMTP 465 et 587, sendmail, et affiche l'erreur exacte de chacun.
- Envoi en secours par sendmail du serveur avant le journal ; délai SMTP limité à 20 s.

## Lot 58 : photos envoyées visibles en production (LWS)
- Les photos /storage/… renvoyaient 404 : LWS ne suit pas le lien public/storage, et la route automatique du disque privé (« serve ») prenait l'adresse /storage/….
- Route automatique du disque privé coupée ; nouvelle route /storage/{chemin} qui sert les fichiers du disque public (images, PDF, vidéos), sans possibilité de sortir du dossier, avec cache navigateur 30 jours. Les justificatifs privés restent inaccessibles.
- Complément : les photos restaient introuvables chez LWS (le serveur ne passe pas la main au site pour les fichiers .png/.jpg). Option FICHIERS_DANS_PUBLIC=true : photos et visuels rangés dans un vrai dossier public/storage, servis comme le logo. Bascule en une commande : php deploy/mettre-a-jour.php --fichiers-dans-public (recopie des photos existantes, .env mis à jour).

## Lot 59 : favicon Mondialito
- L'icône d'onglet était celle de Laravel (et absente des pages du site) : remplacée par la silhouette Mondialito (ballon jaune) sur fond bleu nuit.
- favicon.ico (16, 32, 48), favicon.svg, favicon-32.png, apple-touch-icon.png (180) ; annoncés sur le site, l'espace tournoi, l'admin et les pages d'erreur, avec ?v=3 pour forcer le rafraîchissement.

## Lot 60 — Droits d'accès centralisés, tirage réservé aux présidents, anti double clic (mission P1)

- Rapport d'audit initial et plan d'exécution : document « Mondialito Sport — Audit initial et plan d'exécution ».
- Politiques Laravel (app/Policies) : Equipe `gerer`, Paiement `voir` / `agir`, Ticket `voir` ; portes de rôle
  `administrer`, `controler-billets`, `gerer-des-equipes` (AppServiceProvider::configurerDroits). Les contrôles
  dispersés de l'espace président, du suivi de paiement, des billets et du contrôle d'entrée passent par elles.
- Rappel du tirage au sort (bande et boîte) : visible seulement par l'administration et les présidents des équipes
  inscrites (en attente ou approuvées) du tournoi — `Tournoi::tirageConcerne()`. Changer la date ou le lieu du tirage
  ne propose plus d'annonce publique : les présidents sont prévenus par le rappel e-mail.
- Anti double clic : côté navigateur, boutons Livewire en cours (`data-loading`) et formulaires classiques
  (`data-envoi`) inactifs ; côté serveur, `App\Support\UneSeuleFois` (verrou de cache expirant) appliqué à
  l'inscription d'équipe, avec nouvelle vérification sous verrou.
- Tests : Lot60DroitsTest (matrice rôle × page, politiques, verrou), Lot48TirageTest (visibilité du rappel).
- Aucune migration. Déploiement : `php deploy/mettre-a-jour.php`.

## Lot 60 bis — Doublons de « Discipline / format » et des postes

- Cause : `db:seed` relancé à chaque installation, les listes de référence utilisaient `create()` (3 × « Basketball »).
- Migration 2026_12_01_100000 : fusion des doublons (la première ligne de chaque nom est gardée, tournois et joueurs
  rattachés à elle), puis index unique sur `type_tournois.nom` et `postes.nom`. Testée sur MariaDB avec les doublons
  de la production.
- Seeders `TypeTournoiSeeder` et `PosteSeeder` en `firstOrCreate` : relancer le remplissage ne recrée rien.
- Tests : Lot60DoublonsTest.

## Lot 61 — Gestionnaire de match (mission §7)

- Nouveau rôle « Gestionnaire de match » (users.role = gestionnaire). L'administration l'attribue dans
  Utilisateurs → Changer le rôle, puis choisit le gestionnaire de chaque match dans sa fiche (champ « Gestionnaire de match »).
- Espace du gestionnaire : « Mes matchs à gérer » (/gestion-matchs) puis la feuille au bord du terrain
  (/gestion-matchs/{match}) : coup d'envoi, buts, cartons, remplacements, incidents, fin du match (tirs au but si besoin),
  rapport, annulation motivée. Aucun accès à /admin.
- FeuilleMatchService devient la seule porte d'entrée (admin et gestionnaire) :
  - droits : FixturePolicy `gerer` (admin ou gestionnaire attitré) ;
  - un seul opérateur : « la main » (10 min, prolongée à chaque saisie), rendue ou reprise par l'administration (transfert journalisé) ;
  - pas de doublon : identifiant unique par saisie (jeton serveur verrouillé côté Livewire, champ caché côté admin),
    transaction + verrou de ligne sur le match ; deux vrais buts gardent deux identifiants ;
  - traçabilité : table evenements_match (auteur, heure, type, joueur, minute, motif) ; un but / carton n'est plus
    effacé mais annulé (annule_at, annule_par, motif) et ne compte plus (portée globale) ;
  - validation officielle par l'administration (match terminé) : la feuille est ensuite verrouillée, toute correction
    exige un compte administrateur et un motif ; rouvrir le match annule la validation.
- Correctif : le modèle FeuilleMatch pointait vers une table inexistante (feuille_matches) ; il utilise feuille_matchs.
- Migration 2026_12_01_110000 : ajouts seulement (colonnes sur fixtures, buts, cartons, feuille_matchs ; table evenements_match).
- Tests : Lot61GestionnaireMatchTest (accès, doublons, double appui, verrou, corrections, validation, remplacements, incidents).

## Lot 62 — Élimination directe sans poules (mission §6)

- Tournoi : nouveau choix « Format de la compétition » (Poules puis phase finale / Élimination directe). Les tournois
  existants restent « poules » (rien ne change pour eux). Le format est verrouillé une fois le tirage fait.
- Règles visibles avant le début (texte libre ou règles standard générées) et résultat du tirage publiés sur la page
  du tournoi (composant x-ms.regles-elimination, qui remplace aussi le schéma des poules).
- EliminationDirecteService : tableau = plus petite puissance de 2 (12 → 16, 24 → 32, 48 → 64) ; exemptions pour les
  meilleures têtes de série ; têtes de série fixées dans la fiche équipe, autres équipes tirées au sort (random_int) ;
  placement classique (1 et 2 seulement en finale) ; trace (qui, quand, méthode, ordre, duels, annulations motivées).
  « Refaire le tableau » possible tant qu'aucun match n'a commencé.
- Phases finales (admin) : « Tirer le tableau » / « Refaire le tableau » pour ces tournois ; la page Poules est désactivée.
- PhaseFinaleService : pas de match pour un duel d'exemption ; tour suivant aussi depuis 32 duels (64 équipes).
- Correctif public : le tableau n'affiche plus de « Champion » avant la finale (une exemption passait pour un vainqueur).
- Tests : Lot62EliminationDirecteTest — 8, 12, 16, 24, 32, 48 équipes jouées jusqu'au champion (n − 1 matchs), 2 et 3
  équipes, limites, tirage unique, refaire le tableau, administration et page publique.
- Migration 2026_12_01_120000 : ajouts seulement.

## Lot 63 — Photos des joueurs, feuilles de match PDF, liste des équipes imprimable (mission §5, §8, §9)

- Effectif (président) : ajout / changement / retrait de la photo du joueur. Contrôle du fichier (vraie image JPG,
  PNG ou WebP, 5 Mo max, 120 px min), puis réenregistrement en JPEG carré 600 × 600 : le fichier envoyé n'est jamais
  gardé tel quel (métadonnées GPS, contenu caché supprimés). Ancienne photo effacée du disque.
- Date de naissance toujours facultative. Doublons refusés dans l'équipe : même joueur (nom + prénom, sauf dates de
  naissance différentes) ou même numéro de maillot ; le contrôle « joueur déjà dans une autre équipe en lice » reste.
- Feuille de match PDF (FeuilleMatchPdf, /gestion-matchs/{match}/feuille.pdf, admin + gestionnaire attitré) : A4 fond
  blanc, 3 pages : feuille (2 colonnes, 20 joueurs max par équipe : n°, nom, n° de licence, statut, QR code du numéro
  de licence lu par « Contrôle à l'entrée »), contrôle des joueurs (cases présent / identité), rapport des officiels
  (buts, cartons, remplacements, incidents réels + lignes vides, rapports arbitre / commissaire, signatures).
  QR codes vérifiés : les 20 codes d'une feuille se décodent depuis le PDF.
- Liste des équipes inscrites PDF (ListeEquipesPdf, bouton « Équipes inscrites (PDF) » sur la fiche tournoi) :
  n°, équipe, ville, statut, poule ou tête de série, joueurs, licences actives, date d'inscription. Aucune donnée privée.
- Tests : Lot63JoueursTest, Lot63DocumentsTest. Aucune migration.

## Lot 64 — Contact en 3 formulaires guidés, suivi des demandes, journal des e-mails (mission §10, §11)

- Page Contact : Organiser un tournoi / Communication et médias / Autre demande, chacun avec ses questions
  (ChampsContact). Référence unique (C-AAAA-XXXXX) affichée et envoyée par e-mail ; anti-spam conservé.
- ContactService : enregistrement (demandes_contact + historique), alerte à l'équipe (Reply-To = demandeur, lien
  vers l'administration), accusé de réception (Reply-To = adresse de contact Mondialito), réponses depuis
  l'administration avec pièce jointe facultative (disque privé), notes internes, statut, assignation.
- Administration → Communication : « Demandes de contact » (onglets À traiter / En attente / Traitées / Archivées,
  badge des nouvelles) et « Journal des e-mails » (remis à Brevo ou échec avec cause, secrets masqués).
- Listener JournaliserEmail (MessageSent) pour tous les e-mails du site.
- docs/GUIDE_EMAILS_ET_CONTACT.md : fonctionnement, Brevo n'est pas une boîte de réception, vérification,
  authentification du domaine. Aucun secret.
- Migration 2026_12_01_130000 : ajouts seulement. Tests : Lot64ContactTest (+ PagesPubliquesTest, BackOfficeCompletTest).

## Lot 66 — Prix tout compris (mission §13)

- Décision métier validée : prix affiché = total payé par le client, aucune ligne de frais.
- App\Support\PrixPaiement : règle unique (montant en chaîne décimale identique au prix, mode de frais DEDUCTED,
  contrôle de l'écart débité). SasPay::creer l'utilise ; SASPAY_FRAIS n'est plus lu (ADD_ON n'est plus possible).
- Après confirmation : alerte critique dans le journal si le montant débité diffère du prix affiché ; aucun
  montant modifié.
- Page de paiement : « Prix tout compris : vous payez exactement …, sans frais ajoutés ».
- docs/GUIDE_PAIEMENTS_FRAIS.md : règle, contrôles, tests sandbox puis 100 F réels, retour arrière.
- Tests : Lot66PrixToutComprisTest (+ Lot53SasPayTest). Aucune migration.
- À faire par l'organisation avant d'encaisser : test complet en sk_test, puis achat réel de 100 F.

## Lot 67 — Historique et palmarès (mission §14, §15)

- Tournoi : « Publier cette édition dans l'historique » (tournoi terminé seulement) et bilan de l'édition.
- Pages publiques /historique (éditions publiées : champion, meilleur buteur, équipes, matchs, buts, moyenne, bilan,
  lien vers les résultats) et /palmares (distinctions par édition, recherche équipe / joueur / tournoi, équipes les
  plus titrées). Liens dans le pied de page et le plan du site.
- Distinctions (table distinctions) : proposées depuis les résultats réels (champion, finaliste, 3e, meilleur(s)
  buteur(s) à égalité), ajoutées à la main (meilleur joueur, gardien, fair-play, intitulé libre), validées par
  l'administration ; toute modification repasse « à valider ». Seules les validées d'une édition publiée sont visibles.
- Administration → Compétition → Palmarès. Le rôle « promoteur » n'est pas créé (décision : futur SaaS).
- Migration 2026_12_01_140000 : ajouts seulement. Tests : Lot67HistoriquePalmaresTest.

## Lot 68 — Partage dans le bandeau du tournoi, navigation par rôle (mission §3, §4)

- « Partager le tournoi » intégré au bandeau principal (partage natif du téléphone, sinon WhatsApp, Facebook,
  copie du lien) ; retiré du bloc latéral pour ne pas le doubler. Pas de second bandeau.
- Espace : la barre d'onglets du téléphone suit le rôle (gestionnaire : « Matchs » ; contrôleur : « Contrôle » ;
  président : « Équipe ») ; le nombre de colonnes suit le nombre d'onglets.
- États de chargement et anti double clic : livrés au lot 60 (data-loading, data-envoi, verrou serveur).
- Tests : Lot68NavigationTest.

## Lot 69 — Application installable (PWA) avec cache prudent (mission §2)

- Nom « Mondialito Sports » (décision du 1er décembre 2026), logo officiel, raccourcis (Tournois, Billetterie,
  Mon espace), id, catégories.
- Service worker enregistré pour tous (plus seulement pour les notifications) :
  - pages HTML jamais mises en cache : sans réseau, page statique « Pas de connexion » (public/hors-ligne.html) ;
  - jamais de cache pour l'administration, les paiements, Livewire, l'espace personnel, les billets, le contrôle,
    la gestion des matchs, les fichiers envoyés, ni pour les requêtes autres que GET ;
  - en cache : /build (fichiers versionnés), images et polices du thème ; caches effacés à chaque VERSION.
- Vérifié dans Chromium : hors ligne → page « Pas de connexion » ; en ligne → page à jour ; cache sans aucune page.
- Tests : Lot69PwaTest.

## Lot 70 — Comptes, documentation, rapport final (mission §12, §16, §18)

- Mot de passe oublié : même réponse pour une adresse inconnue que pour une adresse connue (LienReinitialisationNeutre),
  pour ne pas révéler qui a un compte.
- Cookie de session : « Secure » par défaut dès que APP_URL est en https (SESSION_SECURE_COOKIE garde la main).
- Tests : Lot70ComptesTest (5 essais de connexion par minute puis 429, réponse neutre, réglages de cookie).
- docs/GUIDE_ADMINISTRATION.md : rôles, formats, tirage, gestionnaire de match, documents imprimables, joueurs,
  historique et palmarès, PWA, mise à jour, sauvegarde et retour arrière. Avec GUIDE_EMAILS_ET_CONTACT.md et
  GUIDE_PAIEMENTS_FRAIS.md.
- Rapport final ajouté au document d'audit.

## Lot 71 — Moteur de compétition : formats, tirages, critères de qualification (module complémentaire)

Architecture (extension de l'existant, pas de second système) :
- App\Services\Competition\Criteres (catalogue : différence de buts, meilleure attaque, meilleure défense, fair-play
  avec barème, cartons jaunes, victoires, confrontation directe, tirage au sort conservé), Statistiques (sur des
  matchs terminés, tirs au but exclus, cartons annulés exclus), Departage (critères successifs, explication de
  chaque place), Regles (règle générale + règles par phase : héritée, propre, combinée), Moteur (élimination tour
  par tour), Notifications (e-mails aux présidents), Programmation (en masse, sans toucher aux matchs commencés).
- ClassementService (poules) utilise Departage : points puis critères configurés (défaut identique à l'ancien
  ordre : différence de buts, buts marqués, cartons jaunes) ; explication enregistrée par place.
- Élimination « tour par tour » : 24 → 12 → 6 → 3 (exemption tirée au sort, exemption de la mieux classée, ou
  repêchage du meilleur perdant) → finale. Tirage préparé en brouillon, aperçu, publication (matchs + e-mails),
  refait seulement avant le premier match avec un motif public. Décisions de qualification expliquées
  (unique par équipe et par phase), classement final, journal d'audit.
- Match nul : tirs au but obligatoires ; les critères ne tranchent que si le règlement le prévoit (regle_nul = criteres).
- Schéma public « Comment se joue le tournoi » (/tournois/{slug}/comment-se-joue, onglet, imprimable), calculé à
  partir des règles seules, avant le moindre match ; décisions et historique des tirages sur « Phase finale ».
- Administration : section « Règlement de la compétition » du tournoi ; Phases finales : préparer / publier /
  refaire le tirage, programmer les matchs d'un tour, désigner le champion, décisions, classement final, journal ;
  Matchs et résultats : « Envoyer le programme aux présidents » sur la sélection.
- Migration 2026_12_01_150000 : ajouts seulement. TypePhase : cas « tour » et « barrage ».
- Tests : MoteurCompetitionTest (24 équipes de bout en bout ; 8, 12, 16, 32, 48 ; exemptions par critères ;
  repêchage ; nuls ; refaire un tirage ; critères successifs, confrontation directe, tirage conservé ; règles par
  phase ; administration ; schéma public ; poules intactes).
- docs/GUIDE_FORMATS_TOURNOIS.md.

## Lot 72 — Format Challenge et format personnalisé (élimination par étapes)

- tournois.etapes (json) et tournois.petite_finale : migration 2026_12_02_100000, ajouts seulement.
- Modes d'élimination : tableau fixe, tour par tour, **Challenge**, **personnalisé**. Challenge = modèle de 5 étapes
  (24 équipes) : premier tour (12 matchs) → les 4 meilleurs vainqueurs selon des critères ordonnés (buts marqués,
  différence, buts encaissés, fair-play, tirage au sort de dernier recours) sont qualifiés directement et protégés →
  barrages entre les 8 autres → quarts tirés avec protection (deux protégées ne se rencontrent jamais) → demi-finales
  fixes (VQ1-VQ4, VQ2-VQ3) → finale ; match pour la 3e place en option.
- App\Services\Competition\Etapes : modèle, normalisation, validation mathématique (simulation des effectifs à chaque
  étape ; refuse nombres impairs, protégées trop nombreuses, tableau fixe incomplet, finale absente…). 16, 32, 48
  équipes ne reçoivent jamais les paramètres du 24 : la configuration doit être adaptée.
- Moteur : préparation par étape (tirage, tirage protégé, tableau fixe), qualification directe enregistrée avec ses
  statistiques (regles.selection) et ses explications, décision « protegee » ; aucune requalification silencieuse :
  un score modifié après clôture est refusé et journalisé, l'étape doit être rouverte avec un motif (rouvrirTour).
- Administration : choix du format, éditeur d'étapes (répéteur), vérification en direct, modèle Challenge en un clic.
- Public : schéma « Comment se joue le tournoi » par étapes, tableau des statistiques de la qualification directe,
  décisions 3e/4e place.
- Tests : FormatChallengeTest (24 équipes complet avec 3e place, égalités et tirage au sort, configuration incohérente,
  modification après clôture, nul en quarts, format personnalisé de 12 équipes).

## Lot 73 — Carrières, bilans d'équipes, présidents et entraîneurs ; alertes ; icône

- Icône : favicon intégré à chaque page (data URI) et icônes servies par l'application (/icones/…) ; la mise à jour
  remplace les anciennes icônes d'un dossier web distinct.
- Migration 2026_12_02_120000_carrieres (ajouts seulement) : tables clubs, sportifs, entraineurs ; equipes.club_id,
  equipes.entraineur_id, joueurs.sportif_id, users.alertes_vues_at ; rattachement des données existantes.
- App\Services\Carrieres (rattachement prudent anti-homonymes, fusion, détachement, entraîneur) et
  App\Services\StatistiquesCarriere (carrière d'un sportif, bilan par participation, totaux, buteurs d'un club).
- Pages publiques : /statistiques, /joueurs/{slug}, /equipes/{slug}, /presidents/{id}, /entraineurs/{slug} ; liens
  depuis les équipes d'un tournoi. Espace président : choix du club à l'inscription, reprise d'anciens joueurs,
  entraîneur. Administration : « Carrières des joueurs » (fusion, détachement), club et entraîneur dans la fiche équipe.
- Alertes : durée de garde (TTL) et priorité par type d'alerte pour les appareils hors connexion ; centre d'alertes
  (/alertes), cloche avec compteur, encadré des nouvelles alertes à l'ouverture et au retour de la connexion.
- Tests : CarrieresTest (10 tests).

## Lot 74 — Tableau final défini, dessin dans le back-office, brouillons, tournois passés

- Migration 2026_12_03_100000 (ajouts) : tournois.tableau_final (json), tournois.est_archive.
- Système d'affrontement « Tableau défini par l'organisation » (App\Services\TableauPersonnalise) : premier tour par
  codes de places (1A-2B…, R1 pour les repêchés), tours suivants par numéros de matchs (1-3, 2-4) ; modèles 2/4/8 poules ;
  vérification ; schéma public et PhaseFinaleService::genererTourSuivant suivent la configuration (QF1…, DF1…).
- Back-office Phases finales : « Schéma des croisements » (dessin public, avec les noms des qualifiés), croisements
  générés en brouillon (invisibles sur le site) → « Publier le tableau final » ou « Supprimer ce brouillon » ;
  « Supprimer le brouillon » pour un tirage préparé (tour par tour / étapes).
- Tournois passés (App\Services\ArchiveTournoi, page Filament TournoisPasses) : création en brouillon, saisie rapide
  (texte), match par match, buteurs et cartons (joueurs et carrières créés), classements/tableau/champion calculés,
  publication sans alerte ni e-mail (garde est_archive dans AlertesPush).
- Tests : Lot74TableauDefiniTest, Lot74TournoisPassesTest.

## Lot 75 — Brouillons dans leur boîte, éditions passées avec des boutons, 9e édition

- Correction : « Supprimer le brouillon » (tirage tour par tour / Challenge) ne faisait rien (statut non modifiable en
  masse) ; boutons Publier / Supprimer placés dans la boîte du brouillon (tirage et tableau final), boîte surlignée.
- Éditions passées (page refaite) : cartes des éditions (numéro, champion, état), 4 étapes (poules et équipes, matchs de
  poule avec toutes les affiches proposées, phase finale tour par tour, publier), scores inconnus permis, lecture d'une
  affiche (image) vers la saisie rapide, « vs » accepté. tournois.numero_edition (migration 2026_12_03_120000).
- Données : 9e édition (migration 2026_12_03_130000, App\Support\Editions\Edition9), en brouillon, idempotente.

## Lot 76 — Éditions passées à jour, page publique réelle, suppression d'une édition

- Éditions passées : classement en direct sous les matchs de chaque poule et dans les cartes de poule (triés par rang),
  qualifiées (Qualification créées par ArchiveTournoi::qualifies = équipes du premier tour KO), « Lire les scores sur
  une image » aux étapes matchs et finale, une équipe ne change plus de poule lors d'un import, « Supprimer cette
  édition » (confirmation SUPPRIMER, réservé à est_archive, ArchiveTournoi::supprimer).
- Schéma public : SchemaTournoi::tableauReel / poulesReelles / champion (dès la phase finale publiée ou tournoi
  terminé/archivé) : vraies poules classées, cartes de match avec scores, tab et vainqueur, carte du champion.
- Back-office Phases finales : le schéma est la page publique en iframe (?apercu=1, admin seulement, layout apercu sans
  menu, hauteur transmise par postMessage) : même design qu'en public, quel que soit le CSS de l'admin.
- Tests : Lot76EditionsPasseesTest (3).

## Lot 77 — Classements réparés, phase finale en tableau, inscription sans case président

- Cause des classements à 0 : équipes déplacées dans une autre poule par d'anciens imports → leurs matchs ignorés.
  ArchiveTournoi::reparerPoules (poule majoritaire des matchs de chaque équipe, matchs remis dans la poule commune),
  lignes de classement orphelines supprimées, erreurs de calcul affichées (plus silencieuses). Recalcul complet à
  l'ouverture d'une édition et à chaque saisie (TournoisPasses::actualiser). Vérifié aussi sur MySQL/MariaDB.
- Étape « Phase finale » : tableau en colonnes (partial tableau-final), cartes avec scores, tab, date, vainqueur à cocher
  si score inconnu (Croisement.gagnant_id conservé à l'enregistrement), carte du champion, tours ajoutables, 3e place à part.
- Inscription : case « Je suis président d'une équipe » retirée du formulaire ; renvoi vers la demande dans Mon espace.
- Tests : Lot76EditionsPasseesTest (+3).

## Lot 78 — Schéma contextuel au tournoi, poules réelles dans « Poules et tirage »

- Phases finales : l'iframe du schéma portait wire:ignore sans clé → elle gardait le premier tournoi. Clé par tournoi
  (et par mise à jour des phases) : le schéma suit le tournoi choisi. Bandeau d'aperçu : phases réelles (état, matchs
  joués) ou « Aucune phase pour le moment » (squelette des règles).
- SchemaTournoi::pour($t, $noms, $enDirect) : page « Comment se joue » = vraies poules (équipes, points, qualifiées)
  dès qu'elles existent (composition, en cours, final) ; parcours et tableau d'après les vraies phases si elles existent.
- Poules et tirage : classements recalculés au choix du tournoi (ArchiveTournoi::finaliser pour une édition passée),
  équipes triées par rang avec J/Diff/Pts et qualifiées. Phase::fixtures().
- Éditions passées : une qualifiée n'est jamais classée derrière une non-qualifiée de sa poule.
- Tests : Lot76EditionsPasseesTest (+2).

## Lot 79 — E-mails qui n'arrivent pas : secours journalisé, diagnostic dans l'administration

- Cause : MAIL_MAILER=failover (Brevo → SMTP → sendmail → log). Laravel avale les erreurs ; si tout échoue, l'e-mail
  est écrit dans storage/logs et le journal (listener MessageSent) le notait « envoyé ». sendmail de LWS peut aussi
  accepter sans livrer. Personne ne pouvait le voir.
- App\Mail\Transport\TransportSecours (failover et secours) : essaie Brevo, SMTP, sendmail ; note le moyen utilisé
  (emails_journal.moyen) ou un « échec » avec l'erreur de chaque moyen (sans secret ni code) ; plus de « log » muet.
  MAIL_MAILER=log → statut non_envoye.
- App\Support\DiagnosticEmails (moyens, état sans secret, essais par moyen, conseils en français) ; mail:tester
  réécrit ; deploy/diagnostic.php affiche la configuration e-mail.
- Réglages → E-mails (App\Filament\Pages\Emails) : état, clé Brevo (Parametres::SECRETS, chiffrée), expéditeur, essai,
  derniers envois, badge des échecs. Utilisateurs : « Renvoyer le code », « Confirmer l'e-mail à la main ».
- Tests : Lot79EmailsTest (5).

## Lot 80 — Webhook SasPay accepté, tableau final relié, lecture d'affiches et de PDF sans IA
- Webhook SasPay : l'ajout de https://mondialitosports.com/webhooks/saspay était refusé (« ne répond pas correctement ») car le test de SasPay,
  non signé ou signé avec un secret pas encore connu du serveur, recevait un 401. Désormais : 200 sans aucun traitement si la signature
  manque ou est fausse (journalisé), GET/HEAD répondent 200. Rien n'est délivré sans signature valide ET statut SUCCESS revérifié.
- Tableau final (page « Comment se joue » et aperçu du back-office) : traits qui relient chaque paire de matchs au tour suivant, cartes plus larges (noms entiers).
- Lecture sans clé d'IA : images par OCR (Tesseract, dans le navigateur) et PDF par pdf.js (texte direct ; pages scannées lues par OCR).
  - Création d'un tournoi : l'affiche peut être une image ou un PDF.
  - Éditions passées : « Lire une affiche (image ou PDF) » → LectureProgramme traduit le texte en saisie rapide (poules, phases, scores,
    tirs au but, dates, heures ; poule donnée par sa liste d'équipes → chacun contre chacun ; scores mal lus « 1 - O0 » corrigés), à relire.
  - ANTHROPIC_API_KEY reste facultative (lecture plus fine des images si elle est remplie).
  - public/.htaccess : type JavaScript pour les fichiers .mjs (moteur PDF).
- Aide aux frais Mobile Money : déjà en place depuis le lot 45 (sous chaque prix), inchangée.
- Tests : Lot80LectureSansIaTest, Lot53SasPayTest mis à jour.

## Lot 81 — Fiche tournoi : une édition entière en un fichier texte ; buteurs obligatoires
- Format « fiche tournoi » (resources/fiches/modele-fiche-tournoi.txt, commenté) : sections TOURNOI, ÉQUIPES, JOUEURS, MATCHS
  (scores, ?-?, tirs au but, forfait, date/heure, buts avec minute, penalty, csc, « x2 », « ? », cartons), À VÉRIFIER.
- Prompt pour une IA grand public (resources/fiches/prompt-ia-fiche-tournoi.txt) : questions d'abord sur ce qui manque, jamais d'invention.
- App\Services\FicheTournoi : analyser() (rien n'est enregistré ; erreurs par ligne, avertissements, questions, chiffres),
  importer() (une transaction, mêmes briques qu'à la main : ArchiveTournoi ; réimport sans doublon ; buts déjà saisis gardés si la fiche
  n'en donne pas), exporter() (fiche d'une édition, réimportable à l'identique).
- Back-office > Éditions passées : « Importer une fiche tournoi » (coller, glisser un .txt, exemple), aperçu (tournoi, poules, matchs,
  buteurs x/y, erreurs cliquables qui sélectionnent la ligne), doublon signalé (« Mettre à jour celle-ci »), « Exporter la fiche (.txt) ».
  Fichiers : /admin-documents/fiche-tournoi/modele.txt, /prompt-ia.txt, /edition/{id}.txt (admin seulement).
- Buteurs : refus de plus de buteurs que de buts, pastille « Buteurs x/y » sur chaque match, liste « Buteurs à attribuer » à
  l'étape Publier (forfaits exclus). Le score compte tout de suite ; à la publication, l'admin choisit (lot 82) quoi faire des buts
  sans buteur. Les tournois en direct ne changent pas (le score y vient déjà des buts).
- SaaS : import en libre-service par chaque promoteur noté dans docs/CAHIER_DES_CHARGES_SAAS.md (5.21).
- Tests : Lot81FicheTournoiTest ; Lot74TournoisPassesTest adapté (publication après attribution des buteurs).

## Lot 82 — Joueur inconnu, choix à la publication, espace président (licences, effectif, photos), retour des pages de sécurité
- « Joueur inconnu » (joueurs.inconnu, migration 2026_12_06_100000) : un par équipe, nom « Joueur 1 », prénom = nom de l'équipe,
  sans carrière ni licence. ArchiveTournoi::completerButsInconnus() lui attribue chaque but sans buteur : scores, classements et
  statistiques d'équipe complets. Site public : « Buteur inconnu » sur la fiche du match, jamais parmi les buteurs (statistiques,
  accueil du tournoi, palmarès, club), absent des effectifs publics ; « N buts pas encore de buteur connu » sur les statistiques.
  Régularisation : bouton « Buteurs » du match (remplacer « Équipe Joueur 1 » par le vrai nom).
- Import de fiche : case « Buteurs inconnus → Joueur 1 de chaque équipe » (cochée par défaut). Étape Publier : bouton
  « Attribuer à Joueur 1 de chaque équipe ». Publication : l'admin choisit (joueur inconnu / publier tel quel / attendre).
- Licences (espace président) : achat d'avance à tout moment (même avec des offertes restantes), feuille d'achat (quantité,
  total), « Achetées à attribuer » (réserve = payées − payantes émises), bouton « Attribuer » par joueur (offerte puis réserve),
  « Acheter · prix » quand il n'y en a plus, sélection multiple avec barre flottante, achat mis en avant quand le quota est atteint.
  Licence::reserve(), Licence::attribuer() (verrou : deux clics = une licence), payantesRestantes tient compte des achats d'avance.
- Effectif : bouton flottant « Ajouter un joueur », fiche en feuille (mobile d'abord), cartes joueurs (photo, numéro, poste,
  état), « Donner une licence » / « Acheter sa licence » d'un clic, recherche, règles repliées.
- Photos : recadrage dans le navigateur (glisser, pincer, curseur), seule une image 480×480 JPEG est envoyée ; le serveur
  réenregistre en 480 px JPEG 82 % (≈ 30-60 Ko) ; l'ancienne photo est supprimée si plus rien ne l'utilise.
- Pages de connexion / sécurité : « Retour » revient à la page d'où l'on vient (espace, administration, tournoi), le site officiel a
  son propre lien ; page « Zone protégée » (confirmation du mot de passe) en français avec « Mot de passe oublié ? ».
- Tests : Lot82EspacePresidentTest ; VenteLicencesTest adapté.

## Lot 83 — Fiche de match à cocher (A4 paysage), vérification par photo, résumé du match épuré
- FicheCocheePdf : une page A4 paysage — tournoi, édition, phase, n° de match, date, lieu, arbitre, gestionnaire, présidents,
  entraîneurs ; pour chaque joueur des deux équipes : n°, nom, licence, cases BUTS (×5), PÉN (×2), CSC, J, 2J, R ; score et tirs au
  but à la main ; signatures ; 4 repères noirs dans les coins + QR code « MSFICHE:code ». Chaque impression garde la position des
  cases (table fiches_cochees ; même effectif = même fiche). Route gestion.match.fiche (admin + gestionnaire attitré).
- Vérification par photo (page gestion.match.verifier, Livewire Gestion\VerifierFiche) : resources/js/lecture-fiche.js lit la photo
  dans le navigateur (repères, QR code pour le sens et le code, homographie, mesure de chaque case : part foncée de l'intérieur,
  comparée au papier autour ; seuil 0,11). VerificationFiche compare joueur par joueur (buts, penalty, csc, cartons) et le score
  qui en découle ; tout concorde = fiche « vérifiée » ; sinon les écarts en clair. Photo réduite (≈ 1600 px) gardée en privé.
  Testé sur photos simulées : de travers, en perspective, tournée de 90°, ombrée, floue.
- Résumé du match (ResumeMatch) :
  - affiche réseaux sociaux 1080×1350 aux couleurs Mondialito (bleu nuit, bleu, jaune) : photo du match / image du score / affiche du
    tournoi en arrière-plan sous un voile bleu, score en jaune, carte translucide des buteurs, bandeau jaune date et lieu
    (VisuelPartage v4, « Télécharger le visuel ») ;
  - PDF A4 à imprimer, épuré : papier blanc à petits carreaux en filigrane (Gd::papier), buteurs, cartons, lieu, arbitre
    (route visuels.match.resume, public après le match, bouton « Résumé à imprimer (PDF) »).
- Fiche à cocher épurée : hauteur des lignes, taille des noms et des cases selon l'effectif le plus long (8 à 24 lignes), cases calées
  à droite, NOM + premier prénom.
- Back-office (Feuille de match) et console du gestionnaire : boutons « Fiche à cocher », « Vérifier par photo », « Résumé (PDF) ».
- Tests : Lot83FicheMatchTest.

## Lot 84 — Icône dans les résultats Google
- Google affichait l'icône Laravel : il n'accepte pas l'icône intégrée à la page (data URI) et retombait sur /favicon.ico.
- Déclarée en premier : <link rel="icon" href="/favicon.ico" sizes="48x48"> (adresse explorable, multiple de 48 px), puis 192 px.
- /favicon.ico servi par l'application (route « favicon », resources/icones/onglet.ico) ; public/.htaccess envoie /favicon.ico à
  index.php même si une ancienne copie traîne dans le dossier web. Google met à jour l'icône à son rythme (quelques jours) :
  Search Console > Inspection de l'URL > Demander une indexation pour accélérer.

## Lot 85 — SasPay : la vraie raison d'un refus
- « Le paiement en ligne ne répond pas pour le moment » cachait la cause : les erreurs de validation de SasPay (400/422, forme
  {"error": {"champ": ["message"]}}) n'étaient pas lues. SasPay::raison() lit toutes les formes ; le client voit
  « SasPay refuse ce paiement : … » ; 404, 5xx, réponse sans page, serveur qui n'arrive pas à joindre SasPay : messages distincts.
- Journal : statut, raison, réponse complète (2 000 caractères), montant, adresse de l'API.
- Téléphone du client envoyé au format +225… (ou pas du tout s'il est mal formé) pour ne pas bloquer la création de la page.
- Diagnostic sur le serveur : php artisan saspay:test 50 (affiche la réponse exacte de SasPay).

## Lot 86 — Textes du paiement, plusieurs commandes de billets, minimum 200 F, audit de sécurité
- Bouton « Réserver et payer » (plus « avec Wave ») ; textes « payez en ligne » (Wave, Orange Money, MTN, Moov, carte) sur la
  billetterie, les votes (« Payer »), les licences, l'inscription, l'annulation d'achat, la page de connexion.
- Billetterie : plusieurs commandes par personne et par offre (au plus 3 en attente de paiement à la fois).
- Paiement en ligne : minimum 200 F CFA (SASPAY_MINIMUM) — refus clair avant l'appel à SasPay ; prix 1-199 F refusés dans
  l'administration (billets, inscription, licence, voix) ; paiement de test de l'administration à 200 F.
- Audit de sécurité : docs/AUDIT_SECURITE_2026-12-05.md — pdfjs-dist 6.5.438 (faille élevée corrigée, isEvalSupported: false),
  web-token/jwt-library 4.3.1, limite des formulaires sensibles (LimiteFormulairesSensibles), pages légales nettoyées.
- Tests : Lot86PaiementTextesTest.


## Lot 87 — Sécurité : 2FA admin obligatoire, sauvegardes, CSP, fichiers sensibles
- Back-office : double authentification obligatoire pour les administrateurs (middleware `ExigerDoubleAuthentification`,
  renvoi vers « Sécurité » avec un message) ; désactivable en urgence : `ADMIN_2FA_OBLIGATOIRE=false`.
- Sauvegardes (`App\Services\Sauvegarde`) : `sauvegarde:faire` (base SQL gz) chaque nuit à 03:17, `--fichiers` (zip) le
  dimanche ; page Réglages → Sauvegardes (créer, vérifier, télécharger) ; restauration testée.
- CSP appliquée (object-src, base-uri, frame-ancestors) + politique complète en observation.
- `.htaccess` : fichiers cachés et `.env/.sql/.log/.bak/.sh/.ini/.lock` → 404.
- Test anti « code dans le texte » : aucune directive Blade collée à un mot (ex. « Wave@if »).

## Lot 88 — Icône du site réglable dans l'administration, identité pour Google et Gemini
- Google montrait encore l'icône Laravel : le dossier web de LWS (htdocs, copie de public/) servait un vieux favicon.ico
  sans passer par l'application, et sa vieille .htaccess ne le renvoyait pas à index.php.
- Administration > Paramètres > « Icône du site » : envoi d'une image (PNG, JPEG, WebP), recadrée au centre et déclinée en
  16/32/48 (.ico), 32, 48, 180, 192, 512 px dans storage/app/icones (App\Support\IconeSite). Bouton « Remettre l'icône
  Mondialito d'origine ». Le favicon.ico du dossier web en mode copie est remplacé au passage (le dépôt git n'est jamais touché).
- Les pages déclarent /icones/onglet-48.png?v=… en premier (adresse servie par l'application, versionnée à chaque changement) ;
  /favicon.ico et le manifeste suivent l'icône envoyée.
- Données structurées en @graph : Mondialito Sports (NewsMediaOrganization + SportsOrganization, Toumodi, région du Bélier,
  réseaux réglés dans l'administration), série « Mondialito de Toumodi » (EventSeries) reliée à l'organisation, WebSite.
  Les tournois dont le nom contient « Mondialito » s'y rattachent (superEvent). Page À propos et description d'accueil
  disent clairement : structure qui promeut le sport, organisatrice du Mondialito de Toumodi, tournoi principal du Bélier.
- Tests : Lot88IconeReferencementTest, Lot59FaviconTest mis à jour.
