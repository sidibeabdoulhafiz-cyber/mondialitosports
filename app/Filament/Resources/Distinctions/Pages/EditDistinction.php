<?php

namespace App\Filament\Resources\Distinctions\Pages;

use App\Filament\Resources\Distinctions\DistinctionResource;
use Filament\Resources\Pages\EditRecord;

class EditDistinction extends EditRecord
{
    protected static string $resource = DistinctionResource::class;

    /** Une distinction modifiée repasse « à valider ». */
    protected function afterSave(): void
    {
        if ($this->record->wasChanged(['type', 'libelle', 'equipe_id', 'joueur_id', 'valeur', 'tournoi_id'])) {
            $this->record->forceFill(['statut' => 'proposee', 'valide_par' => null, 'valide_at' => null])->save();
        }
    }

    protected function getRedirectUrl(): string
    {
        return DistinctionResource::getUrl('index');
    }
}
