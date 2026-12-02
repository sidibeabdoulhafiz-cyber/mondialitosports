<?php

namespace App\Filament\Resources\NotificationsPush;

use App\Filament\Resources\NotificationsPush\Pages\CreateNotificationPush;
use App\Filament\Resources\NotificationsPush\Pages\ListNotificationsPush;
use App\Filament\Resources\NotificationsPush\Pages\ViewNotificationPush;
use App\Filament\Support\ChampImage;
use App\Filament\Support\ColonnesDates;
use App\Models\AbonnementPush;
use App\Models\NotificationPush;
use App\Models\Tournoi;
use App\Models\User;
use App\Services\Push\Notificateur;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

/** Notifications : composer un envoi (individuel ou collectif) et consulter l'historique. */
class NotificationPushResource extends Resource
{
    protected static ?string $model = NotificationPush::class;

    protected static ?string $slug = 'notifications';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBellAlert;

    protected static string|UnitEnum|null $navigationGroup = 'Notifications';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Envois et historique';

    protected static ?string $modelLabel = 'notification';

    public static function canEdit($record): bool
    {
        return false;   // une notification envoyée ne se modifie pas : on en renvoie une nouvelle
    }

    public static function couleurStatut(string $statut): string
    {
        return ['envoyee' => 'success', 'partielle' => 'warning', 'echec' => 'danger', 'en_attente' => 'info'][$statut] ?? 'gray';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make('Message')->columnSpan(2)->schema([
                TextInput::make('titre')->required()->maxLength(60)->live(debounce: 400)
                    ->helperText('Court : il s’affiche en gras (60 caractères au plus).'),
                Textarea::make('corps')->label('Texte')->required()->maxLength(180)->rows(3)->live(debounce: 400)
                    ->helperText('Une ou deux phrases (180 caractères au plus).'),
                TextInput::make('url')->label('Page ouverte au clic')->maxLength(500)->placeholder(url('/'))
                    ->rule(fn () => function ($attr, $value, $fail) {
                        if (filled($value) && ! str_starts_with($value, '/') && ! str_starts_with($value, url('/'))) {
                            $fail('Indiquez une page du site (ex. /actualites ou '.url('/actualites').').');
                        }
                    })
                    ->dehydrateStateUsing(fn ($state) => filled($state) && str_starts_with($state, '/') ? url($state) : $state)
                    ->helperText('Vide = page d’accueil.'),
                ChampImage::paysage('image', 'notifications')->label('Grande image (facultatif, affichée sur Android et ordinateur)'),
            ]),
            Section::make('Destinataires')->columnSpan(1)->schema([
                ToggleButtons::make('cible')->hiddenLabel()->required()->default('tous')->live()
                    ->options(NotificationPush::CIBLES)
                    ->icons(['tous' => Heroicon::OutlinedUsers, 'theme' => Heroicon::OutlinedTag, 'utilisateur' => Heroicon::OutlinedUser, 'tournoi' => Heroicon::OutlinedTrophy, 'abonnement' => Heroicon::OutlinedComputerDesktop]),
                Select::make('cible_tournoi_id')->label('Tournoi')->required()->searchable()->live()
                    ->options(fn () => Tournoi::orderByDesc('date_debut')->pluck('nom', 'id'))
                    ->visible(fn (Get $get) => $get('cible') === 'tournoi'),
                Select::make('theme')->label('Sujet')->options(AbonnementPush::THEMES)->required()->native(false)->live()
                    ->visible(fn (Get $get) => $get('cible') === 'theme'),
                Select::make('cible_user_id')->label('Compte')->required()->searchable()->live()
                    ->getSearchResultsUsing(fn (string $search) => User::whereHas('abonnementsPush')
                        ->where(fn ($q) => $q->where('name', 'like', "%$search%")->orWhere('email', 'like', "%$search%"))
                        ->limit(20)->pluck('name', 'id'))
                    ->getOptionLabelUsing(fn ($value) => User::find($value)?->name)
                    ->helperText('Seuls les comptes ayant activé les alertes sont proposés.')
                    ->visible(fn (Get $get) => $get('cible') === 'utilisateur'),
                Select::make('cible_abonnement_id')->label('Navigateur')->required()->searchable()->live()
                    ->options(fn () => AbonnementPush::with('user')->latest()->limit(200)->get()
                        ->mapWithKeys(fn ($a) => [$a->id => 'n° '.$a->id.' · '.$a->navigateur.($a->user ? ' · '.$a->user->name : '')]))
                    ->visible(fn (Get $get) => $get('cible') === 'abonnement'),
                Text::make(function (Get $get) {
                    $n = app(Notificateur::class)->compter([
                        'cible' => $get('cible'), 'theme' => $get('theme'),
                        'cible_user_id' => $get('cible_user_id'), 'cible_abonnement_id' => $get('cible_abonnement_id'),
                        'cible_tournoi_id' => $get('cible_tournoi_id'),
                    ]);

                    return $n.' navigateur'.($n > 1 ? 's' : '').' recevr'.($n > 1 ? 'ont' : 'a').' cette notification.';
                })->weight('bold'),
            ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make('Message')->columnSpan(2)->columns(2)->schema([
                TextEntry::make('titre')->weight('bold')->columnSpanFull(),
                TextEntry::make('corps')->label('Texte')->columnSpanFull(),
                TextEntry::make('url')->label('Page ouverte')->url(fn ($state) => $state, true)->placeholder('Accueil'),
                TextEntry::make('declencheur')->label('Origine')->formatStateUsing(fn ($state) => NotificationPush::DECLENCHEURS[$state] ?? $state),
                TextEntry::make('cible')->label('Destinataires')->state(fn (NotificationPush $n) => $n->libelleCible()),
                TextEntry::make('auteur.name')->label('Envoyée par')->placeholder('Automatique'),
            ]),
            Section::make('Résultat')->columnSpan(1)->schema([
                TextEntry::make('statut')->badge()->formatStateUsing(fn ($state) => NotificationPush::STATUTS[$state] ?? $state)->color(fn ($state) => static::couleurStatut($state)),
                TextEntry::make('nb_cibles')->label('Navigateurs visés'),
                TextEntry::make('nb_succes')->label('Remises au service du navigateur')->color('success'),
                TextEntry::make('nb_expires')->label('Abonnements expirés (retirés)'),
                TextEntry::make('nb_echecs')->label('Échecs')->color(fn ($state) => $state ? 'danger' : null),
                TextEntry::make('envoyee_at')->label('Envoyée le')->dateTime('d/m/Y H:i')->placeholder('En cours'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->poll(fn () => NotificationPush::where('statut', 'en_attente')->exists() ? '5s' : null)
            ->columns([
                TextColumn::make('titre')->weight('semibold')->searchable()->wrap()->description(fn (NotificationPush $n) => Str::limit($n->corps, 90)),
                TextColumn::make('declencheur')->label('Origine')->badge()->color('gray')->formatStateUsing(fn ($state) => NotificationPush::DECLENCHEURS[$state] ?? $state),
                TextColumn::make('cible')->label('Destinataires')->state(fn (NotificationPush $n) => $n->libelleCible())->toggleable(),
                TextColumn::make('resultat')->label('Reçues')->state(fn (NotificationPush $n) => $n->statut === 'en_attente' ? '…' : $n->nb_succes.' / '.$n->nb_cibles)->alignCenter(),
                TextColumn::make('statut')->badge()->formatStateUsing(fn ($state) => NotificationPush::STATUTS[$state] ?? $state)->color(fn ($state) => static::couleurStatut($state)),
                TextColumn::make('created_at')->label('Le')->dateTime('d/m/Y H:i')->sortable(),
                ...ColonnesDates::make(avecCree: false),
            ])
            ->filters([
                SelectFilter::make('declencheur')->label('Origine')->options(NotificationPush::DECLENCHEURS),
                SelectFilter::make('statut')->options(NotificationPush::STATUTS),
            ])
            ->recordActions([
                Action::make('renvoyer')->label('Renvoyer')->icon(Heroicon::OutlinedArrowPath)->color('gray')
                    ->url(fn (NotificationPush $n) => CreateNotificationPush::getUrl(['depuis' => $n->id])),
            ])
            ->emptyStateHeading('Aucune notification envoyée')
            ->emptyStateDescription('Les alertes automatiques (articles, matchs, inscriptions) et vos envois apparaîtront ici.');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListNotificationsPush::route('/'),
            'create' => CreateNotificationPush::route('/create'),
            'view' => ViewNotificationPush::route('/{record}'),
        ];
    }
}
