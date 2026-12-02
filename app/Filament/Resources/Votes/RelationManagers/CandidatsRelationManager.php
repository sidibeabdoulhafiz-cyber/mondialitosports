<?php

namespace App\Filament\Resources\Votes\RelationManagers;

use App\Filament\Support\ChampImage;
use App\Filament\Support\ColonnesDates;
use App\Models\VoteCandidat;
use App\Models\VoteParticipation;
use App\Support\Avatar;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CandidatsRelationManager extends RelationManager
{
    /** Affiché tout de suite (le chargement différé restait bloqué sur « Chargement… »). */
    protected static bool $isLazy = false;

    protected static string $relationship = 'candidats';

    protected static ?string $title = 'Candidats et résultats';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('nom')->required()->maxLength(120),
            TextInput::make('precision')->label('Précision')->maxLength(120)->placeholder('Équipe, poste…'),
            ChampImage::carre('photo', 'votes'),
        ]);
    }

    public function table(Table $table): Table
    {
        $totaux = $this->getOwnerRecord()->totaux();
        $somme = max(1, array_sum($totaux));

        return $table
            ->reorderable('ordre')->defaultSort('ordre')
            ->columns([
                ImageColumn::make('photo')->disk('public')->circular()->defaultImageUrl(fn (VoteCandidat $c) => Avatar::url($c->nom)),
                TextColumn::make('nom')->weight('semibold')->description(fn (VoteCandidat $c) => $c->precision),
                TextColumn::make('voix')->label('Voix')->state(fn (VoteCandidat $c) => $totaux[$c->id] ?? 0)->alignCenter(),
                TextColumn::make('part')->label('Part')->state(fn (VoteCandidat $c) => round(100 * ($totaux[$c->id] ?? 0) / $somme).' %')->alignCenter(),
                ...ColonnesDates::make('Ajouté le'),
            ])
            ->headerActions([
                CreateAction::make()->label('Ajouter un candidat')
                    ->mutateDataUsing(fn (array $data) => $data + ['ordre' => (int) $this->getOwnerRecord()->candidats()->max('ordre') + 1]),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->visible(fn (VoteCandidat $c) => ! VoteParticipation::where('vote_candidat_id', $c->id)->exists()),
            ])
            ->emptyStateHeading('Aucun candidat')->emptyStateDescription('Ajoutez au moins deux candidats avant de publier.');
    }
}
