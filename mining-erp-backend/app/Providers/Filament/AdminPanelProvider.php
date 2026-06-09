<?php

namespace App\Providers\Filament;

use App\Filament\Auth\EditProfile;
use App\Filament\Pages\ActionCenter;
use App\Filament\Pages\AuditTrail;
use App\Filament\Pages\ComplianceReporting;
use App\Filament\Pages\ConflictMonitor;
use App\Filament\Pages\NotificationsInbox;
use App\Filament\Pages\OperationsReporting;
use App\Filament\Pages\PayrollReporting;
use App\Filament\Pages\SecurityCenter;
use App\Filament\Pages\SupplyChainReporting;
use App\Filament\Pages\SystemLogBoard;
use App\Filament\Pages\ValidationBoard;
use App\Filament\Widgets\ExtendedModulesOverview;
use App\Models\WorkflowNotification;
use App\Http\Middleware\ApplyPanelUserPreferences;
use App\Filament\Widgets\OperationsOverview;
use App\Filament\Widgets\ShiftStatusChart;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Facades\Filament;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Navigation\MenuItem;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\Widgets\AccountWidget;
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
            ->profile(EditProfile::class, isSimple: false)
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->brandName('MineOS Control')
            ->maxContentWidth(Width::Full)
            ->colors([
                'primary' => Color::Orange,
            ])
            ->userMenuItems([
                'profile' => MenuItem::make()
                    ->label(__('panel.profile.navigation'))
                    ->url(fn (): string => Filament::getProfileUrl()),
                'notifications' => MenuItem::make()
                    ->label(function (): string {
                        if (! auth()->id()) {
                            return __('panel.notifications.navigation');
                        }

                        $count = WorkflowNotification::query()
                            ->where('user_id', auth()->id())
                            ->whereNull('read_at')
                            ->count();

                        $criticalCount = WorkflowNotification::query()
                            ->where('user_id', auth()->id())
                            ->whereNull('read_at')
                            ->where('severity', 'danger')
                            ->count();

                        if ($criticalCount > 0) {
                            return __('panel.notifications.navigation_urgent', ['count' => $criticalCount]);
                        }

                        return $count > 0
                            ? __('panel.notifications.navigation_with_count', ['count' => $count])
                            : __('panel.notifications.navigation');
                    })
                    ->url(fn (): string => NotificationsInbox::getUrl()),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
                ValidationBoard::class,
                ConflictMonitor::class,
                ActionCenter::class,
                OperationsReporting::class,
                PayrollReporting::class,
                SupplyChainReporting::class,
                ComplianceReporting::class,
                AuditTrail::class,
                NotificationsInbox::class,
                SecurityCenter::class,
                SystemLogBoard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                OperationsOverview::class,
                ExtendedModulesOverview::class,
                ShiftStatusChart::class,
                AccountWidget::class,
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
                ApplyPanelUserPreferences::class,
            ]);
    }
}
