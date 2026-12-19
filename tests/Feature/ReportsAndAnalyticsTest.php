<?php

declare(strict_types=1);

use App\Enums\AdminPermission;
use App\Enums\FulfilmentMethod;
use App\Enums\OrderStatus;
use App\Filament\Pages\ManageReportsCenter;
use App\Models\AnalyticsDailyEvent;
use App\Models\AnalyticsDailyPage;
use App\Models\AnalyticsDailyReferrer;
use App\Models\AnalyticsDailyTraffic;
use App\Models\Customer;
use App\Models\Inquiry;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use App\Services\OrderPlacementService;
use App\Services\Reports\BusinessReportsService;
use App\Services\Reports\ReportsExcelExporter;
use App\Support\SpreadsheetFileReader;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;

it('tracks public page views without cookies or IP storage and deduplicates same-day uniques', function (): void {
    $this->seed(DatabaseSeeder::class);
    Cache::flush();

    // Ensure analytics schema strictly contains zero IP or User-Agent columns.
    expect(Schema::getColumnListing('analytics_daily_traffic'))->not->toContain('ip', 'ip_address', 'user_agent')
        ->and(Schema::getColumnListing('analytics_daily_pages'))->not->toContain('ip', 'ip_address', 'user_agent')
        ->and(Schema::getColumnListing('analytics_daily_referrers'))->not->toContain('ip', 'ip_address', 'user_agent')
        ->and(Schema::getColumnListing('analytics_daily_events'))->not->toContain('ip', 'ip_address', 'user_agent');

    $mobileUa = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148 Safari/604.1';

    $this->withServerVariables([
        'REMOTE_ADDR' => '197.50.10.25',
        'HTTP_USER_AGENT' => $mobileUa,
        'HTTP_REFERER' => 'https://www.google.com/search?q=tiqnia',
    ])->get('/')->assertOk();

    // Same visitor refreshes immediately -> views increment to 2, unique_visitors stays 1.
    $this->withServerVariables([
        'REMOTE_ADDR' => '197.50.10.25',
        'HTTP_USER_AGENT' => $mobileUa,
        'HTTP_REFERER' => 'https://www.google.com/search?q=tiqnia',
    ])->get('/')->assertOk();

    $traffic = AnalyticsDailyTraffic::query()->first();
    $page = AnalyticsDailyPage::query()->where('path', '/')->first();
    $ref = AnalyticsDailyReferrer::query()->where('source_host', 'google.com')->first();

    expect($traffic)->not->toBeNull()
        ->and($traffic?->locale)->toBe('ar')
        ->and($traffic?->device_type)->toBe('mobile')
        ->and($traffic?->views_count)->toBe(2)
        ->and($traffic?->unique_visitors_count)->toBe(1)
        ->and($page?->views_count)->toBe(2)
        ->and($page?->unique_visitors_count)->toBe(1)
        ->and($ref?->source_category)->toBe('search')
        ->and($ref?->visits_count)->toBe(2);
});

it('skips bots, lighthouse, prefetch requests, and admin/system paths from analytics', function (): void {
    $this->seed(DatabaseSeeder::class);
    Cache::flush();

    $this->withHeaders(['User-Agent' => 'Googlebot/2.1 (+http://www.google.com/bot.html)'])
        ->get('/')->assertOk();

    $this->withHeaders(['User-Agent' => 'Mozilla/5.0 Chrome-Lighthouse'])
        ->get('/')->assertOk();

    $this->withHeaders([
        'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/125.0 Safari/537.36',
        'Sec-Purpose' => 'prefetch',
    ])->get('/')->assertOk();

    $this->withHeaders(['User-Agent' => 'Mozilla/5.0 Chrome/125.0'])
        ->get('/sitemap.xml')->assertOk();

    $this->withHeaders(['User-Agent' => 'Mozilla/5.0 Chrome/125.0'])
        ->get('/admin/login')->assertOk();

    expect(AnalyticsDailyTraffic::query()->count())->toBe(0)
        ->and(AnalyticsDailyPage::query()->count())->toBe(0)
        ->and(AnalyticsDailyReferrer::query()->count())->toBe(0);
});

it('accepts valid conversion beacons, rejects invalid events with 422, and rate-limits excessive beacons', function (): void {
    $this->seed(DatabaseSeeder::class);

    $this->withHeaders(['User-Agent' => 'Mozilla/5.0 Chrome/125.0'])
        ->postJson('/analytics/event', ['event_name' => 'whatsapp_click', 'locale' => 'ar'])
        ->assertNoContent();

    $this->withHeaders(['User-Agent' => 'Mozilla/5.0 Chrome/125.0'])
        ->postJson('/analytics/event', ['event_name' => 'add_to_cart', 'locale' => 'ar'])
        ->assertNoContent();

    $this->withHeaders(['User-Agent' => 'Mozilla/5.0 Chrome/125.0'])
        ->postJson('/analytics/event', ['event_name' => 'malicious_probe', 'locale' => 'ar'])
        ->assertStatus(422);

    $wa = AnalyticsDailyEvent::query()->where('event_name', 'whatsapp_click')->first();
    $cart = AnalyticsDailyEvent::query()->where('event_name', 'add_to_cart')->first();

    expect($wa?->events_count)->toBe(1)
        ->and($cart?->events_count)->toBe(1);

    // Exhaust the 60/min rate limiter for analytics-events.
    for ($i = 0; $i < 60; $i++) {
        $resp = $this->withHeaders(['User-Agent' => 'Mozilla/5.0 Chrome/125.0'])
            ->postJson('/analytics/event', ['event_name' => 'phone_click', 'locale' => 'ar']);
        if ($resp->getStatusCode() === 429) {
            expect($resp->getStatusCode())->toBe(429);

            return;
        }
    }

    $this->withHeaders(['User-Agent' => 'Mozilla/5.0 Chrome/125.0'])
        ->postJson('/analytics/event', ['event_name' => 'phone_click', 'locale' => 'ar'])
        ->assertStatus(429);
});

it('freezes unit_cost_snapshot on order placement and excludes cancelled orders from sales & profit', function (): void {
    $this->seed(DatabaseSeeder::class);
    Mail::fake();

    $category = ProductCategory::query()->create([
        'slug' => 'rep-cat-1',
        'name' => ['ar' => 'قسم التقارير', 'en' => 'Reports Category'],
        'is_active' => true,
        'sort_order' => 1,
    ]);

    $soldProduct = Product::query()->create([
        'product_category_id' => $category->id,
        'slug' => 'report-test-camera',
        'barcode' => 'REP-CAM-001',
        'name' => ['ar' => 'كاميرا تقارير', 'en' => 'Report Test Camera'],
        'sale_price' => 10000, // 100.00 EGP
        'cost_price' => 6000,  // 60.00 EGP
        'stock_quantity' => 10,
        'is_published' => true,
        'sort_order' => 1,
    ]);

    $slowProduct = Product::query()->create([
        'product_category_id' => $category->id,
        'slug' => 'report-slow-switch',
        'barcode' => 'REP-SW-999',
        'name' => ['ar' => 'سويتش راكد', 'en' => 'Slow Switch'],
        'sale_price' => 50000, // 500.00 EGP
        'cost_price' => 30000, // 300.00 EGP
        'stock_quantity' => 4,
        'is_published' => true,
        'sort_order' => 2,
    ]);

    $customer = Customer::query()->create([
        'name' => 'أحمد عميل',
        'phone' => '01099988877',
        'email' => 'buyer@example.com',
        'password' => 'SecretPass123!',
        'locale' => 'ar',
        'is_active' => true,
        'consent_accepted_at' => now(),
    ]);

    /** @var OrderPlacementService $placer */
    $placer = app(OrderPlacementService::class);

    $deliveredOrder = $placer->place(
        payload: [
            'name' => $customer->name,
            'phone' => $customer->phone,
            'email' => $customer->email,
            'customer_id' => $customer->id,
            'fulfilment' => FulfilmentMethod::Pickup,
            'delivery_address' => null,
            'locale' => 'ar',
        ],
        cartLines: [
            $soldProduct->id => 2,
        ],
    );
    $deliveredOrder->forceFill(['status' => OrderStatus::Delivered])->save();

    // Update product cost price AFTER the order — the snapshot must stay 6000!
    $soldProduct->forceFill(['cost_price' => 8500])->save();

    $cancelledOrder = $placer->place(
        payload: [
            'name' => $customer->name,
            'phone' => $customer->phone,
            'email' => $customer->email,
            'customer_id' => $customer->id,
            'fulfilment' => FulfilmentMethod::Pickup,
            'delivery_address' => null,
            'locale' => 'ar',
        ],
        cartLines: [
            $soldProduct->id => 3,
        ],
    );
    $cancelledOrder->forceFill(['status' => OrderStatus::Cancelled])->save();

    $secondActiveOrder = $placer->place(
        payload: [
            'name' => $customer->name,
            'phone' => $customer->phone,
            'email' => $customer->email,
            'customer_id' => $customer->id,
            'fulfilment' => FulfilmentMethod::Pickup,
            'delivery_address' => null,
            'locale' => 'ar',
        ],
        cartLines: [
            $soldProduct->id => 1,
        ],
    );

    expect($deliveredOrder->items()->first()?->unit_cost_snapshot)->toBe(6000)
        ->and($secondActiveOrder->items()->first()?->unit_cost_snapshot)->toBe(8500);

    Inquiry::query()->create([
        'name' => 'زائر استفسار',
        'phone' => '01012345678',
        'email' => 'inq@example.com',
        'message' => 'استفسار كاميرات',
        'locale' => 'ar',
        'consent_accepted_at' => now(),
    ]);

    /** @var BusinessReportsService $service */
    $service = app(BusinessReportsService::class);
    $report = $service->build('30d', includeFinancial: true, locale: 'ar');

    // Active revenue = deliveredOrder (20000) + secondActiveOrder (10000) = 30000 (cancelled 30000 excluded).
    // Delivered COGS = 2 * 6000 = 12000; Delivered revenue = 20000; Gross profit = 8000 (40.0%).
    expect($report['sales']['active_orders_count'])->toBe(2)
        ->and($report['sales']['delivered_orders_count'])->toBe(1)
        ->and($report['sales']['cancelled_orders_count'])->toBe(1)
        ->and($report['sales']['active_revenue_piasters'])->toBe(30000)
        ->and($report['sales']['delivered_revenue_piasters'])->toBe(20000)
        ->and($report['sales']['financial']['delivered_cogs_piasters'])->toBe(12000)
        ->and($report['sales']['financial']['gross_profit_piasters'])->toBe(8000)
        ->and($report['sales']['financial']['gross_margin_pct'])->toBe(40.0)
        ->and($report['customers']['repeat_customers'])->toBe(1)
        ->and($report['customers']['inquiries_total'])->toBe(1)
        ->and(collect($report['sales']['slow_moving_products'])->pluck('id'))->toContain($slowProduct->id)
        ->and(collect($report['sales']['slow_moving_products'])->pluck('id'))->not->toContain($soldProduct->id);
});

it('strictly hides cost, COGS, and gross profit from users without reports.financial.view across UI and exports', function (): void {
    $this->seed(DatabaseSeeder::class);
    Mail::fake();

    $category = ProductCategory::query()->create([
        'slug' => 'rep-cat-2',
        'name' => ['ar' => 'قسم العزل المالي', 'en' => 'Financial Isolation Category'],
        'is_active' => true,
        'sort_order' => 2,
    ]);
    $product = Product::query()->create([
        'product_category_id' => $category->id,
        'slug' => 'secret-margin-router',
        'barcode' => 'SEC-RTR-777',
        'name' => ['ar' => 'راوتر عزل مالي', 'en' => 'Secret Margin Router'],
        'sale_price' => 25000, // 250.00
        'cost_price' => 11111, // 111.11 (distinct canary number)
        'stock_quantity' => 5,
        'is_published' => true,
        'sort_order' => 1,
    ]);

    /** @var OrderPlacementService $placer */
    $placer = app(OrderPlacementService::class);
    $order = $placer->place(
        payload: [
            'name' => 'عميل تجربة',
            'phone' => '01011122233',
            'email' => 'test@example.com',
            'fulfilment' => FulfilmentMethod::Pickup,
            'delivery_address' => null,
            'locale' => 'ar',
        ],
        cartLines: [
            $product->id => 1,
        ],
    );
    $order->forceFill(['status' => OrderStatus::Delivered])->save();

    // 1. User with zero permissions cannot access Reports Center.
    $noAccessUser = User::factory()->withoutPermissions()->create();
    $this->actingAs($noAccessUser);
    expect(ManageReportsCenter::canAccess())->toBeFalse();
    $this->get('/admin/reports-center')->assertForbidden();

    // 2. Store Manager (reports.view + reports.export, NO reports.financial.view).
    $storeManager = User::factory()->withoutPermissions()->create([
        'permissions' => [
            AdminPermission::ReportsView->value,
            AdminPermission::ReportsExport->value,
        ],
    ]);
    $this->actingAs($storeManager);
    expect(ManageReportsCenter::canAccess())->toBeTrue();

    Livewire::test(ManageReportsCenter::class)
        ->assertOk()
        ->assertSee('راوتر عزل مالي')
        ->assertSee('250.00')
        ->assertDontSee('111.11')
        ->assertDontSee('138.89')
        ->assertDontSee('COGS')
        ->assertDontSee(__('ui.admin_reports_gross_profit'))
        ->assertDontSee('ui.');

    /** @var ReportsExcelExporter $exporter */
    $exporter = app(ReportsExcelExporter::class);

    // Export CSV without financial permission -> verify cost canary & profit are completely absent.
    $csvResponse = $exporter->exportCsv('30d', null, null, includeFinancial: false, locale: 'ar');
    ob_start();
    $csvResponse->sendContent();
    $csvContent = (string) ob_get_clean();

    expect($csvContent)->toContain('250.00')
        ->and($csvContent)->not->toContain('111.11')
        ->and($csvContent)->not->toContain('138.89')
        ->and($csvContent)->not->toContain('COGS');

    // Export XLSX without financial permission -> read back with PhpSpreadsheet & assert no financial data.
    $xlsxResponse = $exporter->exportXlsx('30d', null, null, includeFinancial: false, locale: 'ar');
    ob_start();
    $xlsxResponse->sendContent();
    $xlsxBinary = (string) ob_get_clean();
    $tmpXlsx = tempnam(sys_get_temp_dir(), 'rep_xlsx_');
    file_put_contents($tmpXlsx, $xlsxBinary);
    try {
        $loaded = IOFactory::load($tmpXlsx);
        $flattened = json_encode($loaded->getSheet(0)->toArray(), JSON_UNESCAPED_UNICODE)
            .json_encode($loaded->getSheet(1)->toArray(), JSON_UNESCAPED_UNICODE);

        expect($flattened)->toContain('250.00')
            ->and($flattened)->not->toContain('111.11')
            ->and($flattened)->not->toContain('138.89');
    } finally {
        @unlink($tmpXlsx);
    }

    // 3. Finance / Super Admin WITH reports.financial.view sees exact cost, COGS, and profit.
    $financeAdmin = User::factory()->withoutPermissions()->create([
        'permissions' => [
            AdminPermission::ReportsView->value,
            AdminPermission::ReportsFinancialView->value,
            AdminPermission::ReportsExport->value,
        ],
    ]);
    $this->actingAs($financeAdmin);

    Livewire::test(ManageReportsCenter::class)
        ->assertOk()
        ->assertSee('111.11')
        ->assertSee('138.89')
        ->assertSee(__('ui.admin_reports_gross_profit'))
        ->assertDontSee('ui.');
});

it('prunes detailed analytics after 12 months and aggregate traffic/events after 36 months', function (): void {
    $this->seed(DatabaseSeeder::class);

    $recentDate = now()->subDays(10)->toDateString();
    $midAgeDate = now()->subMonths(14)->toDateString();   // >12m, <36m
    $oldAgeDate = now()->subMonths(40)->toDateString();   // >36m

    foreach ([$recentDate, $midAgeDate, $oldAgeDate] as $d) {
        AnalyticsDailyTraffic::query()->create([
            'date' => $d,
            'locale' => 'ar',
            'device_type' => 'desktop',
            'views_count' => 10,
            'unique_visitors_count' => 5,
        ]);
        AnalyticsDailyEvent::query()->create([
            'date' => $d,
            'event_name' => 'whatsapp_click',
            'locale' => 'ar',
            'events_count' => 2,
        ]);
        AnalyticsDailyPage::query()->create([
            'date' => $d,
            'entity_type' => 'page',
            'entity_id' => 1,
            'path' => '/',
            'views_count' => 10,
            'unique_visitors_count' => 5,
        ]);
        AnalyticsDailyReferrer::query()->create([
            'date' => $d,
            'source_category' => 'search',
            'source_host' => 'google.com',
            'visits_count' => 4,
        ]);
    }

    $this->artisan('analytics:prune')->assertSuccessful();

    // 14m old detailed pages & referrers pruned; 10d kept.
    expect(AnalyticsDailyPage::query()->count())->toBe(1)
        ->and(AnalyticsDailyPage::query()->first()?->date?->toDateString())->toBe($recentDate)
        ->and(AnalyticsDailyReferrer::query()->count())->toBe(1)
        ->and(AnalyticsDailyReferrer::query()->first()?->date?->toDateString())->toBe($recentDate);

    // 40m old traffic & events pruned; 14m and 10d kept!
    expect(AnalyticsDailyTraffic::query()->count())->toBe(2)
        ->and(AnalyticsDailyTraffic::query()->whereDate('date', $oldAgeDate)->exists())->toBeFalse()
        ->and(AnalyticsDailyEvent::query()->count())->toBe(2)
        ->and(AnalyticsDailyEvent::query()->whereDate('date', $oldAgeDate)->exists())->toBeFalse();
});

it('streams CSV report exports directly without Spreadsheet DOM overhead and enforces SpreadsheetFileReader row limits', function (): void {
    $this->seed(DatabaseSeeder::class);

    $category = ProductCategory::query()->create([
        'slug' => 'csv-cat-'.uniqid(),
        'name' => ['ar' => 'قسم', 'en' => 'Category'],
        'is_active' => true,
    ]);
    $product = Product::query()->create([
        'product_category_id' => $category->id,
        'slug' => 'csv-prod-'.uniqid(),
        'name' => ['ar' => '=SUM(1,1) منتج', 'en' => 'Formula Product'],
        'sale_price' => 30000,
        'cost_price' => 15000,
        'stock_quantity' => 4,
        'is_published' => true,
    ]);

    Order::query()->create([
        'reference' => 'TQ-CSV1',
        'customer_name' => 'عميل تجربة',
        'customer_phone' => '01000009999',
        'fulfilment' => FulfilmentMethod::Pickup,
        'status' => OrderStatus::Delivered,
        'subtotal' => 30000,
        'total' => 30000,
        'locale' => 'ar',
    ])->items()->create([
        'product_id' => $product->id,
        'product_name' => '=SUM(1,1) منتج',
        'product_slug' => $product->slug,
        'quantity' => 1,
        'unit_price' => 30000,
        'unit_cost_snapshot' => 15000,
        'line_total' => 30000,
    ]);

    $exporter = app(ReportsExcelExporter::class);

    $nonFinancialStream = $exporter->exportCsv('30d', null, null, false, 'ar');
    ob_start();
    $nonFinancialStream->sendContent();
    $csvContent = (string) ob_get_clean();

    expect($csvContent)->toStartWith("\xEF\xBB\xBF")
        ->not->toContain('150')
        ->toContain("'=SUM(1,1) منتج");

    // Verify SpreadsheetFileReader row cap rejects > MAX_ROWS cleanly.
    $tmpCsv = tempnam(sys_get_temp_dir(), 'tiqnia_max_rows_');
    expect($tmpCsv)->not->toBeFalse();

    try {
        $lines = "col\n".str_repeat("val\n", SpreadsheetFileReader::MAX_ROWS + 2);
        file_put_contents((string) $tmpCsv, $lines);
        $uploaded = new UploadedFile((string) $tmpCsv, 'too-many-rows.csv', 'text/csv', null, true);

        expect(fn (): array => SpreadsheetFileReader::readAllRows($uploaded))
            ->toThrow(InvalidArgumentException::class);
    } finally {
        @unlink((string) $tmpCsv);
    }
});
