<?php

namespace App\Providers\Filament;

use App\Filament\Pages\SwitchProperty;
use App\Filament\Pages\SwitchTenant;
use App\Http\Middleware\InitializeTenancyFromSession;
use App\Http\Middleware\RequirePropertySelected;
use App\Http\Middleware\RequireTenantSelected;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Facades\FilamentView;
use Filament\Widgets;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AppPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('app')
            ->path('app')
            ->login()
            ->colors(['primary' => Color::Amber])

            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')

            // keep this explicit so routes always exist
            ->pages([
                Pages\Dashboard::class,
                SwitchTenant::class,
                SwitchProperty::class,
            ])

            ->widgets([
                Widgets\AccountWidget::class,
                Widgets\FilamentInfoWidget::class,
            ])

            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
                InitializeTenancyFromSession::class,
//                RequireTenantSelected::class,
//                RequirePropertySelected::class,
            ])
            ->authMiddleware([
                Authenticate::class,
                RequireTenantSelected::class,
                RequirePropertySelected::class,
                ]);
    }

    public function boot(): void
    {
        FilamentView::registerRenderHook(
            'panels::topbar.start',
            fn () => view('filament.topbar.switchers'),
        );
    }
}
