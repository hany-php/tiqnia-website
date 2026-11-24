<?php

declare(strict_types=1);

use App\Models\Product;
use App\Models\ProductCategory;
use App\Services\StoreInventoryExcelService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

// Target path in repo: tests/Unit/StoreInventoryExcelServiceTest.php
// (or tests/Feature — decide at build time: it touches the database,
// so Feature with RefreshDatabase is the honest home. Pest.php extends
// TestCase with RefreshDatabase only ->in('Feature').)
//
// NOTE: these tests need phpoffice/phpspreadsheet installed (see README:
// new dependency, needs Hany's approval). The fixture .xlsx files are
// built in-memory here with PhpSpreadsheet itself, so no binary fixture
// has to be committed.

function storeInventoryFile(array $rows): UploadedFile
{
    $spreadsheet = new Spreadsheet;
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->fromArray([StoreInventoryExcelService::HEADERS], null, 'A1');

    $rowNumber = 2;

    foreach ($rows as $row) {
        $sheet->fromArray([$row], null, 'A'.$rowNumber);
        $rowNumber++;
    }

    $path = sys_get_temp_dir().'/test-inventory-'.uniqid().'.xlsx';
    (new Xlsx($spreadsheet))->save($path);

    return new UploadedFile($path, 'inventory.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
}

function storeInventoryCategory(string $name = 'كاميرات'): ProductCategory
{
    return ProductCategory::query()->create([
        'slug' => 'cameras',
        'name' => ['ar' => $name, 'en' => 'Cameras'],
        'sort_order' => 0,
        'is_active' => true,
    ]);
}

it('reviews an import without saving anything', function (): void {
    $this->seed(DatabaseSeeder::class);
    storeInventoryCategory();
    $service = app(StoreInventoryExcelService::class);

    $file = storeInventoryFile([
        ['كاميرا 2 ميجا', 'CAM-001', 520, 400, 120, 'كاميرات', 10, 5200, ''],
    ]);

    $review = $service->review($file);

    expect($review['toCreate'])->toBe(1);
    expect($review['toUpdate'])->toBe(0);
    expect($review['skipped'])->toBe(0);
    expect(Product::query()->count())->toBe(0); // Nothing saved yet.
});

it('does not apply a bad row, and the good rows still import after confirmation', function (): void {
    $this->seed(DatabaseSeeder::class);
    storeInventoryCategory();
    $service = app(StoreInventoryExcelService::class);

    $file = storeInventoryFile([
        ['كاميرا 2 ميجا', 'CAM-001', 520, 400, 120, 'كاميرات', 10, 5200, ''],
        ['', 'CAM-002', 100, 80, 20, 'كاميرات', 5, 500, ''], // Missing name -> error.
        ['كاميرا 4 ميجا', 'CAM-003', 800, 600, 200, 'تصنيف غير موجود', 3, 2400, ''], // Unknown category -> error.
    ]);

    $review = $service->review($file);

    expect($review['toCreate'])->toBe(1);
    expect($review['skipped'])->toBe(2);
    expect($review['rows'][1]['errors'])->not->toBe([]);
    expect($review['rows'][2]['errors'])->not->toBe([]);

    $result = $service->confirm($review['token']);

    expect($result)->toBe(['updated' => 0, 'created' => 1]);
    expect(Product::query()->count())->toBe(1);
    expect(Product::query()->first()->is_published)->toBeFalse(); // New imports start unpublished.
    expect(Product::query()->first()->sale_price)->toBe(52000); // EGP -> piasters.

    // The token is single-use: confirming again applies nothing.
    expect($service->confirm($review['token']))->toBe(['updated' => 0, 'created' => 0]);
});

it('updates an existing product by barcode and recomputes derived columns', function (): void {
    $this->seed(DatabaseSeeder::class);
    $category = storeInventoryCategory();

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

    // Margin in the file is wrong (999 instead of 120) and the stock
    // value is wrong too — both must be warnings, and the stored values
    // must come from sale/cost/qty, not from the file.
    $file = storeInventoryFile([
        ['كاميرا 2 ميجا', 'CAM-001', 520, 400, 999, 'كاميرات', 10, 9999, 'كمية منخفضة'],
    ]);

    $review = $service->review($file);

    expect($review['toUpdate'])->toBe(1);
    expect($review['rows'][0]['warnings'])->not->toBe([]);

    $service->confirm($review['token']);

    $product = $product->fresh();
    expect($product->sale_price)->toBe(52000);
    expect($product->stock_quantity)->toBe(10);
    expect($product->internal_note)->toBe('كمية منخفضة');
    expect($product->is_published)->toBeTrue(); // Updates keep the published state.
    expect($product->getTranslation('name', 'en', false))->toBe('2MP Camera'); // English translation preserved.
});

it('exports the current stock with the same nine columns', function (): void {
    $this->seed(DatabaseSeeder::class);
    $category = storeInventoryCategory();

    Product::query()->create([
        'product_category_id' => $category->id,
        'slug' => 'camera-2mp',
        'barcode' => 'CAM-001',
        'name' => ['ar' => 'كاميرا 2 ميجا', 'en' => '2MP Camera'],
        'sale_price' => 52000,
        'cost_price' => 40000,
        'stock_quantity' => 10,
        'is_published' => true,
    ]);

    $service = app(StoreInventoryExcelService::class);
    $response = $service->export();

    expect($response->getStatusCode())->toBe(200);
    expect($response->headers->get('Content-Disposition'))->toContain('.xlsx');
    // TODO (verify at build time): capture the streamed body and re-read it
    // with PhpSpreadsheet, asserting the header row equals HEADERS and the
    // data row is [name, barcode, 520, 400, 120, category, 10, 5200, null].
});
