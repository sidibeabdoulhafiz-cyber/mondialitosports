<?php

namespace App\Filament\Pages;

use App\Filament\Support\ChoixTournoi;
use App\Models\Classement;
use App\Models\Poule;
use App\Services\ClassementService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/** Classements des poules (calculés automatiquement à partir des matchs). */
class Classements extends Page
{
    use ChoixTournoi;

    protected string $view = 'filament.pages.classements';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedListBullet;

    protected static string|UnitEnum|null $navigationGroup = 'Compétition';

    protected static ?int $navigationSort = 6;

    protected static ?string $title = 'Classements';

    protected ?string $subheading = 'Mis à jour automatiquement à chaque score saisi. 3 points la victoire, 1 le nul.';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('recalculer')->label('Recalculer')->icon(Heroicon::OutlinedArrowPath)->color('gray')->disabled(fn () => ! $this->tournoiId)
                ->action(function () {
                    foreach (Poule::where('tournoi_id', $this->tournoiId)->get() as $p) {
                        (new ClassementService)->recalculer($p);
                    }
                    Notification::make()->success()->title('Classements recalculés.')->send();
                }),
        ];
    }

    protected function getViewData(): array
    {
        return [
            'classements' => $this->tournoiId
                ? Classement::where('tournoi_id', $this->tournoiId)->with(['equipe', 'poule'])->orderBy('poule_id')->orderBy('rang')->get()->groupBy(fn ($c) => $c->poule?->nom ?? '—')
                : collect(),
            'qualifies' => (int) ($this->tournoi()?->nbr_equipe_qualifie_poule ?? 2),
        ];
    }
}
