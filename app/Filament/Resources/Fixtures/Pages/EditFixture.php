<?php

namespace App\Filament\Resources\Fixtures\Pages;

use App\Filament\Resources\Fixtures\FixtureResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditFixture extends EditRecord
{
    use \App\Filament\Concerns\ProposeAnnonce;

    protected static string $resource = FixtureResource::class;

    protected function getHeaderActions(): array
    {
        return [$this->actionAnnoncerChangement(), Action::make('feuille')->label('Feuille de match')->icon(Heroicon::OutlinedPencilSquare)
            ->url(fn () => FixtureResource::getUrl('feuille', ['record' => $this->record]))];
    }
}
