<?php

namespace App\Filament\Pages;

use App\Services\SasPay;
use App\Support\IconeSite;
use App\Support\Parametres as Reglages;
use App\Support\Wave;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use UnitEnum;

/**
 * Réglages du site modifiables sans toucher au serveur : lien Wave, contacts, réseaux sociaux.
 * Une valeur laissée vide reprend celle du fichier .env.
 */
class Parametres extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Réglages';

    protected static ?int $navigationSort = 1;

    protected static ?string $title = 'Paramètres du site';

    protected static ?string $navigationLabel = 'Paramètres';

    protected static ?string $slug = 'parametres';

    protected string $view = 'filament.pages.parametres';

    /** @var array<string, mixed> */
    public ?array $data = [];

    public function mount(): void
    {
        $valeurs = [];
        foreach (array_keys(Reglages::CHAMPS) as $cle) {
            $valeurs[$cle] = str_starts_with($cle, 'push_auto_') ? Reglages::valeur($cle) !== '0' : Reglages::valeur($cle);
        }
        $valeurs['decor_noel'] = \App\Support\Fetes::mode('decor_noel');
        $valeurs['decor_nouvel_an'] = \App\Support\Fetes::mode('decor_nouvel_an');
        $this->form->fill($valeurs);
    }

    public function form(Schema $schema): Schema
    {
        $url = fn (string $cle, string $label, string $exemple) => TextInput::make($cle)->label($label)->url()->maxLength(255)->placeholder($exemple);

        return $schema->statePath('data')->components([
            Section::make('Icône du site')->icon(Heroicon::OutlinedPhoto)
                ->description('L’icône de l’onglet du navigateur, des résultats Google et de l’écran d’accueil du téléphone. Image carrée conseillée, 512 × 512 pixels au moins ; une image rectangulaire est recadrée au centre.')
                ->schema([
                    Text::make(fn () => new HtmlString('<span style="display:flex;align-items:center;gap:14px;">'
                        .'<img src="'.e(IconeSite::url('application-192.png')).'" alt="Icône actuelle" width="56" height="56" style="width:56px;height:56px;border-radius:12px;border:1px solid #DDE2F3;">'
                        .'<img src="'.e(IconeSite::url('onglet-32.png')).'" alt="" width="16" height="16" style="width:16px;height:16px;">'
                        .'<span>'.(IconeSite::personnalisee() ? 'Icône envoyée depuis l’administration.' : 'Icône Mondialito d’origine.').'</span></span>')),
                    FileUpload::make('icone_source')->label('Nouvelle icône')
                        ->disk('local')->directory('icones-envoyees')->visibility('private')
                        ->image()->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])->maxSize(4096)
                        ->helperText('PNG, JPEG ou WebP, 4 Mo au plus. Elle remplace l’icône partout après « Enregistrer ». Google met quelques jours à afficher la nouvelle.'),
                    Actions::make([
                        Action::make('iconeOrigine')->label('Remettre l’icône Mondialito d’origine')->icon(Heroicon::OutlinedArrowUturnLeft)->color('gray')
                            ->visible(fn () => IconeSite::personnalisee())
                            ->requiresConfirmation()->modalHeading('Remettre l’icône d’origine ?')
                            ->action(function () {
                                IconeSite::reinitialiser();
                                Notification::make()->success()->title('Icône d’origine remise.')->send();
                            }),
                    ])->key('icone_actions'),
                ]),
            Section::make('Paiement en ligne SasPay')->icon(Heroicon::OutlinedCreditCard)
                ->description('Wave, Orange Money, MTN, Moov et carte bancaire sur la page de paiement SasPay. Les achats sont confirmés automatiquement, sans reçu à vérifier.')
                ->schema([
                    Text::make(fn () => new HtmlString(SasPay::estConfigure()
                        ? '<strong>Activé</strong> · mode '.(SasPay::estTest() ? '<strong>test</strong> (aucun argent réel)' : '<strong>production</strong> (argent réel)')
                            .(filled(config('mondialito.saspay.secret_webhook')) ? ' · notifications signées activées' : ' · <span class="text-warning-600">secret des notifications manquant (SASPAY_WEBHOOK_SECRET)</span>')
                            .'<br>Adresse des notifications à déclarer dans SasPay : <code>'.e(route('webhooks.saspay')).'</code>'
                        : 'Pas encore activé : ajoutez <code>SASPAY_SECRET_KEY=sk_test_…</code> (test) ou <code>sk_live_…</code> (production) dans le fichier .env du serveur. En attendant, le paiement Wave avec justificatif ci-dessous reste utilisé.')),
                    Actions::make([
                        Action::make('testerSasPay')->label('Faire un paiement de test (200 F)')->icon(Heroicon::OutlinedPlay)->color('gray')
                            ->visible(fn () => SasPay::estConfigure())
                            ->requiresConfirmation()->modalHeading('Paiement de test SasPay')
                            ->modalDescription(fn () => SasPay::estTest()
                                ? 'Une page de paiement de 200 F s’ouvre en mode test : aucun argent réel n’est débité.'
                                : 'Attention : mode production, ce paiement de 200 F sera réel.')
                            ->action(function () {
                                $r = Http::baseUrl(SasPay::urlApi())->withToken((string) config('mondialito.saspay.cle'))->acceptJson()->asJson()->timeout(30)
                                    ->post('/checkout-sessions/', ['amount' => '200.00', 'currency' => 'XOF', 'country' => config('mondialito.saspay.pays'), 'description' => 'Test Mondialito Sports',
                                        'customer_email' => auth()->user()->email, 'customer_name' => auth()->user()->name, 'return_url' => url('/admin'), 'metadata' => ['test' => true]]);
                                $url = $r->json('data.checkout_url') ?? $r->json('checkout_url');
                                if (! $r->successful() || ! $url) {
                                    Notification::make()->danger()->title('SasPay ne répond pas ('.$r->status().')')->body($r->json('error.message') ?? 'Vérifiez la clé dans le .env.')->send();

                                    return;
                                }
                                Notification::make()->success()->title('Connexion SasPay réussie')->body('La page de paiement de test s’ouvre dans un nouvel onglet.')->send();
                                $this->js('window.open('.json_encode($url).', "_blank")');
                            }),
                    ])->key('saspay_actions'),
                ]),
            Section::make('Paiement Wave (justificatif)')->icon(Heroicon::OutlinedBanknotes)
                ->description('Lien marchand de votre compte Wave Business. Le montant exact est ajouté automatiquement à chaque paiement.')
                ->schema([
                    TextInput::make('wave_link')->label('Lien de paiement Wave')->maxLength(255)
                        ->placeholder('https://pay.wave.com/m/…')
                        ->rule(fn () => function ($attr, $value, $fail) {
                            if (filled($value) && ! Wave::lienAccepte(Wave::nettoyer($value))) {
                                $fail('Collez le lien complet, qui commence par https://');
                            }
                        })
                        ->dehydrateStateUsing(fn ($state) => filled($state) ? Wave::nettoyer($state) : null)
                        ->helperText('Dans l’application Wave Business : Encaisser → Partager mon lien. Collez-le ici.'),
                    Text::make(fn (Get $get) => filled($get('wave_link'))
                        ? new HtmlString('Exemple pour 5 000 F : <a class="underline" target="_blank" rel="noopener" href="'.e(Wave::avecMontant($get('wave_link'), 5000)).'">'.e(Wave::avecMontant($get('wave_link'), 5000)).'</a>')
                        : 'Tant que ce lien est vide, les clients ne peuvent pas payer par Wave sur le site.')
                        ->color(fn (Get $get) => filled($get('wave_link')) ? 'gray' : 'warning'),
                ]),
            Section::make('Alertes automatiques')->icon(Heroicon::OutlinedBellAlert)
                ->description('Notifications envoyées toutes seules aux abonnés du sujet concerné. Chaque événement n’est annoncé qu’une fois.')
                ->columns(3)->schema([
                    Toggle::make('push_auto_actualites')->label('Article publié'),
                    Toggle::make('push_auto_matchs')->label('Coup d’envoi et score final'),
                    Toggle::make('push_auto_tournois')->label('Inscriptions ouvertes'),
                    Toggle::make('push_auto_suivi')->label('Buts et cartons (personnes qui suivent le tournoi)'),
                ]),
            Section::make('Décors de fête')->icon(Heroicon::OutlinedSparkles)->columns(2)
                ->description('Affichés sur la page d’accueil. « Automatique » : le décor apparaît et disparaît tout seul aux dates indiquées.')
                ->schema([
                    \Filament\Forms\Components\Select::make('decor_noel')->label('Noël : guirlande, neige et traîneau')->selectablePlaceholder(false)->required()
                        ->options(['auto' => 'Automatique (du 15 au 31 décembre)', 'oui' => 'Activé', 'non' => 'Désactivé']),
                    \Filament\Forms\Components\Select::make('decor_nouvel_an')->label('Nouvel An : écran « Bonne année » et confettis')->selectablePlaceholder(false)->required()
                        ->options(['auto' => 'Automatique (du 1er au 7 janvier)', 'oui' => 'Activé', 'non' => 'Désactivé'])
                        ->helperText('S’il est affiché, il remplace le décor de Noël.'),
                ]),
            Section::make('E-mails')->icon(Heroicon::OutlinedEnvelope)
                ->description('Réglé dans le fichier .env du serveur (la clé Brevo n’apparaît jamais ici). Bouton « Envoyer un e-mail d’essai » en haut de la page.')
                ->schema([
                    Text::make(fn () => 'Envoi actuel : '.static::modeEmails().'.')->weight('bold'),
                    Text::make(fn () => 'Adresse d’expédition : '.config('mail.from.address').' (« '.config('mail.from.name').' »). Elle doit être validée dans Brevo.'),
                    Text::make('Attention : MAIL_FROM_ADDRESS dans le .env n’est pas une adresse e-mail ; l’adresse de contact est utilisée à la place.')
                        ->color('danger')->visible(fn () => ! filter_var(env('MAIL_FROM_ADDRESS', config('mail.from.address')), FILTER_VALIDATE_EMAIL)),
                ]),
            Section::make('Contacts')->icon(Heroicon::OutlinedPhone)->columns(2)->schema([
                TextInput::make('telephone')->label('Téléphone')->tel()->maxLength(30),
                TextInput::make('whatsapp')->label('WhatsApp (chiffres, avec 225)')->maxLength(20)->regex('/^\d{8,15}$/')
                    ->validationMessages(['regex' => 'Uniquement les chiffres, ex. 2250545198376.']),
                TextInput::make('email')->label('E-mail')->email()->maxLength(120),
                TextInput::make('ville')->label('Ville affichée')->maxLength(120),
            ]),
            Section::make('Réseaux sociaux')->icon(Heroicon::OutlinedShare)
                ->description('Leurs icônes s’affichent dans le pied de page du site et de l’espace tournoi. Un champ vide masque l’icône.')
                ->columns(2)->schema([
                    $url('reseau_facebook', 'Facebook', 'https://www.facebook.com/…'),
                    $url('reseau_instagram', 'Instagram', 'https://www.instagram.com/…'),
                    $url('reseau_tiktok', 'TikTok', 'https://www.tiktok.com/@…'),
                    $url('reseau_youtube', 'YouTube', 'https://www.youtube.com/@…'),
                    $url('reseau_x', 'X (Twitter)', 'https://x.com/…'),
                ]),
        ]);
    }

    public function enregistrer(): void
    {
        $etat = $this->form->getState();
        $icone = $etat['icone_source'] ?? null;
        unset($etat['icone_source']);
        Reglages::enregistrer($etat);

        if (filled($icone)) {
            $disque = Storage::disk('local');
            try {
                IconeSite::enregistrer($disque->path(is_array($icone) ? (string) reset($icone) : (string) $icone));
            } catch (\RuntimeException $e) {
                Notification::make()->danger()->title('Icône refusée')->body($e->getMessage())->persistent()->send();

                return;
            } finally {
                $disque->delete(is_array($icone) ? array_values($icone) : [$icone]);
            }
            $this->mount();
            Notification::make()->success()->title('Paramètres et nouvelle icône enregistrés.')->send();

            return;
        }

        Notification::make()->success()->title('Paramètres enregistrés.')->send();
    }

    /** Mode d'envoi des e-mails, tel que réglé dans le .env (les clés n'apparaissent jamais ici). */
    public static function modeEmails(): string
    {
        $defaut = config('mail.default');
        $chaine = $defaut === 'failover' ? config('mail.mailers.failover.mailers', []) : [$defaut];
        $noms = ['brevo' => 'Brevo (API)', 'smtp' => 'Boîte e-mail LWS (SMTP)', 'log' => 'Journal du site (aucun envoi réel)', 'array' => 'Test (aucun envoi)'];

        return collect($chaine)->map(fn ($m) => $noms[$m] ?? $m)->implode(', puis ');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('essaiEmail')->label('Envoyer un e-mail d’essai')->icon(Heroicon::OutlinedEnvelope)->color('gray')
                ->modalHeading('E-mail d’essai')
                ->modalDescription(fn () => 'Envoi actuel : '.static::modeEmails().'. Le message part vers '.auth()->user()->email.'.')
                ->modalSubmitActionLabel('Envoyer')
                ->action(function () {
                    try {
                        Mail::raw(
                            "Bonjour,\n\nCet e-mail d’essai confirme que Mondialito Sports peut envoyer des messages (".static::modeEmails().").\n\nL’équipe Mondialito Sports",
                            fn ($m) => $m->to(auth()->user()->email)->subject('E-mail d’essai | Mondialito Sports'),
                        );
                        Notification::make()->success()->title('E-mail envoyé à '.auth()->user()->email.'.')
                            ->body('Vérifiez aussi le dossier « Indésirables ».')->send();
                    } catch (\Throwable $e) {
                        report($e);
                        Notification::make()->danger()->title('L’envoi a échoué.')->body(Str::limit($e->getMessage(), 200))->persistent()->send();
                    }
                }),
        ];
    }

    protected function getFormActions(): array
    {
        return [Action::make('enregistrer')->label('Enregistrer')->submit('enregistrer')];
    }
}
