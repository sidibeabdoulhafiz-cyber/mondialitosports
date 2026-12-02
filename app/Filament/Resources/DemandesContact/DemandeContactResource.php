<?php

namespace App\Filament\Resources\DemandesContact;

use App\Filament\Resources\DemandesContact\Pages\ListDemandesContact;
use App\Filament\Resources\DemandesContact\Pages\ViewDemandeContact;
use App\Filament\Support\ColonnesDates;
use App\Models\DemandeContact;
use App\Models\User;
use App\Support\ChampsContact;
use BackedEnum;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

/** Demandes reçues par la page Contact (mission §10) : statut, assignation, notes internes, réponses, historique. */
class DemandeContactResource extends Resource
{
    protected static ?string $model = DemandeContact::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    protected static string|UnitEnum|null $navigationGroup = 'Communication';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Demandes de contact';

    protected static ?string $modelLabel = 'demande de contact';

    protected static ?string $pluralModelLabel = 'demandes de contact';

    protected static ?string $slug = 'demandes-contact';

    public static function canCreate(): bool
    {
        return false;   // une demande vient toujours du formulaire du site
    }

    public static function getNavigationBadge(): ?string
    {
        $n = rescue(fn () => DemandeContact::where('statut', 'nouvelle')->count(), 0, false);

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function couleurStatut(string $s): string
    {
        return ['nouvelle' => 'warning', 'en_cours' => 'info', 'en_attente' => 'gray', 'traitee' => 'success', 'archivee' => 'gray'][$s] ?? 'gray';
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make('Demande')->columnSpan(2)->columns(2)->schema([
                TextEntry::make('reference')->label('Référence')->copyable()->weight('bold')->fontFamily('mono'),
                TextEntry::make('type')->label('Formulaire')->formatStateUsing(fn ($state, DemandeContact $d) => $d->libelleType()),
                TextEntry::make('sujet')->label('Sujet')->placeholder('-')->columnSpanFull()->visible(fn (DemandeContact $d) => filled($d->sujet)),
                TextEntry::make('message')->label('Message')->columnSpanFull()->prose()->formatStateUsing(fn ($state) => nl2br(e($state)))->html(),
                TextEntry::make('details')->label('Réponses au formulaire')->columnSpanFull()->placeholder('-')
                    ->state(fn (DemandeContact $d) => collect($d->details ?? [])->map(fn ($v, $k) => ChampsContact::libelle($k).' : '.(is_array($v) ? implode(', ', $v) : $v))->values()->all())
                    ->listWithLineBreaks()->bulleted(),
            ]),
            Section::make('Demandeur')->columnSpan(1)->schema([
                TextEntry::make('nom')->weight('bold'),
                TextEntry::make('structure')->label('Structure')->placeholder('-'),
                TextEntry::make('email')->label('E-mail')->copyable(),
                TextEntry::make('telephone')->label('Téléphone')->placeholder('-')->copyable(),
                TextEntry::make('statut')->badge()->formatStateUsing(fn ($state, DemandeContact $d) => $d->libelleStatut())->color(fn ($state) => self::couleurStatut((string) $state)),
                TextEntry::make('assigne.name')->label('Suivie par')->placeholder('Personne'),
                TextEntry::make('created_at')->label('Reçue le')->dateTime('d/m/Y à H:i'),
            ]),
            Section::make('Historique')->columnSpanFull()->schema([
                ViewEntry::make('historique')->hiddenLabel()->view('filament.contact.historique'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('reference')->label('Référence')->fontFamily('mono')->searchable(),
                TextColumn::make('created_at')->label('Reçue')->since()->sortable()->tooltip(fn (DemandeContact $d) => $d->created_at->format('d/m/Y H:i')),
                TextColumn::make('type')->label('Formulaire')->formatStateUsing(fn ($state, DemandeContact $d) => $d->libelleType())->wrap(),
                TextColumn::make('nom')->label('Demandeur')->description(fn (DemandeContact $d) => $d->structure)->searchable(['nom', 'structure', 'email']),
                TextColumn::make('statut')->badge()->formatStateUsing(fn ($state, DemandeContact $d) => $d->libelleStatut())->color(fn ($state) => self::couleurStatut((string) $state)),
                TextColumn::make('assigne.name')->label('Suivie par')->placeholder('-'),
                ...ColonnesDates::make(avecCree: false),
            ])
            ->filters([
                SelectFilter::make('type')->label('Formulaire')->options(DemandeContact::TYPES),
                SelectFilter::make('statut')->options(DemandeContact::STATUTS),
                SelectFilter::make('assigne_a')->label('Suivie par')->options(fn () => User::where('role', 'admin')->orderBy('name')->pluck('name', 'id')),
            ])
            ->recordUrl(fn (DemandeContact $d) => self::getUrl('view', ['record' => $d]));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDemandesContact::route('/'),
            'view' => ViewDemandeContact::route('/{record}'),
        ];
    }
}
