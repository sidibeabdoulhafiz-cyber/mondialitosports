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

    public function getSubheading(): ?string
    {
        return 'Licences offertes à la création, puis payantes : le président paie depuis l’onglet Licences du tournoi, et le paiement se valide dans Paiements.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('generer')->label('Créer les licences offertes')->icon(Heroicon::OutlinedSparkles)
                ->modalDescription('Chaque équipe inscrite reçoit ses licences offertes (nombre réglé dans le tournoi), pour ses joueurs actifs sans licence. Les joueurs au-delà restent à payer par le président, depuis l’onglet Licences du tournoi.')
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
