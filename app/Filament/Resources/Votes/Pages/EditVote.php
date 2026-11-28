<?php

namespace App\Filament\Resources\Votes\Pages;

use App\Filament\Resources\Votes\VoteResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditVote extends EditRecord
{
    protected static string $resource = VoteResource::class;

    protected function getHeaderActions(): array
    {
        return [
            VoteResource::actionPublier()->record($this->getRecord()),
            VoteResource::actionPartager()->record($this->getRecord()),
            Action::make('site')->label('Voir sur le site')->icon(Heroicon::OutlinedArrowTopRightOnSquare)->color('gray')
                ->visible(fn () => $this->getRecord()->est_publie && $this->getRecord()->tournoi)
                ->url(fn () => route('tournois.votes', $this->getRecord()->tournoi))->openUrlInNewTab(),
        ];
    }
}
