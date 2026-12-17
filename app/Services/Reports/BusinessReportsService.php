<?php

declare(strict_types=1);

namespace App\Services\Reports;

use App\Enums\FulfilmentMethod;
use App\Enums\InquiryStatus;
use App\Enums\OrderStatus;
use App\Models\AnalyticsDailyEvent;
use App\Models\AnalyticsDailyPage;
use App\Models\AnalyticsDailyReferrer;
use App\Models\AnalyticsDailyTraffic;
use App\Models\BlogPost;
use App\Models\Customer;
use App\Models\Inquiry;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Page;
use App\Models\Product;
use App\Models\Project;
use App\Models\Service;
use App\Models\YoutubePlaylist;
use App\Models\YoutubeVideo;
use App\Settings\StoreSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class BusinessReportsService
{
    /**
     * @var list<string>
     */
    public const PRESETS = [
        'today',
        '7d',
        '30d',
        'this_month',
        'this_year',
        'custom',
    ];

    /**
     * Resolves an analytics period and its equal-length comparison window.
     *
     * @return array{
     *     preset: string,
     *     from: CarbonImmutable,
     *     to: CarbonImmutable,
     *     prevFrom: CarbonImmutable,
     *     prevTo: CarbonImmutable,
     *     days: int
     * }
     */
    public function resolvePeriod(string $preset = '30d', ?string $customFrom = null, ?string $customTo = null): array
    {
        $now = CarbonImmutable::now();
        $normalizedPreset = in_array($preset, self::PRESETS, true) ? $preset : '30d';

        [$from, $to] = match ($normalizedPreset) {
            'today' => [$now->startOfDay(), $now->endOfDay()],
            '7d' => [$now->subDays(6)->startOfDay(), $now->endOfDay()],
            'this_month' => [$now->startOfMonth()->startOfDay(), $now->endOfDay()],
            'this_year' => [$now->startOfYear()->startOfDay(), $now->endOfDay()],
            'custom' => $this->resolveCustomRange($now, $customFrom, $customTo),
            default => [$now->subDays(29)->startOfDay(), $now->endOfDay()],
        };

        $days = max(1, (int) $from->startOfDay()->diffInDays($to->startOfDay()) + 1);
        $prevTo = $from->subDay()->endOfDay();
        $prevFrom = $prevTo->subDays($days - 1)->startOfDay();

        return [
            'preset' => $normalizedPreset,
            'from' => $from,
            'to' => $to,
            'prevFrom' => $prevFrom,
            'prevTo' => $prevTo,
            'days' => $days,
        ];
    }

    /**
     * Builds the full analytics & business report payload for the Reports Center and Excel/CSV exports.
     *
     * Security guarantee: When `$includeFinancial === false`, cost price, COGS, gross profit,
     * profit margin, and inventory cost valuation are NEVER computed or exposed.
     *
     * @return array{
     *     period: array{
     *         preset: string,
     *         from_date: string,
     *         to_date: string,
     *         prev_from_date: string,
     *         prev_to_date: string,
     *         days: int
     *     },
     *     include_financial: bool,
     *     sales: array<string, mixed>,
     *     traffic: array<string, mixed>,
     *     content: array<string, mixed>,
     *     customers: array<string, mixed>
     * }
     */
    public function build(
        string $preset = '30d',
        ?string $customFrom = null,
        ?string $customTo = null,
        bool $includeFinancial = false,
        string $locale = 'ar',
    ): array {
        $period = $this->resolvePeriod($preset, $customFrom, $customTo);

        return [
            'period' => [
                'preset' => $period['preset'],
                'from_date' => $period['from']->toDateString(),
                'to_date' => $period['to']->toDateString(),
                'prev_from_date' => $period['prevFrom']->toDateString(),
                'prev_to_date' => $period['prevTo']->toDateString(),
                'days' => $period['days'],
            ],
            'include_financial' => $includeFinancial,
            'sales' => $this->buildSalesReport($period['from'], $period['to'], $period['prevFrom'], $period['prevTo'], $includeFinancial, $locale),
            'traffic' => $this->buildTrafficReport($period['from'], $period['to'], $period['prevFrom'], $period['prevTo']),
            'content' => $this->buildContentReport($period['from'], $period['to'], $locale),
            'customers' => $this->buildCustomersAndInquiriesReport($period['from'], $period['to'], $period['prevFrom'], $period['prevTo'], $locale),
        ];
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    private function resolveCustomRange(CarbonImmutable $now, ?string $customFrom, ?string $customTo): array
    {
        try {
            $parsedFrom = $customFrom !== null && trim($customFrom) !== ''
                ? CarbonImmutable::parse($customFrom)->startOfDay()
                : $now->subDays(29)->startOfDay();
            $parsedTo = $customTo !== null && trim($customTo) !== ''
                ? CarbonImmutable::parse($customTo)->endOfDay()
                : $now->endOfDay();
        } catch (\Throwable) {
            return [$now->subDays(29)->startOfDay(), $now->endOfDay()];
        }

        if ($parsedFrom->greaterThan($parsedTo)) {
            return [$parsedTo->startOfDay(), $parsedFrom->endOfDay()];
        }

        // Cap custom spans at 3 years so report aggregations stay bounded.
        if ($parsedFrom->diffInDays($parsedTo) > 1096) {
            $parsedFrom = $parsedTo->subDays(1096)->startOfDay();
        }

        return [$parsedFrom, $parsedTo];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildSalesReport(
        CarbonImmutable $from,
        CarbonImmutable $to,
        CarbonImmutable $prevFrom,
        CarbonImmutable $prevTo,
        bool $includeFinancial,
        string $locale,
    ): array {
        $orders = Order::query()
            ->whereBetween('created_at', [$from, $to])
            ->get(['id', 'status', 'fulfilment', 'subtotal', 'discount_amount', 'delivery_fee', 'total']);

        $activeOrders = $orders->filter(static fn (Order $o): bool => $o->status !== OrderStatus::Cancelled);
        $deliveredOrders = $orders->filter(static fn (Order $o): bool => $o->status === OrderStatus::Delivered);
        $cancelledOrders = $orders->filter(static fn (Order $o): bool => $o->status === OrderStatus::Cancelled);

        $activeRevenue = (int) $activeOrders->sum('total');
        $deliveredRevenue = (int) $deliveredOrders->sum('total');
        $deliveredSubtotal = (int) $deliveredOrders->sum('subtotal');
        $deliveredDiscounts = (int) $deliveredOrders->sum('discount_amount');
        $activeDiscounts = (int) $activeOrders->sum('discount_amount');
        $deliveredFees = (int) $deliveredOrders->sum('delivery_fee');
        $activeCount = $activeOrders->count();
        $deliveredCount = $deliveredOrders->count();
        $cancelledCount = $cancelledOrders->count();

        $avgOrderValue = $activeCount > 0 ? (int) intdiv($activeRevenue, $activeCount) : 0;

        $prevActiveStats = Order::query()
            ->whereBetween('created_at', [$prevFrom, $prevTo])
            ->where('status', '!=', OrderStatus::Cancelled->value)
            ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(total), 0) as rev')
            ->first();

        $prevActiveCount = (int) ($prevActiveStats->cnt ?? 0);
        $prevActiveRevenue = (int) ($prevActiveStats->rev ?? 0);

        $statusBreakdown = [];
        foreach (OrderStatus::cases() as $statusCase) {
            $group = $orders->filter(static fn (Order $o): bool => $o->status === $statusCase);
            $statusBreakdown[] = [
                'status' => $statusCase->value,
                'label' => $statusCase->getLabel(),
                'count' => $group->count(),
                'total_piasters' => (int) $group->sum('total'),
            ];
        }

        $fulfilmentBreakdown = [];
        foreach (FulfilmentMethod::cases() as $methodCase) {
            $group = $activeOrders->filter(static fn (Order $o): bool => $o->fulfilment === $methodCase);
            $fulfilmentBreakdown[] = [
                'method' => $methodCase->value,
                'label' => $methodCase->getLabel(),
                'count' => $group->count(),
                'total_piasters' => (int) $group->sum('total'),
            ];
        }

        $financial = null;
        if ($includeFinancial) {
            $financialRow = DB::table('order_items')
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->leftJoin('products', 'products.id', '=', 'order_items.product_id')
                ->whereBetween('orders.created_at', [$from, $to])
                ->where('orders.status', OrderStatus::Delivered->value)
                ->selectRaw('
                    COALESCE(SUM(order_items.line_total), 0) as merchandise_revenue,
                    COALESCE(SUM(order_items.quantity * COALESCE(order_items.unit_cost_snapshot, products.cost_price, 0)), 0) as total_cogs,
                    COALESCE(SUM(CASE WHEN COALESCE(order_items.unit_cost_snapshot, products.cost_price) IS NULL THEN order_items.quantity ELSE 0 END), 0) as missing_cost_units
                ')
                ->first();

            $merchandiseRevenue = max(0, (int) ($financialRow->merchandise_revenue ?? 0) - $deliveredDiscounts);
            $totalCogs = (int) ($financialRow->total_cogs ?? 0);
            $grossProfit = $merchandiseRevenue - $totalCogs;
            $grossMarginPct = $merchandiseRevenue > 0 ? round(($grossProfit / $merchandiseRevenue) * 100, 1) : 0.0;

            $financial = [
                'delivered_merchandise_piasters' => $merchandiseRevenue,
                'delivered_cogs_piasters' => $totalCogs,
                'gross_profit_piasters' => $grossProfit,
                'gross_margin_pct' => $grossMarginPct,
                'missing_cost_units' => (int) ($financialRow->missing_cost_units ?? 0),
            ];
        }

        $topProducts = $this->queryTopSellingProducts($from, $to, $includeFinancial, $locale);
        $slowMovingProducts = $this->querySlowMovingProducts($from, $to, $locale);
        $inventory = $this->queryInventoryValuation($includeFinancial);

        return [
            'total_orders_count' => $orders->count(),
            'active_orders_count' => $activeCount,
            'delivered_orders_count' => $deliveredCount,
            'cancelled_orders_count' => $cancelledCount,
            'active_revenue_piasters' => $activeRevenue,
            'delivered_revenue_piasters' => $deliveredRevenue,
            'delivered_subtotal_piasters' => $deliveredSubtotal,
            'delivered_discounts_piasters' => $deliveredDiscounts,
            'active_discounts_piasters' => $activeDiscounts,
            'delivered_delivery_fees_piasters' => $deliveredFees,
            'avg_order_value_piasters' => $avgOrderValue,
            'orders_growth_pct' => $this->growthPct($activeCount, $prevActiveCount),
            'revenue_growth_pct' => $this->growthPct($activeRevenue, $prevActiveRevenue),
            'status_breakdown' => $statusBreakdown,
            'fulfilment_breakdown' => $fulfilmentBreakdown,
            'financial' => $financial,
            'top_products' => $topProducts,
            'slow_moving_products' => $slowMovingProducts,
            'inventory' => $inventory,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function queryTopSellingProducts(
        CarbonImmutable $from,
        CarbonImmutable $to,
        bool $includeFinancial,
        string $locale,
    ): array {
        $query = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->leftJoin('products', 'products.id', '=', 'order_items.product_id')
            ->whereBetween('orders.created_at', [$from, $to])
            ->where('orders.status', '!=', OrderStatus::Cancelled->value)
            ->groupBy('order_items.product_id', 'order_items.product_slug', 'order_items.product_name')
            ->orderByDesc('units_sold')
            ->limit(10);

        if ($includeFinancial) {
            $query->selectRaw('
                order_items.product_id,
                order_items.product_slug,
                MAX(order_items.product_name) as fallback_name,
                COALESCE(SUM(order_items.quantity), 0) as units_sold,
                COALESCE(SUM(order_items.line_total), 0) as revenue_piasters,
                COALESCE(SUM(order_items.quantity * COALESCE(order_items.unit_cost_snapshot, products.cost_price, 0)), 0) as cogs_piasters
            ');
        } else {
            $query->selectRaw('
                order_items.product_id,
                order_items.product_slug,
                MAX(order_items.product_name) as fallback_name,
                COALESCE(SUM(order_items.quantity), 0) as units_sold,
                COALESCE(SUM(order_items.line_total), 0) as revenue_piasters
            ');
        }

        $rows = $query->get();
        $productIds = $rows->pluck('product_id')->filter()->unique()->values()->all();
        $productsById = Product::query()
            ->whereIn('id', $productIds)
            ->get(['id', 'name', 'slug', 'barcode'])
            ->keyBy('id');

        $result = [];
        foreach ($rows as $row) {
            $product = $row->product_id !== null ? $productsById->get((int) $row->product_id) : null;
            $name = $product instanceof Product
                ? (string) ($product->getTranslation('name', $locale) ?: $product->getTranslation('name', 'ar'))
                : (string) $row->fallback_name;
            $revenue = (int) $row->revenue_piasters;

            $item = [
                'product_id' => $row->product_id !== null ? (int) $row->product_id : null,
                'name' => $name,
                'slug' => $product instanceof Product ? $product->slug : (string) $row->product_slug,
                'barcode' => $product instanceof Product ? ($product->barcode ?? '') : '',
                'units_sold' => (int) $row->units_sold,
                'revenue_piasters' => $revenue,
            ];

            if ($includeFinancial) {
                $cogs = (int) ($row->cogs_piasters ?? 0);
                $profit = $revenue - $cogs;
                $item['cogs_piasters'] = $cogs;
                $item['profit_piasters'] = $profit;
                $item['margin_pct'] = $revenue > 0 ? round(($profit / $revenue) * 100, 1) : 0.0;
            }

            $result[] = $item;
        }

        return $result;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function querySlowMovingProducts(CarbonImmutable $from, CarbonImmutable $to, string $locale): array
    {
        $soldProductIds = OrderItem::query()
            ->whereHas('order', static function ($q) use ($from, $to): void {
                $q->whereBetween('created_at', [$from, $to])
                    ->where('status', '!=', OrderStatus::Cancelled->value);
            })
            ->whereNotNull('product_id')
            ->distinct()
            ->pluck('product_id')
            ->all();

        $slowProducts = Product::query()
            ->where('is_published', true)
            ->where('stock_quantity', '>', 0)
            ->when($soldProductIds !== [], static fn ($q) => $q->whereNotIn('id', $soldProductIds))
            ->orderByRaw('(stock_quantity * sale_price) DESC')
            ->limit(10)
            ->get(['id', 'name', 'slug', 'barcode', 'stock_quantity', 'sale_price']);

        $result = [];
        foreach ($slowProducts as $product) {
            $result[] = [
                'id' => $product->id,
                'name' => (string) ($product->getTranslation('name', $locale) ?: $product->getTranslation('name', 'ar')),
                'slug' => $product->slug,
                'barcode' => $product->barcode ?? '',
                'stock_quantity' => (int) $product->stock_quantity,
                'sale_price_piasters' => (int) $product->sale_price,
                'retail_value_piasters' => (int) $product->stock_quantity * (int) $product->sale_price,
            ];
        }

        return $result;
    }

    /**
     * @return array<string, mixed>
     */
    private function queryInventoryValuation(bool $includeFinancial): array
    {
        $defaultThreshold = max(1, (int) app(StoreSettings::class)->low_stock_threshold);

        $products = Product::query()
            ->where('is_published', true)
            ->get(['id', 'stock_quantity', 'min_stock', 'sale_price', 'cost_price']);

        $totalUnits = 0;
        $lowStockCount = 0;
        $outOfStockCount = 0;
        $retailValuation = 0;
        $costValuation = 0;
        $missingCostCount = 0;

        foreach ($products as $product) {
            $qty = max(0, (int) $product->stock_quantity);
            $effectiveMin = $product->effectiveMinStock($defaultThreshold);

            if ($qty === 0) {
                $outOfStockCount++;
            } elseif ($qty <= $effectiveMin) {
                $lowStockCount++;
            }

            if ($qty > 0) {
                $totalUnits += $qty;
                $retailValuation += $qty * max(0, (int) $product->sale_price);

                if ($includeFinancial) {
                    if ($product->cost_price === null) {
                        $missingCostCount++;
                    } else {
                        $costValuation += $qty * max(0, (int) $product->cost_price);
                    }
                }
            }
        }

        $inventory = [
            'published_products_count' => $products->count(),
            'total_units_in_stock' => $totalUnits,
            'low_stock_count' => $lowStockCount,
            'out_of_stock_count' => $outOfStockCount,
            'retail_valuation_piasters' => $retailValuation,
            'cost_valuation_piasters' => null,
            'expected_profit_piasters' => null,
            'missing_cost_products_count' => null,
        ];

        if ($includeFinancial) {
            $inventory['cost_valuation_piasters'] = $costValuation;
            $inventory['expected_profit_piasters'] = $retailValuation - $costValuation;
            $inventory['missing_cost_products_count'] = $missingCostCount;
        }

        return $inventory;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildTrafficReport(
        CarbonImmutable $from,
        CarbonImmutable $to,
        CarbonImmutable $prevFrom,
        CarbonImmutable $prevTo,
    ): array {
        $fromDate = $from->toDateString();
        $toDate = $to->toDateString();
        $prevFromDate = $prevFrom->toDateString();
        $prevToDate = $prevTo->toDateString();

        $rows = AnalyticsDailyTraffic::query()
            ->whereBetween('date', [$fromDate, $toDate])
            ->get(['date', 'locale', 'device_type', 'views_count', 'unique_visitors_count']);

        $totalViews = (int) $rows->sum('views_count');
        $totalUnique = (int) $rows->sum('unique_visitors_count');

        $prevTotals = AnalyticsDailyTraffic::query()
            ->whereBetween('date', [$prevFromDate, $prevToDate])
            ->selectRaw('COALESCE(SUM(views_count), 0) as views, COALESCE(SUM(unique_visitors_count), 0) as uniq')
            ->first();

        $prevViews = (int) ($prevTotals->views ?? 0);
        $prevUnique = (int) ($prevTotals->uniq ?? 0);

        $dailyMap = [];
        foreach ($rows as $row) {
            $date = $row->date->toDateString();
            if (! isset($dailyMap[$date])) {
                $dailyMap[$date] = ['date' => $date, 'views' => 0, 'unique_visitors' => 0];
            }
            $dailyMap[$date]['views'] += (int) $row->views_count;
            $dailyMap[$date]['unique_visitors'] += (int) $row->unique_visitors_count;
        }
        ksort($dailyMap);

        $localeBreakdown = ['ar' => 0, 'en' => 0];
        $deviceBreakdown = ['mobile' => 0, 'desktop' => 0, 'tablet' => 0];
        foreach ($rows as $row) {
            $loc = (string) $row->locale;
            $dev = (string) $row->device_type;
            $localeBreakdown[$loc] = ($localeBreakdown[$loc] ?? 0) + (int) $row->views_count;
            $deviceBreakdown[$dev] = ($deviceBreakdown[$dev] ?? 0) + (int) $row->views_count;
        }

        $topReferrers = AnalyticsDailyReferrer::query()
            ->whereBetween('date', [$fromDate, $toDate])
            ->groupBy('source_host', 'source_category')
            ->orderByDesc('visits_total')
            ->limit(10)
            ->selectRaw('source_host, source_category, COALESCE(SUM(visits_count), 0) as visits_total')
            ->get()
            ->map(static fn (AnalyticsDailyReferrer $r): array => [
                'host' => $r->source_host,
                'category' => $r->source_category,
                'visits' => (int) ($r->getAttribute('visits_total') ?? 0),
            ])
            ->values()
            ->all();

        $eventTotals = AnalyticsDailyEvent::query()
            ->whereBetween('date', [$fromDate, $toDate])
            ->groupBy('event_name')
            ->selectRaw('event_name, COALESCE(SUM(events_count), 0) as total')
            ->pluck('total', 'event_name')
            ->all();

        $whatsappClicks = (int) ($eventTotals['whatsapp_click'] ?? 0);
        $phoneClicks = (int) ($eventTotals['phone_click'] ?? 0);
        $addToCart = (int) ($eventTotals['add_to_cart'] ?? 0);
        $videoPlay = (int) ($eventTotals['video_play'] ?? 0);

        $inquiriesCount = Inquiry::query()->whereBetween('created_at', [$from, $to])->count();
        $activeOrdersCount = Order::query()
            ->whereBetween('created_at', [$from, $to])
            ->where('status', '!=', OrderStatus::Cancelled->value)
            ->count();

        $checkoutConversionPct = $addToCart > 0
            ? min(100.0, round(($activeOrdersCount / $addToCart) * 100, 1))
            : 0.0;

        $leadSignals = $whatsappClicks + $phoneClicks + $inquiriesCount + $activeOrdersCount;
        $visitorToLeadPct = $totalViews > 0
            ? round(($leadSignals / $totalViews) * 100, 2)
            : 0.0;

        return [
            'total_views' => $totalViews,
            'total_unique_visitors' => $totalUnique,
            'views_growth_pct' => $this->growthPct($totalViews, $prevViews),
            'unique_growth_pct' => $this->growthPct($totalUnique, $prevUnique),
            'daily_series' => array_values($dailyMap),
            'locale_breakdown' => $localeBreakdown,
            'device_breakdown' => $deviceBreakdown,
            'top_referrers' => $topReferrers,
            'events' => [
                'whatsapp_click' => $whatsappClicks,
                'phone_click' => $phoneClicks,
                'add_to_cart' => $addToCart,
                'video_play' => $videoPlay,
                'inquiries' => $inquiriesCount,
                'orders_placed' => $activeOrdersCount,
                'checkout_conversion_pct' => $checkoutConversionPct,
                'visitor_to_lead_pct' => $visitorToLeadPct,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildContentReport(CarbonImmutable $from, CarbonImmutable $to, string $locale): array
    {
        $fromDate = $from->toDateString();
        $toDate = $to->toDateString();

        $rawPages = AnalyticsDailyPage::query()
            ->whereBetween('date', [$fromDate, $toDate])
            ->groupBy('path', 'entity_type', 'entity_id')
            ->orderByDesc('views_total')
            ->limit(60)
            ->selectRaw('path, entity_type, entity_id, COALESCE(SUM(views_count), 0) as views_total, COALESCE(SUM(unique_visitors_count), 0) as unique_total')
            ->get();

        $titles = $this->resolveEntityTitles($rawPages, $locale);

        $allPages = [];
        $byType = [
            'service' => [],
            'product' => [],
            'blog_post' => [],
            'video' => [],
        ];

        foreach ($rawPages as $row) {
            $type = $row->entity_type;
            $id = $row->entity_id !== null ? (int) $row->entity_id : null;
            $key = $id !== null ? "{$type}:{$id}" : '';
            $title = $key !== '' && isset($titles[$key]) ? $titles[$key] : $row->path;

            $entry = [
                'path' => $row->path,
                'title' => $title,
                'entity_type' => $type,
                'entity_id' => $id,
                'views' => (int) ($row->getAttribute('views_total') ?? 0),
                'unique_visitors' => (int) ($row->getAttribute('unique_total') ?? 0),
            ];

            if (count($allPages) < 15) {
                $allPages[] = $entry;
            }

            if (isset($byType[$type]) && count($byType[$type]) < 5) {
                $byType[$type][] = $entry;
            }
        }

        return [
            'top_pages' => $allPages,
            'top_services' => $byType['service'],
            'top_products' => $byType['product'],
            'top_blog_posts' => $byType['blog_post'],
            'top_videos' => $byType['video'],
        ];
    }

    /**
     * @param  Collection<int, AnalyticsDailyPage>  $rows
     * @return array<string, string>
     */
    private function resolveEntityTitles(Collection $rows, string $locale): array
    {
        $idsByType = [];
        foreach ($rows as $row) {
            if ($row->entity_id !== null) {
                $idsByType[$row->entity_type][] = (int) $row->entity_id;
            }
        }

        $titles = [];

        if (! empty($idsByType['service'])) {
            foreach (Service::query()->whereIn('id', array_unique($idsByType['service']))->get(['id', 'title']) as $m) {
                $titles['service:'.$m->id] = (string) ($m->getTranslation('title', $locale) ?: $m->getTranslation('title', 'ar'));
            }
        }
        if (! empty($idsByType['project'])) {
            foreach (Project::query()->whereIn('id', array_unique($idsByType['project']))->get(['id', 'title']) as $m) {
                $titles['project:'.$m->id] = (string) ($m->getTranslation('title', $locale) ?: $m->getTranslation('title', 'ar'));
            }
        }
        if (! empty($idsByType['product'])) {
            foreach (Product::query()->whereIn('id', array_unique($idsByType['product']))->get(['id', 'name']) as $m) {
                $titles['product:'.$m->id] = (string) ($m->getTranslation('name', $locale) ?: $m->getTranslation('name', 'ar'));
            }
        }
        if (! empty($idsByType['blog_post'])) {
            foreach (BlogPost::query()->whereIn('id', array_unique($idsByType['blog_post']))->get(['id', 'title']) as $m) {
                $titles['blog_post:'.$m->id] = (string) ($m->getTranslation('title', $locale) ?: $m->getTranslation('title', 'ar'));
            }
        }
        if (! empty($idsByType['video'])) {
            foreach (YoutubeVideo::query()->whereIn('id', array_unique($idsByType['video']))->get(['id', 'title']) as $m) {
                $titles['video:'.$m->id] = (string) ($m->getTranslation('title', $locale) ?: $m->getTranslation('title', 'ar'));
            }
        }
        if (! empty($idsByType['playlist'])) {
            foreach (YoutubePlaylist::query()->whereIn('id', array_unique($idsByType['playlist']))->get(['id', 'title']) as $m) {
                $titles['playlist:'.$m->id] = (string) ($m->getTranslation('title', $locale) ?: $m->getTranslation('title', 'ar'));
            }
        }
        if (! empty($idsByType['page'])) {
            foreach (Page::query()->whereIn('id', array_unique($idsByType['page']))->get(['id', 'title']) as $m) {
                $titles['page:'.$m->id] = (string) ($m->getTranslation('title', $locale) ?: $m->getTranslation('title', 'ar'));
            }
        }

        return $titles;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildCustomersAndInquiriesReport(
        CarbonImmutable $from,
        CarbonImmutable $to,
        CarbonImmutable $prevFrom,
        CarbonImmutable $prevTo,
        string $locale,
    ): array {
        $totalCustomers = Customer::query()->count();
        $newCustomers = Customer::query()->whereBetween('created_at', [$from, $to])->count();
        $prevNewCustomers = Customer::query()->whereBetween('created_at', [$prevFrom, $prevTo])->count();

        $repeatBuyersSubquery = DB::table('orders')
            ->select('customer_id')
            ->whereNotNull('customer_id')
            ->where('status', '!=', OrderStatus::Cancelled->value)
            ->groupBy('customer_id')
            ->havingRaw('COUNT(*) >= 2');

        $repeatCustomersCount = (int) DB::query()
            ->fromSub($repeatBuyersSubquery, 'repeat_buyers')
            ->count();

        $registeredCustomersWithOrders = (int) Order::query()
            ->whereBetween('created_at', [$from, $to])
            ->whereNotNull('customer_id')
            ->where('status', '!=', OrderStatus::Cancelled->value)
            ->distinct('customer_id')
            ->count('customer_id');

        $guestOrdersCount = Order::query()
            ->whereBetween('created_at', [$from, $to])
            ->whereNull('customer_id')
            ->where('status', '!=', OrderStatus::Cancelled->value)
            ->count();

        $topCustomersRows = DB::table('orders')
            ->join('customers', 'customers.id', '=', 'orders.customer_id')
            ->whereBetween('orders.created_at', [$from, $to])
            ->where('orders.status', '!=', OrderStatus::Cancelled->value)
            ->groupBy('customers.id', 'customers.name', 'customers.phone')
            ->orderByDesc('total_spent')
            ->limit(10)
            ->selectRaw('customers.id, customers.name, customers.phone, COUNT(orders.id) as orders_count, COALESCE(SUM(orders.total), 0) as total_spent')
            ->get()
            ->map(static fn (object $row): array => [
                'id' => (int) $row->id,
                'name' => (string) $row->name,
                'phone' => (string) $row->phone,
                'orders_count' => (int) $row->orders_count,
                'total_spent_piasters' => (int) $row->total_spent,
            ])
            ->values()
            ->all();

        $inquiries = Inquiry::query()
            ->whereBetween('created_at', [$from, $to])
            ->get(['id', 'status', 'service_slug']);

        $prevInquiries = Inquiry::query()->whereBetween('created_at', [$prevFrom, $prevTo])->count();

        $inquiriesByStatus = [];
        foreach (InquiryStatus::cases() as $statusCase) {
            $inquiriesByStatus[] = [
                'status' => $statusCase->value,
                'label' => $statusCase->getLabel(),
                'count' => $inquiries->filter(static fn (Inquiry $i): bool => (string) $i->getRawOriginal('status') === $statusCase->value)->count(),
            ];
        }

        $serviceSlugs = $inquiries->pluck('service_slug')->filter()->unique()->values()->all();
        $servicesBySlug = Service::query()
            ->whereIn('slug', $serviceSlugs)
            ->get(['slug', 'title'])
            ->keyBy('slug');

        $serviceCounts = [];
        foreach ($inquiries as $inq) {
            $slug = trim((string) ($inq->service_slug ?? ''));
            $key = $slug !== '' ? $slug : '__general__';
            $serviceCounts[$key] = ($serviceCounts[$key] ?? 0) + 1;
        }
        arsort($serviceCounts);

        $topInquiryServices = [];
        foreach (array_slice($serviceCounts, 0, 8, true) as $key => $count) {
            if ($key === '__general__') {
                $label = __('ui.admin_reports_general_inquiry');
            } else {
                $service = $servicesBySlug->get($key);
                $label = $service instanceof Service
                    ? (string) ($service->getTranslation('title', $locale) ?: $service->getTranslation('title', 'ar'))
                    : $key;
            }
            $topInquiryServices[] = [
                'slug' => $key,
                'label' => $label,
                'count' => $count,
            ];
        }

        return [
            'total_customers' => $totalCustomers,
            'new_customers' => $newCustomers,
            'new_customers_growth_pct' => $this->growthPct($newCustomers, $prevNewCustomers),
            'repeat_customers' => $repeatCustomersCount,
            'active_ordering_customers' => $registeredCustomersWithOrders,
            'guest_orders_count' => $guestOrdersCount,
            'top_customers' => $topCustomersRows,
            'inquiries_total' => $inquiries->count(),
            'inquiries_growth_pct' => $this->growthPct($inquiries->count(), $prevInquiries),
            'inquiries_by_status' => $inquiriesByStatus,
            'top_inquiry_services' => $topInquiryServices,
        ];
    }

    private function growthPct(int $current, int $previous): ?float
    {
        if ($previous === 0) {
            return $current > 0 ? 100.0 : null;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }
}
