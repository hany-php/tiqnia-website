<?php

declare(strict_types=1);

use App\Filament\Pages\ImportStoreInventory;
use App\Filament\Resources\ProductCategoryResource\Pages\ListProductCategories;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use App\Services\ProductCategoryExcelService;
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
function productCategoriesExcelFile(array $rows, ?array $headers = null): UploadedFile
{
    $spreadsheet = new Spreadsheet;
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->fromArray([$headers ?? ProductCategoryExcelService::HEADERS], null, 'A1');

    $rowNumber = 2;

    foreach ($rows as $row) {
        $sheet->fromArray([$row], null, 'A'.$rowNumber);
        $rowNumber++;
    }

    $path = sys_get_temp_dir().'/test-categories-'.uniqid().'.xlsx';
    (new Xlsx($spreadsheet))->save($path);

    return new UploadedFile($path, 'categories.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
}

function productCategoriesCsvFile(string $csvContent): UploadedFile
{
    $path = sys_get_temp_dir().'/test-categories-'.uniqid().'.csv';
    file_put_contents($path, "\xEF\xBB\xBF".$csvContent);

    return new UploadedFile($path, 'categories.csv', 'text/csv', null, true);
}

it('reviews and imports POS CSV categories, skipping existing duplicates safely', function (): void {
    $this->seed(DatabaseSeeder::class);

    ProductCategory::query()->create([
        'slug' => 'cameras',
        'name' => ['ar' => 'كاميرات', 'en' => 'Cameras'],
        'sort_order' => 0,
        'is_active' => true,
    ]);

    $service = app(ProductCategoryExcelService::class);
    $csv = implode("\n", [
        'اسم التصنيف,عدد المنتجات',
        'إكسسوارات الهواتف,0',
        'كاميرات,12',
        'إكسسوارات الهواتف,0', // Duplicate in same file -> safely skipped.
    ]);

    $review = $service->review(productCategoriesCsvFile($csv));

    expect($review['type'])->toBe('categories')
        ->and($review['format'])->toBe('pos')
        ->and($review['newCount'])->toBe(1)
        ->and($review['modifiedCount'])->toBe(0)
        ->and($review['unchangedCount'])->toBe(2)
        ->and($review['errorCount'])->toBe(0)
        ->and(ProductCategory::query()->count())->toBe(1);

    $result = $service->confirm($review['token']);

    expect($result)->toBe(['updated' => 0, 'created' => 1])
        ->and(ProductCategory::query()->count())->toBe(2)
        ->and(ProductCategory::query()->where('name->ar', 'إكسسوارات الهواتف')->exists())->toBeTrue();

    // Token is single-use.
    expect($service->confirm($review['token']))->toBe(['updated' => 0, 'created' => 0]);
});

it('supports selective row confirmation for categories', function (): void {
    $this->seed(DatabaseSeeder::class);
    $service = app(ProductCategoryExcelService::class);

    $file = productCategoriesExcelFile([
        ['كارت مموري SDC', 4],
        ['اكسسورات كمبيوتر منوعة', 15],
    ]);

    $review = $service->review($file);
    expect($review['newCount'])->toBe(2);

    // Import ONLY row 3.
    $result = $service->confirm($review['token'], [3]);

    expect($result)->toBe(['updated' => 0, 'created' => 1])
        ->and(ProductCategory::query()->where('name->ar', 'اكسسورات كمبيوتر منوعة')->exists())->toBeTrue()
        ->and(ProductCategory::query()->where('name->ar', 'كارت مموري SDC')->exists())->toBeFalse();
});

it('remains backward compatible with the legacy 5-column categories xlsx format and diffs changes', function (): void {
    $this->seed(DatabaseSeeder::class);

    $bySlug = ProductCategory::query()->create([
        'slug' => 'cameras',
        'name' => ['ar' => 'كاميرات', 'en' => 'Cameras'],
        'sort_order' => 15,
        'is_active' => true,
    ]);

    $unchanged = ProductCategory::query()->create([
        'slug' => 'laptops',
        'name' => ['ar' => 'لابتوبات', 'en' => 'Laptops'],
        'sort_order' => 25,
        'is_active' => true,
    ]);

    $service = app(ProductCategoryExcelService::class);

    $file = productCategoriesExcelFile([
        ['كاميرات مراقبة', '', 'cameras', '', ''], // Modified nameAr, preserves omitted optional fields.
        ['لابتوبات', 'Laptops', 'laptops', 25, 'نعم'], // Identical -> unchanged.
        ['أجهزة تسجيل', 'DVR Recorders', '', 20, 'لا'], // New.
        ['', 'No Arabic', 'no-arabic', 30, 'نعم'], // Error.
    ], ProductCategoryExcelService::LEGACY_HEADERS);

    $review = $service->review($file);

    expect($review['format'])->toBe('legacy')
        ->and($review['modifiedCount'])->toBe(1)
        ->and($review['unchangedCount'])->toBe(1)
        ->and($review['newCount'])->toBe(1)
        ->and($review['errorCount'])->toBe(1);

    $result = $service->confirm($review['token']);
    expect($result)->toBe(['updated' => 1, 'created' => 1]);

    $bySlug->refresh();
    expect($bySlug->getTranslation('name', 'ar', false))->toBe('كاميرات مراقبة')
        ->and($bySlug->getTranslation('name', 'en', false))->toBe('Cameras')
        ->and($bySlug->sort_order)->toBe(15)
        ->and($bySlug->is_active)->toBeTrue();

    expect($unchanged->fresh()->slug)->toBe('laptops');
});

it('rejects files with invalid headers or unsupported extensions', function (): void {
    $this->seed(DatabaseSeeder::class);
    $service = app(ProductCategoryExcelService::class);

    $badHeaderFile = productCategoriesExcelFile([
        ['كاميرات', 'Cameras'],
    ], ['عمود غير معروف', 'عمود تاني']);

    expect(fn () => $service->review($badHeaderFile))
        ->toThrow(InvalidArgumentException::class, 'Header row does not match');

    $pdfPath = sys_get_temp_dir().'/test-categories-'.uniqid().'.pdf';
    file_put_contents($pdfPath, '%PDF-1.4 fake');
    $pdfFile = new UploadedFile($pdfPath, 'categories.pdf', 'application/pdf', null, true);

    expect(fn () => $service->review($pdfFile))
        ->toThrow(InvalidArgumentException::class, 'Only .xlsx or .csv up to 5 MB');
});

it('exports categories in POS 2-column format, downloads template, and round-trips cleanly', function (): void {
    $this->seed(DatabaseSeeder::class);

    $cameras = ProductCategory::query()->create([
        'slug' => 'cameras',
        'name' => ['ar' => 'كاميرات', 'en' => 'Cameras'],
        'sort_order' => 10,
        'is_active' => true,
    ]);

    Product::query()->create([
        'product_category_id' => $cameras->id,
        'slug' => 'cam-1',
        'name' => ['ar' => 'كاميرا 1'],
        'sale_price' => 10000,
        'stock_quantity' => 5,
        'is_published' => true,
    ]);

    ProductCategory::query()->create([
        'slug' => 'accessories',
        'name' => ['ar' => 'إكسسوارات'],
        'sort_order' => 20,
        'is_active' => true,
    ]);

    $service = app(ProductCategoryExcelService::class);
    $response = $service->export();

    expect($response->getStatusCode())->toBe(200)
        ->and($response->headers->get('Content-Disposition'))->toContain('categories-')
        ->and($response->headers->get('Content-Disposition'))->toContain('.xlsx');

    ob_start();
    $response->sendContent();
    $binary = (string) ob_get_clean();

    $tmpPath = sys_get_temp_dir().'/exported-categories-'.uniqid().'.xlsx';
    file_put_contents($tmpPath, $binary);

    $rows = IOFactory::load($tmpPath)->getActiveSheet()->toArray(null, true, false, false);

    expect($rows[0])->toBe(ProductCategoryExcelService::HEADERS)
        ->and($rows[1][0])->toBe('كاميرات')
        ->and($rows[1][2])->toBe(1)
        ->and($rows[2][0])->toBe('إكسسوارات')
        ->and($rows[2][2])->toBe(0);

    // Re-importing the exported file classifies both categories as unchanged.
    $uploaded = new UploadedFile($tmpPath, 'exported.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    $review = $service->review($uploaded);

    expect($review['unchangedCount'])->toBe(2)
        ->and($review['newCount'])->toBe(0)
        ->and($review['modifiedCount'])->toBe(0)
        ->and($review['errorCount'])->toBe(0);

    // Blank template downloads cleanly.
    $templateResponse = $service->downloadTemplate();
    expect($templateResponse->getStatusCode())->toBe(200)
        ->and($templateResponse->headers->get('Content-Disposition'))->toContain('categories-template.xlsx');
});

it('enforces authorization and links ListProductCategories to the unified import hub', function (): void {
    $this->seed(DatabaseSeeder::class);

    expect(ImportStoreInventory::canAccess())->toBeFalse();
    $this->get('/admin/product-categories')->assertRedirect('/admin/login');
    $this->get('/admin/import-store-inventory')->assertRedirect('/admin/login');

    $admin = User::factory()->create();
    $this->actingAs($admin);

    expect(ImportStoreInventory::canAccess())->toBeTrue();

    Livewire::test(ListProductCategories::class)
        ->assertOk()
        ->assertTableHeaderActionsExistInOrder(['exportCategories', 'importCategories'])
        ->assertTableActionHasUrl('importCategories', ImportStoreInventory::getUrl());
});
