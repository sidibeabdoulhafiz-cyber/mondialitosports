<?php

namespace App\Filament\Resources\OffresBillets\RelationManagers;

use App\Filament\Support\ColonnesDates;
use App\Models\CommandeBillet;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class CommandesRelationManager extends RelationManager
{
    /** Affiché tout de suite (le chargement différé restait bloqué sur « Chargement… »). */
    protected static bool $isLazy = false;

    protected static string $relationship = 'commandes';

    protected static ?string $title = 'Commandes';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('user')->withCount(['tickets as entres' => fn ($q) => $q->where('statut', 'utilise')]))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('titulaire')->label('Titulaire')->searchable(),
                TextColumn::make('user.name')->label('Client')->searchable()->description(fn (CommandeBillet $c) => $c->user?->email),
                TextColumn::make('quantite')->label('Billets')->alignCenter(),
                TextColumn::make('entres')->label('Entrés')->alignCenter(),
                TextColumn::make('montant')->numeric(thousandsSeparator: ' ')->suffix(' F')->alignEnd(),
                TextColumn::make('statut')->badge()
                    ->formatStateUsing(fn ($state) => ['payee' => 'Payée', 'en_attente' => 'En attente', 'annulee' => 'Annulée'][$state] ?? $state)
                    ->color(fn ($state) => ['payee' => 'success', 'en_attente' => 'warning', 'annulee' => 'gray'][$state] ?? 'gray'),
                TextColumn::make('created_at')->label('Le')->dateTime('d/m/Y H:i'),
                ...ColonnesDates::make(avecCree: false),
            ])
            ->recordActions([
                Action::make('annuler')->label('Annuler')->icon(Heroicon::OutlinedXMark)->color('danger')
                    ->visible(fn (CommandeBillet $c) => $c->statut !== 'annulee')
                    ->requiresConfirmation()
                    ->modalDescription('Les billets de cette commande ne passeront plus au contrôle et les places sont libérées. Un éventuel remboursement se fait hors du site.')
                    ->action(function (CommandeBillet $c) {
                        DB::transaction(function () use ($c) {
                            $c = CommandeBillet::lockForUpdate()->findOrFail($c->id);
                            $c->tickets()->where('statut', 'valide')->update(['statut' => 'annule']);
                            $c->forceFill(['statut' => 'annulee'])->save();
                        });
                        Notification::make()->title('Commande annulée.')->send();
                    }),
            ])
            ->emptyStateHeading('Aucune commande pour l’instant');
    }
}
