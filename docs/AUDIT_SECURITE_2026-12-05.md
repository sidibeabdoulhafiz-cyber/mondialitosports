# Audit de sécurité — Mondialito Sports (5 décembre 2026)

Périmètre : code du dépôt (lots 1 à 86), dépendances PHP et JavaScript, configuration de production, en-têtes, droits d'accès,
formulaires, fichiers envoyés, paiements SasPay. Hors périmètre : le serveur LWS lui-même (pare-feu, versions système), le compte SasPay.

## Corrigé pendant l'audit

| Gravité | Problème | Correction |
|---|---|---|
| Élevée | pdfjs-dist 5.x : exécution de JavaScript à l'ouverture d'un PDF piégé (GHSA-hq66-cqwq-w95j) | Mise à jour 6.5.438 et `isEvalSupported: false` |
| Moyenne | web-token/jwt-library 4.2.8 (utilisée pour les notifications push) : 3 failles publiées (déni de service, clés) | Mise à jour 4.3.1 |
| Moyenne | Mot de passe oublié, nouveau mot de passe, confirmation du mot de passe, double authentification, création de compte : aucune limite d'envois | Middleware `LimiteFormulairesSensibles` (ex. 5 demandes de lien par 10 min et par IP) |
| Faible | Pages légales affichées en HTML brut (saisi par l'administration) | Nettoyage : balises de mise en forme seulement, liens http(s), plus de scripts ni d'attributs « on… » |
| Faible | Paiement sous le minimum SasPay (200 F) : erreur peu claire | Refus avant l'appel, prix 1-199 F refusés dans l'administration |

## Vérifié, conforme

- Configuration de production (`.env.production.example`) : `APP_DEBUG=false`, sessions chiffrées, cookie sécurisé, journal en « warning ».
- En-têtes : HSTS, X-Frame-Options, X-Content-Type-Options, Referrer-Policy, Permissions-Policy ; https forcé.
- Toutes les pages privées (espace, gestion, paiements, billets, justificatifs, fiches, documents d'administration) exigent une connexion ;
  chaque objet est contrôlé (politiques `voir`, `agir`, `gerer`) : pas d'accès aux données d'un autre compte en changeant un numéro dans l'adresse.
- Back-office réservé aux administrateurs (`canAccessPanel`).
- Requêtes SQL : aucune donnée d'utilisateur insérée dans du SQL brut.
- Affichage : contenus d'utilisateurs échappés ; actualités en Markdown sans HTML ni liens « javascript: ».
- Paiements : montant toujours calculé par le serveur ; clé SasPay uniquement côté serveur ; webhook vérifié (HMAC + 5 min) ; livraison seulement
  si SasPay confirme SUCCESS ; une seule livraison (verrou en base).
- Fichiers envoyés : type et taille vérifiés ; photos de joueurs réencodées (480 px) ; photos de fiches de match et reçus en stockage privé.
- Connexion : 5 essais par minute ; double authentification disponible ; code de confirmation à 6 chiffres limité.

## Recommandations (non bloquantes)

1. ✅ **CSP** (lot 87) : appliquée pour `object-src`, `base-uri`, `frame-ancestors` (+ `upgrade-insecure-requests`) ; politique complète en observation (`Content-Security-Policy-Report-Only`) avant de la durcir.
2. ✅ **Double authentification obligatoire pour les administrateurs** (lot 87) — secours : `ADMIN_2FA_OBLIGATOIRE=false` dans le `.env` du serveur.
3. ✅ **Sauvegardes** (lot 87) : base chaque nuit (03:17, 7 gardées), base + fichiers chaque dimanche (4 gardées), page Réglages → Sauvegardes (vérifier, télécharger). Restauration testée. Garder aussi les sauvegardes LWS.
4. ✅ **Clé SasPay de production** : aucune clé dans le dépôt ni dans son historique (vérifié) ; seulement dans le `.env` du serveur. `.env`, `.sql`, `.log`… refusés par `.htaccess`.
5. Paquet abandonné signalé : `nunomaduro/pao` (outil de tests uniquement, pas installé en production).
6. Relancer cet audit à chaque grand lot : `composer audit` et `npm audit --omit=dev`.
