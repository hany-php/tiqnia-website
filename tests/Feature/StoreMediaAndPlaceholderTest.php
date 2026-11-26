<?php

declare(strict_types=1);

use App\Enums\AdminPermission;
use App\Filament\Pages\ImportStoreInventory;
use App\Filament\Pages\ManageStoreSettings;
use App\Filament\Resources\ProductCategoryResource\Pages\EditProductCategory;
use App\Filament\Resources\ProductCategoryResource\Pages\ListProductCategories;
use App\Filament\Resources\ProductResource\Pages\EditProduct;
use App\Filament\Resources\ProductResource\Pages\ListProducts;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use App\Services\MaterialSymbolCatalog;
use App\Services\ProductCategoryExcelService;
use App\Services\ProductPlaceholderResolver;
use App\Services\StoreInventoryExcelService;
use App\Services\StoreMediaZipService;
use App\Settings\StoreSettings;
use Database\Seeders\DatabaseSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

function tinyValidPngBytes(): string
{
    $image = imagecreatetruecolor(8, 8);
    ob_start();
    imagepng($image);
    $bytes = (string) ob_get_clean();
    imagedestroy($image);

    return $bytes;
}

/**
 * @param  array<string, string>  $entries  map of archive entry name => raw file contents
 */
function buildUploadedZip(array $entries, string $fileName = 'images.zip'): UploadedFile
{
    $path = sys_get_temp_dir().'/test-store-media-'.uniqid().'.zip';
    $zip = new ZipArchive;
    expect($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE))->toBeTrue();

    foreach ($entries as $entryName => $contents) {
        $zip->addFromString($entryName, $contents);
    }

    $zip->close();

    return new UploadedFile($path, $fileName, 'application/zip', null, true);
}

it('follows the visual priority chain: product image > category cover > product icon > category icon > auto', function (): void {
    Storage::fake('public');
    $this->seed(DatabaseSeeder::class);

    $category = ProductCategory::query()->create([
        'slug' => 'custom-gear',
        'name' => ['ar' => 'معدات خاصة', 'en' => 'Custom Gear'],
        'sort_order' => 0,
        'is_active' => true,
        'placeholder_icon' => 'gaming',
    ]);

    $product = Product::query()->create([
        'product_category_id' => $category->id,
        'slug' => 'custom-item',
        'barcode' => 'CUST-01',
        'name' => ['ar' => 'جهاز خاص', 'en' => 'Custom Device'],
        'sale_price' => 25000,
        'stock_quantity' => 5,
        'is_published' => true,
    ]);

    $resolver = app(ProductPlaceholderResolver::class);

    // 1. Inherits category manual Material archetype ('gaming') over generic auto-detect.
    expect($resolver->forProduct($product)['archetype'])->toBe('gaming')
        ->and($resolver->iconForCategory($category))->toBe('sports_esports');

    $this->get('/shop')
        ->assertOk()
        ->assertSee('data-product-placeholder="gaming"', false);

    // 2. Product manual placeholder_icon ('audio') overrides category manual icon ('gaming').
    $product->update(['placeholder_icon' => 'audio']);
    $product->refresh();

    expect($resolver->forProduct($product)['archetype'])->toBe('audio');
    $this->get('/shop')
        ->assertOk()
        ->assertSee('data-product-placeholder="audio"', false);

    // 3. Uploading a category cover photo serves as fallback cover on products without own photo.
    $catTmp = tempnam(sys_get_temp_dir(), 'cat-cover-').'.png';
    file_put_contents($catTmp, tinyValidPngBytes());
    $category->addMedia($catTmp)->toMediaCollection('cover', 'public');
    $product->load('media', 'category.media');

    $resolved = $product->resolvedCover('card');
    expect($resolved['url'])->not->toBeNull()
        ->and($resolved['isCategoryFallback'])->toBeTrue();

    $this->get('/shop')
        ->assertOk()
        ->assertSee('data-category-fallback-cover', false);

    // 4. Uploading product's own photo overrides the category fallback cover.
    $prodTmp = tempnam(sys_get_temp_dir(), 'prod-cover-').'.png';
    file_put_contents($prodTmp, tinyValidPngBytes());
    $product->addMedia($prodTmp)->toMediaCollection('images', 'public');
    $product->load('media', 'category.media');

    $resolvedOwn = $product->resolvedCover('card');
    expect($resolvedOwn['url'])->not->toBeNull()
        ->and($resolvedOwn['isCategoryFallback'])->toBeFalse();
});

it('imports product and category images from ZIP by SKU/slug, blocks spoofed files and path traversal, and exports a valid ZIP', function (): void {
    Storage::fake('public');
    $this->seed(DatabaseSeeder::class);

    $category = ProductCategory::query()->create([
        'slug' => 'laptops',
        'name' => ['ar' => 'الابتوب', 'en' => 'Laptops'],
        'sort_order' => 0,
        'is_active' => true,
    ]);

    $product = Product::query()->create([
        'product_category_id' => $category->id,
        'slug' => 'dell-latitude-6540',
        'barcode' => 'DELL 6540',
        'name' => ['ar' => 'لابتوب ديل', 'en' => 'Dell Laptop'],
        'sale_price' => 630000,
        'stock_quantity' => 3,
        'is_published' => true,
    ]);

    $png = tinyValidPngBytes();
    $service = app(StoreMediaZipService::class);

    // Product ZIP: matches normalized SKU + _2 gallery image, rejects fake image & traversal, skips unknown SKU.
    $productZip = buildUploadedZip([
        'DELL-6540.png' => $png,
        'DELL-6540_2.png' => $png,
        'UNKNOWN-999.png' => $png,
        'fake-image.png' => 'not-actually-a-png',
        '../escape.png' => $png,
        '__MACOSX/._DELL-6540.png' => $png,
    ]);

    $report = $service->importProductImages($productZip, replaceExisting: false);

    expect($report['matchedRecords'])->toBe(1)
        ->and($report['importedImages'])->toBe(2)
        ->and(count($report['skipped']))->toBe(3)
        ->and($product->fresh()->getFirstMedia('cover'))->not->toBeNull()
        ->and($product->fresh()->getMedia('images')->count())->toBe(1);

    // Replace mode replaces existing cover + gallery with 1 fresh primary cover image.
    $replaceZip = buildUploadedZip(['dell-latitude-6540.png' => $png]);
    $replaceReport = $service->importProductImages($replaceZip, replaceExisting: true);

    expect($replaceReport['matchedRecords'])->toBe(1)
        ->and($replaceReport['importedImages'])->toBe(1)
        ->and($product->fresh()->getFirstMedia('cover'))->not->toBeNull()
        ->and($product->fresh()->getMedia('images')->count())->toBe(0);

    // Category ZIP: matches by slug.
    $categoryZip = buildUploadedZip(['laptops.png' => $png, 'missing-cat.png' => $png]);
    $catReport = $service->importCategoryImages($categoryZip);

    expect($catReport['matchedRecords'])->toBe(1)
        ->and($catReport['importedImages'])->toBe(1)
        ->and(count($catReport['skipped']))->toBe(1)
        ->and($category->fresh()->getFirstMedia('cover'))->not->toBeNull();

    // Export ZIP streams a valid archive containing README + product + category images.
    $response = $service->exportAllImages();
    expect($response->headers->get('content-type'))->toContain('application/zip');

    ob_start();
    $response->sendContent();
    $zipBinary = (string) ob_get_clean();

    $exportedPath = sys_get_temp_dir().'/exported-store-media-'.uniqid().'.zip';
    file_put_contents($exportedPath, $zipBinary);

    $checkZip = new ZipArchive;
    expect($checkZip->open($exportedPath))->toBeTrue()
        ->and($checkZip->locateName('README.txt'))->not->toBeFalse();

    $entryNames = [];
    for ($i = 0; $i < $checkZip->numFiles; $i++) {
        $entryNames[] = (string) $checkZip->getNameIndex($i);
    }
    $checkZip->close();
    @unlink($exportedPath);

    expect(implode('|', $entryNames))
        ->toContain('products/DELL-6540.')
        ->toContain('categories/laptops.');

    // Re-importing a full exported archive (containing both products/ and categories/ folders)
    // imports only the matching folder without spurious skipped errors or cross-folder collisions.
    $exportedZipFile = buildUploadedZip([
        'README.txt' => 'guide',
        'products/DELL-6540.png' => $png,
        'categories/laptops.png' => $png,
    ], 'tiqnia-store-images-export.zip');

    $reimportProducts = $service->importProductImages($exportedZipFile, replaceExisting: true);
    expect($reimportProducts['matchedRecords'])->toBe(1)
        ->and($reimportProducts['importedImages'])->toBe(1)
        ->and($reimportProducts['skipped'])->toBe([]);

    $exportedZipFile2 = buildUploadedZip([
        'README.txt' => 'guide',
        'products/DELL-6540.png' => $png,
        'categories/laptops.png' => $png,
    ], 'tiqnia-store-images-export.zip');

    $reimportCategories = $service->importCategoryImages($exportedZipFile2);
    expect($reimportCategories['matchedRecords'])->toBe(1)
        ->and($reimportCategories['importedImages'])->toBe(1)
        ->and($reimportCategories['skipped'])->toBe([]);

    // Livewire temporary upload config allows 50 MB+ ZIP archives (55 MB cap).
    expect(config('livewire.temporary_file_upload.rules'))->toContain('max:56320');
});

it('supports optional placeholder_icon column in Excel/CSV imports without breaking POS compatibility', function (): void {
    $this->seed(DatabaseSeeder::class);

    // Categories CSV with optional الأيقونة column.
    $catCsvPath = sys_get_temp_dir().'/cat-icon-'.uniqid().'.csv';
    file_put_contents($catCsvPath, "\xEF\xBB\xBFاسم التصنيف,عدد المنتجات,الأيقونة\nأجهزة شبكات,0,network\nتصنيف خاطئ,0,invalid_key\n");
    $catFile = new UploadedFile($catCsvPath, 'cats.csv', 'text/csv', null, true);

    $catService = app(ProductCategoryExcelService::class);
    $catReview = $catService->review($catFile);

    expect($catReview['newCount'])->toBe(1)
        ->and($catReview['errorCount'])->toBe(1);

    $catService->confirm($catReview['token']);
    expect(ProductCategory::query()->where('placeholder_icon', 'network')->exists())->toBeTrue();

    // Products CSV with optional الأيقونة column.
    $prodCsvPath = sys_get_temp_dir().'/prod-icon-'.uniqid().'.csv';
    file_put_contents($prodCsvPath, "\xEF\xBB\xBFالكود / SKU,اسم المنتج,التصنيف,سعر البيع,التكلفة,الكمية,الحد الأدنى,متتبع بالسيريال (0/1),ملاحظات,الأيقونة\nRT-100,راوتر تي بي لينك,أجهزة شبكات,850,600,4,1,0,,network\n");
    $prodFile = new UploadedFile($prodCsvPath, 'prods.csv', 'text/csv', null, true);

    $prodService = app(StoreInventoryExcelService::class);
    $prodReview = $prodService->review($prodFile);

    expect($prodReview['newCount'])->toBe(1)
        ->and($prodReview['errorCount'])->toBe(0);

    $prodService->confirm($prodReview['token'], null, true);
    expect(Product::query()->where('barcode', 'RT-100')->value('placeholder_icon'))->toBe('network');
});

it('enforces granular permissions for ZIP export and lets admins edit category placeholder_icon in Filament', function (): void {
    $this->seed(DatabaseSeeder::class);

    $category = ProductCategory::query()->create([
        'slug' => 'monitors',
        'name' => ['ar' => 'شاشات', 'en' => 'Monitors'],
        'sort_order' => 0,
        'is_active' => true,
    ]);

    // User without export permissions gets 403 on exportImagesZip.
    $viewer = User::factory()->withPermissions([AdminPermission::ProductsImport->value])->create();
    $this->actingAs($viewer);

    Livewire::test(ImportStoreInventory::class)
        ->call('exportImagesZip')
        ->assertForbidden();

    // Super admin can update placeholder_icon in ProductCategoryResource.
    $admin = User::factory()->create();
    $this->actingAs($admin);

    Livewire::test(EditProductCategory::class, ['record' => $category->getRouteKey()])
        ->fillForm([
            'placeholder_icon' => 'monitor',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($category->fresh()->placeholder_icon)->toBe('monitor');
});

it('separates primary cover and gallery images without duplication and renders admin table visual previews', function (): void {
    Storage::fake('public');
    $this->seed(DatabaseSeeder::class);

    $category = ProductCategory::query()->create([
        'slug' => 'printers',
        'name' => ['ar' => 'طابعات', 'en' => 'Printers'],
        'sort_order' => 0,
        'is_active' => true,
        'placeholder_icon' => 'printer',
    ]);

    $product = Product::query()->create([
        'product_category_id' => $category->id,
        'slug' => 'hp-laserjet-pro',
        'barcode' => 'HP-LJ-100',
        'name' => ['ar' => 'طابعة اتش بي ليزر', 'en' => 'HP LaserJet Printer'],
        'sale_price' => 450000,
        'stock_quantity' => 4,
        'is_published' => true,
    ]);

    $admin = User::factory()->create();
    $this->actingAs($admin);

    // Admin tables render fallback Material icon visual preview with explicit admin CSS classes and tooltip only.
    Livewire::test(ListProductCategories::class)
        ->assertOk()
        ->assertSee('طابعات')
        ->assertSee('tiqnia-admin-visual-box--icon', false)
        ->assertSee('tiqnia-admin-visual-icon', false)
        ->assertSee('title="'.__('ui.admin_visual_status_icon').'"', false);

    Livewire::test(ListProducts::class)
        ->assertOk()
        ->assertSee('طابعة اتش بي ليزر')
        ->assertSee('tiqnia-admin-visual-box--icon', false)
        ->assertSee('tiqnia-admin-visual-icon', false)
        ->assertSee('title="'.__('ui.admin_visual_status_icon').'"', false);

    // Upload 1 primary cover + 2 gallery images.
    $coverTmp = tempnam(sys_get_temp_dir(), 'prod-main-').'.png';
    $gal1Tmp = tempnam(sys_get_temp_dir(), 'prod-gal1-').'.png';
    $gal2Tmp = tempnam(sys_get_temp_dir(), 'prod-gal2-').'.png';
    file_put_contents($coverTmp, tinyValidPngBytes());
    file_put_contents($gal1Tmp, tinyValidPngBytes());
    file_put_contents($gal2Tmp, tinyValidPngBytes());

    $product->addMedia($coverTmp)->toMediaCollection('cover', 'public');
    $product->addMedia($gal1Tmp)->toMediaCollection('images', 'public');
    $product->addMedia($gal2Tmp)->toMediaCollection('images', 'public');
    $product->refresh();

    expect($product->coverUrl('hero'))->not->toBeNull()
        ->and($product->galleryImages('card'))->toHaveCount(2);

    // Admin product table now shows uploaded photo thumbnail with tooltip only.
    Livewire::test(ListProducts::class)
        ->assertOk()
        ->assertSee('title="'.__('ui.admin_visual_status_own').'"', false);

    // Public product detail renders in-page interactive gallery + native <dialog> lightbox (never target="_blank" image links).
    $this->get('/shop/hp-laserjet-pro')
        ->assertOk()
        ->assertSee('data-product-gallery', false)
        ->assertSee('data-gallery-thumb="0"', false)
        ->assertSee('data-gallery-thumb="1"', false)
        ->assertSee('data-gallery-thumb="2"', false)
        ->assertSee('id="product-gallery-lightbox"', false)
        ->assertSee('closedby="any"', false)
        ->assertSee('data-gallery-prev', false)
        ->assertSee('data-gallery-next', false);
});

it('stages ZIP product and category images for visual comparison preview, commits only selected rows, and cleans up staging', function (): void {
    Storage::fake('public');
    $this->seed(DatabaseSeeder::class);

    $catWithCover = ProductCategory::query()->create([
        'slug' => 'cameras-cat',
        'name' => ['ar' => 'كاميرات', 'en' => 'Cameras'],
        'sort_order' => 0,
        'is_active' => true,
    ]);
    $catWithoutCover = ProductCategory::query()->create([
        'slug' => 'routers-cat',
        'name' => ['ar' => 'راوترات', 'en' => 'Routers'],
        'sort_order' => 1,
        'is_active' => true,
    ]);

    $png = tinyValidPngBytes();
    $existingCatImg = tempnam(sys_get_temp_dir(), 'cat-exist-').'.png';
    file_put_contents($existingCatImg, $png);
    $catWithCover->addMedia($existingCatImg)->toMediaCollection('cover', 'public');

    $prodExisting = Product::query()->create([
        'product_category_id' => $catWithCover->id,
        'slug' => 'prod-existing',
        'barcode' => 'SKU-EXIST',
        'name' => ['ar' => 'منتج له صورة', 'en' => 'Existing Photo Product'],
        'sale_price' => 10000,
        'stock_quantity' => 5,
        'is_published' => true,
    ]);
    $existingProdImg = tempnam(sys_get_temp_dir(), 'prod-exist-').'.png';
    file_put_contents($existingProdImg, $png);
    $prodExisting->addMedia($existingProdImg)->toMediaCollection('cover', 'public');

    $prodNew = Product::query()->create([
        'product_category_id' => $catWithoutCover->id,
        'slug' => 'prod-new',
        'barcode' => 'SKU-NEW',
        'name' => ['ar' => 'منتج بدون صورة', 'en' => 'New Photo Product'],
        'sale_price' => 20000,
        'stock_quantity' => 5,
        'is_published' => true,
    ]);

    $service = app(StoreMediaZipService::class);

    // 1. Product ZIP review classifies new vs existing vs error without mutating DB yet.
    $productZip = buildUploadedZip([
        'SKU-EXIST.png' => $png,
        'SKU-NEW.png' => $png,
        'UNKNOWN-404.png' => $png,
    ], 'products-review.zip');

    $review = $service->reviewProductImages($productZip);
    expect($review['type'])->toBe('product_images')
        ->and($review['rows'])->toHaveCount(3)
        ->and($prodNew->fresh()->getFirstMedia('cover'))->toBeNull();

    $byFile = collect($review['rows'])->keyBy('fileName');
    expect($byFile['SKU-NEW.png']['status'])->toBe('new')
        ->and($byFile['SKU-NEW.png']['currentThumb'])->toBeNull()
        ->and($byFile['SKU-NEW.png']['newPreview'])->toStartWith('data:image/jpeg;base64,')
        ->and($byFile['SKU-EXIST.png']['status'])->toBe('modified')
        ->and($byFile['SKU-EXIST.png']['currentThumb'])->not->toBeNull()
        ->and($byFile['SKU-EXIST.png']['currentCount'])->toBe(1)
        ->and($byFile['UNKNOWN-404.png']['status'])->toBe('error');

    // Confirm ONLY SKU-NEW.png -> SKU-NEW gets cover, SKU-EXIST keeps only its 1 original cover.
    $report = $service->confirmReviewedImport($review['token'], [$byFile['SKU-NEW.png']['row']], replaceExisting: false);
    expect($report['matchedRecords'])->toBe(1)
        ->and($report['importedImages'])->toBe(1)
        ->and($prodNew->fresh()->getFirstMedia('cover'))->not->toBeNull()
        ->and($prodExisting->fresh()->getMedia('images')->count())->toBe(0);

    // Single-use token is invalidated after confirm.
    expect(fn () => $service->confirmReviewedImport($review['token'], [$byFile['SKU-NEW.png']['row']]))
        ->toThrow(InvalidArgumentException::class);

    // 2. Category ZIP review + selective confirm + cancel cleanup.
    $categoryZip = buildUploadedZip([
        'cameras-cat.png' => $png,
        'routers-cat.png' => $png,
    ], 'categories-review.zip');

    $catReview = $service->reviewCategoryImages($categoryZip);
    $catByFile = collect($catReview['rows'])->keyBy('fileName');
    expect($catByFile['cameras-cat.png']['status'])->toBe('modified')
        ->and($catByFile['routers-cat.png']['status'])->toBe('new');

    $catReport = $service->confirmReviewedImport($catReview['token'], [$catByFile['routers-cat.png']['row']]);
    expect($catReport['importedImages'])->toBe(1)
        ->and($catWithoutCover->fresh()->getFirstMedia('cover'))->not->toBeNull();

    // Cancel review cleans up staging directory cleanly.
    $cancelZip = buildUploadedZip(['routers-cat.png' => $png], 'cancel-test.zip');
    $cancelReview = $service->reviewCategoryImages($cancelZip);
    $stagePath = storage_path('app/private/zip-reviews/'.$cancelReview['token']);
    expect(is_dir($stagePath))->toBeTrue();
    $service->cancelReviewedImport($cancelReview['token']);
    expect(is_dir($stagePath))->toBeFalse();
});

it('applies ManageStoreSettings storefront controls dynamically and clears cart via POST /cart/clear', function (): void {
    $this->seed(DatabaseSeeder::class);

    $category = ProductCategory::query()->create([
        'slug' => 'cameras',
        'name' => ['ar' => 'كاميرات مراقبة', 'en' => 'CCTV Cameras'],
        'sort_order' => 0,
        'is_active' => true,
    ]);

    $product = Product::query()->create([
        'product_category_id' => $category->id,
        'slug' => 'hikvision-dome',
        'barcode' => 'DS-2CE56',
        'name' => ['ar' => 'كاميرا هيك فيجن دوم', 'en' => 'Hikvision Dome Camera'],
        'sale_price' => 55000,
        'stock_quantity' => 5,
        'is_published' => true,
    ]);

    // 1. Add product to cart, verify it appears, then clear the entire cart via POST /cart/clear.
    $this->post('/cart/add', ['product_id' => $product->id, 'quantity' => 2])->assertRedirect('/cart');
    $this->get('/cart')
        ->assertOk()
        ->assertSee('كاميرا هيك فيجن دوم')
        ->assertSee('cart-clear-dialog', false);

    $this->post('/cart/clear')->assertRedirect('/cart');
    $this->get('/cart')
        ->assertOk()
        ->assertDontSee('كاميرا هيك فيجن دوم')
        ->assertSee(__('ui.store_cart_empty'));

    // English clear route also works cleanly.
    $this->post('/en/cart/add', ['product_id' => $product->id, 'quantity' => 1])->assertRedirect('/en/cart');
    $this->post('/en/cart/clear')->assertRedirect('/en/cart');
    $this->get('/en/cart')
        ->assertOk()
        ->assertDontSee('Hikvision Dome Camera');

    // 2. Customize storefront via ManageStoreSettings and verify /shop reflects changes immediately.
    $admin = User::factory()->create();
    $this->actingAs($admin);

    Livewire::test(ManageStoreSettings::class)
        ->fillForm([
            'hero_title' => ['ar' => 'سوق تقنية المطور', 'en' => 'Tiqnia Pro Store'],
            'desktop_columns' => 4,
            'sidebar_position' => 'end',
            'placeholder_style' => 'minimal_icon',
            'enable_cart' => false,
            'filter_blocks' => [
                ['type' => 'price', 'enabled' => true, 'default_open' => true, 'title_ar' => 'الميزانية', 'title_en' => 'Budget'],
                ['type' => 'brand', 'enabled' => false, 'default_open' => true, 'title_ar' => null, 'title_en' => null],
            ],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $settings = app(StoreSettings::class);
    expect($settings->desktop_columns)->toBe(4)
        ->and($settings->sidebar_position)->toBe('end')
        ->and($settings->enable_cart)->toBeFalse()
        ->and($settings->activeFilterBlocks())->toHaveCount(1)
        ->and($settings->activeFilterBlocks()[0]['type'])->toBe('price');

    $this->get('/shop')
        ->assertOk()
        ->assertSee('سوق تقنية المطور')
        ->assertSee('الميزانية')
        ->assertSee('data-placeholder-style="minimal_icon"', false)
        ->assertSee('xl:grid-cols-4', false)
        ->assertDontSee(__('ui.store_add_to_cart'))
        ->assertDontSee('data-testid="navbar-cart-link"', false);

    // Navbar cart link is also hidden across public pages (e.g. Home) when enable_cart is false.
    $this->get('/')
        ->assertOk()
        ->assertDontSee('data-testid="navbar-cart-link"', false);
});

it('supports the full 3,900+ Google Material Symbols library with on-demand font loading and repeater reordering in ManageStoreSettings', function (): void {
    $this->seed(DatabaseSeeder::class);

    expect(MaterialSymbolCatalog::count())->toBeGreaterThan(3500)
        ->and(MaterialSymbolCatalog::exists('solar_power'))->toBeTrue()
        ->and(MaterialSymbolCatalog::isInlineSvg('solar_power'))->toBeFalse()
        ->and(MaterialSymbolCatalog::exists('not_a_real_material_symbol_xyz'))->toBeFalse();

    $category = ProductCategory::query()->create([
        'slug' => 'solar-gear',
        'name' => ['ar' => 'طاقة شمسية', 'en' => 'Solar Gear'],
        'sort_order' => 0,
        'is_active' => true,
    ]);

    $product = Product::query()->create([
        'product_category_id' => $category->id,
        'slug' => 'solar-inverter-5kw',
        'barcode' => 'SOL-5KW',
        'name' => ['ar' => 'إنفرتر طاقة شمسية', 'en' => 'Solar Power Inverter'],
        'sale_price' => 950000,
        'stock_quantity' => 3,
        'is_published' => true,
    ]);

    // 1. Default pages & /shop do NOT load material-symbols.css when only inline SVGs are used.
    $this->get('/')
        ->assertOk()
        ->assertDontSee('material-symbols', false);

    $this->get('/shop')
        ->assertOk()
        ->assertDontSee('material-symbols-outlined', false);

    // 2. Admin picks an extended Material Symbol ('solar_power') in EditProduct -> validates and renders on-demand.
    $admin = User::factory()->create();
    $this->actingAs($admin);

    Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
        ->fillForm(['placeholder_icon' => 'not_a_real_material_symbol_xyz'])
        ->call('save')
        ->assertHasFormErrors(['placeholder_icon']);

    Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
        ->fillForm(['placeholder_icon' => 'solar_power'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($product->fresh()->placeholder_icon)->toBe('solar_power');

    $this->get('/shop')
        ->assertOk()
        ->assertSee('material-symbols-outlined', false)
        ->assertSee('>solar_power</span>', false);

    // 3. ManageStoreSettings repeaters support moveDown and reorder actions and persist the new order.
    $component = Livewire::test(ManageStoreSettings::class);
    $html = $component->html();
    expect($html)
        ->toContain('x-sortable')
        ->toContain('data-reorder-direction="down"')
        ->toContain('data-reorder-direction="up"');

    $initialBlocks = $component->get('data.filter_blocks');
    $keys = array_keys($initialBlocks);
    expect(count($keys))->toBeGreaterThanOrEqual(3);

    $firstType = $initialBlocks[$keys[0]]['type'];
    $secondType = $initialBlocks[$keys[1]]['type'];

    $component->callAction(
        TestAction::make('moveDown')->schemaComponent('filter_blocks', schema: 'form')->arguments(['item' => $keys[0]]),
    );
    $afterMoveDown = array_values($component->get('data.filter_blocks'));
    expect($afterMoveDown[0]['type'])->toBe($secondType)
        ->and($afterMoveDown[1]['type'])->toBe($firstType);

    // Drag-and-drop reorder reverses order cleanly and saves to StoreSettings.
    $currentKeys = array_keys($component->get('data.filter_blocks'));
    $reversedKeys = array_reverse($currentKeys);
    $lastTypeBeforeReverse = $component->get('data.filter_blocks')[$currentKeys[count($currentKeys) - 1]]['type'];

    $component->callAction(
        TestAction::make('reorder')->schemaComponent('filter_blocks', schema: 'form')->arguments(['items' => $reversedKeys]),
    );
    $component->call('save')->assertHasNoFormErrors();

    $savedSettings = app(StoreSettings::class);
    expect($savedSettings->activeFilterBlocks()[0]['type'])->toBe($lastTypeBeforeReverse);
});
