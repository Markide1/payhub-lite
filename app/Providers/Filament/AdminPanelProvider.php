<?php

namespace App\Providers\Filament;

use App\Accounts\Notifications\PayhubEmailCode;
use App\Auth\Passkeys\PasskeyAuthentication;
use App\Filament\Pages\Auth\EditAccount;
use App\Filament\Pages\DeleteAccount;
use App\Filament\Pages\Home;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Auth\MultiFactor\Email\EmailAuthentication;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\MenuItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->passwordReset()
            ->emailVerification()
            ->profile(EditAccount::class, isSimple: false)
            ->userMenuItems([
                MenuItem::make()->label('Delete my account')->url(fn (): string => DeleteAccount::getUrl())->icon(Heroicon::OutlinedTrash),
            ])
            // Two-factor login: an authenticator app, a code by email, or a passkey. Required in production (PAYHUB_REQUIRE_MFA overrides).
            ->multiFactorAuthentication([
                AppAuthentication::make()->recoverable(),
                EmailAuthentication::make()->codeNotification(PayhubEmailCode::class),
                PasskeyAuthentication::make(),
            ], isRequired: (bool) config('payhub.require_mfa'))
            ->brandName('payhub-lite')
            ->globalSearch(false)
            ->favicon('favicon.ico')
            ->renderHook(PanelsRenderHook::BODY_END, fn (): string => Blade::render("@include('filament.passkeys.script')"))
            ->sidebarCollapsibleOnDesktop()
            ->colors([
                'primary' => Color::Blue,
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->pages([
                Home::class,
                DeleteAccount::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([

            ])
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
