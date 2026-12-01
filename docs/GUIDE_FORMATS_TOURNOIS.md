# Guide : formats de tournoi, tirages et critères

Ce guide explique comment créer et régler chaque format de tournoi depuis l'administration, sans programmation.

## 1. Choisir le format

Administration → Tournois → créer ou modifier → section **Format sportif**.

| Format | Pour qui | Déroulement |
| --- | --- | --- |
| Poules puis phase finale | On veut que chaque équipe joue plusieurs matchs | Poules, classement, qualifiés, puis tableau à élimination directe |
| Élimination directe, **tour par tour** | Niveau des équipes inconnu, tirage intégral (ex. 24 équipes en décembre) | À chaque tour, tirage au sort entre les qualifiées : 24 → 12 → 6 → 3 → finale |
| Élimination directe, **tableau fixe** | On connaît les meilleures équipes (têtes de série) | Un seul tirage, tableau de 8, 16, 32 ou 64 places ; les places en trop sont des exemptions |

Le choix « tour par tour » ou « tableau fixe » se fait dans la section **Règlement de la compétition**. Le format ne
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
