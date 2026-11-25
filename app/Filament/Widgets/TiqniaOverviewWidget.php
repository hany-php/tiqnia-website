<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Enums\AdminPermission;
use App\Enums\InquiryStatus;
use App\Enums\OrderStatus;
use App\Filament\Resources\InquiryResource;
use App\Filament\Resources\OrderResource;
use App\Filament\Resources\PageResource;
use App\Filament\Resources\ProductResource;
use App\Filament\Resources\ProjectResource;
use App\Filament\Resources\ServiceResource;
use App\Models\Inquiry;
use App\Models\Order;
use App\Models\Page;
use App\Models\Product;
use App\Models\Project;
use App\Models\Service;
use App\Models\User;
use App\Settings\StoreSettings;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class TiqniaOverviewWidget extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected ?string $heading = null;

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->hasAnyPermission([
            AdminPermission::OrdersView,
            AdminPermission::ProductsView,
            AdminPermission::InquiriesView,
            AdminPermission::PagesView,
            AdminPermission::ServicesView,
            AdminPermission::ProjectsView,
        ]);
    }

    public function getHeading(): ?string
    {
        return __('ui.admin_dashboard_overview_heading');
    }

    /**
     * @return array<int, Stat>
     */
    protected function getStats(): array
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            return [];
        }

        $stats = [];

        if ($user->hasPermission(AdminPermission::OrdersView)) {
            $newOrders = Order::query()->where('status', OrderStatus::New->value)->count();
            $totalOrders = Order::query()->count();

            $stats[] = Stat::make(__('ui.admin_stat_orders'), (string) $newOrders)
                ->description(__('ui.admin_stat_orders_desc', ['total' => $totalOrders]))
                ->descriptionIcon(Heroicon::OutlinedShoppingCart)
                ->color($newOrders > 0 ? 'warning' : 'success')
                ->url(OrderResource::getUrl('index'));
        }

        if ($user->hasPermission(AdminPermission::ProductsView)) {
            $lowStockThreshold = app(StoreSettings::class)->low_stock_threshold;
            $lowStockProducts = Product::query()
                ->whereRaw('stock_quantity <= COALESCE(min_stock, ?)', [$lowStockThreshold])
                ->count();
            $publishedProducts = Product::query()->published()->count();

            $stats[] = Stat::make(__('ui.admin_stat_low_stock'), (string) $lowStockProducts)
                ->description(__('ui.admin_stat_low_stock_desc', ['published' => $publishedProducts, 'threshold' => $lowStockThreshold]))
                ->descriptionIcon(Heroicon::OutlinedExclamationTriangle)
                ->color($lowStockProducts > 0 ? 'danger' : 'success')
                ->url(ProductResource::getUrl('index'));
        }

        if ($user->hasPermission(AdminPermission::InquiriesView)) {
            $newInquiries = Inquiry::query()->where('status', InquiryStatus::New->value)->count();
            $totalInquiries = Inquiry::query()->count();

            $stats[] = Stat::make(__('ui.admin_stat_inquiries'), (string) $newInquiries)
                ->description(__('ui.admin_stat_inquiries_desc', ['total' => $totalInquiries]))
                ->descriptionIcon(Heroicon::OutlinedInboxArrowDown)
                ->color($newInquiries > 0 ? 'warning' : 'success')
                ->url(InquiryResource::getUrl('index'));
        }

        if ($user->hasPermission(AdminPermission::PagesView)) {
            $publishedPages = Page::query()->where('is_published', true)->count();
            $totalPages = Page::query()->count();

            $stats[] = Stat::make(__('ui.admin_stat_pages'), (string) $publishedPages)
                ->description(__('ui.admin_stat_pages_desc', ['total' => $totalPages]))
                ->descriptionIcon(Heroicon::OutlinedDocumentText)
                ->color('primary')
                ->url(PageResource::getUrl('index'));
        }

        if ($user->hasPermission(AdminPermission::ServicesView)) {
            $publishedServices = Service::query()->published()->count();

            $stats[] = Stat::make(__('ui.admin_stat_services'), (string) $publishedServices)
                ->description(__('ui.admin_stat_services_desc'))
                ->descriptionIcon(Heroicon::OutlinedWrenchScrewdriver)
                ->color('info')
                ->url(ServiceResource::getUrl('index'));
        }

        if ($user->hasPermission(AdminPermission::ProjectsView)) {
            $publishedProjects = Project::query()->published()->count();
            $featuredProjects = Project::query()->published()->featured()->count();

            $stats[] = Stat::make(__('ui.admin_stat_projects'), (string) $publishedProjects)
                ->description(__('ui.admin_stat_projects_desc', ['featured' => $featuredProjects]))
                ->descriptionIcon(Heroicon::OutlinedBriefcase)
                ->color('gray')
                ->url(ProjectResource::getUrl('index'));
        }

        return $stats;
    }
}
