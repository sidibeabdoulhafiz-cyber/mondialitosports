<?php

namespace App\Support;

use App\Models\OffreBillet;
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
            'performer' => self::participants($tournoi),
            'offers' => self::offres($tournoi),
        ], fn ($v) => $v !== null && $v !== '' && $v !== []);
    }

    /**
     * « performer » (demandé par Google) : les équipes inscrites (approuvées) ; à défaut, l'organisateur, qui
     * présente le tournoi. Jamais d'équipe inventée.
     */
    public static function participants(Tournoi $tournoi): array
    {
        $equipes = $tournoi->equipes()->where('statut', 'approuve')->orderBy('nom')->limit(64)->pluck('nom');
        if ($equipes->isNotEmpty()) {
            return $equipes->map(fn ($nom) => ['@type' => 'SportsTeam', 'name' => $nom, 'sport' => 'Football'])->all();
        }

        return [['@type' => 'SportsOrganization', '@id' => rtrim(url('/'), '/').'/#organisation', 'name' => 'Mondialito Sports']];
    }

    /**
     * « offers » (demandé par Google) : les billets du tournoi en vente ; sinon l'entrée libre, déjà annoncée par
     * « isAccessibleForFree ».
     */
    public static function offres(Tournoi $tournoi): array
    {
        $billets = OffreBillet::where('tournoi_id', $tournoi->id)->enVente()->orderBy('prix')->get();
        if ($billets->isNotEmpty()) {
            return $billets->map(fn (OffreBillet $o) => [
                '@type' => 'Offer', 'name' => $o->libelle, 'price' => (int) $o->prix, 'priceCurrency' => 'XOF',
                'url' => route('billetterie.offre', $o),
                'availability' => $o->estEnVente() ? 'https://schema.org/InStock' : 'https://schema.org/SoldOut',
            ])->values()->all();
        }

        return [['@type' => 'Offer', 'name' => 'Entrée libre', 'price' => 0, 'priceCurrency' => 'XOF',
            'url' => route('tournois.show', $tournoi), 'availability' => 'https://schema.org/InStock']];
    }
}
