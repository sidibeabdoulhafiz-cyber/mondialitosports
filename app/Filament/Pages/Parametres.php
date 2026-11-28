<?php

namespace App\Filament\Pages;

use App\Support\Parametres as Reglages;
use App\Support\Wave;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;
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
            $valeurs[$cle] = Reglages::valeur($cle);
        }
        $this->form->fill($valeurs);
    }

    public function form(Schema $schema): Schema
    {
        $url = fn (string $cle, string $label, string $exemple) => TextInput::make($cle)->label($label)->url()->maxLength(255)->placeholder($exemple);

        return $schema->statePath('data')->components([
            Section::make('Paiement Wave')->icon(Heroicon::OutlinedBanknotes)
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
            Section::make('Page À propos')->icon(Heroicon::OutlinedUser)->schema([
                FileUpload::make('fondateur_photo')->label('Photo du fondateur')->image()->disk('public')->directory('site')
                    ->maxSize(2048)->imageEditor()->imageAspectRatio('4:5')->avatar(),
            ]),
        ]);
    }

    public function enregistrer(): void
    {
        Reglages::enregistrer($this->form->getState());
        Notification::make()->success()->title('Paramètres enregistrés.')->send();
    }

    protected function getFormActions(): array
    {
        return [Action::make('enregistrer')->label('Enregistrer')->submit('enregistrer')];
    }
}
