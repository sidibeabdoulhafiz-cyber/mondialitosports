<?php

namespace App\Filament\Resources\Utilisateurs\Pages;

use App\Filament\Resources\Utilisateurs\UtilisateurResource;
use Filament\Resources\Pages\ViewRecord;

/** Fiche d'un utilisateur : toutes ses informations et leurs dates. */
class ViewUtilisateur extends ViewRecord
{
    protected static string $resource = UtilisateurResource::class;

    public function getTitle(): string
    {
        return $this->getRecord()->name;
    }

    protected function getHeaderActions(): array
    {
        return [UtilisateurResource::actionSupprimer()];
    }
}
