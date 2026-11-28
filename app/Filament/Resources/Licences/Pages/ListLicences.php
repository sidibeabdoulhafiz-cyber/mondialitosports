<?php

namespace App\Filament\Resources\Licences\Pages;

use App\Filament\Resources\Licences\LicenceResource;
use App\Models\Licence;
use App\Models\Tournoi;
use App\Support\TournoiCourant;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListLicences extends ListRecords
{
    protected static string $resource = LicenceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('generer')->label('Créer les licences')->icon(Heroicon::OutlinedSparkles)
                ->modalDescription('Crée la licence de chaque joueur actif des équipes inscrites qui n’en a pas encore. Les licences existantes ne changent pas.')
                ->schema([Select::make('tournoi')->label('Tournoi')->required()->native(false)
                    ->options(fn () => Tournoi::orderByDesc('date_debut')->pluck('nom', 'id'))
                    ->default(fn () => TournoiCourant::id())])
                ->modalSubmitActionLabel('Créer')
                ->action(function (array $data) {
                    $n = Licence::genererPourTournoi(Tournoi::findOrFail($data['tournoi']));
                    $n
                        ? Notification::make()->success()->title($n.' licence'.($n > 1 ? 's créées' : ' créée').'.')->send()
                        : Notification::make()->warning()->title('Tous les joueurs des équipes inscrites ont déjà leur licence.')->send();
                }),
        ];
    }
}
