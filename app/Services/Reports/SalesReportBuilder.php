<?php

declare(strict_types=1);

namespace App\Services\Reports;

use App\Enums\FulfilmentMethod;
use App\Enums\OrderReturnStatus;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Settings\StoreSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class SalesReportBuilder
{
    /**
     * @return array<string, mixed>
     */
    public function build(
        CarbonImmutable $from,
        CarbonImmutable $to,
        CarbonImmutable $prevFrom,
        CarbonImmutable $prevTo,
        bool $includeFinancial,
        string $locale,
    ): array {
        $statusRows = DB::table('orders')
            ->whereBetween('created_at', [$from, $to])
            ->groupBy('status')
            ->selectRaw('
                status,
                COUNT(*) as cnt,
                COALESCE(SUM(total), 0) as sum_total,
                COALESCE(SUM(subtotal), 0) as sum_subtotal,
                COALESCE(SUM(discount_amount), 0) as sum_discount,
                COALESCE(SUM(delivery_fee), 0) as sum_fee
            ')
            ->get()
            ->keyBy('status');

        $totalOrdersCount = 0;
        $activeCount = 0;
        $deliveredCount = 0;
        $cancelledCount = 0;
        $activeRevenue = 0;
        $deliveredRevenue = 0;
        $deliveredSubtotal = 0;
        $deliveredDiscounts = 0;
        $activeDiscounts = 0;
        $deliveredFees = 0;

        $statusBreakdown = [];
        foreach (OrderStatus::cases() as $statusCase) {
            $row = $statusRows->get($statusCase->value);
            $cnt = (int) ($row->cnt ?? 0);
            $sumTotal = (int) ($row->sum_total ?? 0);
            $sumSubtotal = (int) ($row->sum_subtotal ?? 0);
            $sumDiscount = (int) ($row->sum_discount ?? 0);
            $sumFee = (int) ($row->sum_fee ?? 0);

            $totalOrdersCount += $cnt;
            if ($statusCase === OrderStatus::Cancelled) {
                $cancelledCount += $cnt;
            } else {
                $activeCount += $cnt;
                $activeRevenue += $sumTotal;
                $activeDiscounts += $sumDiscount;
            }

            if ($statusCase === OrderStatus::Delivered) {
                $deliveredCount += $cnt;
                $deliveredRevenue += $sumTotal;
                $deliveredSubtotal += $sumSubtotal;
                $deliveredDiscounts += $sumDiscount;
                $deliveredFees += $sumFee;
            }

            $statusBreakdown[] = [
                'status' => $statusCase->value,
                'label' => $statusCase->getLabel(),
                'count' => $cnt,
                'total_piasters' => $sumTotal,
            ];
        }

        $avgOrderValue = $activeCount > 0 ? (int) intdiv($activeRevenue, $activeCount) : 0;

        $prevActiveStats = Order::query()
            ->whereBetween('created_at', [$prevFrom, $prevTo])
            ->where('status', '!=', OrderStatus::Cancelled->value)
            ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(total), 0) as rev')
            ->first();

        $prevActiveCount = (int) ($prevActiveStats->cnt ?? 0);
        $prevActiveRevenue = (int) ($prevActiveStats->rev ?? 0);

        $fulfilmentRows = DB::table('orders')
            ->whereBetween('created_at', [$from, $to])
            ->where('status', '!=', OrderStatus::Cancelled->value)
            ->groupBy('fulfilment')
            ->selectRaw('fulfilment, COUNT(*) as cnt, COALESCE(SUM(total), 0) as sum_total')
            ->get()
            ->keyBy('fulfilment');

        $fulfilmentBreakdown = [];
        foreach (FulfilmentMethod::cases() as $methodCase) {
            $row = $fulfilmentRows->get($methodCase->value);
            $fulfilmentBreakdown[] = [
                'method' => $methodCase->value,
                'label' => $methodCase->getLabel(),
                'count' => (int) ($row->cnt ?? 0),
                'total_piasters' => (int) ($row->sum_total ?? 0),
            ];
        }

        $financial = $includeFinancial
            ? $this->queryFinancialSummary($from, $to, $deliveredDiscounts)
            : null;

        return [
            'total_orders_count' => $totalOrdersCount,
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
            'orders_growth_pct' => BusinessReportsService::growthPct($activeCount, $prevActiveCount),
            'revenue_growth_pct' => BusinessReportsService::growthPct($activeRevenue, $prevActiveRevenue),
            'status_breakdown' => $statusBreakdown,
            'fulfilment_breakdown' => $fulfilmentBreakdown,
            'financial' => $financial,
            'top_products' => $this->queryTopSellingProducts($from, $to, $includeFinancial, $locale),
            'slow_moving_products' => $this->querySlowMovingProducts($from, $to, $locale),
            'inventory' => $this->queryInventoryValuation($includeFinancial),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function queryFinancialSummary(CarbonImmutable $from, CarbonImmutable $to, int $deliveredDiscounts): array
    {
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

        $returnedRow = DB::table('order_return_items')
            ->join('order_returns', 'order_returns.id', '=', 'order_return_items.order_return_id')
            ->join('orders', 'orders.id', '=', 'order_returns.order_id')
            ->leftJoin('products', 'products.id', '=', 'order_return_items.product_id')
            ->whereBetween('orders.created_at', [$from, $to])
            ->where('orders.status', OrderStatus::Delivered->value)
            ->whereIn('order_returns.status', [
                OrderReturnStatus::Received->value,
                OrderReturnStatus::Refunded->value,
            ])
            ->selectRaw('
                COALESCE(SUM(order_return_items.line_refund), 0) as returned_revenue,
                COALESCE(SUM(order_return_items.quantity * COALESCE(order_return_items.unit_cost_snapshot, products.cost_price, 0)), 0) as returned_cogs
            ')
            ->first();

        $returnedRevenue = (int) ($returnedRow->returned_revenue ?? 0);
        $returnedCogs = (int) ($returnedRow->returned_cogs ?? 0);

        $merchandiseRevenue = max(0, (int) ($financialRow->merchandise_revenue ?? 0) - $deliveredDiscounts - $returnedRevenue);
        $totalCogs = max(0, (int) ($financialRow->total_cogs ?? 0) - $returnedCogs);
        $grossProfit = $merchandiseRevenue - $totalCogs;
        $grossMarginPct = $merchandiseRevenue > 0 ? round(($grossProfit / $merchandiseRevenue) * 100, 1) : 0.0;

        return [
            'delivered_merchandise_piasters' => $merchandiseRevenue,
            'delivered_cogs_piasters' => $totalCogs,
            'returned_revenue_piasters' => $returnedRevenue,
            'returned_cogs_piasters' => $returnedCogs,
            'gross_profit_piasters' => $grossProfit,
            'gross_margin_pct' => $grossMarginPct,
            'missing_cost_units' => (int) ($financialRow->missing_cost_units ?? 0),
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
        $slowProducts = Product::query()
            ->where('is_published', true)
            ->where('stock_quantity', '>', 0)
            ->whereNotExists(static function ($query) use ($from, $to): void {
                $query->select(DB::raw(1))
                    ->from('order_items')
                    ->join('orders', 'orders.id', '=', 'order_items.order_id')
                    ->whereColumn('order_items.product_id', 'products.id')
                    ->whereBetween('orders.created_at', [$from, $to])
                    ->where('orders.status', '!=', OrderStatus::Cancelled->value);
            })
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

        $row = DB::table('products')
            ->where('is_published', true)
            ->selectRaw(
                'COUNT(*) as published_count,
                 COALESCE(SUM(CASE WHEN stock_quantity > 0 THEN stock_quantity ELSE 0 END), 0) as total_units,
                 COALESCE(SUM(CASE WHEN stock_quantity > 0 AND stock_quantity <= COALESCE(min_stock, ?) THEN 1 ELSE 0 END), 0) as low_stock_count,
                 COALESCE(SUM(CASE WHEN stock_quantity <= 0 THEN 1 ELSE 0 END), 0) as out_of_stock_count,
                 COALESCE(SUM(CASE WHEN stock_quantity > 0 AND sale_price > 0 THEN stock_quantity * sale_price ELSE 0 END), 0) as retail_valuation,
                 COALESCE(SUM(CASE WHEN stock_quantity > 0 AND cost_price IS NULL THEN 1 ELSE 0 END), 0) as missing_cost_count,
                 COALESCE(SUM(CASE WHEN stock_quantity > 0 AND cost_price IS NOT NULL AND cost_price > 0 THEN stock_quantity * cost_price ELSE 0 END), 0) as cost_valuation',
                [$defaultThreshold],
            )
            ->first();

        $retailValuation = (int) ($row->retail_valuation ?? 0);
        $costValuation = (int) ($row->cost_valuation ?? 0);

        $inventory = [
            'published_products_count' => (int) ($row->published_count ?? 0),
            'total_units_in_stock' => (int) ($row->total_units ?? 0),
            'low_stock_count' => (int) ($row->low_stock_count ?? 0),
            'out_of_stock_count' => (int) ($row->out_of_stock_count ?? 0),
            'retail_valuation_piasters' => $retailValuation,
            'cost_valuation_piasters' => null,
            'expected_profit_piasters' => null,
            'missing_cost_products_count' => null,
        ];

        if ($includeFinancial) {
            $inventory['cost_valuation_piasters'] = $costValuation;
            $inventory['expected_profit_piasters'] = $retailValuation - $costValuation;
            $inventory['missing_cost_products_count'] = (int) ($row->missing_cost_count ?? 0);
        }

        return $inventory;
    }
}
