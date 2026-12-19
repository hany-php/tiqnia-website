<?php

declare(strict_types=1);

namespace App\Services\Reports;

use App\Enums\OrderStatus;
use App\Models\AnalyticsDailyEvent;
use App\Models\AnalyticsDailyReferrer;
use App\Models\AnalyticsDailyTraffic;
use App\Models\Inquiry;
use App\Models\Order;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class TrafficReportBuilder
{
    /**
     * @return array<string, mixed>
     */
    public function build(
        CarbonImmutable $from,
        CarbonImmutable $to,
        CarbonImmutable $prevFrom,
        CarbonImmutable $prevTo,
    ): array {
        $fromDate = $from->toDateString();
        $toDate = $to->toDateString();
        $prevFromDate = $prevFrom->toDateString();
        $prevToDate = $prevTo->toDateString();

        $totalsRow = AnalyticsDailyTraffic::query()
            ->whereBetween('date', [$fromDate, $toDate])
            ->selectRaw('COALESCE(SUM(views_count), 0) as views, COALESCE(SUM(unique_visitors_count), 0) as uniq')
            ->first();

        $totalViews = (int) ($totalsRow->views ?? 0);
        $totalUnique = (int) ($totalsRow->uniq ?? 0);

        $prevTotals = AnalyticsDailyTraffic::query()
            ->whereBetween('date', [$prevFromDate, $prevToDate])
            ->selectRaw('COALESCE(SUM(views_count), 0) as views, COALESCE(SUM(unique_visitors_count), 0) as uniq')
            ->first();

        $prevViews = (int) ($prevTotals->views ?? 0);
        $prevUnique = (int) ($prevTotals->uniq ?? 0);

        $dailyMap = DB::table('analytics_daily_traffic')
            ->whereBetween('date', [$fromDate, $toDate])
            ->groupBy('date')
            ->orderBy('date')
            ->limit(BusinessReportsService::MAX_RANGE_DAYS)
            ->selectRaw('date, COALESCE(SUM(views_count), 0) as views, COALESCE(SUM(unique_visitors_count), 0) as unique_visitors')
            ->get()
            ->map(static fn (object $row): array => [
                'date' => (string) $row->date,
                'views' => (int) $row->views,
                'unique_visitors' => (int) $row->unique_visitors,
            ])
            ->values()
            ->all();

        $localeBreakdown = ['ar' => 0, 'en' => 0];
        $localeRows = DB::table('analytics_daily_traffic')
            ->whereBetween('date', [$fromDate, $toDate])
            ->groupBy('locale')
            ->selectRaw('locale, COALESCE(SUM(views_count), 0) as views')
            ->get();
        foreach ($localeRows as $row) {
            $loc = (string) $row->locale;
            $localeBreakdown[$loc] = (int) $row->views;
        }

        $deviceBreakdown = ['mobile' => 0, 'desktop' => 0, 'tablet' => 0];
        $deviceRows = DB::table('analytics_daily_traffic')
            ->whereBetween('date', [$fromDate, $toDate])
            ->groupBy('device_type')
            ->selectRaw('device_type, COALESCE(SUM(views_count), 0) as views')
            ->get();
        foreach ($deviceRows as $row) {
            $dev = (string) $row->device_type;
            $deviceBreakdown[$dev] = (int) $row->views;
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
            'views_growth_pct' => BusinessReportsService::growthPct($totalViews, $prevViews),
            'unique_growth_pct' => BusinessReportsService::growthPct($totalUnique, $prevUnique),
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
}
