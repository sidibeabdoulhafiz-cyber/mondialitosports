<?php

namespace App\Filament\Resources\Distinctions\Pages;

use App\Filament\Resources\Distinctions\DistinctionResource;
use App\Models\Tournoi;
use App\Services\PalmaresService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListDistinctions extends ListRecords
{
    protected static string $resource = DistinctionResource::class;

    public function getSubheading(): ?string
    {
        return 'Proposez le palmarès d’un tournoi à partir de ses résultats, complétez-le (meilleur joueur, gardien, fair-play…), puis validez chaque ligne. Le site n’affiche que les distinctions validées des éditions publiées dans l’historique.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('proposer')->label('Proposer depuis les résultats')->icon(Heroicon::OutlinedSparkles)->color('primary')
                ->schema([Select::make('tournoi')->label('Tournoi')->required()->options(fn () => Tournoi::orderByDesc('date_debut')->pluck('nom', 'id'))->searchable()])
                ->action(function (array $data) {
                    $n = app(PalmaresService::class)->proposer(Tournoi::findOrFail($data['tournoi']));
                    Notification::make()->success()->title($n ? $n.' distinction(s) proposée(s) : vérifiez puis validez.' : 'Rien de nouveau à proposer (aucun résultat final, ou déjà proposé).')->send();
                }),
            CreateAction::make()->label('Ajouter une distinction'),
        ];
    }
}
