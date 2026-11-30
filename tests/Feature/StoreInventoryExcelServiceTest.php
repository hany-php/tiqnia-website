<?php

declare(strict_types=1);

use App\Filament\Pages\ImportStoreInventory;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use App\Services\StoreInventoryExcelService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * @param  list<array<int, mixed>>  $rows
 * @param  list<string>|null  $headers
 */
function storeInventoryFile(array $rows, ?array $headers = null): UploadedFile
{
    $spreadsheet = new Spreadsheet;
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->fromArray([$headers ?? StoreInventoryExcelService::HEADERS], null, 'A1');

    $rowNumber = 2;

    foreach ($rows as $row) {
        $sheet->fromArray([$row], null, 'A'.$rowNumber);
        $rowNumber++;
    }

    $path = sys_get_temp_dir().'/test-inventory-'.uniqid().'.xlsx';
    (new Xlsx($spreadsheet))->save($path);

    return new UploadedFile($path, 'products-2026-11-25.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
}

function storeInventoryCsvFile(string $csvContent, string $name = 'products.csv'): UploadedFile
{
    $path = sys_get_temp_dir().'/test-inventory-'.uniqid().'.csv';
    file_put_contents($path, "\xEF\xBB\xBF".$csvContent);

    return new UploadedFile($path, $name, 'text/csv', null, true);
}

function storeInventoryCategory(string $name = 'كاميرات', string $slug = 'cameras'): ProductCategory
{
    return ProductCategory::query()->create([
        'slug' => $slug,
        'name' => ['ar' => $name, 'en' => 'Cameras'],
        'sort_order' => 0,
        'is_active' => true,
    ]);
}

it('reviews a POS xlsx import without saving anything and detects auto-created categories', function (): void {
    $this->seed(DatabaseSeeder::class);
    $service = app(StoreInventoryExcelService::class);

    $file = storeInventoryFile([
        ['SKU-1001', 'شاحن سريع 65 واط', 'إكسسوارات', 450, 300, 15, 3, 0, 'صنف تجريبي'],
    ]);

    $review = $service->review($file);

    expect($review['type'])->toBe('products')
        ->and($review['format'])->toBe('pos')
        ->and($review['newCount'])->toBe(1)
        ->and($review['modifiedCount'])->toBe(0)
        ->and($review['unchangedCount'])->toBe(0)
        ->and($review['errorCount'])->toBe(0)
        ->and($review['rows'][0]['status'])->toBe('new')
        ->and($review['rows'][0]['categoryIsNew'])->toBeTrue()
        ->and(Product::query()->count())->toBe(0)
        ->and(ProductCategory::query()->count())->toBe(0);
});

it('imports POS CSV files, auto-creates missing categories, and supports selective row import', function (): void {
    $this->seed(DatabaseSeeder::class);
    $service = app(StoreInventoryExcelService::class);

    $csv = implode("\n", [
        'الكود / SKU,اسم المنتج,التصنيف,سعر البيع,التكلفة,الكمية,الحد الأدنى,متتبع بالسيريال (0/1),ملاحظات',
        'SKU-1001,شاحن سريع 65 واط,إكسسوارات,450,300,15,3,0,صنف تجريبي',
        'SKU-1002,كابل باور 1.80,إكسسوارات,75,25,24,5,1,متوفر',
        'SKU-BAD,,إكسسوارات,-10,20,abc,3,0,سطر خطأ',
    ]);

    $review = $service->review(storeInventoryCsvFile($csv));

    expect($review['newCount'])->toBe(2)
        ->and($review['errorCount'])->toBe(1)
        ->and($review['rows'][2]['status'])->toBe('error')
        ->and($review['rows'][2]['errors'])->not->toBe([]);

    // Confirm ONLY row 2 (SKU-1001); row 3 (SKU-1002) must NOT be imported.
    $result = $service->confirm($review['token'], [2]);

    expect($result)->toMatchArray(['updated' => 0, 'created' => 1, 'categoriesCreated' => 1, 'expired' => false])
        ->and(Product::query()->count())->toBe(1)
        ->and(ProductCategory::query()->count())->toBe(1);

    $product = Product::query()->first();
    expect($product)->not->toBeNull()
        ->and($product->barcode)->toBe('SKU-1001')
        ->and($product->getTranslation('name', 'ar', false))->toBe('شاحن سريع 65 واط')
        ->and($product->sale_price)->toBe(45000)
        ->and($product->cost_price)->toBe(30000)
        ->and($product->stock_quantity)->toBe(15)
        ->and($product->min_stock)->toBe(3)
        ->and($product->track_serial)->toBeFalse()
        ->and($product->internal_note)->toBe('صنف تجريبي')
        ->and($product->is_published)->toBeFalse();

    // Token is single-use.
    expect($service->confirm($review['token'], [2]))->toMatchArray(['updated' => 0, 'created' => 0, 'categoriesCreated' => 0, 'expired' => true]);
});

it('classifies modified vs unchanged products with field-level diffs and preserves English translations', function (): void {
    $this->seed(DatabaseSeeder::class);
    $category = storeInventoryCategory('كاميرات');

    $unchanged = Product::query()->create([
        'product_category_id' => $category->id,
        'slug' => 'cam-same',
        'barcode' => 'CAM-SAME',
        'name' => ['ar' => 'كاميرا مطابقة', 'en' => 'Same Camera'],
        'sale_price' => 50000,
        'cost_price' => 40000,
        'stock_quantity' => 5,
        'min_stock' => 3,
        'track_serial' => false,
        'internal_note' => 'ملاحظة',
        'is_published' => true,
    ]);

    $modified = Product::query()->create([
        'product_category_id' => $category->id,
        'slug' => 'cam-edit',
        'barcode' => 'CAM-EDIT',
        'name' => ['ar' => 'كاميرا 2 ميجا', 'en' => '2MP Camera'],
        'sale_price' => 50000,
        'cost_price' => 40000,
        'stock_quantity' => 2,
        'min_stock' => 3,
        'track_serial' => false,
        'internal_note' => null,
        'is_published' => true,
    ]);

    $service = app(StoreInventoryExcelService::class);

    $file = storeInventoryFile([
        ['CAM-SAME', 'كاميرا مطابقة', 'كاميرات', 500, 400, 5, 3, 0, 'ملاحظة'],
        ['CAM-EDIT', 'كاميرا 2 ميجا', 'كاميرات', 550, 410, 10, 4, 1, 'تحديث سعر'],
    ]);

    $review = $service->review($file);

    expect($review['unchangedCount'])->toBe(1)
        ->and($review['modifiedCount'])->toBe(1)
        ->and($review['newCount'])->toBe(0)
        ->and($review['rows'][0]['status'])->toBe('unchanged')
        ->and($review['rows'][0]['changes'])->toBe([])
        ->and($review['rows'][1]['status'])->toBe('modified');

    $changedFields = array_column($review['rows'][1]['changes'], 'field');
    expect($changedFields)->toContain('sale_price', 'cost_price', 'stock_quantity', 'min_stock', 'track_serial', 'internal_note');

    $result = $service->confirm($review['token']);

    expect($result)->toMatchArray(['updated' => 1, 'created' => 0, 'categoriesCreated' => 0, 'expired' => false]);

    $modified->refresh();
    expect($modified->sale_price)->toBe(55000)
        ->and($modified->cost_price)->toBe(41000)
        ->and($modified->stock_quantity)->toBe(10)
        ->and($modified->min_stock)->toBe(4)
        ->and($modified->track_serial)->toBeTrue()
        ->and($modified->internal_note)->toBe('تحديث سعر')
        ->and($modified->is_published)->toBeTrue()
        ->and($modified->getTranslation('name', 'en', false))->toBe('2MP Camera');

    expect($unchanged->fresh()->sale_price)->toBe(50000);
});

it('remains backward compatible with the legacy 9-column inventory xlsx format', function (): void {
    $this->seed(DatabaseSeeder::class);
    $category = storeInventoryCategory('كاميرات');

    $product = Product::query()->create([
        'product_category_id' => $category->id,
        'slug' => 'camera-2mp',
        'barcode' => 'CAM-001',
        'name' => ['ar' => 'كاميرا 2 ميجا', 'en' => '2MP Camera'],
        'sale_price' => 50000,
        'cost_price' => 40000,
        'stock_quantity' => 2,
        'is_published' => true,
    ]);

    $service = app(StoreInventoryExcelService::class);
    $file = storeInventoryFile([
        ['كاميرا 2 ميجا', 'CAM-001', 520, 400, 999, 'كاميرات', 10, 9999, 'كمية منخفضة'],
    ], StoreInventoryExcelService::LEGACY_HEADERS);

    $review = $service->review($file);

    expect($review['format'])->toBe('legacy')
        ->and($review['modifiedCount'])->toBe(1)
        ->and($review['rows'][0]['warnings'])->not->toBe([]);

    $service->confirm($review['token']);

    $product->refresh();
    expect($product->sale_price)->toBe(52000)
        ->and($product->stock_quantity)->toBe(10)
        ->and($product->internal_note)->toBe('كمية منخفضة')
        ->and($product->getTranslation('name', 'en', false))->toBe('2MP Camera');
});

it('exports products in POS format, downloads template, and round-trips with zero diffs', function (): void {
    $this->seed(DatabaseSeeder::class);
    $category = storeInventoryCategory('كاميرات');

    Product::query()->create([
        'product_category_id' => $category->id,
        'slug' => 'camera-2mp',
        'barcode' => 'CAM-001',
        'name' => ['ar' => 'كاميرا 2 ميجا', 'en' => '2MP Camera'],
        'sale_price' => 52000,
        'cost_price' => 40000,
        'stock_quantity' => 10,
        'min_stock' => 4,
        'track_serial' => true,
        'internal_note' => 'ضمان سنة',
        'is_published' => true,
    ]);

    $service = app(StoreInventoryExcelService::class);
    $response = $service->export();

    expect($response->getStatusCode())->toBe(200)
        ->and($response->headers->get('Content-Disposition'))->toContain('products-')
        ->and($response->headers->get('Content-Disposition'))->toContain('.xlsx');

    ob_start();
    $response->sendContent();
    $binary = (string) ob_get_clean();

    $tmpPath = sys_get_temp_dir().'/exported-products-'.uniqid().'.xlsx';
    file_put_contents($tmpPath, $binary);

    $rows = IOFactory::load($tmpPath)->getActiveSheet()->toArray(null, true, false, false);

    expect($rows[0])->toBe(StoreInventoryExcelService::HEADERS)
        ->and(array_slice($rows[1], 0, 9))->toEqual(['CAM-001', 'كاميرا 2 ميجا', 'كاميرات', 520, 400, 10, 4, 1, 'ضمان سنة']);

    // Re-importing the exact exported file classifies the product as unchanged.
    $uploaded = new UploadedFile($tmpPath, 'products-roundtrip.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    $review = $service->review($uploaded);

    expect($review['unchangedCount'])->toBe(1)
        ->and($review['modifiedCount'])->toBe(0)
        ->and($review['newCount'])->toBe(0)
        ->and($review['errorCount'])->toBe(0);

    // Blank template downloads with exact headers + sample row.
    $templateResponse = $service->downloadTemplate();
    expect($templateResponse->getStatusCode())->toBe(200)
        ->and($templateResponse->headers->get('Content-Disposition'))->toContain('products-template.xlsx');

    ob_start();
    $templateResponse->sendContent();
    $templateBinary = (string) ob_get_clean();

    $templatePath = sys_get_temp_dir().'/template-products-'.uniqid().'.xlsx';
    file_put_contents($templatePath, $templateBinary);
    $templateRows = IOFactory::load($templatePath)->getActiveSheet()->toArray(null, true, false, false);

    expect($templateRows[0])->toBe(StoreInventoryExcelService::HEADERS)
        ->and($templateRows[1][0])->toBe('SKU-1001');
});

it('never leaks admin-only POS columns on public store pages and wires the unified Filament hub', function (): void {
    $this->seed(DatabaseSeeder::class);
    $category = storeInventoryCategory('كاميرات');

    Product::query()->create([
        'product_category_id' => $category->id,
        'slug' => 'camera-secret-check',
        'barcode' => 'CAM-SEC-1',
        'name' => ['ar' => 'كاميرا اختبار', 'en' => 'Test Camera'],
        'sale_price' => 52000,
        'cost_price' => 33300,
        'stock_quantity' => 10,
        'min_stock' => 7,
        'track_serial' => true,
        'internal_note' => 'INTERNAL-ONLY-NOTE-99',
        'is_published' => true,
    ]);

    $this->get('/shop/camera-secret-check')
        ->assertOk()
        ->assertDontSee('33300')
        ->assertDontSee('INTERNAL-ONLY-NOTE-99')
        ->assertDontSee('track_serial')
        ->assertDontSee('min_stock');

    $admin = User::factory()->create();
    $this->actingAs($admin);

    Livewire::test(ImportStoreInventory::class)
        ->assertOk()
        ->assertSee(__('ui.admin_import_card_products_title'))
        ->assertSee(__('ui.admin_import_card_categories_title'))
        ->assertActionExists('importProducts')
        ->assertActionExists('importCategories');
});
