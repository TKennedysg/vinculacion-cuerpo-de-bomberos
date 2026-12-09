<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\EditProfile;
use App\Filament\Pages\Auth\Login;
use App\Filament\Pages\Auth\RequestPasswordReset;
use App\Filament\Pages\Auth\ResetPassword;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    private const TEMA = 'resources/css/filament/admin/theme.css';

    public function panel(Panel $panel): Panel
    {
        if ($this->temaDisponible()) {
            $panel->viteTheme(self::TEMA);
        }

        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->brandName('GESADMEN')
            ->login(Login::class)
            ->passwordReset(RequestPasswordReset::class, ResetPassword::class)
            ->profile(EditProfile::class)
            ->colors([
                'primary' => Color::Amber,
            ])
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

    /**
     * El tema compila las clases de Tailwind de las vistas propias (recaudación predial, modal de pagos).
     * Se activa cuando existe el servidor de Vite (npm run dev) o el build incluye el tema (npm run build),
     * para que el panel siga funcionando aunque alguien no haya compilado los assets.
     */
    private function temaDisponible(): bool
    {
        if (app()->runningUnitTests()) {
            return false;
        }

        if (is_file(public_path('hot'))) {
            return true;
        }

        $manifiesto = public_path('build/manifest.json');

        if (! is_file($manifiesto)) {
            return false;
        }

        $entradas = json_decode((string) file_get_contents($manifiesto), true);

        return is_array($entradas) && array_key_exists(self::TEMA, $entradas);
    }
}
