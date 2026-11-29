<?php

namespace App\Filament\Resources\Equipes\RelationManagers;

use App\Filament\Resources\Joueurs\JoueurResource;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class JoueursRelationManager extends RelationManager
{
    /** Affiché tout de suite (le chargement différé restait bloqué sur « Chargement… »). */
    protected static bool $isLazy = false;

    protected static string $relationship = 'joueurs';

    protected static ?string $title = 'Joueurs';

    protected static ?string $modelLabel = 'joueur';

    public function form(Schema $schema): Schema
    {
        return JoueurResource::form($schema, avecEquipe: false);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns(JoueurResource::colonnes(avecEquipe: false))
            ->defaultSort('dorsard')
            ->headerActions([CreateAction::make()->label('Ajouter un joueur')])
            ->recordActions([...\App\Filament\Resources\Joueurs\JoueurResource::actionsRetrait(), EditAction::make(), DeleteAction::make()]);
    }
}
