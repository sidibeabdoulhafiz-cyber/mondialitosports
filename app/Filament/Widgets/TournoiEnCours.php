<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Tournois\TournoiResource;
use App\Filament\Support\EtapesTournoi;
use App\Models\Tournoi;
use App\Support\TournoiCourant;
use Filament\Widgets\Widget;

/** Où en est le tournoi géré en ce moment (sinon le tournoi actif sur le site). */
class TournoiEnCours extends Widget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.tournoi-en-cours';

    protected function getViewData(): array
    {
        $t = TournoiCourant::tournoi() ?? Tournoi::actif();

        return [
            'tournoi' => $t,
            'etapes' => $t ? EtapesTournoi::pour($t) : [],
            'urlTournoi' => $t ? TournoiResource::getUrl('view', ['record' => $t]) : null,
            'urlNouveau' => TournoiResource::getUrl('create'),
        ];
    }
}
