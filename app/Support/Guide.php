<?php

namespace App\Support;

/**
 * Guide d'utilisation de Mondialito Sports, en mots simples (aucun terme technique).
 * Sert à la page /guide, au guide PDF téléchargeable et à l'accompagnement après l'inscription.
 *
 * pour : 'tous', 'spectateur' ou 'president'. demarrage : chapitre proposé juste après l'inscription.
 */
final class Guide
{
    public static function chapitres(): array
    {
        return [
            [
                'id' => 'decouvrir',
                'titre' => 'Mondialito Sports en un coup d’œil',
                'pour' => 'tous',
                'intro' => 'Le site du football de quartier à Toumodi et en Côte d’Ivoire : les tournois, les matchs en direct, les classements, les billets et les votes, au même endroit.',
                'etapes' => [
                    ['Suivre les tournois', 'Matchs du jour, scores en direct, classements des poules et tableau final.'],
                    ['Acheter vos billets', 'Réservez votre place et entrez au stade avec le QR code reçu.'],
                    ['Voter', 'Élisez le meilleur joueur, le plus beau but ou l’équipe du tournoi.'],
                    ['Gérer votre équipe', 'Présidents : inscription au tournoi, joueurs et licences depuis votre téléphone.'],
                ],
                'astuce' => 'Ajoutez le site à l’écran d’accueil de votre téléphone : il s’ouvre comme une application.',
            ],
            [
                'id' => 'compte',
                'titre' => 'Créer votre compte',
                'pour' => 'tous',
                'demarrage' => true,
                'intro' => 'Un compte gratuit suffit pour acheter des billets, voter et suivre vos tournois.',
                'etapes' => [
                    ['Touchez « Créer un compte »', 'En haut à droite du site (icône du bonhomme) ou en bas de chaque page.'],
                    ['Remplissez le formulaire', 'Votre nom, votre adresse e-mail et un mot de passe que vous retiendrez.'],
                    ['Recopiez le code reçu par e-mail', 'Un code à 6 chiffres arrive dans votre boîte e-mail (pensez à regarder les « indésirables »). Il est valable 30 minutes.'],
                    ['C’est prêt !', 'Vous êtes connecté et accueilli par un message de bienvenue.'],
                ],
                'astuce' => 'Pas de code ? Touchez « Renvoyer le code » après une minute.',
            ],
            [
                'id' => 'suivre',
                'titre' => 'Suivre un tournoi et ses matchs',
                'pour' => 'spectateur',
                'demarrage' => true,
                'intro' => 'Chaque tournoi a son propre espace, avec des onglets en haut de l’écran.',
                'etapes' => [
                    ['Ouvrez le tournoi en cours', 'Depuis l’accueil du site ou le menu « Tournoi en cours ».'],
                    ['Onglet Matchs', 'Les matchs à venir et les résultats. Un match en direct apparaît tout en haut, avec le score qui se met à jour tout seul.'],
                    ['Onglet Classements', 'Le classement de chaque poule : points, buts marqués et encaissés.'],
                    ['Onglet Phase finale', 'Le tableau des quarts, demies et finale, rempli au fil des qualifications.'],
                    ['Touchez la cloche', 'Recevez une alerte sur votre téléphone pour les buts, les débuts et fins de match.'],
                ],
                'astuce' => 'Un match reporté affiche « Reporté » avec la nouvelle date et la raison.',
            ],
            [
                'id' => 'billets',
                'titre' => 'Acheter un billet',
                'pour' => 'spectateur',
                'demarrage' => true,
                'intro' => 'Quand des billets sont en vente, une icône de billet clignote dans le menu.',
                'etapes' => [
                    ['Ouvrez « Billetterie »', 'Choisissez l’offre (tribune, match, tout le tournoi) et le nombre de places.'],
                    ['Indiquez le nom de chaque personne', 'Chaque billet est nominatif : une personne, un QR code.'],
                    ...(\App\Services\SasPay::estConfigure() ? [
                        ['Payez en ligne', 'Wave, Orange Money, MTN MoMo, Moov Money ou carte bancaire, sur la page de paiement sécurisée.'],
                        ['Recevez vos billets', 'Dès le paiement confirmé, vos billets arrivent tout de suite par e-mail et dans « Mes billets ».'],
                    ] : [
                        ['Payez avec Wave', 'Le montant exact s’affiche. Payez, puis envoyez la capture de votre reçu.'],
                        ['Recevez vos billets', 'Dès que Mondialito confirme votre paiement, vos billets arrivent par e-mail et dans « Mes billets ».'],
                    ]),
                    ['Le jour du match', 'Montrez le QR code à l’entrée. Il ne sert qu’une fois.'],
                ],
                'astuce' => 'Vous pouvez transférer chaque QR code par WhatsApp à la personne concernée.',
            ],
            [
                'id' => 'votes',
                'titre' => 'Voter',
                'pour' => 'spectateur',
                'intro' => 'Meilleur joueur, plus beau but, équipe préférée : votre voix compte. Une icône clignote quand un vote est ouvert.',
                'etapes' => [
                    ['Ouvrez « Votes »', 'Dans le menu du site ou l’onglet Votes du tournoi.'],
                    ['Choisissez votre favori', 'Touchez la photo du joueur ou de l’équipe.'],
                    ['Validez', 'Vote gratuit : une voix par compte. Vote payant : choisissez le nombre de voix puis payez.'],
                ],
                'astuce' => 'Le classement des votes se met à jour au fil des voix.',
            ],
            [
                'id' => 'partager',
                'titre' => 'Partager un match ou une actualité',
                'pour' => 'tous',
                'intro' => 'Faites vivre votre tournoi sur WhatsApp, Facebook et ailleurs.',
                'etapes' => [
                    ['Touchez « Partager »', 'Sur la page d’un match, d’une actualité ou d’un tournoi. Le lien s’affiche avec une belle image aux couleurs Mondialito.'],
                    ['Touchez « Télécharger le visuel »', 'Vous obtenez une affiche prête à publier : équipes, date, heure, score.'],
                    ['Calendrier des poules', 'Sur la page Matchs, téléchargez le calendrier en image ou en PDF.'],
                ],
                'astuce' => 'L’image se met à jour toute seule quand le score ou la date changent.',
            ],
            [
                'id' => 'president',
                'titre' => 'Président : inscrire votre équipe',
                'pour' => 'president',
                'demarrage' => true,
                'intro' => 'Le président gère son équipe sur le site : inscription, joueurs, licences.',
                'etapes' => [
                    ['Demandez à devenir président', 'Dans « Mon espace », en bas de la page. Mondialito valide votre demande.'],
                    ['Inscrivez votre équipe', 'Quand les inscriptions sont ouvertes : nom de l’équipe, logo, puis frais d’inscription s’il y en a.'],
                    ['Attendez la validation', 'Votre équipe passe « approuvée » : elle apparaît dans le tournoi.'],
                ],
                'astuce' => 'Un logo net et carré rend votre équipe plus belle sur les affiches.',
            ],
            [
                'id' => 'effectif',
                'titre' => 'Président : joueurs et licences',
                'pour' => 'president',
                'demarrage' => true,
                'intro' => 'Chaque joueur doit avoir une licence pour jouer le tournoi.',
                'etapes' => [
                    ['Ajoutez vos joueurs', 'Mon espace > Mon équipe et licences : nom, prénom et photo de chaque joueur.'],
                    ['Utilisez vos licences offertes', 'Chaque équipe reçoit des licences gratuites. Attribuez-les à vos joueurs.'],
                    ['Achetez des licences en plus', 'Au-delà des licences offertes, achetez-en au même endroit, dans Mon équipe et licences.'],
                    ['Montrez la licence', 'Chaque licence a son QR code, à présenter à l’arbitre ou à l’organisation.'],
                ],
                'astuce' => 'Un joueur ne quitte l’effectif qu’avec l’accord de Mondialito Sports.',
            ],
            [
                'id' => 'tirage',
                'titre' => 'Président : tirage au sort et calendrier',
                'pour' => 'president',
                'intro' => 'Le tirage au sort est le grand rendez-vous avant le tournoi.',
                'etapes' => [
                    ['Notez la date', 'Elle est affichée en haut des pages du tournoi, avec un compte à rebours.'],
                    ['Recevez le rappel', 'Un e-mail vous rappelle le tirage la veille.'],
                    ['Recevez le calendrier', 'Après le tirage, le calendrier des poules vous arrive par e-mail, en PDF et en image, prêt à partager à vos joueurs.'],
                ],
                'astuce' => 'Les règles du tournoi sont résumées dans Mon espace : « L’essentiel du règlement ».',
            ],
            [
                'id' => 'espace',
                'titre' => 'Mon espace et sécurité',
                'pour' => 'tous',
                'intro' => 'Tout ce qui vous concerne, au même endroit.',
                'etapes' => [
                    ['Mon espace', 'Vos billets, vos paiements, vos votes et, pour les présidents, votre équipe.'],
                    ['Mon profil', 'Modifiez votre nom, votre e-mail ou votre photo.'],
                    ['Sécurité', 'Changez votre mot de passe. Ne le donnez jamais à personne, même à quelqu’un qui dit être de Mondialito.'],
                ],
                'astuce' => 'Mot de passe oublié ? Touchez « Mot de passe oublié » sur la page de connexion.',
            ],
            [
                'id' => 'aide',
                'titre' => 'Besoin d’aide ?',
                'pour' => 'tous',
                'intro' => 'L’équipe Mondialito Sports vous répond.',
                'etapes' => [
                    ['WhatsApp ou téléphone', 'Les numéros sont en bas de chaque page du site.'],
                    ['Page Contact', 'Écrivez-nous pour une question, une réclamation ou pour organiser un tournoi.'],
                ],
                'astuce' => null,
            ],
        ];
    }

    public static function pour(string $profil): array
    {
        return array_values(array_filter(self::chapitres(), fn ($c) => $profil === 'tous' || in_array($c['pour'], ['tous', $profil], true)));
    }

    /** Chapitres proposés juste après l'inscription, pour un profil. */
    public static function demarrage(string $profil): array
    {
        return array_values(array_filter(self::pour($profil), fn ($c) => ! empty($c['demarrage']) && $c['id'] !== 'compte'));
    }

    public static function empreinte(): string
    {
        return substr(md5(serialize(self::chapitres())), 0, 10);
    }
}
