<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use App\Enums\AdminNavigationGroup;
use App\Filament\Widgets\TiqniaOverviewWidget;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Enums\ThemeMode;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Illuminate\Contracts\View\View;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use LaraZeus\SpatieTranslatable\SpatieTranslatablePlugin;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->profile()
            ->multiFactorAuthentication(
                providers: [
                    AppAuthentication::make()
                        ->recoverable()
                        ->brandName('Tiqnia'),
                ],
                isRequired: false,
            )
            ->brandName('تقنية | Tiqnia')
            ->brandLogo(static fn (): View => view('filament.brand-logo'))
            ->brandLogoHeight('2.5rem')
            ->darkMode(true)
            ->defaultThemeMode(ThemeMode::Light)
            ->sidebarCollapsibleOnDesktop()
            ->maxContentWidth(Width::Full)
            ->navigationGroups(AdminNavigationGroup::class)
            ->colors([
                'primary' => Color::hex('#3D4199'),
                'info' => Color::hex('#0284C7'),
                'success' => Color::hex('#16A34A'),
                'warning' => Color::hex('#D97706'),
                'danger' => Color::hex('#DC2626'),
                'gray' => Color::Slate,
            ])
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                static fn (): View => view('filament.pwa-head'),
            )
            ->renderHook(
                PanelsRenderHook::STYLES_AFTER,
                static fn (): View => view('filament.admin-styles'),
            )
            ->renderHook(
                PanelsRenderHook::USER_MENU_BEFORE,
                static fn (): View => view('filament.topbar-pwa-install'),
            )
            ->renderHook(
                PanelsRenderHook::USER_MENU_BEFORE,
                static fn (): View => view('filament.topbar-theme-switcher'),
            )
            ->renderHook(
                PanelsRenderHook::CONTENT_START,
                static fn (): View => view('filament.security-alert-banner'),
            )
            ->renderHook(
                PanelsRenderHook::CONTENT_START,
                static fn (): View => view('filament.video-discovery-banner'),
            )
            ->plugin(
                SpatieTranslatablePlugin::make()
                    ->defaultLocales(['ar', 'en'])
            )
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
                TiqniaOverviewWidget::class,
            ])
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
                Authenticate::class,
            ]);
    }
}
