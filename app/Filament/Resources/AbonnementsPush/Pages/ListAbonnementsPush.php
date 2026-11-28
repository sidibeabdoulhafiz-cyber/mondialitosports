<?php

namespace App\Filament\Resources\AbonnementsPush\Pages;

use App\Filament\Resources\AbonnementsPush\AbonnementPushResource;
use App\Models\AbonnementPush;
use Filament\Resources\Pages\ListRecords;

class ListAbonnementsPush extends ListRecords
{
    protected static string $resource = AbonnementPushResource::class;

    public function getSubheading(): ?string
    {
        return collect(AbonnementPush::THEMES)
            ->map(fn ($libelle, $cle) => $libelle.' : '.AbonnementPush::surTheme($cle)->count())
            ->implode(' · ');
    }
}
