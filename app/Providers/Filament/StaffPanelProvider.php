<?php

namespace App\Providers\Filament;

use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/** Panel staf KIRA Academy (Direktur, Manajer Operasional, Admin, Instruktur). */
class StaffPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('panel')
            ->path('panel')
            // Tanpa ->login(): staf masuk lewat halaman Masuk yang sama dengan siswa dan orang tua (/masuk).
            ->brandName('KIRA Academy')
            ->brandLogo(asset('images/kira-logo.png'))
            ->brandLogoHeight('2.25rem')
            ->favicon(asset('images/kira-symbol.png'))
            ->colors([
                'primary' => Color::hex('#009B91'),
                'warning' => Color::hex('#FF8A00'),
                'gray' => Color::Slate,
            ])
            ->font('Poppins')
            // Tampilan bergaya KIRA (disetujui Stefano, 21 Des 2026): tema sendiri, sidebar bisa dikecilkan.
            ->viteTheme('resources/css/filament/panel/theme.css')
            ->darkMode(false)
            ->sidebarCollapsibleOnDesktop()
            // Menu avatar: Ganti kata sandi di halaman pengaturan yang sama untuk semua pengguna (22 Des 2026).
            ->userMenuItems([
                Action::make('ganti-kata-sandi')
                    ->label('Ganti kata sandi')
                    ->icon(Heroicon::OutlinedKey)
                    ->url(fn (): string => route('password.edit')),
            ])
            // Urutan grup menu: yang paling sering dipakai Admin di atas.
            ->navigationGroups(['Pendaftaran', 'Akademik', 'Laporan', 'Pengaturan'])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([])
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
