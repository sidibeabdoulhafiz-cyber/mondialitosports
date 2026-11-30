<?php

namespace App\Filament\Resources\Fixtures\Pages;

use App\Filament\Resources\Fixtures\FixtureResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListFixtures extends ListRecords
{
    protected static string $resource = FixtureResource::class;

    protected ?string $subheading = 'Saisissez les scores au fil de la journée : le classement se met à jour tout seul.';

    protected function getHeaderActions(): array
    {
        $sansDate = fn () => \App\Models\Fixture::query()->when(\App\Support\TournoiCourant::id(), fn ($q, $id) => $q->where('tournoi_id', $id))
            ->whereNull('date_planifie')->whereIn('statut', ['planifie', 'reporte']);

        return [
            \Filament\Actions\Action::make('programmerSansDate')->label('Programmer les matchs sans date')->icon(\Filament\Support\Icons\Heroicon::OutlinedCalendarDays)
                ->modalDescription(fn () => $sansDate()->count().' match(s) sans date dans le tournoi choisi. Ils sont placés dans l’ordre des journées.')
                ->schema(FixtureResource::champsProgrammation())->modalSubmitActionLabel('Programmer')
                ->action(fn (array $data) => FixtureResource::programmer($sansDate()->get(), $data)),
            \Filament\Actions\Action::make('masquerSansDate')->label('Rendre privés les matchs sans date')->icon(\Filament\Support\Icons\Heroicon::OutlinedEyeSlash)->color('gray')
                ->requiresConfirmation()->modalDescription('Les matchs de poule sans date ni heure sont masqués du site jusqu’à leur programmation.')
                ->action(function () use ($sansDate) {
                    $n = $sansDate()->whereNotNull('poule_id')->update(['est_publie' => false]);
                    \Filament\Notifications\Notification::make()->success()->title($n.' match(s) rendu(s) privé(s).')->send();
                }),
            CreateAction::make()->label('Nouveau match'),
        ];
    }

    public function getTabs(): array
    {
        return [
            'tous' => Tab::make('Tous'),
            'encours' => Tab::make('En cours')->modifyQueryUsing(fn (Builder $query) => $query->where('statut', 'encours')),
            'a_jouer' => Tab::make('À jouer')->modifyQueryUsing(fn (Builder $query) => $query->where('statut', 'planifie')),
            'joues' => Tab::make('Joués')->modifyQueryUsing(fn (Builder $query) => $query->where('statut', 'termine')),
            'autres' => Tab::make('Reportés / annulés')->modifyQueryUsing(fn (Builder $query) => $query->whereIn('statut', ['reporte', 'annule'])),
        ];
    }
}
