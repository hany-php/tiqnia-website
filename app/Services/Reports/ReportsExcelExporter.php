<?php

declare(strict_types=1);

namespace App\Services\Reports;

use App\Support\Money;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ReportsExcelExporter
{
    public function __construct(
        private readonly BusinessReportsService $reportsService,
    ) {}

    public function exportXlsx(
        string $preset,
        ?string $customFrom,
        ?string $customTo,
        bool $includeFinancial,
        string $locale = 'ar',
    ): StreamedResponse {
        $report = $this->reportsService->build($preset, $customFrom, $customTo, $includeFinancial, $locale);
        $spreadsheet = $this->buildWorkbook($report, $locale);
        $fileName = 'tiqnia-report-'.$report['period']['from_date'].'-to-'.$report['period']['to_date'].'.xlsx';

        return response()->streamDownload(static function () use ($spreadsheet): void {
            try {
                (new XlsxWriter($spreadsheet))->save('php://output');
            } finally {
                $spreadsheet->disconnectWorksheets();
                unset($spreadsheet);
            }
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function exportCsv(
        string $preset,
        ?string $customFrom,
        ?string $customTo,
        bool $includeFinancial,
        string $locale = 'ar',
    ): StreamedResponse {
        $report = $this->reportsService->build($preset, $customFrom, $customTo, $includeFinancial, $locale);
        $rows = $this->buildFlatCsvRows($report, $locale);
        $sanitizedRows = array_map(
            fn (array $row): array => array_map(fn (mixed $cell): string => (string) $this->sanitizeCell($cell), $row),
            $rows,
        );
        $fileName = 'tiqnia-report-'.$report['period']['from_date'].'-to-'.$report['period']['to_date'].'.csv';

        return response()->streamDownload(static function () use ($sanitizedRows): void {
            $handle = fopen('php://output', 'wb');
            if ($handle === false) {
                return;
            }

            // Write UTF-8 BOM for clean Arabic Excel opening without allocating a Spreadsheet DOM.
            fwrite($handle, "\xEF\xBB\xBF");
            foreach ($sanitizedRows as $row) {
                fputcsv($handle, $row, ',', '"', '');
            }
            fclose($handle);
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @param  array<string, mixed>  $report
     */
    private function buildWorkbook(array $report, string $locale): Spreadsheet
    {
        $isFinancial = (bool) ($report['include_financial'] ?? false);
        $spreadsheet = new Spreadsheet;

        // Sheet 1: Sales & Financial Summary (with financial metrics ONLY if $isFinancial === true)
        $salesSheet = $spreadsheet->getActiveSheet();
        $salesSheet->setTitle(__('ui.admin_reports_sheet_sales'));
        $salesRows = [
            [__('ui.admin_reports_col_metric'), __('ui.admin_reports_col_value')],
            [__('ui.admin_reports_period_label'), $report['period']['from_date'].' → '.$report['period']['to_date']],
            [__('ui.admin_reports_active_orders'), (int) $report['sales']['active_orders_count']],
            [__('ui.admin_reports_delivered_orders'), (int) $report['sales']['delivered_orders_count']],
            [__('ui.admin_reports_cancelled_orders'), (int) $report['sales']['cancelled_orders_count']],
            [__('ui.admin_reports_active_revenue'), Money::format((int) $report['sales']['active_revenue_piasters'], $locale)],
            [__('ui.admin_reports_delivered_revenue'), Money::format((int) $report['sales']['delivered_revenue_piasters'], $locale)],
            [__('ui.admin_reports_delivered_discounts'), Money::format((int) ($report['sales']['delivered_discounts_piasters'] ?? 0), $locale)],
            [__('ui.admin_reports_avg_order_value'), Money::format((int) $report['sales']['avg_order_value_piasters'], $locale)],
            [__('ui.admin_reports_inv_retail_val'), Money::format((int) $report['sales']['inventory']['retail_valuation_piasters'], $locale)],
        ];

        if ($isFinancial && is_array($report['sales']['financial'])) {
            $fin = $report['sales']['financial'];
            $salesRows[] = [__('ui.admin_reports_cogs'), Money::format((int) $fin['delivered_cogs_piasters'], $locale)];
            $salesRows[] = [__('ui.admin_reports_gross_profit'), Money::format((int) $fin['gross_profit_piasters'], $locale)];
            $salesRows[] = [__('ui.admin_reports_gross_margin'), $fin['gross_margin_pct'].'%'];
            $salesRows[] = [__('ui.admin_reports_inv_cost_val'), Money::format((int) $report['sales']['inventory']['cost_valuation_piasters'], $locale)];
            $salesRows[] = [__('ui.admin_reports_inv_expected_profit'), Money::format((int) $report['sales']['inventory']['expected_profit_piasters'], $locale)];
        }

        $salesRows[] = [];
        $salesRows[] = [__('ui.admin_reports_status_breakdown'), __('ui.admin_reports_col_orders_count'), __('ui.admin_reports_col_total')];
        foreach ($report['sales']['status_breakdown'] as $statusRow) {
            $salesRows[] = [
                (string) $statusRow['label'],
                (int) $statusRow['count'],
                Money::format((int) $statusRow['total_piasters'], $locale),
            ];
        }
        $this->populateSheet($salesSheet, $salesRows, 3, $locale);

        // Sheet 2: Top Selling & Slow-Moving Products
        $productsSheet = $spreadsheet->createSheet();
        $productsSheet->setTitle(__('ui.admin_reports_sheet_products'));
        $topHeader = [
            __('ui.admin_reports_col_product'),
            __('ui.admin_reports_col_barcode'),
            __('ui.admin_reports_col_units_sold'),
            __('ui.admin_reports_col_revenue'),
        ];
        if ($isFinancial) {
            $topHeader[] = __('ui.admin_reports_cogs');
            $topHeader[] = __('ui.admin_reports_gross_profit');
            $topHeader[] = __('ui.admin_reports_gross_margin');
        }
        $productRows = [$topHeader];

        foreach ($report['sales']['top_products'] as $p) {
            $row = [
                (string) $p['name'],
                (string) $p['barcode'],
                (int) $p['units_sold'],
                Money::format((int) $p['revenue_piasters'], $locale),
            ];
            if ($isFinancial) {
                $row[] = Money::format((int) ($p['cogs_piasters'] ?? 0), $locale);
                $row[] = Money::format((int) ($p['profit_piasters'] ?? 0), $locale);
                $row[] = ($p['margin_pct'] ?? 0).'%';
            }
            $productRows[] = $row;
        }

        $productRows[] = [];
        $productRows[] = [__('ui.admin_reports_slow_moving_title'), __('ui.admin_reports_col_barcode'), __('ui.admin_reports_col_stock'), __('ui.admin_reports_inv_retail_val')];
        foreach ($report['sales']['slow_moving_products'] as $sp) {
            $productRows[] = [
                (string) $sp['name'],
                (string) $sp['barcode'],
                (int) $sp['stock_quantity'],
                Money::format((int) $sp['retail_value_piasters'], $locale),
            ];
        }
        $this->populateSheet($productsSheet, $productRows, count($topHeader), $locale);

        // Sheet 3: Traffic & Conversion Events
        $trafficSheet = $spreadsheet->createSheet();
        $trafficSheet->setTitle(__('ui.admin_reports_sheet_traffic'));
        $events = $report['traffic']['events'];
        $trafficRows = [
            [__('ui.admin_reports_col_metric'), __('ui.admin_reports_col_value')],
            [__('ui.admin_reports_total_views'), (int) $report['traffic']['total_views']],
            [__('ui.admin_reports_unique_visitors'), (int) $report['traffic']['total_unique_visitors']],
            [__('ui.admin_reports_whatsapp_clicks'), (int) $events['whatsapp_click']],
            [__('ui.admin_reports_phone_clicks'), (int) $events['phone_click']],
            [__('ui.admin_reports_add_to_cart'), (int) $events['add_to_cart']],
            [__('ui.admin_reports_video_plays'), (int) $events['video_play']],
            [__('ui.admin_reports_checkout_conv'), $events['checkout_conversion_pct'].'%'],
            [],
            [__('ui.admin_reports_col_date'), __('ui.admin_reports_total_views'), __('ui.admin_reports_unique_visitors')],
        ];
        foreach ($report['traffic']['daily_series'] as $day) {
            $trafficRows[] = [(string) $day['date'], (int) $day['views'], (int) $day['unique_visitors']];
        }
        $this->populateSheet($trafficSheet, $trafficRows, 3, $locale);

        // Sheet 4: Content & Customers
        $contentSheet = $spreadsheet->createSheet();
        $contentSheet->setTitle(__('ui.admin_reports_sheet_content'));
        $contentRows = [
            [__('ui.admin_reports_col_page'), __('ui.admin_reports_col_path'), __('ui.admin_reports_total_views'), __('ui.admin_reports_unique_visitors')],
        ];
        foreach ($report['content']['top_pages'] as $pageRow) {
            $contentRows[] = [
                (string) $pageRow['title'],
                (string) $pageRow['path'],
                (int) $pageRow['views'],
                (int) $pageRow['unique_visitors'],
            ];
        }
        $contentRows[] = [];
        $contentRows[] = [__('ui.admin_reports_customers_top_title'), __('ui.admin_reports_col_phone'), __('ui.admin_reports_col_orders_count'), __('ui.admin_reports_col_total')];
        foreach ($report['customers']['top_customers'] as $custRow) {
            $contentRows[] = [
                (string) $custRow['name'],
                (string) $custRow['phone'],
                (int) $custRow['orders_count'],
                Money::format((int) $custRow['total_spent_piasters'], $locale),
            ];
        }
        $this->populateSheet($contentSheet, $contentRows, 4, $locale);

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    /**
     * @param  array<string, mixed>  $report
     * @return list<list<mixed>>
     */
    private function buildFlatCsvRows(array $report, string $locale): array
    {
        $isFinancial = (bool) ($report['include_financial'] ?? false);
        $rows = [
            [__('ui.admin_reports_col_section'), __('ui.admin_reports_col_metric'), __('ui.admin_reports_col_value'), __('ui.admin_reports_col_extra')],
            ['period', __('ui.admin_reports_period_label'), $report['period']['from_date'].' -> '.$report['period']['to_date'], ''],
            ['sales', __('ui.admin_reports_active_orders'), (int) $report['sales']['active_orders_count'], ''],
            ['sales', __('ui.admin_reports_delivered_orders'), (int) $report['sales']['delivered_orders_count'], ''],
            ['sales', __('ui.admin_reports_active_revenue'), Money::format((int) $report['sales']['active_revenue_piasters'], $locale), ''],
            ['sales', __('ui.admin_reports_delivered_revenue'), Money::format((int) $report['sales']['delivered_revenue_piasters'], $locale), ''],
            ['sales', __('ui.admin_reports_inv_retail_val'), Money::format((int) $report['sales']['inventory']['retail_valuation_piasters'], $locale), ''],
        ];

        if ($isFinancial && is_array($report['sales']['financial'])) {
            $fin = $report['sales']['financial'];
            $rows[] = ['financial', __('ui.admin_reports_cogs'), Money::format((int) $fin['delivered_cogs_piasters'], $locale), ''];
            $rows[] = ['financial', __('ui.admin_reports_gross_profit'), Money::format((int) $fin['gross_profit_piasters'], $locale), $fin['gross_margin_pct'].'%'];
            $rows[] = ['financial', __('ui.admin_reports_inv_cost_val'), Money::format((int) $report['sales']['inventory']['cost_valuation_piasters'], $locale), ''];
            $rows[] = ['financial', __('ui.admin_reports_inv_expected_profit'), Money::format((int) $report['sales']['inventory']['expected_profit_piasters'], $locale), ''];
        }

        foreach ($report['sales']['top_products'] as $p) {
            $extra = $isFinancial
                ? Money::format((int) ($p['profit_piasters'] ?? 0), $locale).' ('.($p['margin_pct'] ?? 0).'%)'
                : '';
            $rows[] = ['top_product', (string) $p['name'], (int) $p['units_sold'].' | '.Money::format((int) $p['revenue_piasters'], $locale), $extra];
        }

        $rows[] = ['traffic', __('ui.admin_reports_total_views'), (int) $report['traffic']['total_views'], ''];
        $rows[] = ['traffic', __('ui.admin_reports_unique_visitors'), (int) $report['traffic']['total_unique_visitors'], ''];
        $rows[] = ['traffic', __('ui.admin_reports_whatsapp_clicks'), (int) $report['traffic']['events']['whatsapp_click'], ''];
        $rows[] = ['traffic', __('ui.admin_reports_phone_clicks'), (int) $report['traffic']['events']['phone_click'], ''];
        $rows[] = ['traffic', __('ui.admin_reports_add_to_cart'), (int) $report['traffic']['events']['add_to_cart'], ''];

        return $rows;
    }

    /**
     * @param  list<list<mixed>>  $rows
     */
    private function populateSheet(Worksheet $sheet, array $rows, int $columnCount, string $locale): void
    {
        $sheet->setRightToLeft($locale === 'ar');

        foreach ($rows as $rowIndex => $row) {
            if ($row === []) {
                continue;
            }
            $sanitized = array_map(fn (mixed $cell): mixed => $this->sanitizeCell($cell), $row);
            $sheet->fromArray([$sanitized], null, 'A'.($rowIndex + 1), true);
        }

        $lastColumn = Coordinate::stringFromColumnIndex(max(1, $columnCount));
        $headerRange = "A1:{$lastColumn}1";
        $sheet->getStyle($headerRange)->getFont()->setBold(true);
        $sheet->getStyle($headerRange)->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFE8EEF7');
        $sheet->getStyle($headerRange)->getAlignment()
            ->setHorizontal($locale === 'ar' ? Alignment::HORIZONTAL_RIGHT : Alignment::HORIZONTAL_LEFT)
            ->setVertical(Alignment::VERTICAL_CENTER);

        for ($col = 1; $col <= $columnCount; $col++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($col))->setAutoSize(true);
        }
    }

    private function sanitizeCell(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        $trimmed = ltrim($value);
        if ($trimmed !== '' && in_array($trimmed[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
