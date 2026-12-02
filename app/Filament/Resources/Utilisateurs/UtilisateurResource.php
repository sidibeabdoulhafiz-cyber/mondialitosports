<?php

namespace App\Filament\Resources\Utilisateurs;

use App\Enums\RoleUser;
use App\Filament\Resources\Utilisateurs\Pages\ListUtilisateurs;
use App\Filament\Support\ColonnesDates;
use App\Filament\Support\FiltrePeriode;
use App\Models\Paiement;
use App\Models\User;
use App\Services\SuppressionCompte;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use UnitEnum;

/**
 * Comptes du site. Chacun crée son compte lui-même ; l'administration ne fait que changer les rôles.
 * On ne peut ni changer son propre rôle ni retirer le dernier administrateur.
 */
class UtilisateurResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $slug = 'utilisateurs';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Réglages';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'utilisateur';

    /** Pastille du menu : demandes de présidence à traiter. */
    public static function getNavigationBadge(): ?string
    {
        $n = User::where('demande_president', true)->whereNotIn('role', [RoleUser::Admin->value, RoleUser::President->value])->count();

        return $n > 0 ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Demandes de présidence à traiter';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    /** Fiche d'un compte : identité, dates, sécurité, équipes, achats, paiements et votes. */
    public static function infolist(Schema $schema): Schema
    {
        $date = fn ($c, $l) => TextEntry::make($c)->label($l)->dateTime('d/m/Y à H:i')->placeholder('-');
        $col = fn ($l) => TableColumn::make($l);

        return $schema->columns(1)->components([
            Section::make('Identité')->columns(['sm' => 2, 'lg' => 4])->schema([
                TextEntry::make('name')->label('Nom')->weight('bold'),
                TextEntry::make('email')->label('E-mail')->copyable(),
                TextEntry::make('telephone')->label('Téléphone')->placeholder('-')->copyable(),
                TextEntry::make('role')->label('Rôle')->badge(),
                TextEntry::make('demande')->label('Demande de présidence')->state(fn (User $u) => $u->demandePresidenceEnCours() ? 'En attente' : 'Non'),
                TextEntry::make('supprime_at')->label('Compte supprimé le')->dateTime('d/m/Y à H:i')->color('danger')->visible(fn (User $u) => (bool) $u->supprime_at),
            ]),
            Section::make('Dates et sécurité')->columns(['sm' => 2, 'lg' => 4])->schema([
                $date('created_at', 'Inscrit le'),
                $date('email_verified_at', 'E-mail confirmé le'),
                $date('updated_at', 'Dernière modification'),
                TextEntry::make('derniere_activite')->label('Dernière activité sur le site')->placeholder('Inconnue')
                    ->state(fn (User $u) => ($t = \Illuminate\Support\Facades\Schema::hasTable('sessions') ? DB::table('sessions')->where('user_id', $u->id)->max('last_activity') : null)
                        ? Carbon::createFromTimestamp($t)->timezone(config('app.timezone'))->format('d/m/Y à H:i') : null),
                TextEntry::make('double')->label('Double authentification')->state(fn (User $u) => $u->two_factor_confirmed_at ? 'Activée le '.$u->two_factor_confirmed_at->format('d/m/Y') : 'Non activée'),
                TextEntry::make('alertes')->label('Appareils abonnés aux alertes')->state(fn (User $u) => $u->abonnementsPush()->count()),
            ]),
            Section::make('Équipes présidées')->collapsible()->schema([
                RepeatableEntry::make('equipesPresidees')->hiddenLabel()->placeholder('Aucune équipe.')
                    ->table([$col('Équipe'), $col('Tournoi'), $col('Statut'), $col('Inscrite le')])
                    ->schema([TextEntry::make('nom'), TextEntry::make('tournoi.nom'), TextEntry::make('statut')->badge(), TextEntry::make('created_at')->dateTime('d/m/Y H:i')]),
            ]),
            Section::make('Paiements')->collapsible()->schema([
                RepeatableEntry::make('paiements')->hiddenLabel()->placeholder('Aucun paiement.')
                    ->table([$col('Référence'), $col('Objet'), $col('Montant'), $col('Statut'), $col('Créé le'), $col('Payé le')])
                    ->schema([TextEntry::make('reference')->fontFamily('mono'), TextEntry::make('objet')->formatStateUsing(fn ($s) => Paiement::OBJETS[$s] ?? $s),
                        TextEntry::make('montant_attendu')->numeric(thousandsSeparator: ' ')->suffix(' F'), TextEntry::make('statut')->badge(),
                        TextEntry::make('created_at')->dateTime('d/m/Y H:i'), TextEntry::make('paye_at')->dateTime('d/m/Y H:i')->placeholder('-')]),
            ]),
            Section::make('Billets achetés')->collapsible()->collapsed()->schema([
                RepeatableEntry::make('commandesBillets')->hiddenLabel()->placeholder('Aucune commande.')
                    ->table([$col('Offre'), $col('Quantité'), $col('Montant'), $col('Statut'), $col('Commandé le')])
                    ->schema([TextEntry::make('offre.libelle'), TextEntry::make('quantite'), TextEntry::make('montant')->numeric(thousandsSeparator: ' ')->suffix(' F'),
                        TextEntry::make('statut')->badge(), TextEntry::make('created_at')->dateTime('d/m/Y H:i')]),
            ]),
            Section::make('Licences achetées')->collapsible()->collapsed()->schema([
                RepeatableEntry::make('commandesLicences')->hiddenLabel()->placeholder('Aucune commande.')
                    ->table([$col('Équipe'), $col('Tournoi'), $col('Quantité'), $col('Montant'), $col('Statut'), $col('Commandé le')])
                    ->schema([TextEntry::make('equipe.nom'), TextEntry::make('tournoi.nom'), TextEntry::make('quantite'), TextEntry::make('montant')->numeric(thousandsSeparator: ' ')->suffix(' F'),
                        TextEntry::make('statut')->badge(), TextEntry::make('created_at')->dateTime('d/m/Y H:i')]),
            ]),
            Section::make('Votes')->collapsible()->collapsed()->schema([
                RepeatableEntry::make('participationsVotes')->hiddenLabel()->placeholder('Aucun vote.')
                    ->table([$col('Vote'), $col('Choix'), $col('Le')])
                    ->schema([TextEntry::make('vote.titre'), TextEntry::make('candidat.nom'), TextEntry::make('created_at')->dateTime('d/m/Y H:i')]),
            ]),
        ]);
    }

    /** Supprimer un compte (anonymisé s'il a un historique à garder). */
    public static function actionSupprimer(): Action
    {
        return Action::make('supprimerCompte')->label('Supprimer le compte')->icon(Heroicon::OutlinedTrash)->color('danger')
            ->visible(fn (User $record) => $record->id !== auth()->id() && ! $record->supprime_at)
            ->modalHeading(fn (User $record) => 'Supprimer le compte de '.$record->name.' ?')
            ->modalDescription(function (User $record) {
                $h = app(SuppressionCompte::class)->historique($record);
                if (! $h) {
                    return 'Ce compte n’a aucun achat, paiement, vote ni équipe : il sera supprimé définitivement. Cette action est irréversible.';
                }

                return 'Ce compte a un historique à conserver ('.collect($h)->map(fn ($n, $l) => $n.' '.$l)->implode(', ').'). '
                    .'Il sera donc anonymisé : nom, e-mail, téléphone, photo et mot de passe effacés, plus aucune connexion possible. '
                    .'Les achats, paiements et votes restent dans les comptes, sans données personnelles. Action irréversible.';
            })
            ->schema([TextInput::make('confirmation')->label('Tapez SUPPRIMER pour confirmer')->required()
                ->rule(fn () => fn ($attribute, $value, $fail) => mb_strtoupper(trim((string) $value)) === 'SUPPRIMER' ? null : $fail('Tapez SUPPRIMER pour confirmer.'))])
            ->modalSubmitActionLabel('Supprimer définitivement')
            ->action(function (User $record, $livewire) {
                try {
                    $r = app(SuppressionCompte::class)->supprimer($record, auth()->user());
                } catch (ValidationException $e) {
                    Notification::make()->danger()->title(collect($e->errors())->flatten()->first())->send();

                    return;
                }
                Notification::make()->success()->title($r === 'supprime' ? 'Compte supprimé.' : 'Compte anonymisé : son historique est conservé sans données personnelles.')->send();
                if ($livewire instanceof ViewRecord) {
                    $livewire->redirect(static::getUrl('index'));
                }
            });
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('equipe'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->label('Nom')->weight('semibold')->searchable()->description(fn (User $u) => $u->email),
                TextColumn::make('telephone')->label('Téléphone')->placeholder('-')->searchable(),
                TextColumn::make('equipe.nom')->label('Équipe')->placeholder('-')->toggleable(),
                TextColumn::make('role')->label('Rôle')->badge(),
                TextColumn::make('demande')->label('Demande')->badge()->color('warning')
                    ->state(fn (User $u) => $u->demandePresidenceEnCours() ? 'Président demandé' : null)->placeholder('-'),
                IconColumn::make('email_verified_at')->label('E-mail vérifié')->boolean()->state(fn (User $u) => (bool) $u->email_verified_at),
                TextColumn::make('created_at')->label('Inscrit le')->date('d/m/Y')->sortable(),
                ...ColonnesDates::make(avecCree: false),
            ])
            ->filters([
                SelectFilter::make('role')->label('Rôle')->options(RoleUser::class),
                FiltrePeriode::make('created_at', 'Inscription'),
                Filter::make('supprimes')->label('Comptes supprimés')->query(fn (Builder $q) => $q->whereNotNull('supprime_at')),
                Filter::make('demande')->label('Demandes de présidence')
                    ->query(fn (Builder $q) => $q->where('demande_president', true)->whereNotIn('role', [RoleUser::Admin->value, RoleUser::President->value])),
            ])
            ->recordUrl(fn (User $u) => static::getUrl('view', ['record' => $u]))
            ->recordActions([
                ViewAction::make()->label('Voir'),
                Action::make('accepterPresident')->label('Accepter comme président')->icon(Heroicon::OutlinedCheckCircle)->color('success')
                    ->visible(fn (User $u) => $u->demandePresidenceEnCours())
                    ->requiresConfirmation()->modalDescription('Ce compte pourra inscrire une équipe, gérer ses joueurs et acheter des licences.')
                    ->action(function (User $u) {
                        $u->forceFill(['role' => RoleUser::President, 'demande_president' => false])->save();
                        Notification::make()->success()->title($u->name.' est maintenant président d’équipe.')->send();
                    }),
                Action::make('refuserPresident')->label('Refuser la demande')->icon(Heroicon::OutlinedXCircle)->color('danger')
                    ->visible(fn (User $u) => $u->demandePresidenceEnCours())
                    ->requiresConfirmation()->modalDescription('Le compte reste spectateur. La personne pourra refaire une demande depuis son espace.')
                    ->action(function (User $u) {
                        $u->forceFill(['demande_president' => false])->save();
                        Notification::make()->success()->title('Demande refusée.')->send();
                    }),
                Action::make('role')->label('Changer le rôle')->icon(Heroicon::OutlinedKey)->color('gray')
                    ->visible(fn (User $u) => $u->id !== auth()->id())
                    ->fillForm(fn (User $u) => ['role' => $u->role])
                    ->schema([Select::make('role')->label('Rôle')->options(RoleUser::class)->required()->native(false)
                        ->helperText('Administrateur : accès complet. Contrôleur : scanne les billets à l’entrée. Président : gère son équipe.')])
                    ->action(function (User $u, array $data) {
                        $nouveau = RoleUser::from($data['role'] instanceof RoleUser ? $data['role']->value : $data['role']);
                        if ($u->estAdmin() && $nouveau !== RoleUser::Admin && User::where('role', RoleUser::Admin)->count() <= 1) {
                            Notification::make()->danger()->title('Il faut garder au moins un administrateur.')->send();

                            return;
                        }
                        $u->forceFill(['role' => $nouveau, 'demande_president' => false])->save();
                        Notification::make()->success()->title($u->name.' : '.$nouveau->label().'.')->send();
                    }),
                Action::make('confirmerEmail')->label('Confirmer l’e-mail à la main')->icon(Heroicon::OutlinedCheckBadge)->color('gray')
                    ->visible(fn (User $u) => ! $u->email_verified_at)->requiresConfirmation()
                    ->modalDescription('À utiliser si la personne ne reçoit pas son code : son adresse sera considérée comme confirmée.')
                    ->action(function (User $u) {
                        $u->markEmailAsVerified();
                        \Filament\Notifications\Notification::make()->success()->title('Adresse confirmée')->send();
                    }),
                Action::make('renvoyerCode')->label('Renvoyer le code')->icon(Heroicon::OutlinedEnvelope)->color('gray')
                    ->visible(fn (User $u) => ! $u->email_verified_at)
                    ->action(function (User $u) {
                        $u->sendEmailVerificationNotification();
                        $dernier = \App\Models\EmailJournal::where('destinataire', $u->email)->latest('id')->first();
                        in_array($dernier?->statut, ['echec', 'non_envoye'], true)
                            ? \Filament\Notifications\Notification::make()->danger()->title('Le code n’est pas parti')->body('Voir Réglages → E-mails.')->send()
                            : \Filament\Notifications\Notification::make()->success()->title('Code envoyé')->send();
                    }),
                static::actionSupprimer(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListUtilisateurs::route('/'), 'view' => Pages\ViewUtilisateur::route('/{record}')];
    }
}
