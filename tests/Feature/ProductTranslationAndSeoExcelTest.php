<?php

declare(strict_types=1);

use App\Models\Product;
use App\Models\ProductCategory;
use App\Services\ProductCategoryExcelService;
use App\Services\StoreInventoryExcelService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

function makeTranslationExcelFile(array $headers, array $rows, string $name = 'import.xlsx'): UploadedFile
{
    $spreadsheet = new Spreadsheet;
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->fromArray([$headers, ...$rows], null, 'A1', true);

    $tmp = tempnam(sys_get_temp_dir(), 'tiqnia_tr_').'.xlsx';
    (new Xlsx($spreadsheet))->save($tmp);

    return new UploadedFile(
        $tmp,
        $name,
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        null,
        true,
    );
}

it('exports and re-imports bilingual product translations and SEO metadata while preserving POS-only compatibility', function (): void {
    $this->seed(DatabaseSeeder::class);

    $category = ProductCategory::query()->create([
        'slug' => 'cctv-test-cat',
        'name' => ['ar' => 'كاميرات مراقبة اختبار', 'en' => 'Test CCTV Cameras'],
        'sort_order' => 0,
        'is_active' => true,
    ]);

    $product = Product::query()->create([
        'product_category_id' => $category->id,
        'slug' => 'hikvision-2mp-test',
        'barcode' => 'SKU-SEO-01',
        'name' => ['ar' => 'كاميرا هيك فيجن 2 ميجا'],
        'description' => ['ar' => 'وصف قديم'],
        'sale_price' => 120000,
        'cost_price' => 85000,
        'stock_quantity' => 10,
        'is_published' => true,
        'sort_order' => 0,
    ]);

    $service = app(StoreInventoryExcelService::class);

    // 1. Import full 16-column sheet with English name, bilingual descriptions, and bilingual SEO
    $file = makeTranslationExcelFile(StoreInventoryExcelService::HEADERS, [[
        'SKU-SEO-01',
        'كاميرا هيك فيجن 2 ميجا',
        'كاميرات مراقبة اختبار',
        1200,
        850,
        10,
        2,
        0,
        '',
        'Hikvision 2MP ColorVu Camera',
        'كاميرا مراقبة ألوان ليلية بدقة 2 ميجا.',
        'Full-color night vision 2MP CCTV camera.',
        'كاميرا هيك فيجن 2 ميجا في طهطا | تقنية',
        'Hikvision 2MP ColorVu Camera in Sohag | Tiqnia',
        'اشترِ كاميرا هيك فيجن 2 ميجا الأصلية مع تركيب وضمان من تقنية.',
        'Buy genuine Hikvision 2MP ColorVu camera with warranty from Tiqnia.',
    ]]);

    $review = $service->review($file);
    expect($review['modifiedCount'])->toBe(1)
        ->and($review['errorCount'])->toBe(0);

    $result = $service->confirm($review['token']);
    expect($result['updated'])->toBe(1);

    $product->refresh();
    expect($product->getTranslation('name', 'en', false))->toBe('Hikvision 2MP ColorVu Camera')
        ->and($product->getTranslation('description', 'ar', false))->toBe('كاميرا مراقبة ألوان ليلية بدقة 2 ميجا.')
        ->and($product->getTranslation('description', 'en', false))->toBe('Full-color night vision 2MP CCTV camera.')
        ->and($product->getTranslation('seo_title', 'ar', false))->toBe('كاميرا هيك فيجن 2 ميجا في طهطا | تقنية')
        ->and($product->getTranslation('seo_title', 'en', false))->toBe('Hikvision 2MP ColorVu Camera in Sohag | Tiqnia')
        ->and($product->getTranslation('seo_description', 'en', false))->toBe('Buy genuine Hikvision 2MP ColorVu camera with warranty from Tiqnia.');

    // Verify public product pages render the custom SEO titles and descriptions for Google
    $this->get('/shop/hikvision-2mp-test')
        ->assertOk()
        ->assertSee('<title>كاميرا هيك فيجن 2 ميجا في طهطا | تقنية</title>', false)
        ->assertSee('اشترِ كاميرا هيك فيجن 2 ميجا الأصلية مع تركيب وضمان من تقنية.');

    $this->get('/en/shop/hikvision-2mp-test')
        ->assertOk()
        ->assertSee('<title>Hikvision 2MP ColorVu Camera in Sohag | Tiqnia</title>', false)
        ->assertSee('Buy genuine Hikvision 2MP ColorVu camera with warranty from Tiqnia.');

    // 2. Re-importing a classic 9-column POS file must NOT wipe English translation or SEO fields
    $posOnlyHeaders = array_slice(StoreInventoryExcelService::HEADERS, 0, 9);
    $posFile = makeTranslationExcelFile($posOnlyHeaders, [[
        'SKU-SEO-01',
        'كاميرا هيك فيجن 2 ميجا',
        'كاميرات مراقبة اختبار',
        1250,
        850,
        12,
        2,
        0,
        '',
    ]], 'pos-sync.xlsx');

    $posReview = $service->review($posFile);
    expect($posReview['modifiedCount'])->toBe(1);
    $service->confirm($posReview['token']);

    $product->refresh();
    expect($product->sale_price)->toBe(125000)
        ->and($product->stock_quantity)->toBe(12)
        ->and($product->getTranslation('name', 'en', false))->toBe('Hikvision 2MP ColorVu Camera')
        ->and($product->getTranslation('seo_title', 'en', false))->toBe('Hikvision 2MP ColorVu Camera in Sohag | Tiqnia');
});

it('updates English product category names via the standard 3-column Excel import', function (): void {
    $cat = ProductCategory::query()->create([
        'slug' => 'pos-printers',
        'name' => ['ar' => 'طابعات كاشير'],
        'sort_order' => 0,
        'is_active' => true,
    ]);

    $service = app(ProductCategoryExcelService::class);
    $file = makeTranslationExcelFile(ProductCategoryExcelService::HEADERS, [[
        'طابعات كاشير',
        'POS Thermal Printers',
        0,
    ]], 'categories-en.xlsx');

    $review = $service->review($file);
    expect($review['modifiedCount'])->toBe(1);

    $service->confirm($review['token']);

    $cat->refresh();
    expect($cat->getTranslation('name', 'en', false))->toBe('POS Thermal Printers');
});
