<?php

namespace App\Filament\Pages;

use App\Models\EmailJournal;
use App\Support\DiagnosticEmails;
use App\Support\Parametres as Reglages;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * Réglages → E-mails : pourquoi un code d'inscription ou un lien « mot de passe oublié » n'arrive pas.
 * État des moyens d'envoi, clé Brevo et adresse d'expédition (sans toucher au serveur), essai par moyen avec l'erreur
 * exacte et quoi faire, journal des derniers envois.
 */
class Emails extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static string|UnitEnum|null $navigationGroup = 'Réglages';

    protected static ?int $navigationSort = 2;

    protected static ?string $title = 'E-mails';

    protected static ?string $slug = 'emails';

    protected string $view = 'filament.pages.emails';

    public ?array $data = [];

    /** Résultats du dernier essai */
    public array $essais = [];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->estAdmin();
    }

    public static function getNavigationBadge(): ?string
    {
        try {
            $n = EmailJournal::whereIn('statut', ['echec', 'non_envoye'])->where('created_at', '>=', now()->subDays(7))->count();
        } catch (\Throwable) {
            return null;
        }

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public function mount(): void
    {
        $this->form->fill(['mail_expediteur' => Reglages::valeur('mail_expediteur'), 'mail_nom' => Reglages::valeur('mail_nom')]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make('Brevo et adresse d’expédition')->icon(Heroicon::OutlinedKey)
                ->description('Brevo envoie les e-mails de façon fiable (gratuit jusqu’à 300 e-mails par jour). Laissez la clé vide pour garder celle déjà enregistrée.')
                ->columns(2)->schema([
                    TextInput::make('brevo_api_key')->label('Clé API Brevo')->password()->revealable()->autocomplete('off')
                        ->placeholder(DiagnosticEmails::etat()['brevo'] ? '•••••••• (déjà enregistrée)' : 'xkeysib-…')
                        ->helperText('Brevo → SMTP & API → Clés API → « Générer une clé API ». Gardée chiffrée, jamais réaffichée.')
                        ->columnSpanFull(),
                    TextInput::make('mail_expediteur')->label('Adresse d’expédition')->email()->maxLength(191)
                        ->helperText('Doit être validée dans Brevo (Expéditeurs, domaines). Exemple : contact@mondialitosports.com'),
                    TextInput::make('mail_nom')->label('Nom affiché')->maxLength(100)->placeholder('Mondialito Sports'),
                ]),
        ]);
    }

    public function enregistrer(): void
    {
        $d = $this->form->getState();
        $valeurs = ['mail_expediteur' => $d['mail_expediteur'] ?? null, 'mail_nom' => $d['mail_nom'] ?? null];
        if (filled($d['brevo_api_key'] ?? null)) {
            $valeurs['brevo_api_key'] = $d['brevo_api_key'];
        }
        Reglages::enregistrer($valeurs);
        app('mail.manager')->forgetMailers();
        $this->form->fill(['mail_expediteur' => Reglages::valeur('mail_expediteur'), 'mail_nom' => Reglages::valeur('mail_nom')]);
        Notification::make()->success()->title('Réglages des e-mails enregistrés')->body('Faites un essai d’envoi pour vérifier.')->send();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('tester')->label('Envoyer un e-mail d’essai')->icon(Heroicon::OutlinedPaperAirplane)
                ->schema([TextInput::make('adresse')->label('Envoyer à')->email()->required()->default(auth()->user()?->email)])
                ->modalDescription('Un e-mail par moyen d’envoi (Brevo, boîte e-mail, serveur), pour voir lequel marche et l’erreur exacte des autres.')
                ->action(function (array $data) {
                    $this->essais = DiagnosticEmails::tester($data['adresse']);
                    $ok = collect($this->essais)->where('ok', true)->count();
                    Notification::make()->{$ok ? 'success' : 'danger'}()
                        ->title($ok ? $ok.' moyen(s) ont accepté l’e-mail' : 'Aucun moyen d’envoi ne marche')
                        ->body('Détail ci-dessous. Regardez aussi les indésirables (spam).')->send();
                }),
        ];
    }

    protected function getViewData(): array
    {
        return [
            'etat' => DiagnosticEmails::etat(),
            'journal' => EmailJournal::latest('id')->limit(40)->get(),
            'echecs' => EmailJournal::whereIn('statut', ['echec', 'non_envoye'])->where('created_at', '>=', now()->subDays(7))->count(),
            'libelles' => DiagnosticEmails::LIBELLES,
        ];
    }
}
