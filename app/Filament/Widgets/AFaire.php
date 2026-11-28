<?php

namespace App\Filament\Widgets;

use App\Enums\StatutPaiement;
use App\Filament\Resources\Equipes\EquipeResource;
use App\Filament\Resources\Fixtures\FixtureResource;
use App\Filament\Resources\Paiements\PaiementResource;
use App\Models\Equipe;
use App\Models\Fixture;
use App\Models\Paiement;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Ce qui attend l'administration aujourd'hui : chiffres réels, rien d'estimé. */
class AFaire extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '60s';

    protected function getStats(): array
    {
        $aVerifier = Paiement::where('statut', StatutPaiement::EnVerification)->count();
        $equipes = Equipe::where('statut', 'en_attente')->count();
        $direct = Fixture::where('statut', 'encours')->count();
        $aujourdhui = Fixture::whereDate('date_planifie', today())->count();
        $recette = (int) Paiement::where('statut', StatutPaiement::Valide)->whereMonth('verifie_at', now()->month)->whereYear('verifie_at', now()->year)->sum('montant_attendu');

        return [
            Stat::make('Justificatifs Wave à vérifier', $aVerifier)
                ->description($aVerifier ? 'À comparer avec Wave Business' : 'Rien en attente')
                ->icon(Heroicon::OutlinedBanknotes)->color($aVerifier ? 'warning' : 'success')
                ->url(PaiementResource::getUrl('index')),
            Stat::make('Inscriptions à valider', $equipes)
                ->description($equipes ? 'Équipes en attente' : 'Rien en attente')
                ->icon(Heroicon::OutlinedUserGroup)->color($equipes ? 'warning' : 'success')
                ->url(EquipeResource::getUrl('index', ['tab' => 'a_valider'])),
            Stat::make('Matchs aujourd’hui', $aujourdhui)
                ->description($direct ? $direct.' en direct' : 'Aucun en direct')
                ->icon(Heroicon::OutlinedCalendarDays)->color($direct ? 'danger' : 'gray')
                ->url(FixtureResource::getUrl('index')),
            Stat::make('Paiements validés ce mois', number_format($recette, 0, ',', ' ').' F')
                ->description('Wave, montants vérifiés')
                ->icon(Heroicon::OutlinedChartBar)->color('primary'),
        ];
    }
}
