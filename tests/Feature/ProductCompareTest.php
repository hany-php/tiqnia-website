<?php

declare(strict_types=1);

use App\Models\Product;
use App\Models\ProductCategory;
use App\Services\CompareService;

it('renders structured specs on product pages and enforces max 4 items in the side-by-side compare matrix', function (): void {
    $category = ProductCategory::query()->create([
        'slug' => 'compare-cat',
        'name' => ['ar' => 'مقارنة', 'en' => 'Compare'],
        'is_active' => true,
    ]);

    $products = [];
    for ($i = 1; $i <= 5; $i++) {
        $products[] = Product::query()->create([
            'product_category_id' => $category->id,
            'slug' => 'cmp-prod-'.$i,
            'name' => ['ar' => 'منتج مقارنة '.$i, 'en' => 'Compare Product '.$i],
            'specs' => [
                'ar' => [
                    ['label' => 'الدقة', 'value' => $i.'MP'],
                    ['label' => 'الوزن', 'value' => ($i * 100).'g'],
                ],
                'en' => [
                    ['label' => 'Resolution', 'value' => $i.'MP'],
                    ['label' => 'Weight', 'value' => ($i * 100).'g'],
                ],
            ],
            'sale_price' => $i * 50000,
            'stock_quantity' => 5,
            'is_published' => true,
        ]);
    }

    // Structured specs visible on product page
    $this->get('/shop/cmp-prod-1')
        ->assertOk()
        ->assertSee('data-testid="product-specs-section"', false)
        ->assertSee('الدقة')
        ->assertSee('1MP');

    // Toggle 4 products succeed
    for ($i = 0; $i < 4; $i++) {
        $this->postJson('/compare/toggle', ['product_id' => $products[$i]->id])
            ->assertOk()
            ->assertJson(['ok' => true, 'comparing' => true, 'count' => $i + 1]);
    }

    // 5th product blocked at MAX_ITEMS (4)
    $this->postJson('/compare/toggle', ['product_id' => $products[4]->id])
        ->assertStatus(422)
        ->assertJson(['ok' => false, 'limitReached' => true, 'count' => CompareService::MAX_ITEMS]);

    // Compare page has noindex header and renders union of specs
    $response = $this->get('/compare')->assertOk();
    expect($response->headers->get('X-Robots-Tag'))->toContain('noindex');
    $response->assertSee('منتج مقارنة 1')
        ->assertSee('منتج مقارنة 4')
        ->assertDontSee('منتج مقارنة 5')
        ->assertSee('الدقة')
        ->assertSee('4MP');

    // Clear removes all items
    $this->post('/compare/clear')->assertRedirect('/compare');
    $this->get('/compare')->assertOk()->assertSee(__('ui.compare_empty_title'));
});
