<?php

namespace App\Filament\Resources\Paiements;

use App\Enums\StatutPaiement;
use App\Filament\Resources\Paiements\Pages\ListPaiements;
use App\Filament\Resources\Paiements\Pages\ViewPaiement;
use App\Filament\Support\ColonnesDates;
use App\Filament\Support\FiltrePeriode;
use App\Models\Paiement;
use App\Services\PaiementService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;
use UnitEnum;

/** Justificatifs Wave : comparer avec Wave Business, puis valider ou refuser (avec motif). */
class PaiementResource extends Resource
{
    protected static ?string $model = Paiement::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = 'Ventes et licences';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'paiement';

    protected static ?string $pluralModelLabel = 'paiements';

    protected static ?string $recordRouteKeyName = 'reference';

    public static function canCreate(): bool
    {
        return false;   // un paiement naît toujours d'une inscription, d'un billet ou d'un vote
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make('Paiement')->columnSpan(2)->columns(2)->schema([
                TextEntry::make('reference')->label('Référence')->copyable()->weight('bold'),
                TextEntry::make('statut')->badge(),
                TextEntry::make('payable')->label('Pour')->state(fn (Paiement $p) => $p->libelle())->columnSpanFull(),
                TextEntry::make('montant_attendu')->label('Montant attendu')->numeric(thousandsSeparator: ' ')->suffix(' F CFA')->weight('bold'),
                TextEntry::make('montant_declare')->label('Montant déclaré')->numeric(thousandsSeparator: ' ')->suffix(' F CFA')->placeholder('-')
                    ->color(fn (Paiement $p) => $p->montant_declare !== null && (int) $p->montant_declare !== (int) $p->montant_attendu ? 'danger' : null),
                TextEntry::make('transaction_id')->label('N° de transaction Wave')->copyable()->placeholder('-')->fontFamily('mono'),
                TextEntry::make('telephone')->label('Numéro sur le reçu')->placeholder('-'),
                TextEntry::make('paye_at')->label('Payé le (selon le reçu)')->dateTime('d/m/Y H:i')->placeholder('-'),
                TextEntry::make('lecture')->label('Lecture de la capture')
                    ->state(function (Paiement $p) {
                        $l = $p->lecture_auto;
                        if (! $l) {
                            return null;
                        }
                        $noms = fn (array $c) => implode(', ', array_map(fn ($k) => mb_strtolower(Paiement::CHAMPS_RECU[$k] ?? $k), $c));

                        $texte = empty($l['manuels'])
                            ? 'Tout a été lu sur la capture.'
                            : 'Saisi à la main par le client : '.$noms($l['manuels']).'. À comparer attentivement avec la capture.';

                        return $texte.(empty($l['alertes']) ? '' : ' À vérifier : '.implode(' ', $l['alertes']));
                    })
                    ->color(fn (Paiement $p) => ! empty($p->lecture_auto['manuels']) || ! empty($p->lecture_auto['alertes']) ? 'warning' : 'success')
                    ->placeholder('-')->columnSpanFull(),
                TextEntry::make('texte_lu')->label('Texte lu sur la capture')->state(fn (Paiement $p) => $p->lecture_auto['texte'] ?? null)
                    ->placeholder('-')->columnSpanFull()->extraAttributes(['class' => 'whitespace-pre-line text-xs']),
                TextEntry::make('user.name')->label('Client')->placeholder('-'),
                TextEntry::make('user.email')->label('E-mail')->placeholder('-')->copyable(),
                TextEntry::make('soumis_at')->label('Justificatif envoyé le')->dateTime('d/m/Y H:i')->placeholder('-'),
                TextEntry::make('soumis_ip')->label('Adresse IP de l’envoi')->placeholder('-'),
                TextEntry::make('verifie_at')->label('Vérifié le')->dateTime('d/m/Y H:i')->placeholder('-'),
                TextEntry::make('verificateur.name')->label('Vérifié par')->placeholder('-'),
                TextEntry::make('motif_refus')->label('Motif du refus')->placeholder('-')->visible(fn (Paiement $p) => filled($p->motif_refus)),
            ]),
            Section::make('Capture d’écran')->columnSpan(1)->schema([
                ImageEntry::make('capture')->hiddenLabel()->state(fn (Paiement $p) => $p->capture_path ? route('admin.paiements.capture', $p) : null)
                    ->url(fn (Paiement $p) => $p->capture_path ? route('admin.paiements.capture', $p) : null, shouldOpenInNewTab: true)
                    ->imageHeight(420)->placeholder('Pas encore de justificatif.'),
            ]),
        ]);
    }

    public static function actionsVerification(): array
    {
        return [
            Action::make('valider')->label('Valider')->icon(Heroicon::OutlinedCheckBadge)->color('success')->button()
                ->visible(fn (Paiement $p) => $p->statut === StatutPaiement::EnVerification)
                ->requiresConfirmation()->modalHeading(fn (Paiement $p) => 'Valider '.$p->reference.' ?')
                ->modalDescription(fn (Paiement $p) => 'Vérifiez d’abord dans Wave Business qu’un paiement de '.number_format((int) $p->montant_attendu, 0, ',', ' ').' F CFA avec le n° '.$p->transaction_id.' a bien été reçu.')
                ->action(function (Paiement $p) {
                    app(PaiementService::class)->valider($p, auth()->user());
                    Notification::make()->success()->title('Paiement '.$p->reference.' validé.')->body('Le client est prévenu par e-mail.')->send();
                }),
            Action::make('refuser')->label('Refuser')->icon(Heroicon::OutlinedXCircle)->color('danger')
                ->visible(fn (Paiement $p) => $p->statut === StatutPaiement::EnVerification)
                ->schema([Textarea::make('motif')->label('Motif (envoyé au client)')->required()->minLength(5)->rows(3)
                    ->placeholder('Ex. : aucun paiement de ce montant reçu avec ce numéro de transaction.')])
                ->action(function (Paiement $p, array $data) {
                    try {
                        app(PaiementService::class)->refuser($p, auth()->user(), $data['motif']);
                    } catch (ValidationException $e) {
                        Notification::make()->danger()->title(collect($e->errors())->flatten()->first())->send();

                        return;
                    }
                    Notification::make()->warning()->title('Justificatif refusé.')->body('Le client peut en renvoyer un.')->send();
                }),
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['user', 'payable']))
            ->defaultSort(fn (Builder $query) => $query->orderByRaw("case statut when 'en_verification' then 0 when 'en_attente' then 1 else 2 end")->orderByDesc('soumis_at')->orderByDesc('id'))
            ->columns([
                TextColumn::make('reference')->label('Référence')->searchable()->fontFamily('mono')->weight('semibold'),
                TextColumn::make('payable')->label('Pour')->state(fn (Paiement $p) => $p->libelle())->wrap()
                    ->description(fn (Paiement $p) => Paiement::OBJETS[$p->objet] ?? $p->objet),
                TextColumn::make('user.name')->label('Client')->searchable(),
                TextColumn::make('montant_attendu')->label('Montant')->numeric(thousandsSeparator: ' ')->suffix(' F')->alignEnd(),
                TextColumn::make('transaction_id')->label('Transaction')->fontFamily('mono')->placeholder('-')->searchable()->toggleable(),
                TextColumn::make('soumis_at')->label('Envoyé le')->dateTime('d/m/Y H:i')->placeholder('-')->sortable()
                    ->description(fn (Paiement $p) => $p->soumis_at?->diffForHumans()),
                TextColumn::make('statut')->badge(),
                TextColumn::make('paye_at')->label('Payé le')->dateTime('d/m/Y H:i')->placeholder('-')->sortable(),
                TextColumn::make('verifie_at')->label('Vérifié le')->dateTime('d/m/Y H:i')->placeholder('-')->sortable()->toggleable(isToggledHiddenByDefault: true),
                ...ColonnesDates::make('Créé le', creeVisible: false),
            ])
            ->filters([
                SelectFilter::make('objet')->options(Paiement::OBJETS),
                SelectFilter::make('statut')->options(StatutPaiement::class),
                FiltrePeriode::make(),
            ])
            ->recordActions(static::actionsVerification())
            ->poll('60s')
            ->emptyStateHeading('Aucun paiement');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPaiements::route('/'),
            'view' => ViewPaiement::route('/{record}'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        $n = Paiement::where('statut', StatutPaiement::EnVerification)->count();

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Justificatifs à vérifier';
    }
}
