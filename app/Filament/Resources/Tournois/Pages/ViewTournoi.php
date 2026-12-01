<?php

namespace App\Filament\Resources\Tournois\Pages;

use App\Filament\Resources\Tournois\TournoiResource;
use App\Support\TournoiCourant;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/** Vue d'ensemble d'un tournoi : étapes, chiffres, équipes et matchs (onglets en bas). */
class ViewTournoi extends ViewRecord
{
    protected static string $resource = TournoiResource::class;

    public function getTitle(): string
    {
        return $this->getRecord()->nom;
    }

    public function mount(int|string $record): void
    {
        parent::mount($record);
        TournoiCourant::definir($this->record->id);   // les autres pages s'ouvrent sur ce tournoi
    }

    public function getSubheading(): string|Htmlable|null
    {
        $t = $this->record;

        return $t->statut->label().' · '.$t->date_debut?->translatedFormat('j M').' → '.$t->date_fin?->translatedFormat('j M Y').' · '.($t->ville?->nom ?? '-')
            .' · Géré par Mondialito Sports, appartient à '.($t->est_mondialito ? 'Mondialito Sports' : ($t->organisateur ?: '-'));
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()->label('Modifier'),
            \Filament\Actions\Action::make('listeEquipes')->label('Équipes inscrites (PDF)')->icon(Heroicon::OutlinedPrinter)->color('gray')
                ->url(fn () => route('admin.tournois.equipes.pdf', $this->record->id), shouldOpenInNewTab: true),
            ActionGroup::make(TournoiResource::actionsStatut())->label('Statut et actions')->icon(Heroicon::OutlinedEllipsisVertical)->button()->color('gray'),
        ];
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema->components([
            View::make('filament.tournois.etapes')->columnSpanFull(),
        ]);
    }

    public function getContentTabLabel(): ?string
    {
        return 'Vue d’ensemble';
    }
}
