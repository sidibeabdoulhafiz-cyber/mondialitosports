<?php

namespace App\Filament\Resources\Equipes\Pages;

use App\Filament\Resources\Equipes\EquipeResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

/** Fiche équipe : identité, inscription, paiement et effectif (onglet Joueurs). */
class ViewEquipe extends ViewRecord
{
    protected static string $resource = EquipeResource::class;

    public function getTitle(): string
    {
        return $this->getRecord()->nom;
    }

    protected function getHeaderActions(): array
    {
        return [...array_map(fn ($a) => $a, EquipeResource::actionsDecision()), EditAction::make()->label('Modifier')];
    }
}
