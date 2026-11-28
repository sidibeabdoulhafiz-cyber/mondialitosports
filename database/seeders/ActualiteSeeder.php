<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Actualite;
use Illuminate\Support\Str;

class ActualiteSeeder extends Seeder
{
    public function run(): void
    {
        $actualites = [

            // =========================
            // FOOTBALL PETIT POTEAU
            // =========================

            [
                'user_id' => 1,
                'titre' => "Yopougon : l'AG de l'Union des Promoteurs du Football Petit Poteau fait le point sur la discipline",
                'slug' => Str::slug("AG Union Promoteurs Football Petit Poteau Yopougon"),
                'categorie' => "Football Petit Poteau",
                'image' => "actualites/ag-union-petit-poteau-yopougon.jpg",
                'contenu' => "L'Union Nationale des Promoteurs du Football Petit Poteau a tenu son Assemblée Générale à Yopougon. Présidée par M. FANE MOUSSA Cheick, cette rencontre a permis de dresser le bilan des activités et de définir de nouvelles orientations pour la structuration du football petit poteau en Côte d'Ivoire.",
                'est_publie' => true,
                'published_at' => now()->subDays(30),
            ],

            [
                'user_id' => 1,
                'titre' => "Le football petit poteau ivoirien en pleine structuration nationale",
                'slug' => Str::slug("football petit poteau cote d'ivoire structuration"),
                'categorie' => "Football Petit Poteau",
                'image' => "actualites/football-petit-poteau-ivoirien.jpg",
                'contenu' => "Le football petit poteau connaît une croissance importante en Côte d'Ivoire avec l'organisation de compétitions locales de plus en plus structurées et la mise en place d'une fédération nationale des promoteurs.",
                'est_publie' => true,
                'published_at' => now()->subDays(28),
            ],

            [
                'user_id' => 1,
                'titre' => "Yopougon confirme son statut de capitale du petit poteau",
                'slug' => Str::slug("yopougon capitale petit poteau"),
                'categorie' => "Football Petit Poteau",
                'image' => "actualites/yopougon-petit-poteau.jpg",
                'contenu' => "Avec plusieurs tournois organisés chaque année, Yopougon s'impose comme un centre majeur du football petit poteau en Côte d'Ivoire, attirant des équipes venues de plusieurs communes.",
                'est_publie' => true,
                'published_at' => now()->subDays(27),
            ],

            // =========================
            // CAN 2025
            // =========================

            [
                'user_id' => 1,
                'titre' => "CAN 2025 : les Éléphants de Côte d'Ivoire entrent en phase de préparation",
                'slug' => Str::slug("can 2025 elephats preparation"),
                'categorie' => "CAN 2025",
                'image' => "actualites/can-2025-elephants-preparation.jpg",
                'contenu' => "La sélection ivoirienne entame sa préparation pour la Coupe d'Afrique des Nations 2025 avec un programme intensif visant à renforcer la cohésion du groupe et améliorer les performances collectives.",
                'est_publie' => true,
                'published_at' => now()->subDays(25),
            ],

            [
                'user_id' => 1,
                'titre' => "CAN 2025 : les ambitions de la Côte d'Ivoire se précisent",
                'slug' => Str::slug("can 2025 ambitions cote d ivoire"),
                'categorie' => "CAN 2025",
                'image' => "actualites/can-2025-ambitions.jpg",
                'contenu' => "Tenant du titre, la Côte d'Ivoire affiche de grandes ambitions pour la CAN 2025 avec l'objectif de conserver son trophée face aux meilleures nations africaines.",
                'est_publie' => true,
                'published_at' => now()->subDays(24),
            ],

            // =========================
            // COUPE DU MONDE 2026
            // =========================

            [
                'user_id' => 1,
                'titre' => "Coupe du Monde 2026 : un format inédit à 48 équipes",
                'slug' => Str::slug("coupe du monde 2026 format 48 equipes"),
                'categorie' => "Coupe du Monde 2026",
                'image' => "actualites/coupe-monde-2026-format.jpg",
                'contenu' => "La FIFA introduit un nouveau format à 48 équipes pour la Coupe du Monde 2026, une première dans l'histoire de la compétition, augmentant ainsi le nombre de matchs et les opportunités pour les nations africaines.",
                'est_publie' => true,
                'published_at' => now()->subDays(20),
            ],

            [
                'user_id' => 1,
                'titre' => "Qualifications africaines : bataille intense pour le Mondial 2026",
                'slug' => Str::slug("qualifications africaines coupe du monde 2026"),
                'categorie' => "Coupe du Monde 2026",
                'image' => "actualites/qualifications-mondial-2026-afrique.jpg",
                'contenu' => "Les sélections africaines s'engagent dans des éliminatoires très disputées pour décrocher leur billet pour la Coupe du Monde 2026.",
                'est_publie' => true,
                'published_at' => now()->subDays(18),
            ],

            // =========================
            // MONDIALITO SPORTS
            // =========================

            [
                'user_id' => 1,
                'titre' => "Mondialito 9e édition : Toumodi s'apprête à vibrer le 11 juillet 2026",
                'slug' => Str::slug("mondialito 9e edition toumodi 2026"),
                'categorie' => "Mondialito",
                'image' => "actualites/mondialito-9e-edition-toumodi.jpg",
                'contenu' => "Le Mondialito Sports revient pour sa 9e édition à Toumodi le 11 juillet 2026. Les inscriptions sont officiellement ouvertes au tarif de 32 000 FCFA par équipe, promettant une compétition de haut niveau.",
                'est_publie' => true,
                'published_at' => now()->subDays(10),
            ],

            [
                'user_id' => 1,
                'titre' => "Mondialito : ouverture officielle des inscriptions pour la 9e édition",
                'slug' => Str::slug("mondialito ouverture inscriptions 2026"),
                'categorie' => "Mondialito",
                'image' => "actualites/mondialito-inscriptions-2026.jpg",
                'contenu' => "Les organisateurs du Mondialito annoncent l'ouverture des inscriptions pour la 9e édition avec un engouement déjà important des équipes locales et régionales.",
                'est_publie' => true,
                'published_at' => now()->subDays(9),
            ],

            [
                'user_id' => 1,
                'titre' => "Toumodi confirme son statut de capitale du Mondialito Sports",
                'slug' => Str::slug("toumodi capitale mondialito sports"),
                'categorie' => "Mondialito",
                'image' => "actualites/toumodi-mondialito.jpg",
                'contenu' => "La ville de Toumodi se prépare activement à accueillir des milliers de supporters pour la 9e édition du Mondialito Sports.",
                'est_publie' => true,
                'published_at' => now()->subDays(8),
            ],

            // =========================
            // MIX ACTUALITÉS SPORTIVES
            // =========================

            [
                'user_id' => 1,
                'titre' => "Le sport ivoirien entre modernisation et organisation structurée",
                'slug' => Str::slug("sport ivoirien modernisation organisation"),
                'categorie' => "Sport Ivoirien",
                'image' => "actualites/sport-ivoirien-modernisation.jpg",
                'contenu' => "Les disciplines sportives en Côte d'Ivoire évoluent vers une structuration plus professionnelle avec une meilleure organisation des compétitions locales.",
                'est_publie' => true,
                'published_at' => now()->subDays(6),
            ],

            [
                'user_id' => 1,
                'titre' => "Les compétitions locales renforcent la jeunesse ivoirienne",
                'slug' => Str::slug("competitions locales jeunesse ivoirienne"),
                'categorie' => "Sport Ivoirien",
                'image' => "actualites/competitions-jeunesse.jpg",
                'contenu' => "Les compétitions locales jouent un rôle clé dans l'encadrement et la formation des jeunes talents sportifs en Côte d'Ivoire.",
                'est_publie' => true,
                'published_at' => now()->subDays(5),
            ],

            [
                'user_id' => 1,
                'titre' => "Le football amateur ivoirien gagne en visibilité",
                'slug' => Str::slug("football amateur ivoirien visibilite"),
                'categorie' => "Football Ivoirien",
                'image' => "actualites/football-amateur-ivoirien.jpg",
                'contenu' => "Grâce aux initiatives locales et aux tournois communautaires, le football amateur ivoirien connaît une forte progression.",
                'est_publie' => true,
                'published_at' => now()->subDays(4),
            ],

            [
                'user_id' => 1,
                'titre' => "Yopougon, un pôle sportif incontournable à Abidjan",
                'slug' => Str::slug("yopougon pole sportif abidjan"),
                'categorie' => "Football Petit Poteau",
                'image' => "actualites/yopougon-pole-sportif.jpg",
                'contenu' => "Yopougon s'impose comme l'un des principaux pôles sportifs d'Abidjan avec une forte activité autour des compétitions locales.",
                'est_publie' => true,
                'published_at' => now()->subDays(3),
            ],

            [
                'user_id' => 1,
                'titre' => "Mondialito Sports : une référence émergente des tournois locaux",
                'slug' => Str::slug("mondialito sports reference tournois locaux"),
                'categorie' => "Mondialito",
                'image' => "actualites/mondialito-reference.jpg",
                'contenu' => "Le Mondialito Sports s'impose progressivement comme une référence dans l'organisation des tournois de football local en Côte d'Ivoire.",
                'est_publie' => true,
                'published_at' => now()->subDays(2),
            ],

            [
                'user_id' => 1,
                'titre' => "Vers une nouvelle ère du football communautaire en Côte d'Ivoire",
                'slug' => Str::slug("nouvelle ere football communautaire ci"),
                'categorie' => "Sport Ivoirien",
                'image' => "actualites/football-communautaire.jpg",
                'contenu' => "Le football communautaire prend une nouvelle dimension avec des organisations mieux structurées et une forte implication des promoteurs locaux.",
                'est_publie' => true,
                'published_at' => now()->subDay(),
            ],

        ];

        foreach ($actualites as $actualite) {
            Actualite::create($actualite);
        }
    }
}