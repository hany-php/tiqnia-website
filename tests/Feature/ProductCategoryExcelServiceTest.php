<?php

declare(strict_types=1);

use App\Filament\Pages\ImportProductCategories;
use App\Filament\Resources\ProductCategoryResource\Pages\ListProductCategories;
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

it('reviews a category import without saving anything', function (): void {
    $this->seed(DatabaseSeeder::class);
    $service = app(ProductCategoryExcelService::class);

    $file = productCategoriesExcelFile([
        ['كاميرات مراقبة', 'CCTV Cameras', 'cctv-cameras', 10, 'نعم'],
    ]);

    $review = $service->review($file);

    expect($review['toCreate'])->toBe(1)
        ->and($review['toUpdate'])->toBe(0)
        ->and($review['skipped'])->toBe(0)
        ->and(ProductCategory::query()->count())->toBe(0);
});

it('skips invalid rows and imports only valid categories once on confirmation', function (): void {
    $this->seed(DatabaseSeeder::class);
    $service = app(ProductCategoryExcelService::class);

    $file = productCategoriesExcelFile([
        ['كاميرات مراقبة', 'CCTV Cameras', 'cctv-cameras', 10, 'نعم'],
        ['أجهزة تسجيل', 'DVR Recorders', '', 20, 'لا'],
        ['', 'No Arabic', 'no-arabic', 30, 'نعم'], // Missing Arabic name -> error.
        ['هاردات', 'Hard Drives', 'Bad Slug!', 40, 'نعم'], // Invalid slug -> error.
        ['كابلات', 'Cables', 'cables', -5, 'نعم'], // Negative sort order -> error.
        ['إكسسوارات', 'Accessories', 'accessories', 50, 'maybe'], // Invalid boolean -> error.
        ['كاميرات مكررة', 'Dup Slug', 'cctv-cameras', 60, 'نعم'], // Duplicate slug in file -> error.
    ]);

    $review = $service->review($file);

    expect($review['toCreate'])->toBe(2)
        ->and($review['skipped'])->toBe(5)
        ->and($review['rows'][1]['warnings'])->not->toBe([])
        ->and($review['rows'][2]['errors'])->not->toBe([])
        ->and($review['rows'][3]['errors'])->not->toBe([])
        ->and($review['rows'][4]['errors'])->not->toBe([])
        ->and($review['rows'][5]['errors'])->not->toBe([])
        ->and($review['rows'][6]['errors'])->not->toBe([]);

    $result = $service->confirm($review['token']);

    expect($result)->toBe(['updated' => 0, 'created' => 2])
        ->and(ProductCategory::query()->count())->toBe(2);

    $cctv = ProductCategory::query()->where('slug', 'cctv-cameras')->first();
    $dvr = ProductCategory::query()->where('slug', 'dvr-recorders')->first();

    expect($cctv)->not->toBeNull()
        ->and($cctv->getTranslation('name', 'ar', false))->toBe('كاميرات مراقبة')
        ->and($cctv->getTranslation('name', 'en', false))->toBe('CCTV Cameras')
        ->and($cctv->sort_order)->toBe(10)
        ->and($cctv->is_active)->toBeTrue();

    expect($dvr)->not->toBeNull()
        ->and($dvr->getTranslation('name', 'ar', false))->toBe('أجهزة تسجيل')
        ->and($dvr->sort_order)->toBe(20)
        ->and($dvr->is_active)->toBeFalse();

    // Token is single-use.
    expect($service->confirm($review['token']))->toBe(['updated' => 0, 'created' => 0]);
});

it('updates existing categories by slug or Arabic name while preserving omitted optional fields', function (): void {
    $this->seed(DatabaseSeeder::class);

    $bySlug = ProductCategory::query()->create([
        'slug' => 'cameras',
        'name' => ['ar' => 'كاميرات', 'en' => 'Cameras'],
        'sort_order' => 15,
        'is_active' => true,
    ]);

    $byName = ProductCategory::query()->create([
        'slug' => 'laptops',
        'name' => ['ar' => 'لابتوبات', 'en' => 'Laptops'],
        'sort_order' => 25,
        'is_active' => false,
    ]);

    $service = app(ProductCategoryExcelService::class);

    $file = productCategoriesExcelFile([
        // Matched by slug: Arabic name updated, blank optional fields preserved.
        ['كاميرات مراقبة', '', 'cameras', '', ''],
        // Matched by Arabic name: English name, sort_order, and active updated.
        ['لابتوبات', 'Business Laptops', '', 5, 'نعم'],
    ]);

    $review = $service->review($file);

    expect($review['toUpdate'])->toBe(2)
        ->and($review['toCreate'])->toBe(0)
        ->and($review['skipped'])->toBe(0);

    $result = $service->confirm($review['token']);

    expect($result)->toBe(['updated' => 2, 'created' => 0]);

    $bySlug->refresh();
    expect($bySlug->getTranslation('name', 'ar', false))->toBe('كاميرات مراقبة')
        ->and($bySlug->getTranslation('name', 'en', false))->toBe('Cameras')
        ->and($bySlug->sort_order)->toBe(15)
        ->and($bySlug->is_active)->toBeTrue();

    $byName->refresh();
    expect($byName->slug)->toBe('laptops')
        ->and($byName->getTranslation('name', 'en', false))->toBe('Business Laptops')
        ->and($byName->sort_order)->toBe(5)
        ->and($byName->is_active)->toBeTrue();
});

it('rejects files with invalid headers or unsupported extensions', function (): void {
    $this->seed(DatabaseSeeder::class);
    $service = app(ProductCategoryExcelService::class);

    $badHeaderFile = productCategoriesExcelFile([
        ['كاميرات', 'Cameras'],
    ], ['اسم', 'انجليزي', 'رابط', 'ترتيب', 'نشط']);

    expect(fn () => $service->review($badHeaderFile))
        ->toThrow(InvalidArgumentException::class, 'Header row does not match');

    $csvPath = sys_get_temp_dir().'/test-categories-'.uniqid().'.csv';
    file_put_contents($csvPath, "a,b,c\n1,2,3\n");
    $csvFile = new UploadedFile($csvPath, 'categories.csv', 'text/csv', null, true);

    expect(fn () => $service->review($csvFile))
        ->toThrow(InvalidArgumentException::class, 'Only .xlsx up to 5 MB');
});

it('exports categories as valid .xlsx with the exact five columns and round-trips cleanly', function (): void {
    $this->seed(DatabaseSeeder::class);

    ProductCategory::query()->create([
        'slug' => 'cameras',
        'name' => ['ar' => 'كاميرات', 'en' => 'Cameras'],
        'sort_order' => 10,
        'is_active' => true,
    ]);

    ProductCategory::query()->create([
        'slug' => 'accessories',
        'name' => ['ar' => 'إكسسوارات'],
        'sort_order' => 20,
        'is_active' => false,
    ]);

    $service = app(ProductCategoryExcelService::class);
    $response = $service->export();

    expect($response->getStatusCode())->toBe(200)
        ->and($response->headers->get('Content-Disposition'))->toContain('tiqnia-product-categories-')
        ->and($response->headers->get('Content-Disposition'))->toContain('.xlsx');

    ob_start();
    $response->sendContent();
    $binary = ob_get_clean();

    $tmpPath = sys_get_temp_dir().'/exported-categories-'.uniqid().'.xlsx';
    file_put_contents($tmpPath, (string) $binary);

    $rows = IOFactory::load($tmpPath)->getActiveSheet()->toArray(null, true, false, false);

    expect($rows[0])->toBe(ProductCategoryExcelService::HEADERS)
        ->and($rows[1])->toBe(['كاميرات', 'Cameras', 'cameras', 10, 'نعم'])
        ->and($rows[2])->toBe(['إكسسوارات', null, 'accessories', 20, 'لا']);

    // Re-importing the exported file cleanly matches both categories as updates.
    $uploaded = new UploadedFile($tmpPath, 'exported.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    $review = $service->review($uploaded);

    expect($review['toUpdate'])->toBe(2)
        ->and($review['toCreate'])->toBe(0)
        ->and($review['skipped'])->toBe(0);
});

it('enforces authorization and exposes export and import actions in Filament', function (): void {
    $this->seed(DatabaseSeeder::class);

    expect(ImportProductCategories::canAccess())->toBeFalse();
    $this->get('/admin/product-categories')->assertRedirect('/admin/login');
    $this->get('/admin/import-product-categories')->assertRedirect('/admin/login');

    $admin = User::factory()->create();
    $this->actingAs($admin);

    expect(ImportProductCategories::canAccess())->toBeTrue();

    Livewire::test(ListProductCategories::class)
        ->assertOk()
        ->assertTableHeaderActionsExistInOrder(['exportCategories', 'importCategories'])
        ->assertTableActionHasUrl('importCategories', ImportProductCategories::getUrl());

    Livewire::test(ImportProductCategories::class)
        ->assertOk()
        ->assertActionExists('exportCategories')
        ->assertActionExists('reviewImport')
        ->assertActionHidden('confirmImport');
});
