<?php

namespace App\Filament\Resources\Licences\Pages;

use App\Filament\Resources\Licences\LicenceResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditLicence extends EditRecord
{
    protected static string $resource = LicenceResource::class;

    public function getTitle(): string
    {
        $j = $this->getRecord()->joueur;

        return 'Licence de '.trim(($j?->prenom ?? '').' '.($j?->nom ?? ''));
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('voir')->label('Voir la licence')->icon(Heroicon::OutlinedArrowTopRightOnSquare)->color('gray')
                ->url(fn () => route('licences.show', $this->getRecord()->numero_licence))->openUrlInNewTab(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
