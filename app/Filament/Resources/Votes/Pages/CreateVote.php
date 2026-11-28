<?php

namespace App\Filament\Resources\Votes\Pages;

use App\Filament\Resources\Votes\VoteResource;
use Filament\Resources\Pages\CreateRecord;

class CreateVote extends CreateRecord
{
    protected static string $resource = VoteResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['slug'] = VoteResource::nouveauSlug($data['titre']);
        $data['est_publie'] = false;

        return $data;
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Vote créé (non publié). Ajoutez les candidats puis publiez-le.';
    }
}
