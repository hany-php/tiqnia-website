<?php

declare(strict_types=1);

namespace App\Services\Reports;

use App\Enums\InquiryStatus;
use App\Enums\OrderStatus;
use App\Models\Customer;
use App\Models\Inquiry;
use App\Models\Order;
use App\Models\Service;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class CustomersInquiriesReportBuilder
{
    /**
     * @return array<string, mixed>
     */
    public function build(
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

        $inquiryStatusCounts = DB::table('inquiries')
            ->whereBetween('created_at', [$from, $to])
            ->groupBy('status')
            ->selectRaw('status, COUNT(*) as cnt')
            ->pluck('cnt', 'status')
            ->all();

        $prevInquiries = Inquiry::query()->whereBetween('created_at', [$prevFrom, $prevTo])->count();

        $inquiriesTotal = 0;
        $inquiriesByStatus = [];
        foreach (InquiryStatus::cases() as $statusCase) {
            $count = (int) ($inquiryStatusCounts[$statusCase->value] ?? 0);
            $inquiriesTotal += $count;
            $inquiriesByStatus[] = [
                'status' => $statusCase->value,
                'label' => $statusCase->getLabel(),
                'count' => $count,
            ];
        }

        $topServiceRows = DB::table('inquiries')
            ->whereBetween('created_at', [$from, $to])
            ->selectRaw("CASE WHEN service_slug IS NULL OR TRIM(service_slug) = '' THEN '__general__' ELSE TRIM(service_slug) END as service_key, COUNT(*) as cnt")
            ->groupBy('service_key')
            ->orderByDesc('cnt')
            ->limit(8)
            ->get();

        $serviceSlugs = $topServiceRows
            ->pluck('service_key')
            ->filter(static fn (mixed $key): bool => is_string($key) && $key !== '__general__')
            ->values()
            ->all();

        $servicesBySlug = $serviceSlugs !== []
            ? Service::query()->whereIn('slug', $serviceSlugs)->get(['slug', 'title'])->keyBy('slug')
            : collect();

        $topInquiryServices = [];
        foreach ($topServiceRows as $serviceRow) {
            $key = (string) $serviceRow->service_key;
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
                'count' => (int) $serviceRow->cnt,
            ];
        }

        return [
            'total_customers' => $totalCustomers,
            'new_customers' => $newCustomers,
            'new_customers_growth_pct' => BusinessReportsService::growthPct($newCustomers, $prevNewCustomers),
            'repeat_customers' => $repeatCustomersCount,
            'active_ordering_customers' => $registeredCustomersWithOrders,
            'guest_orders_count' => $guestOrdersCount,
            'top_customers' => $topCustomersRows,
            'inquiries_total' => $inquiriesTotal,
            'inquiries_growth_pct' => BusinessReportsService::growthPct($inquiriesTotal, $prevInquiries),
            'inquiries_by_status' => $inquiriesByStatus,
            'top_inquiry_services' => $topInquiryServices,
        ];
    }
}
