# Guide : e-mails (Brevo) et demandes de contact

Guide pour l'administration de Mondialito Sports. Il ne contient aucune clé ni aucun mot de passe : ils restent
uniquement dans le fichier `.env` du serveur, jamais dans Git, ni dans un message, ni dans une capture d'écran.

## 1. Comment partent les e-mails

| Étape | Ce qui se passe |
| --- | --- |
| Le site crée l'e-mail | Code de confirmation, accusé de réception, réponse à une demande, billets, licences, rappel du tirage… |
| Brevo l'envoie | Par l'API Brevo (réglage `MAIL_MAILER=brevo` et clé `BREVO_API_KEY` dans `.env`). |
| Secours | Avec le réglage actuel (`MAIL_MAILER=brevo`), un refus de Brevo est noté comme échec. Avec `MAIL_MAILER=failover`, le site essaierait ensuite l'envoi SMTP, puis celui du serveur. |
| Journal | Chaque e-mail remis à Brevo, et chaque échec avec sa cause, apparaît dans **Administration → Communication → Journal des e-mails**. |

« Remis au service d'envoi » signifie que Brevo a accepté l'e-mail. La délivrance finale (reçu, ouvert, rejeté,
classé en indésirable) se suit dans le tableau de bord Brevo : **Transactionnel → Journaux**.

## 2. Brevo n'est pas une boîte de réception

Brevo **envoie** les e-mails ; il ne reçoit pas les réponses. Quand quelqu'un clique sur « Répondre » :

- pour un accusé de réception ou une réponse à une demande, la réponse va à l'adresse de contact du site
  (`MONDIALITO_EMAIL`, aujourd'hui la boîte Gmail de Mondialito) : c'est le réglage « Répondre à » (Reply-To) ;
- pour l'alerte « nouvelle demande » envoyée à l'équipe, « Répondre » écrit directement au demandeur.

Il faut donc consulter régulièrement la boîte de contact. Pensez à noter dans la demande (note interne) ce qui a été
échangé par e-mail, WhatsApp ou téléphone, pour garder l'historique complet.

## 3. Demandes de contact

La page Contact propose trois formulaires guidés :

1. **Organiser un tournoi** : structure, ville, discipline, nombre d'équipes, période, format, services, budget.
2. **Communication et médias** : entreprise, besoin (publicité, partenariat, couverture médiatique, publication), événement, budget.
3. **Autre demande** : sujet et message.

Chaque demande reçoit une **référence** (ex. `C-2026-7K3QX`), envoyée au demandeur par e-mail et rappelée dans
chaque réponse. L'équipe reçoit une alerte avec un lien vers la demande.

Dans **Administration → Communication → Demandes de contact** :

| Action | Effet |
| --- | --- |
| Assigner | Choisir l'administrateur qui suit la demande (elle passe « En cours »). |
| Note interne | Visible seulement par l'administration. |
| Répondre | E-mail au demandeur, avec une pièce jointe facultative (PDF, image, Word, Excel, 5 Mo). La demande passe « En attente du demandeur ». |
| Statut | Nouvelle, En cours, En attente du demandeur, Traitée, Archivée. |

Tout est gardé dans l'historique de la demande : réception, assignations, notes, réponses (avec la pièce jointe),
changements de statut, e-mails envoyés ou en échec. Les pièces jointes sont stockées hors du dossier public.

Protection anti-spam : champ piège invisible pour les robots, 5 envois au plus par 10 minutes et par connexion.

## 4. Vérifier que les e-mails partent

Sur le serveur :

```
cd ~/mondialitosports && php artisan mail:tester votre-adresse@exemple.com
```

La commande envoie un e-mail de test et affiche le résultat. En cas d'échec, regardez aussi le Journal des e-mails.

## 5. Éviter les indésirables (à faire une fois)

L'expéditeur actuel est une adresse Gmail validée dans Brevo. Pour une meilleure délivrance, passer à une adresse du
domaine (ex. `contact@mondialitosports.com`) :

1. Brevo → **Expéditeurs, domaines et IP dédiées → Domaines → Ajouter un domaine** : `mondialitosports.com`.
2. Brevo affiche les enregistrements DNS (code Brevo, DKIM, et éventuellement SPF/DMARC) : les ajouter dans la zone
   DNS du domaine chez LWS.
3. Une fois le domaine authentifié dans Brevo, mettre dans `.env` : `MAIL_FROM_ADDRESS=contact@mondialitosports.com`,
   puis `php artisan optimize`.

## 6. Ce qui n'est pas fait par le site

- Lire les réponses reçues : elles arrivent dans la boîte de contact (voir §2), pas dans l'administration.
- Les campagnes d'information (newsletters) se préparent dans Brevo ; un modèle est fourni dans `docs/brevo/`.
