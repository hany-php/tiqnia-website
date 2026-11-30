<?php

declare(strict_types=1);

use App\Models\Product;
use App\Models\ProductCategory;
use App\Services\ProductCategoryExcelService;
use App\Services\StoreInventoryExcelService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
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

it('preserves existing English translations when blank cells are imported and recovers from cache miss via backup or fallback review', function (): void {
    $cat = ProductCategory::query()->create([
        'slug' => 'safe-partial-en-cat',
        'name' => ['ar' => 'إكسسوارات أمان', 'en' => 'Safe Accessories'],
        'sort_order' => 0,
        'is_active' => true,
    ]);

    $alreadyTranslated = Product::query()->create([
        'product_category_id' => $cat->id,
        'slug' => 'already-translated-prod',
        'barcode' => 'TR-001',
        'name' => ['ar' => 'كابل مترجم مسبقاً', 'en' => 'Pre-Translated Cable'],
        'description' => ['ar' => 'وصف عربي', 'en' => 'Existing English description'],
        'sale_price' => 10000,
        'cost_price' => 6000,
        'stock_quantity' => 5,
        'is_published' => true,
        'sort_order' => 1,
    ]);

    $needsTranslation = Product::query()->create([
        'product_category_id' => $cat->id,
        'slug' => 'needs-translation-prod',
        'barcode' => 'TR-002',
        'name' => ['ar' => 'محول جديد'],
        'sale_price' => 15000,
        'cost_price' => 9000,
        'stock_quantity' => 8,
        'is_published' => true,
        'sort_order' => 2,
    ]);

    $spreadsheet = new Spreadsheet;
    $spreadsheet->getActiveSheet()->fromArray([
        StoreInventoryExcelService::HEADERS,
        ['TR-001', 'كابل مترجم مسبقاً', 'إكسسوارات أمان', 100, 60, 5, 3, 0, '', '', '', '', '', '', '', ''],
        ['TR-002', 'محول جديد', 'إكسسوارات أمان', 150, 90, 8, 3, 0, '', 'New Power Adapter', '', 'High-efficiency adapter.', '', '', '', ''],
    ], null, 'A1', true);

    $tmp = tempnam(sys_get_temp_dir(), 'tiqnia_safe_en_');
    $xlsxPath = $tmp.'.xlsx';
    (new Xlsx($spreadsheet))->save($xlsxPath);
    @unlink((string) $tmp);

    try {
        $service = app(StoreInventoryExcelService::class);
        $uploaded = new UploadedFile($xlsxPath, 'safe-en.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $review = $service->review($uploaded);

        // Blank English cells on TR-001 must NOT be flagged as modified
        expect($review['modifiedCount'])->toBe(1)
            ->and($review['unchangedCount'])->toBe(1);

        // Simulate cache wipe before clicking Confirm: backup/fallback must still save TR-002
        Cache::forget('store.import_review.'.$review['token']);

        $result = $service->confirm($review['token'], [3], false, $review);

        expect($result['expired'])->toBeFalse()
            ->and($result['updated'])->toBe(1);

        $alreadyTranslated->refresh();
        $needsTranslation->refresh();

        expect($alreadyTranslated->getTranslation('name', 'en', false))->toBe('Pre-Translated Cable')
            ->and($alreadyTranslated->getTranslation('description', 'en', false))->toBe('Existing English description')
            ->and($needsTranslation->getTranslation('name', 'en', false))->toBe('New Power Adapter')
            ->and($needsTranslation->getTranslation('description', 'en', false))->toBe('High-efficiency adapter.');

        // Missing token with no fallback must explicitly flag expired=true
        $expiredResult = $service->confirm('non-existent-token-123', [2]);
        expect($expiredResult['expired'])->toBeTrue()
            ->and($expiredResult['updated'])->toBe(0);
    } finally {
        @unlink($xlsxPath);
    }
});

it('matches existing categories by slug, id, or Arabic spelling variants without creating duplicates', function (): void {
    $cat = ProductCategory::query()->create([
        'slug' => 'computer-accessories',
        'name' => ['ar' => 'إكسسوارات كمبيوتر منوعة', 'en' => 'Computer Accessories'],
        'sort_order' => 0,
        'is_active' => true,
    ]);

    $prod1 = Product::query()->create([
        'product_category_id' => $cat->id,
        'slug' => 'acc-item-1',
        'barcode' => 'ACC-001',
        'name' => ['ar' => 'ماوس سلكي'],
        'sale_price' => 5000,
        'cost_price' => 3000,
        'stock_quantity' => 10,
        'is_published' => true,
        'sort_order' => 1,
    ]);

    $prod2 = Product::query()->create([
        'product_category_id' => $cat->id,
        'slug' => 'acc-item-2',
        'barcode' => 'ACC-002',
        'name' => ['ar' => 'كيبورد سلكي'],
        'sale_price' => 8000,
        'cost_price' => 5000,
        'stock_quantity' => 5,
        'is_published' => true,
        'sort_order' => 2,
    ]);

    $spreadsheet = new Spreadsheet;
    $spreadsheet->getActiveSheet()->fromArray([
        StoreInventoryExcelService::HEADERS,
        ['ACC-001', 'ماوس سلكي', 'اكسسورات كمبيوتر منوعة', 50, 30, 10, 3, 0, '', 'Wired Mouse', '', '', '', '', '', ''],
        ['ACC-002', 'كيبورد سلكي', 'computer-accessories', 80, 50, 5, 3, 0, '', 'Wired Keyboard', '', '', '', '', '', ''],
    ], null, 'A1', true);

    $tmp = tempnam(sys_get_temp_dir(), 'tiqnia_cat_match_');
    $xlsxPath = $tmp.'.xlsx';
    (new Xlsx($spreadsheet))->save($xlsxPath);
    @unlink((string) $tmp);

    try {
        $service = app(StoreInventoryExcelService::class);
        $uploaded = new UploadedFile($xlsxPath, 'cat-match.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $review = $service->review($uploaded);

        expect($review['modifiedCount'])->toBe(2)
            ->and($review['rows'][0]['categoryIsNew'])->toBeFalse()
            ->and($review['rows'][0]['categoryId'])->toBe($cat->id)
            ->and($review['rows'][1]['categoryIsNew'])->toBeFalse()
            ->and($review['rows'][1]['categoryId'])->toBe($cat->id);

        $result = $service->confirm($review['token'], [2, 3], false, $review);

        expect($result['categoriesCreated'])->toBe(0)
            ->and($result['updated'])->toBe(2)
            ->and(ProductCategory::query()->count())->toBe(1);

        expect($prod1->fresh()->product_category_id)->toBe($cat->id)
            ->and($prod2->fresh()->product_category_id)->toBe($cat->id);
    } finally {
        @unlink($xlsxPath);
    }
});

it('matches POS Arabic shorthand category names like دفي ار and الابتوب to existing DVR and Laptop categories', function (): void {
    $dvrCat = ProductCategory::query()->create([
        'slug' => 'dvr',
        'name' => ['ar' => 'أجهزة تسجيل DVR/XVR', 'en' => 'DVR & Recorders'],
        'sort_order' => 1,
        'is_active' => true,
    ]);

    $laptopCat = ProductCategory::query()->create([
        'slug' => 'laptops',
        'name' => ['ar' => 'لابتوب', 'en' => 'Laptops'],
        'sort_order' => 2,
        'is_active' => true,
    ]);

    $dvrProd = Product::query()->create([
        'product_category_id' => $dvrCat->id,
        'slug' => 'dvr-8ch',
        'barcode' => 'DVR-008',
        'name' => ['ar' => 'جهاز تسجيل 8 قناة'],
        'sale_price' => 250000,
        'cost_price' => 200000,
        'stock_quantity' => 3,
        'is_published' => true,
        'sort_order' => 1,
    ]);

    $laptopProd = Product::query()->create([
        'product_category_id' => $laptopCat->id,
        'slug' => 'dell-latitude-5420',
        'barcode' => 'LAP-5420',
        'name' => ['ar' => 'لابتوب ديل لاتيتيود'],
        'sale_price' => 1200000,
        'cost_price' => 1000000,
        'stock_quantity' => 2,
        'is_published' => true,
        'sort_order' => 2,
    ]);

    $spreadsheet = new Spreadsheet;
    $spreadsheet->getActiveSheet()->fromArray([
        StoreInventoryExcelService::HEADERS,
        ['DVR-008', 'جهاز تسجيل 8 قناة', 'دفي ار', 2500, 2000, 3, 3, 0, '', '', '', '', '', '', '', ''],
        ['LAP-5420', 'لابتوب ديل لاتيتيود', 'الابتوب', 12000, 10000, 2, 3, 0, '', '', '', '', '', '', '', ''],
    ], null, 'A1', true);

    $tmp = tempnam(sys_get_temp_dir(), 'tiqnia_pos_alias_');
    $xlsxPath = $tmp.'.xlsx';
    (new Xlsx($spreadsheet))->save($xlsxPath);
    @unlink((string) $tmp);

    try {
        $service = app(StoreInventoryExcelService::class);
        $uploaded = new UploadedFile($xlsxPath, 'pos-alias.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $review = $service->review($uploaded);

        expect($review['modifiedCount'])->toBe(0)
            ->and($review['unchangedCount'])->toBe(2)
            ->and($review['rows'][0]['categoryIsNew'])->toBeFalse()
            ->and($review['rows'][0]['categoryId'])->toBe($dvrCat->id)
            ->and($review['rows'][1]['categoryIsNew'])->toBeFalse()
            ->and($review['rows'][1]['categoryId'])->toBe($laptopCat->id);
    } finally {
        @unlink($xlsxPath);
    }
});
