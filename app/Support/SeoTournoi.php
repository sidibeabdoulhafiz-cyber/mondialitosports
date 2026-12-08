<?php

namespace App\Support;

use App\Models\Tournoi;

/** Données structurées schema.org « SportsEvent » d'un tournoi (affichage enrichi dans Google). */
class SeoTournoi
{
    public static function evenement(Tournoi $tournoi): array
    {
        $tournoi->loadMissing('ville');
        $lieu = $tournoi->ville?->nom ?: 'Toumodi';

        return array_filter([
            '@type' => 'SportsEvent',
            'name' => $tournoi->nom,
            'description' => $tournoi->description ?: 'Tournoi de football : calendrier, résultats, classements et phase finale.',
            'sport' => 'Football',
            'startDate' => $tournoi->date_debut?->toDateString(),
            'endDate' => $tournoi->date_fin?->toDateString(),
            'eventStatus' => 'https://schema.org/EventScheduled',
            'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
            'location' => ['@type' => 'Place', 'name' => $lieu, 'address' => ['@type' => 'PostalAddress', 'addressLocality' => $lieu, 'addressCountry' => 'CI']],
            'image' => [Seo::url($tournoi->photo_couverture ?: $tournoi->logo) ?? asset('images/partage-defaut.jpg')],
            'organizer' => ['@type' => 'SportsOrganization', '@id' => rtrim(url('/'), '/').'/#organisation', 'name' => 'Mondialito Sports', 'url' => url('/')],
            // Une édition du Mondialito se rattache à la série « Mondialito de Toumodi » (Seo::blocsJsonLd)
            'superEvent' => str_contains(mb_strtolower((string) $tournoi->nom), 'mondialito') ? ['@id' => rtrim(url('/'), '/').'/#mondialito-de-toumodi'] : null,
            'url' => route('tournois.show', $tournoi),
            'isAccessibleForFree' => true,
        ], fn ($v) => $v !== null && $v !== '');
    }
}
