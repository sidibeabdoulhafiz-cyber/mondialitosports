<?php

namespace App\Filament\Resources\EmailsJournal;

use App\Filament\Support\ColonnesDates;
use App\Models\EmailJournal;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Journal des e-mails (mission §11) : ce que le site a remis au service d'envoi (Brevo…) et les échecs avec leur erreur.
 * « Remis » ne veut pas dire « lu » : la délivrance finale se suit dans le tableau de bord Brevo.
 */
class EmailJournalResource extends Resource
{
    protected static ?string $model = EmailJournal::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static string|UnitEnum|null $navigationGroup = 'Communication';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Journal des e-mails';

    protected static ?string $modelLabel = 'e-mail';

    protected static ?string $pluralModelLabel = 'journal des e-mails';

    protected static ?string $slug = 'journal-emails';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Date')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('statut')->badge()->formatStateUsing(fn ($s) => ['envoye' => 'Remis au service d’envoi', 'non_envoye' => 'Pas envoyé (fichier)'][$s] ?? 'Échec')
                    ->color(fn ($s) => $s === 'envoye' ? 'success' : 'danger'),
                TextColumn::make('moyen')->label('Par')->badge()->color('gray')->placeholder('-')
                    ->formatStateUsing(fn ($s) => \App\Support\DiagnosticEmails::LIBELLES[$s] ?? ($s === 'log' ? 'Fichier (log)' : $s)),
                TextColumn::make('destinataire')->searchable(),
                TextColumn::make('sujet')->searchable()->wrap()->limit(80),
                TextColumn::make('modele')->label('Type')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('erreur')->wrap()->limit(160)->placeholder('-')->color('danger'),
                ...ColonnesDates::make(avecCree: false),
            ])
            ->filters([SelectFilter::make('statut')->options(['envoye' => 'Remis', 'echec' => 'Échec', 'non_envoye' => 'Pas envoyé (fichier)'])])
            ->recordActions([])->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListEmailsJournal::route('/')];
    }
}
