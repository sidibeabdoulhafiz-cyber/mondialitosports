<?php

namespace App\Support;

/**
 * Pages de services (une adresse par métier, comme les pages de CotaTrans) :
 * chacune a son titre, sa description, un texte détaillé et une FAQ, pour que Google
 * les montre sous le résultat principal du site.
 */
final class PagesServices
{
    public const PAGES = [
        'organisation-de-tournois' => [
            'titre' => 'Organisation de tournois de football en Côte d’Ivoire',
            'onglet' => 'Organisation de tournois de football · Mondialito Sports',
            'court' => 'Organisation de tournois',
            'description' => 'Mondialito Sports organise votre tournoi de football : inscriptions et paiements en ligne, poules, calendrier, feuilles de match, résultats en direct et billetterie.',
            'intro' => 'Club, mairie, association ou entreprise : nous montons votre compétition de A à Z, ou seulement la partie dont vous avez besoin. C’est l’outil qui fait tourner le Mondialito de Toumodi, mis au service de votre tournoi.',
            'demande' => 'organisation',
            'bouton' => 'Organiser mon tournoi',
            'sections' => [
                ['Inscriptions et paiements en ligne', 'Les équipes s’inscrivent sur le site, payent leur engagement en ligne et déposent leur effectif. Les licences des joueurs sont vérifiées avant le premier match, et chaque président suit son dossier depuis son espace.'],
                ['Poules, calendrier et phase finale', 'Tirage des poules, calendrier des matchs, classements calculés automatiquement et tableau final : le public suit la compétition en temps réel sur une page dédiée au tournoi.'],
                ['Feuilles de match et documents', 'Feuilles de match, fiches à cocher pour les buteurs et les cartons, calendrier imprimable et règlement en PDF : tous les documents sont prêts le jour du match.'],
                ['Billetterie et entrée au stade', 'Billets vendus en ligne et contrôlés à l’entrée par QR code. Les spectateurs gardent leurs billets dans leur espace.'],
                ['Communication et visuels', 'Affiches des matchs, résumés et visuels de résultats générés pour les réseaux sociaux, articles et alertes pour les supporters.'],
                ['Arbitrage et encadrement', 'Nous pouvons aussi vous aider à réunir les arbitres et l’encadrement du tournoi.'],
            ],
            'faq' => [
                ['Quels tournois organisez-vous ?', 'Nos propres compétitions, comme le Mondialito de Toumodi, le KO Mondialito et la Veteran Ligue, et les tournois de clubs, d’associations, de mairies ou d’entreprises qui nous confient leur organisation.'],
                ['Peut-on ne prendre qu’une partie du service ?', 'Oui. Vous choisissez dans le formulaire de contact ce dont vous avez besoin : organisation complète, inscriptions en ligne, billetterie, communication, documents ou arbitrage.'],
                ['Comment les équipes s’inscrivent-elles ?', 'Le président crée un compte, inscrit son équipe sur la page du tournoi, paie l’engagement en ligne et ajoute ses joueurs. L’organisation valide ensuite l’inscription.'],
                ['Le public peut-il suivre les matchs en direct ?', 'Oui. Chaque tournoi a sa page avec le calendrier, les scores en direct, les classements, la phase finale et les statistiques des joueurs.'],
            ],
        ],
        'couverture-mediatique' => [
            'titre' => 'Couverture médiatique de vos événements sportifs',
            'onglet' => 'Couverture médiatique d’événements sportifs · Mondialito Sports',
            'court' => 'Couverture médiatique',
            'description' => 'Mondialito Sports couvre vos compétitions : articles, photos, vidéos, interviews et résultats publiés sur le site et les réseaux sociaux, en Côte d’Ivoire.',
            'intro' => 'Un tournoi, un gala, une compétition de club : nous sommes sur place pour raconter l’événement, avant, pendant et après, et le faire connaître au-delà du stade.',
            'demande' => 'communication',
            'bouton' => 'Faire couvrir mon événement',
            'sections' => [
                ['Articles et résultats', 'Annonce de l’événement, compte rendu des matchs, résultats et classements publiés dans nos actualités, avec des alertes envoyées aux abonnés.'],
                ['Photos et vidéos', 'Reportages photo, vidéos des temps forts et contenus courts pensés pour les réseaux sociaux.'],
                ['Interviews et portraits', 'Nous donnons la parole aux joueurs, aux entraîneurs, aux organisateurs et aux partenaires, et mettons en valeur les parcours.'],
                ['Production audiovisuelle', 'Émissions, reportages et contenus sportifs pour le web, réalisés avec vous selon votre événement.'],
                ['Toutes les disciplines', 'Football, basketball, handball, athlétisme, sports de combat : grandes compétitions, tournois de quartier et sport féminin ont leur place.'],
            ],
            'faq' => [
                ['Quels événements couvrez-vous ?', 'Les compétitions organisées par les clubs, associations, écoles, mairies et promoteurs, quelle que soit la discipline, en Côte d’Ivoire et en particulier dans la région du Bélier.'],
                ['Où la couverture est-elle publiée ?', 'Sur mondialitosports.com, dans la rubrique Actualités, et sur nos réseaux sociaux.'],
                ['Comment demander une couverture ?', 'Remplissez le formulaire de contact en choisissant « Communication et média ». Chaque demande reçoit une référence et une réponse sous 48 heures.'],
            ],
        ],
        'partenariat-sponsoring' => [
            'titre' => 'Partenariat, sponsoring et publicité sportive',
            'onglet' => 'Partenariat et sponsoring sportif · Mondialito Sports',
            'court' => 'Partenariat et sponsoring',
            'description' => 'Associez votre marque au sport avec Mondialito Sports : sponsoring de tournois, publicité sur le site, visibilité auprès des supporters en Côte d’Ivoire.',
            'intro' => 'Nous mettons en relation les entreprises et les acteurs du sport : votre marque gagne en visibilité, et les compétitions trouvent les moyens de grandir.',
            'demande' => 'communication',
            'bouton' => 'Devenir partenaire',
            'sections' => [
                ['Sponsoring de tournoi', 'Parrainez une compétition comme le Mondialito de Toumodi : votre nom sur la page du tournoi, les affiches, les visuels de matchs et les annonces.'],
                ['Publicité sur le site', 'Mettez en avant votre marque auprès des lecteurs de nos actualités et des supporters qui suivent les matchs en direct.'],
                ['Promotion des clubs et des sportifs', 'Nous faisons connaître les clubs, les sportifs et les sportives auprès du public et des partenaires.'],
                ['Votes et distinctions', 'Associez votre marque aux votes du public et aux distinctions de fin de tournoi.'],
            ],
            'faq' => [
                ['Qui peut devenir partenaire ?', 'Toute entreprise, marque ou institution qui souhaite soutenir le sport et gagner en visibilité auprès des supporters.'],
                ['Peut-on sponsoriser un seul tournoi ?', 'Oui. Le partenariat peut porter sur une compétition précise, une saison ou une rubrique du site.'],
                ['Comment nous contacter ?', 'Remplissez le formulaire de contact en choisissant « Communication et média » et précisez votre projet. Nous revenons vers vous sous 48 heures.'],
            ],
        ],
    ];

    public static function existe(string $slug): bool
    {
        return isset(self::PAGES[$slug]);
    }
}
