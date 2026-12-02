# Guide : formats de tournoi, tirages et critères

Ce guide explique comment créer et régler chaque format de tournoi depuis l'administration, sans programmation.

## 1. Choisir le format

Administration → Tournois → créer ou modifier → section **Format sportif**.

| Format | Pour qui | Déroulement |
| --- | --- | --- |
| Poules puis phase finale | On veut que chaque équipe joue plusieurs matchs | Poules, classement, qualifiés, puis tableau à élimination directe |
| Élimination directe, **tour par tour** | Niveau des équipes inconnu, tirage intégral (ex. 24 équipes en décembre) | À chaque tour, tirage au sort entre les qualifiées : 24 → 12 → 6 → 3 → finale |
| Élimination directe, **tableau fixe** | On connaît les meilleures équipes (têtes de série) | Un seul tirage, tableau de 8, 16, 32 ou 64 places ; les places en trop sont des exemptions |
| **Format Challenge** | 24 équipes, récompenser les meilleurs vainqueurs du 1er tour | 1er tour, 4 qualifiées directes, barrages, quarts protégés, demi-finales fixes, finale (voir § 6) |
| **Personnalisé** | Tout autre parcours | Vous décrivez vous-même les étapes (voir § 6) |

Le choix du déroulement (tableau fixe, tour par tour, Challenge, personnalisé) se fait dans la section **Règlement de la compétition**. Le format ne
peut plus changer une fois le tirage fait.

## 2. Le règlement de la compétition

Section **Règlement de la compétition** de la fiche du tournoi :

- **Nombre impair d'équipes** (tour par tour), par exemple quand il reste 3 équipes :
  - *une équipe exemptée par tirage au sort* : elle va directement au tour suivant, les deux autres jouent un barrage ;
  - *la mieux classée selon les critères est exemptée* ;
  - *le meilleur perdant est repêché selon les critères* : 3 qualifiées + 1 repêchée = demi-finales.

  Le site n'invente jamais d'équipe et ne crée jamais de match impossible. Au 1er tour, sans résultat pour classer
  les équipes, l'exemption est toujours tirée au sort.
- **Match nul en élimination directe** : tirs au but (par défaut), prolongations puis tirs au but, ou *critères de
  départage*. Les critères ne décident d'un match que si vous choisissez expressément cette 3e option.
- **Critères de départage (règle générale)** : ajoutez-les et classez-les par glisser-déposer. Si deux équipes sont à
  égalité sur le 1er critère, le 2e est examiné, et ainsi de suite. En poule, les points passent toujours d'abord.
  Terminez par « Tirage au sort » pour qu'il n'y ait jamais d'égalité parfaite.

| Critère | Signification |
| --- | --- |
| Différence de buts | Buts marqués moins buts encaissés |
| Meilleure attaque | Le plus de buts marqués |
| Meilleure défense | Le moins de buts encaissés |
| Fair-play | Le moins de points de pénalité selon le barème |
| Moins de cartons jaunes | Le moins de cartons jaunes |
| Plus de victoires | Le plus de matchs gagnés |
| Confrontation directe | Les matchs entre les équipes à égalité seulement |
| Tirage au sort | Ordre tiré une seule fois par le serveur et conservé |

- **Barème du fair-play** : points de pénalité d'un carton jaune, d'un 2e jaune (exclusion) et d'un rouge direct.
  Par défaut : 1, 3 et 3.
- **Règles particulières par phase** (facultatif) : pour une phase (groupes, 1er tour, 2e tour…, quarts,
  demi-finales, barrage, finale), choisissez :
  - « Hérite des règles générales » ;
  - « Ses propres critères » ;
  - « Ses critères, puis les règles générales ».

  Exemple : 1er tour → meilleure attaque ; 2e tour → fair-play.

Hors des poules, les critères servent à **classer les équipes** : qui est exempté, qui est repêché, et le classement
final. Ils portent sur tous les matchs joués depuis le début du tournoi.

Les **tirs au but** ne comptent jamais comme des buts dans les critères.

## 3. Le tirage au sort (tour par tour)

Compétition → **Phases finales**, choisir le tournoi :

1. **Préparer le tirage du tour** : le serveur tire au sort les confrontations entre les équipes encore en lice.
   Le tour précédent est d'abord clôturé : chaque équipe reçoit sa décision (qualifiée, éliminée, exemptée,
   repêchée) avec son explication. C'est un **brouillon** : rien n'est encore publié.
2. Vérifiez l'**aperçu** (matchs, exemption ou repêchage et leur raison). « Refaire le brouillon » relance le tirage.
3. **Publier le tirage** : les matchs sont créés, le tirage apparaît sur le site, et chaque président reçoit sa
   rencontre (ou son exemption) par e-mail.
4. **Programmer les matchs** (bouton du tour) : date, heure du 1er match, minutes entre deux créneaux, terrains (un
   match par terrain et par créneau), heure limite. Un aperçu s'affiche avant de valider. Les présidents reçoivent le
   programme de leur équipe par e-mail.
   - Un match seul : Matchs et résultats → modifier le match.
   - Une sélection : Matchs et résultats → cochez les matchs → « Programmer » ou « Envoyer le programme aux présidents ».
5. Jouez les matchs (gestionnaire de match ou feuille de match). Un match nul exige les tirs au but, sauf règle contraire.
6. Recommencez au point 1 pour le tour suivant. Après la finale : **Désigner le champion**.

**Un tirage publié ne se modifie jamais en silence.** « Refaire le tirage publié » n'est possible que si aucun match
du tour n'a commencé. Le motif est obligatoire. L'ancien tirage reste visible sur le site avec ce motif, et l'opération
est inscrite au journal de la compétition.

## 4. Ce que voient les supporters

- **Comment se joue le tournoi** (onglet du tournoi, imprimable) : le schéma de tout le parcours dessiné à partir des
  règles, même avant le premier match, avec le tirage, la règle des nombres impairs, la règle des nuls et les critères
  dans l'ordre. Idéal pour la réunion des présidents et le jour du tirage.
- **Phase finale** : le tableau, puis pour chaque tour les équipes qualifiées, exemptées, repêchées ou éliminées, et
  pourquoi (« Vainqueur 2-1 contre… », « Exemption tirée au sort », « Devant X : meilleure attaque (7 contre 5) »).
  L'historique des tirages y figure aussi, y compris ceux refaits avec leur motif.
- **Classements** (poules) : chaque place est expliquée par rapport à l'équipe suivante.

## 5. Exemple : le tournoi de 24 équipes de décembre

1. Créez le tournoi : format « Élimination directe », déroulement « Tour par tour », 24 équipes.
2. Règlement : nombre impair → « une équipe exemptée par tirage au sort » ; match nul → « Tirs au but » ;
   critères → par exemple Meilleure attaque, Fair-play, Tirage au sort.
3. Approuvez les 24 inscriptions. Montrez le schéma « Comment se joue le tournoi » à la réunion des présidents.
4. Le jour du tirage : Phases finales → Préparer le tirage du tour 1 → vérifier les 12 matchs → Publier.
5. Tours suivants : 12 équipes (6 matchs), 6 équipes (3 matchs), puis 3 équipes : 1 exemptée par tirage au sort et
   1 barrage ; le vainqueur du barrage retrouve l'exemptée en finale. Au total : 23 matchs.

## 6. Format Challenge et format personnalisé

Section **Règlement de la compétition** → déroulement « Format Challenge » : les 5 étapes du modèle sont remplies
automatiquement (bouton « Charger le modèle Challenge (24 équipes) » pour revenir au modèle).

| Étape | Équipes | Matchs | Comment |
| --- | --- | --- | --- |
| Premier tour | 24 | 12 | Tirage au sort intégral. Ensuite, les 4 meilleurs vainqueurs sont **qualifiés directement** (protégés). |
| Barrages | 8 autres vainqueurs | 4 | Tirage au sort. |
| Quarts de finale | 4 protégées + 4 vainqueurs de barrage | 4 | Tirage avec protection : chaque protégée affronte un vainqueur de barrage. |
| Demi-finales | 4 | 2 | Pas de tirage : vainqueur du quart 1 contre quart 4, quart 2 contre quart 3 (« 1-4, 2-3 »). |
| Finale | 2 | 1 | Option : match pour la 3e place entre les perdants des demi-finales. |

**Choisir les 4 meilleurs vainqueurs** : critères dans l'ordre (par défaut meilleure attaque, différence de buts,
meilleure défense, fair-play), sur les matchs de l'étape ou sur tous les matchs joués. Le tirage au sort, fait une
seule fois par le serveur et conservé, départage une égalité parfaite. Le site publie le tableau des statistiques et
la raison de chaque place à la frontière (« Devant X : meilleure attaque (4 contre 3) »).

**Éditer les étapes** (format personnalisé, ou Challenge modifié) : pour chaque étape, nom, type, d'où viennent les
équipes (inscrites, vainqueurs, protégées, perdants), mode d'appariement (tirage, tirage avec protection, tableau
fixe avec ses paires), qualification directe éventuelle. La vérification en bas de la section indique en vert que
le parcours fonctionne, ou en rouge ce qui ne va pas (nombre impair, protégées trop nombreuses, finale absente…).
L'enregistrement est refusé tant que la configuration n'est pas valable pour le nombre d'équipes prévu.

**16, 32 ou 48 équipes** : le modèle Challenge est conçu pour 24. Le site refuse de l'appliquer tel quel à un autre
nombre ; adaptez le nombre de qualifiées directes et les étapes (la vérification guide).

**Résultat modifié après la clôture d'une étape** : le site ne recalcule jamais en silence. Il refuse de préparer
l'étape suivante et l'inscrit au journal. Phases finales → « Rouvrir le dernier tour » (motif obligatoire, seulement si
l'étape suivante n'a pas été préparée), puis « Préparer » de nouveau.

## 7. Tableau final défini par l'organisation (après les poules)

Fiche du tournoi → Format sportif → « Affrontements après les poules » : **Tableau défini par l'organisation**.

- **Premier tour** : les duels dans l'ordre, par exemple `1A-2B, 1B-2A, 1C-2D, 1D-2C`
  (QF1 = 1er A contre 2e B, QF2 = 1er B contre 2e A, QF3 = 1er C contre 2e D, QF4 = 1er D contre 2e C).
  `R1`, `R2`… désignent les repêchés, du mieux classé au moins bien classé.
- **Tours suivants** : `1-3, 2-4` (DF1 = vainqueur QF1 contre vainqueur QF3, DF2 = vainqueur QF2 contre vainqueur QF4),
  puis `1-2` (finale).
- Bouton « Charger un modèle » : 2, 4 ou 8 poules. Une vérification en direct affiche le tableau ou ce qui ne va pas.

**Le dessin** : Phases finales → « Schéma des croisements » montre exactement le tableau que verront les participants
(page « Comment se joue le tournoi »), avec les noms des qualifiés dès qu'ils sont connus. Il existe aussi pour les
tournois sans poules (tour par tour, Challenge, personnalisé).

**Brouillon avant publication** : « Générer les croisements » prépare le tour en **brouillon** : rien n'est visible sur le
site. Vérifiez, puis « Publier le tableau final », ou « Supprimer ce brouillon » pour recommencer. Pour les tournois sans
poules, le tirage préparé peut aussi être supprimé avant publication (« Supprimer le brouillon »), c'est noté au journal.

## 8. Éditions passées (avant la plateforme)

Compétition → **Éditions passées** : une carte par édition (numéro, année, champion, publiée ou non). « Ajouter une
édition » (numéro, nom, dates, ville, format, logo) : elle est créée **en brouillon** (invisible).

Puis 4 étapes, avec des boutons :

1. **Poules et équipes** : « Ajouter une poule », puis dans chaque poule tapez le nom d'une équipe (ou plusieurs,
   séparées par des virgules) et « + ». La croix retire une équipe.
2. **Matchs de poule** : toutes les affiches de chaque poule sont proposées (chacun contre chacun). Tapez les deux scores
   (vides si inconnus), la date et l'heure, puis ✓. « Buteurs » : les buteurs et cartons du match.
3. **Phase finale** : pour chaque tour (barrages, huitièmes, quarts, demi-finales, 3e place, finale), choisissez les deux
   équipes, les scores, les tirs au but et la date, puis « Ajouter ». Dans l'ordre du tableau. Le champion est le
   vainqueur de la finale.
4. **Publier** : récapitulatif, puis « Publier cette édition ». **Aucune alerte et aucun e-mail.**

Pour aller plus vite : « Lire une affiche (image) » lit le programme ou les résultats (si la clé ANTHROPIC_API_KEY est
configurée) et prépare la saisie rapide à vérifier ; « Saisie rapide (texte) » accepte « Lions 2-1 Aigles » ou
« Lions vs Aigles » (score inconnu), une ligne par match sous un titre « [Poule A] », « [Finale] »…

La **9e édition** (Toumodi, août 2026) est déjà créée d'après les affiches : 4 poules, 24 matchs de poule avec dates et
heures, quarts, demi-finales et finale (vainqueur Tiassalé). Les scores n'étant pas sur les affiches, il reste à les
saisir, puis à publier.

**Tout se met à jour à chaque saisie** : le classement de la poule (affiché sous ses matchs, « en direct »), les équipes
qualifiées (badge vert « qualifiée » = équipes présentes au premier tour de la phase finale), le tableau final et le
champion. Une équipe ne change jamais de poule à cause d'une saisie rapide ou d'une image : seuls les scores sont mis à
jour. « Lire les scores sur une image » existe aussi aux étapes 2 et 3 (une photo des résultats).

**Page publique « Comment se joue le tournoi »** : une fois la phase finale lancée (ou l'édition terminée), elle montre la
réalité : classements finaux des poules (qualifiées en vert), vraies affiches avec scores et tirs au but, vainqueur coché,
et le champion. Pendant les poules, elle reste l'explication des règles. Dans le back-office (Phases finales → Schéma des
croisements), c'est **la même page** qui est affichée, avec exactement le même dessin.

**Supprimer une édition passée** : ouvrez-la, « Supprimer cette édition », tapez SUPPRIMER. Tout disparaît (équipes,
matchs, buts, classements). Impossible sur un tournoi normal (non archivé).

**Si un classement de poule reste à 0** : un match ne compte que si ses deux équipes sont dans la poule du match. Une
ancienne saisie rapide ou lecture d'image pouvait déplacer une équipe ; c'est réparé automatiquement à l'ouverture de
l'édition et à chaque saisie (l'équipe revient dans la poule de ses matchs). Les buteurs ne jouent aucun rôle dans le
classement : seuls les scores comptent ; les buteurs (bouton « Buteurs ») servent aux statistiques et aux carrières.

**Phase finale (étape 3)** : dessinée comme un tableau, une colonne par tour et une carte par match. Tapez les scores
(et les tirs au but si égalité), puis ✓. Si le score est inconnu, cochez le rond du vainqueur. « Ajouter un tour » pour
des barrages ou des huitièmes ; le match pour la 3e place est à part.

**Poules et tirage** : dès qu'un tournoi est choisi, ses classements sont recalculés avec les scores déjà saisis et
chaque poule s'affiche dans l'ordre du classement (rang, J, Diff, Pts, qualifiées en vert). Pour une édition passée, une
équipe qualifiée (présente dans le tableau final) passe toujours devant une non-qualifiée de sa poule.

**Schéma des croisements (Phases finales)** : c'est la page publique du tournoi choisi ; changer de tournoi recharge son
schéma. En haut, les phases réelles du tournoi (état, matchs joués) ou « Aucune phase pour le moment » ; dessous, les
vraies poules (équipes, points) et le vrai tableau s'il existe, sinon le squelette prévu par les règles (16es, 8es,
quarts… selon le nombre de qualifiés).
