<?php

namespace App\Filament\Resources\Tournois\Pages;

use App\Filament\Resources\Tournois\TournoiResource;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditTournoi extends EditRecord
{
    use \App\Filament\Concerns\ProposeAnnonce;

    protected static string $resource = TournoiResource::class;

    protected function getHeaderActions(): array
    {
        return [
            $this->actionAnnoncerChangement(),
            Action::make('listeEquipes')->label('Équipes inscrites (PDF)')->icon('heroicon-o-printer')->color('gray')
                ->url(fn () => route('admin.tournois.equipes.pdf', $this->record->id), shouldOpenInNewTab: true),
            Action::make('rappelTirage')->label('Envoyer le rappel du tirage')->icon('heroicon-o-envelope')->color('gray')
                ->visible(fn () => $this->record->tirageAVenir())
                ->requiresConfirmation()->modalHeading('Envoyer le rappel du tirage au sort')
                ->modalDescription(fn () => 'Un e-mail part tout de suite à chaque président d’équipe inscrite, avec la date, l’heure et le lieu du tirage.')
                ->modalSubmitActionLabel('Envoyer')
                ->action(function () {
                    $r = app(\App\Services\RappelTirage::class)->envoyer($this->record->fresh());
                    \Filament\Notifications\Notification::make()->{$r['envoyes'] ? 'success' : 'warning'}()
                        ->title($r['envoyes'] ? 'Rappel envoyé à '.$r['envoyes'].' président(s).' : 'Aucun président à prévenir pour ce tournoi.')->send();
                }),
            ViewAction::make()->label('Vue d’ensemble'),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (! empty($data['est_mondialito'])) {
            $data['organisateur'] = null;
        }

        return $data;
    }

    protected function getRedirectUrl(): ?string
    {
        return TournoiResource::getUrl('view', ['record' => $this->record]);
    }
}
