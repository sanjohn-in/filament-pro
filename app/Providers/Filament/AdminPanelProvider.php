<?php

namespace App\Providers\Filament;

use App\Filament\Admin\Resources\Donations\Widgets\DonationStatsWidget;
use App\Filament\Admin\Resources\Guests\Widgets\DonationChartWidget;
use App\Filament\Admin\Widgets\EventOverviewWidget;
use App\Filament\Admin\Widgets\RecentGiftWidget;
use App\Filament\Admin\Widgets\RecentRsvpWidget;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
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
            ->renderHook(
                PanelsRenderHook::TOPBAR_LOGO_BEFORE,
                fn (): string => Blade::render('
                    <a href="/admin/clear-category"
                       class="mr-3 inline-flex items-center text-gray-700 hover:text-gray-900">
                        <x-heroicon-o-arrow-left style="width:24px"/>
                    </a>
                ')
            )
            ->path('admin')
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->login()
            ->colors([
                'primary' => Color::Amber,
            ])
            ->brandName('ត្រឡប់')
            ->topNavigation()
            ->discoverResources(in: app_path('Filament/Admin/Resources'), for: 'App\Filament\Admin\Resources')
            ->discoverPages(in: app_path('Filament/Admin/Pages'), for: 'App\Filament\Admin\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                EventOverviewWidget::class,
                RecentRsvpWidget::class,
                RecentGiftWidget::class,
                DonationStatsWidget::class,
                DonationChartWidget::class,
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
                'category.selected'
            ])
            ->spa()
            ->globalSearch(false) 
            ->authMiddleware([
                Authenticate::class,
            ]);
            
            
    }
}
