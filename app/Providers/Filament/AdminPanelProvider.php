<?php

namespace App\Providers\Filament;

use App\Filament\Curator\Pages\ListMedia;
use App\Http\Middleware\SetAdminLocale;
use Awcodes\Curator\CuratorPlugin;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Assets\Css;
use Filament\Support\Colors\Color;
use Filament\Tables\View\TablesRenderHook;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Contracts\View\View;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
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
            ->brandName('Lemon Scented Tea')
            ->brandLogo(asset('figma-assets/c6c22c65-e565-4464-8acd-8dd235f3f7f6.svg'))
            ->brandLogoHeight('4rem')
            ->favicon(asset('favicon.svg').'?v=2')
            ->colors([
                'primary' => Color::Amber,
            ])
            ->viteTheme('resources/css/filament/theme.css')
            ->renderHook(
                TablesRenderHook::CONTENT_BEFORE,
                fn (array $data): View => view('filament.curator.media-type-filter', [
                    'livewire' => $data['table']->getLivewire(),
                    'records' => $data['records'],
                ]),
                scopes: ListMedia::class,
            )
            ->plugins([
                CuratorPlugin::make(),
            ])
            ->assets([
                Css::make('filament-admin', asset('css/filament/admin.css')),
            ])
            ->navigationGroups([
                "Pagina's",
                NavigationGroup::make('Beheer')
                    ->collapsible(false)
                    ->extraSidebarAttributes(['class' => 'lemon-admin-users-nav-group']),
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
            ->middleware([
                SetAdminLocale::class,
            ], isPersistent: true)
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
