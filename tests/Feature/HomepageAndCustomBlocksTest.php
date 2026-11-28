<?php

declare(strict_types=1);

use App\Enums\AdminPermission;
use App\Enums\BlockBackground;
use App\Enums\PageBlockType;
use App\Filament\Resources\ContentBlockResource\Pages\CreateContentBlock;
use App\Filament\Resources\ContentBlockResource\Pages\EditContentBlock;
use App\Filament\Resources\ContentBlockResource\Pages\ListContentBlocks;
use App\Filament\Resources\PageResource\Pages\EditPage;
use App\Filament\Resources\PageResource\Pages\ListPages;
use App\Filament\Resources\ProductResource\Pages\ListProducts;
use App\Models\ContentBlock;
use App\Models\Page;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Livewire\Livewire;

it('allows switching the active homepage among Pages and enforces single-homepage and delete protection', function (): void {
    $this->seed(DatabaseSeeder::class);

    $home = Page::query()->where('slug', 'home')->firstOrFail();
    expect($home->is_homepage)->toBeTrue();

    $landing = Page::query()->create([
        'slug' => 'campaign-landing',
        'title' => ['ar' => 'صفحة حملة جديدة', 'en' => 'Campaign Landing'],
        'is_system' => false,
        'is_homepage' => false,
        'is_published' => true,
        'published_at' => now(),
        'sections' => [
            'ar' => [
                [
                    'type' => PageBlockType::Hero->value,
                    'data' => [
                        'is_visible' => true,
                        'background' => BlockBackground::Default->value,
                        'layout' => 'centered',
                        'heading' => 'مرحباً بكم في الحملة الجديدة',
                    ],
                ],
            ],
            'en' => [
                [
                    'type' => PageBlockType::Hero->value,
                    'data' => [
                        'is_visible' => true,
                        'background' => BlockBackground::Default->value,
                        'layout' => 'centered',
                        'heading' => 'Welcome to the New Campaign',
                    ],
                ],
            ],
        ],
    ]);

    $admin = User::factory()->create(['is_super_admin' => true]);
    $this->actingAs($admin);

    Livewire::test(ListPages::class)
        ->callTableColumnAction('is_homepage', $landing);

    $home->refresh();
    $landing->refresh();

    expect($landing->is_homepage)->toBeTrue()
        ->and($home->is_homepage)->toBeFalse()
        ->and($admin->can('delete', $landing))->toBeFalse()
        ->and($landing->delete())->toBeFalse();

    $this->get('/')
        ->assertOk()
        ->assertSee('مرحباً بكم في الحملة الجديدة');

    $this->get('/en')
        ->assertOk()
        ->assertSee('Welcome to the New Campaign');

    $this->get('/campaign-landing')
        ->assertRedirect('/')
        ->assertStatus(301);

    $this->get('/en/campaign-landing')
        ->assertRedirect('/en')
        ->assertStatus(301);
});

it('allows only super admins to toggle is_system on pages', function (): void {
    $this->seed(DatabaseSeeder::class);

    $page = Page::query()->create([
        'slug' => 'promo-page',
        'title' => ['ar' => 'صفحة عروض', 'en' => 'Promo Page'],
        'sections' => ['ar' => [], 'en' => []],
        'is_system' => false,
        'is_published' => true,
        'published_at' => now(),
    ]);

    $regularAdmin = User::factory()->withPermissions([
        AdminPermission::PagesView->value,
        AdminPermission::PagesUpdate->value,
    ])->create(['is_super_admin' => false]);

    $this->actingAs($regularAdmin);

    Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
        ->fillForm(['is_system' => true])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($page->fresh()->is_system)->toBeFalse();

    $superAdmin = User::factory()->create(['is_super_admin' => true]);
    $this->actingAs($superAdmin);

    Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
        ->fillForm(['is_system' => true])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($page->fresh()->is_system)->toBeTrue();
});

it('renders the store_products page builder block with published store items', function (): void {
    $this->seed(DatabaseSeeder::class);

    $category = ProductCategory::query()->create([
        'slug' => 'cctv-cameras',
        'name' => ['ar' => 'كاميرات مراقبة', 'en' => 'CCTV Cameras'],
        'is_active' => true,
        'sort_order' => 1,
    ]);

    Product::query()->create([
        'product_category_id' => $category->id,
        'barcode' => 'CAM-500',
        'slug' => 'hikvision-cam-500',
        'name' => ['ar' => 'كاميرا هيك فيجن 5 ميجا', 'en' => 'Hikvision 5MP Camera'],
        'description' => ['ar' => 'دقة عالية ورؤية ليلية', 'en' => 'High resolution night vision'],
        'sale_price' => 145000,
        'cost_price' => 100000,
        'stock_quantity' => 12,
        'is_featured' => true,
        'is_published' => true,
        'sort_order' => 1,
    ]);

    Page::query()->create([
        'slug' => 'store-showcase',
        'title' => ['ar' => 'عرض المتجر', 'en' => 'Store Showcase'],
        'is_system' => false,
        'is_published' => true,
        'published_at' => now(),
        'sections' => [
            'ar' => [
                [
                    'type' => PageBlockType::StoreProducts->value,
                    'data' => [
                        'is_visible' => true,
                        'background' => BlockBackground::Default->value,
                        'heading' => 'أبرز منتجات المتجر',
                        'display_mode' => 'featured',
                        'columns' => 3,
                        'limit' => 6,
                        'only_in_stock' => true,
                        'show_categories_bar' => true,
                        'show_view_all' => true,
                    ],
                ],
            ],
            'en' => [
                [
                    'type' => PageBlockType::StoreProducts->value,
                    'data' => [
                        'is_visible' => true,
                        'background' => BlockBackground::Default->value,
                        'heading' => 'Featured Store Products',
                        'display_mode' => 'featured',
                        'columns' => 3,
                        'limit' => 6,
                        'only_in_stock' => true,
                        'show_categories_bar' => true,
                        'show_view_all' => true,
                    ],
                ],
            ],
        ],
    ]);

    $this->get('/store-showcase')
        ->assertOk()
        ->assertSee('data-block-type="store_products"', false)
        ->assertSee('أبرز منتجات المتجر')
        ->assertSee('كاميرا هيك فيجن 5 ميجا')
        ->assertDontSee('100000');

    $this->get('/en/store-showcase')
        ->assertOk()
        ->assertSee('Featured Store Products')
        ->assertSee('Hikvision 5MP Camera');
});

it('manages custom blocks via ContentBlockResource and reflects edits, disable, and delete on pages', function (): void {
    $this->seed(DatabaseSeeder::class);

    $superAdmin = User::factory()->create(['is_super_admin' => true]);
    $this->actingAs($superAdmin);

    Livewire::test(CreateContentBlock::class)
        ->fillForm([
            'name' => 'عرض الضمان الممتد',
            'key' => 'extended-warranty',
            'layout' => 'cards_grid',
            'default_background' => BlockBackground::Muted->value,
            'is_active' => true,
            'eyebrow' => 'ضمان تقنية',
            'heading' => 'ضمان حقيقي لمدة سنتين',
            'body' => 'نقدم دعم فني واستبدال فوري لجميع أنظمة المراقبة.',
            'cta_label' => 'تواصل معنا',
            'cta_url' => '/contact',
            'items' => [
                [
                    'icon' => 'shield',
                    'title' => 'استبدال فوري',
                    'description' => 'خلال 48 ساعة من الفحص',
                ],
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $block = ContentBlock::query()->where('key', 'extended-warranty')->firstOrFail();

    Page::query()->create([
        'slug' => 'warranty-page',
        'title' => ['ar' => 'الضمان', 'en' => 'Warranty'],
        'is_system' => false,
        'is_published' => true,
        'published_at' => now(),
        'sections' => [
            'ar' => [
                [
                    'type' => PageBlockType::CustomBlock->value,
                    'data' => [
                        'is_visible' => true,
                        'background' => BlockBackground::Default->value,
                        'content_block_id' => $block->id,
                    ],
                ],
            ],
            'en' => [],
        ],
    ]);

    $this->get('/warranty-page')
        ->assertOk()
        ->assertSee('data-block-type="custom_block"', false)
        ->assertSee('ضمان حقيقي لمدة سنتين')
        ->assertSee('استبدال فوري');

    // Disabling the block hides it from pages immediately without error
    Livewire::test(EditContentBlock::class, ['record' => $block->getRouteKey()])
        ->fillForm(['is_active' => false])
        ->call('save')
        ->assertHasNoFormErrors();

    $this->get('/warranty-page')
        ->assertOk()
        ->assertDontSee('ضمان حقيقي لمدة سنتين');

    // Re-enabling and verifying ListContentBlocks access + deletion
    $block->update(['is_active' => true]);
    Livewire::test(ListContentBlocks::class)
        ->assertCanSeeTableRecords([$block]);

    $block->delete();

    $this->get('/warranty-page')
        ->assertOk()
        ->assertDontSee('ضمان حقيقي لمدة سنتين');
});

it('allows super admin to toggle is_system directly from the pages table column and blocks non-super-admins', function (): void {
    $this->seed(DatabaseSeeder::class);

    $page = Page::query()->create([
        'slug' => 'column-toggle-page',
        'title' => ['ar' => 'صفحة اختبار العمود', 'en' => 'Column Toggle Page'],
        'sections' => ['ar' => [], 'en' => []],
        'is_system' => false,
        'is_published' => true,
        'published_at' => now(),
    ]);

    $regularAdmin = User::factory()->withPermissions([
        AdminPermission::PagesView->value,
        AdminPermission::PagesUpdate->value,
    ])->create(['is_super_admin' => false]);

    $this->actingAs($regularAdmin);

    Livewire::test(ListPages::class)
        ->callTableColumnAction('is_system', $page);

    expect($page->fresh()->is_system)->toBeFalse();

    $superAdmin = User::factory()->create(['is_super_admin' => true]);
    $this->actingAs($superAdmin);

    Livewire::test(ListPages::class)
        ->callTableColumnAction('is_system', $page);

    expect($page->fresh()->is_system)->toBeTrue();
});

it('renders specific manually selected products in store_products block', function (): void {
    $this->seed(DatabaseSeeder::class);

    $category = ProductCategory::query()->create([
        'slug' => 'routers',
        'name' => ['ar' => 'راوترات', 'en' => 'Routers'],
        'is_active' => true,
        'sort_order' => 1,
    ]);

    $picked = Product::query()->create([
        'product_category_id' => $category->id,
        'barcode' => 'RTR-100',
        'slug' => 'tp-link-rtr-100',
        'name' => ['ar' => 'راوتر تي بي لينك 100', 'en' => 'TP-Link Router 100'],
        'sale_price' => 95000,
        'cost_price' => 70000,
        'stock_quantity' => 5,
        'is_featured' => false,
        'is_published' => true,
        'sort_order' => 1,
    ]);

    $ignored = Product::query()->create([
        'product_category_id' => $category->id,
        'barcode' => 'RTR-200',
        'slug' => 'tp-link-rtr-200',
        'name' => ['ar' => 'راوتر غير مختار', 'en' => 'Unselected Router'],
        'sale_price' => 120000,
        'cost_price' => 90000,
        'stock_quantity' => 5,
        'is_featured' => true,
        'is_published' => true,
        'sort_order' => 2,
    ]);

    Page::query()->create([
        'slug' => 'picked-products',
        'title' => ['ar' => 'منتجات مختارة', 'en' => 'Picked Products'],
        'is_system' => false,
        'is_published' => true,
        'published_at' => now(),
        'sections' => [
            'ar' => [
                [
                    'type' => PageBlockType::StoreProducts->value,
                    'data' => [
                        'is_visible' => true,
                        'heading' => 'منتجات مختارة يدوياً',
                        'display_mode' => 'selected_ids',
                        'product_ids' => [$picked->id],
                    ],
                ],
            ],
            'en' => [],
        ],
    ]);

    $this->get('/picked-products')
        ->assertOk()
        ->assertSee('راوتر تي بي لينك 100')
        ->assertDontSee('راوتر غير مختار');
});

it('renders flexible_section with YouTube nocookie embed, sanitized HTML, and live site module widgets', function (): void {
    $this->seed(DatabaseSeeder::class);

    Page::query()->create([
        'slug' => 'flexible-demo',
        'title' => ['ar' => 'عرض القسم المرن', 'en' => 'Flexible Section Demo'],
        'is_system' => false,
        'is_published' => true,
        'published_at' => now(),
        'sections' => [
            'ar' => [
                [
                    'type' => PageBlockType::FlexibleSection->value,
                    'data' => [
                        'is_visible' => true,
                        'padding' => 'spacious',
                        'widgets' => [
                            [
                                'type' => 'heading',
                                'data' => [
                                    'is_visible' => true,
                                    'span' => '12',
                                    'level' => 'h2',
                                    'align' => 'center',
                                    'heading' => 'تجربة البناء الحر',
                                ],
                            ],
                            [
                                'type' => 'youtube',
                                'data' => [
                                    'is_visible' => true,
                                    'span' => '6',
                                    'url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                                    'title' => 'فيديو تعريفي',
                                ],
                            ],
                            [
                                'type' => 'rich_text',
                                'data' => [
                                    'is_visible' => true,
                                    'span' => '6',
                                    'content' => '<p>نص تجريبي آمن</p><script>alert(1)</script>',
                                ],
                            ],
                            [
                                'type' => 'services_widget',
                                'data' => [
                                    'is_visible' => true,
                                    'span' => '12',
                                    'heading' => 'خدماتنا المميزة',
                                    'display_mode' => 'all',
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            'en' => [],
        ],
    ]);

    $this->get('/flexible-demo')
        ->assertOk()
        ->assertSee('data-block-type="flexible_section"', false)
        ->assertSee('data-flex-widget="youtube"', false)
        ->assertSee('data-flex-span="6"', false)
        ->assertSee('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', false)
        ->assertSee('تجربة البناء الحر')
        ->assertSee('نص تجريبي آمن')
        ->assertSee('خدماتنا المميزة')
        ->assertDontSee('<script>alert(1)</script>', false);
});

it('renders phase 3 atomic widgets (alert, countdown, progress bars, blockquote, quick buy) inside flexible_section', function (): void {
    $this->seed(DatabaseSeeder::class);

    $category = ProductCategory::query()->create([
        'slug' => 'accessories',
        'name' => ['ar' => 'إكسسوارات', 'en' => 'Accessories'],
        'is_active' => true,
        'sort_order' => 1,
    ]);

    $product = Product::query()->create([
        'product_category_id' => $category->id,
        'barcode' => 'QB-001',
        'slug' => 'quick-buy-mouse',
        'name' => ['ar' => 'ماوس لاسلكي سريع', 'en' => 'Wireless Quick Mouse'],
        'sale_price' => 35000,
        'cost_price' => 25000,
        'stock_quantity' => 8,
        'is_published' => true,
        'sort_order' => 1,
    ]);

    Page::query()->create([
        'slug' => 'phase3-widgets',
        'title' => ['ar' => 'عناصر المرحلة 3', 'en' => 'Phase 3 Widgets'],
        'is_system' => false,
        'is_published' => true,
        'published_at' => now(),
        'sections' => [
            'ar' => [
                [
                    'type' => PageBlockType::FlexibleSection->value,
                    'data' => [
                        'is_visible' => true,
                        'widgets' => [
                            [
                                'type' => 'alert_banner',
                                'data' => [
                                    'is_visible' => true,
                                    'span' => '12',
                                    'tone' => 'promo',
                                    'title' => 'عرض خاص',
                                    'message' => 'شحن مجاني داخل طهطا هذا الأسبوع.',
                                ],
                            ],
                            [
                                'type' => 'countdown_timer',
                                'data' => [
                                    'is_visible' => true,
                                    'span' => '6',
                                    'heading' => 'ينتهي العرض خلال',
                                    'target_at' => '2027-12-31 23:59:00',
                                ],
                            ],
                            [
                                'type' => 'progress_bars',
                                'data' => [
                                    'is_visible' => true,
                                    'span' => '6',
                                    'heading' => 'مؤشرات الأداء',
                                    'bars' => [
                                        ['label' => 'سرعة التسليم', 'percent' => 98],
                                    ],
                                ],
                            ],
                            [
                                'type' => 'blockquote',
                                'data' => [
                                    'is_visible' => true,
                                    'span' => '8',
                                    'quote' => 'تقنية أفضل شريك تقني في سوهاج.',
                                    'author' => 'عميل مميز',
                                ],
                            ],
                            [
                                'type' => 'quick_buy_product',
                                'data' => [
                                    'is_visible' => true,
                                    'span' => '4',
                                    'product_id' => $product->id,
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            'en' => [],
        ],
    ]);

    $this->get('/phase3-widgets')
        ->assertOk()
        ->assertSee('data-flex-widget="alert_banner"', false)
        ->assertSee('شحن مجاني داخل طهطا هذا الأسبوع.')
        ->assertSee('data-flex-widget="countdown_timer"', false)
        ->assertSee('data-flex-widget="progress_bars"', false)
        ->assertSee('98%')
        ->assertSee('data-flex-widget="blockquote"', false)
        ->assertSee('data-flex-widget="quick_buy_product"', false)
        ->assertSee('ماوس لاسلكي سريع');
});

it('toggles is_featured inline and runs bulk publish/unpublish/feature actions in ListProducts', function (): void {
    $this->seed(DatabaseSeeder::class);

    $category = ProductCategory::query()->create([
        'slug' => 'bulk-cat',
        'name' => ['ar' => 'تصنيف جماعي', 'en' => 'Bulk Category'],
        'is_active' => true,
        'sort_order' => 1,
    ]);

    $p1 = Product::query()->create([
        'product_category_id' => $category->id,
        'barcode' => 'BLK-1',
        'slug' => 'bulk-product-1',
        'name' => ['ar' => 'منتج 1', 'en' => 'Product 1'],
        'sale_price' => 10000,
        'cost_price' => 5000,
        'stock_quantity' => 5,
        'is_featured' => false,
        'is_published' => false,
        'sort_order' => 1,
    ]);

    $p2 = Product::query()->create([
        'product_category_id' => $category->id,
        'barcode' => 'BLK-2',
        'slug' => 'bulk-product-2',
        'name' => ['ar' => 'منتج 2', 'en' => 'Product 2'],
        'sale_price' => 20000,
        'cost_price' => 10000,
        'stock_quantity' => 5,
        'is_featured' => false,
        'is_published' => false,
        'sort_order' => 2,
    ]);

    $admin = User::factory()->create(['is_super_admin' => true]);
    $this->actingAs($admin);

    Livewire::test(ListProducts::class)
        ->callTableBulkAction('publishSelected', [$p1, $p2])
        ->callTableBulkAction('featureSelected', [$p1, $p2]);

    expect($p1->fresh()->is_published)->toBeTrue()
        ->and($p2->fresh()->is_published)->toBeTrue()
        ->and($p1->fresh()->is_featured)->toBeTrue()
        ->and($p2->fresh()->is_featured)->toBeTrue();

    Livewire::test(ListProducts::class)
        ->callTableBulkAction('unpublishSelected', [$p1])
        ->callTableBulkAction('unfeatureSelected', [$p2]);

    expect($p1->fresh()->is_published)->toBeFalse()
        ->and($p2->fresh()->is_featured)->toBeFalse();
});
