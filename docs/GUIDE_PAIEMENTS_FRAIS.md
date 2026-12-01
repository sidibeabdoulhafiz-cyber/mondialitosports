# Guide : prix et frais des paiements en ligne (SasPay)

Aucune clé n'est écrite ici : la clé SasPay reste uniquement dans le fichier `.env` du serveur.

## La règle (décidée le 1er décembre 2026)

**Le prix affiché sur le site est exactement ce que le client paie.** Aucune ligne « frais » n'est ajoutée au
moment du paiement. Les frais SasPay / Mobile Money sont déduits de ce que reçoit Mondialito.

Techniquement : chaque page de paiement SasPay est créée avec le mode de frais `DEDUCTED` et le montant exact du
prix affiché (`App\Support\PrixPaiement`). L'ancien réglage `SASPAY_FRAIS` du `.env` n'est plus lu.

## Fixer un prix

Sous chaque montant de l'administration (inscription, billet, licence, vote), l'aide « Frais Mobile Money » indique :

- ce que vous recevez net si le client paie ce prix ;
- le prix à afficher pour recevoir un montant net donné, avec des prix ronds conseillés.

Ce sont des estimations à partir des taux connus (encaissement et retrait). Le montant net réel de chaque paiement
est noté dans la fiche du paiement (Administration → Paiements).

## Contrôles automatiques

- Le client voit « Prix tout compris : vous payez exactement … » avant d'ouvrir la page de paiement.
- Après chaque paiement confirmé, le site compare le montant débité au client (donné par SasPay) au prix affiché.
  En cas d'écart, une alerte critique est écrite dans le journal du site (`storage/logs`). Les montants enregistrés
  ne sont jamais modifiés.
- Un achat n'est délivré qu'après vérification du paiement auprès de SasPay (statut SUCCESS).

## Avant d'encaisser en réel

1. Avec une clé de test (`sk_test_…`) : faire un achat complet sur le site, vérifier que la page SasPay demande
   exactement le prix affiché et que l'achat est délivré. La page de paiement du site affiche « Mode test ».
2. Avec la clé réelle (`sk_live_…`) : un achat de 100 F, puis vérifier le montant net reçu dans le tableau de bord SasPay.
3. Vérifier `php artisan saspay:test` sur le serveur.

## Revenir en arrière

Si SasPay refusait le mode `DEDUCTED` pour votre compte, la page de paiement ne s'ouvrirait pas et l'erreur serait
notée dans le journal. Revenir à la version précédente du site : `git revert` du commit « Lot 66 », puis
`php deploy/mettre-a-jour.php`.
