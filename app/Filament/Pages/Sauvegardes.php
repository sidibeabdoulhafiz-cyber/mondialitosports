<?php

namespace App\Filament\Pages;

use App\Services\Sauvegarde;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/** Sauvegardes de la base et des fichiers : liste, sauvegarde immédiate, vérification, téléchargement. */
class Sauvegardes extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCircleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Réglages';

    protected static ?int $navigationSort = 5;

    protected static ?string $title = 'Sauvegardes';

    protected static ?string $slug = 'sauvegardes';

    protected string $view = 'filament.pages.sauvegardes';

    public ?array $verification = null;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->estAdmin();
    }

    public function getSubheading(): ?string
    {
        return 'Base de données chaque nuit (7 copies gardées), photos et documents chaque dimanche (4 copies). Hors du dossier web, téléchargeables ici seulement.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('base')->label('Sauvegarder la base maintenant')->icon(Heroicon::OutlinedCircleStack)
                ->action(function () {
                    $nom = app(Sauvegarde::class)->base();
                    $this->verification = ['nom' => $nom] + app(Sauvegarde::class)->verifier($nom);
                    Notification::make()->success()->title('Base sauvegardée : '.$nom)->body($this->verification['message'])->send();
                }),
            Action::make('fichiers')->label('Sauvegarder les fichiers')->icon(Heroicon::OutlinedPhoto)->color('gray')
                ->requiresConfirmation()->modalDescription('Toutes les photos, logos, reçus et fiches dans une archive .zip. Peut prendre une minute.')
                ->action(function () {
                    $nom = app(Sauvegarde::class)->fichiers();
                    $nom ? Notification::make()->success()->title('Fichiers sauvegardés : '.$nom)->send()
                        : Notification::make()->danger()->title('Extension ZIP absente sur ce serveur.')->send();
                }),
        ];
    }

    public function verifier(string $nom): void
    {
        $this->verification = ['nom' => basename($nom)] + app(Sauvegarde::class)->verifier($nom);
    }

    protected function getViewData(): array
    {
        return ['sauvegardes' => app(Sauvegarde::class)->liste()];
    }
}
