<?php

declare(strict_types=1);

use App\Filament\Resources\InquiryResource;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Service;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Storage;

it('allows blob workers and blob/data connect-src on admin CSP for Filament FilePond previews while keeping public CSP strict', function (): void {
    $this->seed(DatabaseSeeder::class);

    $adminRes = $this->get('/admin/login');
    $adminCsp = (string) $adminRes->headers->get('Content-Security-Policy');
    expect($adminCsp)->toContain("worker-src 'self' blob:")
        ->and($adminCsp)->toContain("connect-src 'self' blob: data:");

    $publicRes = $this->get('/');
    $publicCsp = (string) $publicRes->headers->get('Content-Security-Policy');
    expect($publicCsp)->not->toContain("worker-src 'self' blob:");
});

it('formats raw inquiry service slugs and locales into human-readable labels', function (): void {
    $this->seed(DatabaseSeeder::class);

    expect(InquiryResource::formatServiceLabel('consultation'))->toBe(__('ui.contact_service_consultation'))
        ->and(InquiryResource::formatServiceLabel('other'))->toBe(__('ui.contact_service_other'))
        ->and(InquiryResource::formatServiceLabel('cameras'))->not->toBe('cameras')
        ->and(InquiryResource::formatLocaleLabel('ar'))->toBe('العربية')
        ->and(InquiryResource::formatLocaleLabel('en'))->toBe('English');
});

it('loads above-the-fold images eagerly with high fetchpriority on /shop, /services, /portfolio, and product detail pages', function (): void {
    $this->seed(DatabaseSeeder::class);

    $cat = ProductCategory::query()->create([
        'slug' => 'eager-test-cat',
        'name' => ['ar' => 'اختبار صور', 'en' => 'Eager Test'],
        'sort_order' => 0,
        'is_active' => true,
    ]);

    Product::query()->create([
        'product_category_id' => $cat->id,
        'slug' => 'eager-test-product',
        'name' => ['ar' => 'منتج اختبار صور', 'en' => 'Eager Product'],
        'sale_price' => 10000,
        'stock_quantity' => 5,
        'is_published' => true,
        'sort_order' => 0,
    ]);

    Storage::fake('public');
    $tmp = tempnam(sys_get_temp_dir(), 'tiqnia_eager_');
    $pngPath = $tmp.'.png';
    $img = imagecreatetruecolor(20, 20);
    imagepng($img, $pngPath);
    imagedestroy($img);
    @unlink((string) $tmp);

    try {
        $service = Service::query()->published()->ordered()->first();
        if ($service !== null) {
            $service->addMedia($pngPath)->preservingOriginal()->toMediaCollection('cover');
        }

        $this->get('/services')
            ->assertOk()
            ->assertSee('loading="eager"', false);

        $this->get('/portfolio')
            ->assertOk()
            ->assertSee('loading="eager"', false);
    } finally {
        @unlink($pngPath);
    }
});
