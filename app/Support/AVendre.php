<?php

namespace App\Support;

use App\Models\OffreBillet;
use App\Models\Tournoi;
use App\Models\Vote;

/** Ce qui rapporte : billets en vente et votes ouverts, pour les mettre en avant (icônes qui clignotent). */
class AVendre
{
    /** Offres en vente dans la billetterie d'un tournoi : les siennes, plus les exceptions des autres tournois. */
    public static function offres(Tournoi $t)
    {
        return OffreBillet::enVente()
            ->where(fn ($q) => $q->where('tournoi_id', $t->id)->orWhere('visible_autres_tournois', true))
            ->with(['tournoi', 'fixture.equipeDomicile', 'fixture.equipeExterieur'])->orderBy('vente_fin_at')->get()->filter->estEnVente()->values();
    }

    public static function billets(?Tournoi $t): bool
    {
        return $t !== null && static::offres($t)->where('tournoi_id', $t->id)->isNotEmpty();
    }

    public static function votes(?Tournoi $t): bool
    {
        return $t !== null && Vote::publies()->where('tournoi_id', $t->id)->get()->contains->estOuvert();
    }
}
