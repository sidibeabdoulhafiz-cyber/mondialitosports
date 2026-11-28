<?php

namespace App\Filament\Resources\Paiements\Pages;

use App\Filament\Resources\Paiements\PaiementResource;
use App\Support\Wave;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListPaiements extends ListRecords
{
    protected static string $resource = PaiementResource::class;

    public function getSubheading(): ?string
    {
        return Wave::estConfigure()
            ? 'Comparez chaque justificatif avec votre application Wave Business avant de valider.'
            : 'Attention : le lien de paiement Wave n’est pas encore réglé (Réglages → Paramètres). Les clients ne peuvent pas payer.';
    }

    public function getTabs(): array
    {
        return [
            'a_verifier' => Tab::make('À vérifier')->modifyQueryUsing(fn (Builder $query) => $query->where('statut', 'en_verification')),
            'en_attente' => Tab::make('En attente du client')->modifyQueryUsing(fn (Builder $query) => $query->where('statut', 'en_attente')),
            'valides' => Tab::make('Validés')->modifyQueryUsing(fn (Builder $query) => $query->where('statut', 'valide')),
            'refuses' => Tab::make('Refusés / annulés')->modifyQueryUsing(fn (Builder $query) => $query->whereIn('statut', ['refuse', 'annule'])),
            'tous' => Tab::make('Tous'),
        ];
    }
}
