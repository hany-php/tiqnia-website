<?php

declare(strict_types=1);

use App\Models\Product;
use App\Models\ProductCategory;
use App\Services\SmartSlugGenerator;

it('translates Arabic and mixed Arabic+English product names into clean SEO slugs', function (): void {
    expect(SmartSlugGenerator::generate('كاميرا مراقبة Dahua 5MP ليلية خارجية'))
        ->toBe('cctv-camera-dahua-5mp-night-vision-outdoor')
        ->and(SmartSlugGenerator::generate('كارت ميموري 64 جيجا أصلي'))
        ->toBe('memory-card-64-gb-original')
        ->and(SmartSlugGenerator::generate('كابل شبكة Cat6 ٢٠ متر'))
        ->toBe('network-cable-cat6-20-m')
        ->and(SmartSlugGenerator::generate('كاميرا مراقبة', 'Hikvision 4MP Dome Camera'))
        ->toBe('hikvision-4mp-dome-camera');
});

it('ensures uniqueness by appending numeric suffixes only on collision', function (): void {
    $category = ProductCategory::query()->create([
        'slug' => 'slug-test-cat',
        'name' => ['ar' => 'كاميرات', 'en' => 'Cameras'],
        'is_active' => true,
        'sort_order' => 1,
    ]);

    $first = Product::query()->create([
        'product_category_id' => $category->id,
        'slug' => 'memory-card-64-gb',
        'name' => ['ar' => 'كارت ميموري 64 جيجا', 'en' => 'Memory Card 64 GB'],
        'sale_price' => 25000,
        'stock_quantity' => 5,
        'is_published' => true,
    ]);

    expect(SmartSlugGenerator::generateUnique(Product::class, 'كارت ميموري 64 جيجا'))
        ->toBe('memory-card-64-gb-2')
        ->and(SmartSlugGenerator::generateUnique(Product::class, 'كارت ميموري 64 جيجا', null, $first->id))
        ->toBe('memory-card-64-gb');
});
