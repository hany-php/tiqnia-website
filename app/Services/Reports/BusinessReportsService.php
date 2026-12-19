<?php

declare(strict_types=1);

namespace App\Services\Reports;

use Carbon\CarbonImmutable;

final class BusinessReportsService
{
    public const MAX_RANGE_DAYS = 1096;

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

    public function __construct(
        private readonly ?SalesReportBuilder $salesBuilder = null,
        private readonly ?TrafficReportBuilder $trafficBuilder = null,
        private readonly ?ContentReportBuilder $contentBuilder = null,
        private readonly ?CustomersInquiriesReportBuilder $customersBuilder = null,
    ) {}

    /**
     * Resolves an analytics period and its equal-length comparison window.
     *
     * @return array{
     *     preset: string,
     *     from: CarbonImmutable,
     *     to: CarbonImmutable,
     *     prevFrom: CarbonImmutable,
     *     prevTo: CarbonImmutable,
     *     days: int,
     *     isCapped: bool
     * }
     */
    public function resolvePeriod(string $preset = '30d', ?string $customFrom = null, ?string $customTo = null): array
    {
        $now = CarbonImmutable::now();
        $normalizedPreset = in_array($preset, self::PRESETS, true) ? $preset : '30d';
        $isCapped = false;

        if ($normalizedPreset === 'custom') {
            [$from, $to, $isCapped] = $this->resolveCustomRange($now, $customFrom, $customTo);
        } else {
            [$from, $to] = match ($normalizedPreset) {
                'today' => [$now->startOfDay(), $now->endOfDay()],
                '7d' => [$now->subDays(6)->startOfDay(), $now->endOfDay()],
                'this_month' => [$now->startOfMonth()->startOfDay(), $now->endOfDay()],
                'this_year' => [$now->startOfYear()->startOfDay(), $now->endOfDay()],
                default => [$now->subDays(29)->startOfDay(), $now->endOfDay()],
            };
        }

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
            'isCapped' => $isCapped,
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
     *         days: int,
     *         max_range_days: int,
     *         is_capped: bool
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

        $sales = ($this->salesBuilder ?? new SalesReportBuilder)->build(
            $period['from'],
            $period['to'],
            $period['prevFrom'],
            $period['prevTo'],
            $includeFinancial,
            $locale,
        );
        $traffic = ($this->trafficBuilder ?? new TrafficReportBuilder)->build(
            $period['from'],
            $period['to'],
            $period['prevFrom'],
            $period['prevTo'],
        );
        $content = ($this->contentBuilder ?? new ContentReportBuilder)->build(
            $period['from'],
            $period['to'],
            $locale,
        );
        $customers = ($this->customersBuilder ?? new CustomersInquiriesReportBuilder)->build(
            $period['from'],
            $period['to'],
            $period['prevFrom'],
            $period['prevTo'],
            $locale,
        );

        return [
            'period' => [
                'preset' => $period['preset'],
                'from_date' => $period['from']->toDateString(),
                'to_date' => $period['to']->toDateString(),
                'prev_from_date' => $period['prevFrom']->toDateString(),
                'prev_to_date' => $period['prevTo']->toDateString(),
                'days' => $period['days'],
                'max_range_days' => self::MAX_RANGE_DAYS,
                'is_capped' => $period['isCapped'],
            ],
            'include_financial' => $includeFinancial,
            'sales' => $sales,
            'traffic' => $traffic,
            'content' => $content,
            'customers' => $customers,
        ];
    }

    public static function growthPct(int $current, int $previous): ?float
    {
        if ($previous === 0) {
            return $current > 0 ? 100.0 : null;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable, 2: bool}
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
            return [$now->subDays(29)->startOfDay(), $now->endOfDay(), false];
        }

        if ($parsedFrom->greaterThan($parsedTo)) {
            return [$parsedTo->startOfDay(), $parsedFrom->endOfDay(), false];
        }

        $isCapped = false;
        // Cap custom spans at 3 years so report aggregations stay bounded.
        if ($parsedFrom->diffInDays($parsedTo) > self::MAX_RANGE_DAYS) {
            $parsedFrom = $parsedTo->subDays(self::MAX_RANGE_DAYS)->startOfDay();
            $isCapped = true;
        }

        return [$parsedFrom, $parsedTo, $isCapped];
    }
}
