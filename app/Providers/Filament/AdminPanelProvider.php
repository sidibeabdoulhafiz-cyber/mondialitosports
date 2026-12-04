<?php

namespace App\Providers\Filament;

use App\Http\Controllers\IconeController;
use App\Http\Middleware\AuthentifierAdmin;
use Filament\Enums\ThemeMode;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Auth\Middleware\EnsureEmailIsVerified;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * Back-office Mondialito Sports (Filament) : /admin, réservé aux administrateurs.
 * Connexion par la page du site (Fortify) ; mode clair par défaut, mode sombre au choix (menu du compte).
 */
class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->brandName('Mondialito Sports')
            ->brandLogo(asset('images/logo-noir.png'))
            ->darkModeBrandLogo(asset('images/logo-blanc.png'))
            ->brandLogoHeight('2.4rem')
            ->favicon(IconeController::ongletEnLigne())
            ->colors([
                // Bleu Mondialito : la nuance 600 (boutons, liens actifs) est le #0C00FF de la marque,
                // la 950 rejoint le bleu nuit #000A67.
                'primary' => [
                    50 => 'oklch(0.97 0.02 266)',
                    100 => 'oklch(0.94 0.045 266)',
                    200 => 'oklch(0.88 0.09 266)',
                    300 => 'oklch(0.79 0.15 266)',
                    400 => 'oklch(0.66 0.22 266)',
                    500 => 'oklch(0.55 0.28 266)',
                    600 => 'oklch(0.46 0.31 266)',
                    700 => 'oklch(0.4 0.27 266)',
                    800 => 'oklch(0.34 0.22 266)',
                    900 => 'oklch(0.29 0.17 266)',
                    950 => 'oklch(0.22 0.13 266)',
                ],
                'gray' => Color::Slate,
                'info' => Color::Blue,
                'success' => Color::Emerald,
                'warning' => Color::Amber,
                'danger' => Color::Red,
            ])
            ->font('Barlow', provider: LocalFontProvider::class)
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->defaultThemeMode(ThemeMode::Light)
            ->darkMode(true)
            ->sidebarCollapsibleOnDesktop()
            ->maxContentWidth('full')
            ->spa()
            ->unsavedChangesAlerts()
            ->databaseTransactions()
            ->navigationGroups([
                NavigationGroup::make('Compétition'),
                NavigationGroup::make('Ventes et licences'),
                NavigationGroup::make('Communication'),
                NavigationGroup::make('Site public'),
                NavigationGroup::make('Notifications'),
                NavigationGroup::make('Réglages'),
            ])
            ->navigationItems([
                NavigationItem::make('Voir le site')
                    ->url(fn () => route('accueil'), shouldOpenInNewTab: true)
                    ->icon(Heroicon::OutlinedGlobeAlt)
                    ->sort(100),
                NavigationItem::make('Contrôle des billets')
                    ->url(fn () => route('billets.controle.index'), shouldOpenInNewTab: true)
                    ->icon(Heroicon::OutlinedQrCode)
                    ->group('Ventes et licences')
                    ->sort(50),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->renderHook(PanelsRenderHook::HEAD_START, fn () => Blade::render('@foreach (\App\Support\Polices::aPrecharger() as $p)<link rel="preload" href="{{ $p }}" as="font" type="font/woff2" crossorigin>@endforeach'))
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                AuthentifierAdmin::class,
                EnsureEmailIsVerified::class,
                \App\Http\Middleware\ExigerDoubleAuthentification::class,
            ]);
    }
}
