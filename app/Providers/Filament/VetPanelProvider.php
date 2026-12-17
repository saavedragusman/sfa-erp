<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use App\Filament\Auth\Login;
use App\Filament\Auth\ResetStaffPassword;
use App\Support\Branding\ClinicBranding;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Enums\Width;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class VetPanelProvider extends PanelProvider
{
    public const ID = 'vet';

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id(self::ID)
            ->path('vet')
            ->login(Login::class)
            ->darkMode(false)
            // DESIGN.md §5 (prototipo 05): el contenido ocupa todo el ancho útil, no los 1280 px por defecto.
            ->maxContentWidth(Width::Full)
            ->sidebarWidth('260px')
            ->globalSearchKeyBindings(['command+k', 'ctrl+k'])
            ->navigationGroups(['Operación Clínica', 'Gestión', 'Sistema'])
            ->passwordReset(resetAction: ResetStaffPassword::class)
            ->brandName(fn (): string => app(ClinicBranding::class)->name())
            ->brandLogo(fn (): Htmlable => new HtmlString(
                view('filament.partials.sidebar-brand', [
                    'name' => app(ClinicBranding::class)->name(),
                    'logoUrl' => app(ClinicBranding::class)->logoUrl(),
                ])->render(),
            ))
            ->brandLogoHeight('auto')
            ->colors(fn (): array => ['primary' => app(ClinicBranding::class)->primaryColor()])
            // DESIGN.md §3: own panel theme, and the clinic's tokens are injected in <head>.
            ->viteTheme('resources/css/filament/vet/theme.css')
            ->renderHook(
                PanelsRenderHook::STYLES_AFTER,
                fn (): View => view('partials.design-tokens', [
                    'primary' => app(ClinicBranding::class)->primaryColor(),
                ]),
            )
            ->renderHook(
                PanelsRenderHook::USER_MENU_BEFORE,
                fn (): View => view('filament.partials.topbar-notifications'),
            )
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
                FilamentInfoWidget::class,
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
