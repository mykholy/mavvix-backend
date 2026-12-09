<?php
namespace App\Providers\Filament;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Pages\Dashboard;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Filament\Auth\MultiFactor\App\AppAuthentication;
class AdminPanelProvider extends PanelProvider {
 public function panel(Panel $panel):Panel {
  return $panel->default()->id('admin')->path('admin')->login()
   ->brandName('Mavvix Software')->profile()
   ->brandLogo('/brand/logo-light.png')->darkModeBrandLogo('/brand/logo-dark.png')
   ->defaultAvatarProvider(\App\Filament\AvatarProviders\LocalAccountAvatar::class)
   ->brandLogoHeight('2.5rem')->favicon('/brand/icon-192.png')
   ->colors(['primary'=>Color::Blue])
   ->multiFactorAuthentication([AppAuthentication::make()->recoverable()],isRequired:true)
   ->discoverResources(in:app_path('Filament/Resources'),for:'App\\Filament\\Resources')
   ->pages([Dashboard::class])
   ->widgets([\App\Filament\Widgets\LeadStats::class])
   ->middleware([EncryptCookies::class,AddQueuedCookiesToResponse::class,StartSession::class,
     AuthenticateSession::class,ShareErrorsFromSession::class,VerifyCsrfToken::class,
     SubstituteBindings::class,DisableBladeIconComponents::class,DispatchServingFilamentEvent::class])
   ->authMiddleware([Authenticate::class]);
 }
}
