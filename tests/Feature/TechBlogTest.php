<?php

declare(strict_types=1);

use App\Enums\AdminPermission;
use App\Enums\PageBlockType;
use App\Filament\Pages\ManageBlogSettings;
use App\Filament\Resources\BlogCategoryResource\Pages\CreateBlogCategory;
use App\Filament\Resources\BlogCategoryResource\Pages\ListBlogCategories;
use App\Filament\Resources\BlogPostResource\Pages\CreateBlogPost;
use App\Filament\Resources\BlogPostResource\Pages\ListBlogPosts;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\Page;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Service;
use App\Models\User;
use App\Services\Blog\BlogHtmlSanitizer;
use App\Services\SiteLinkCatalog;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Livewire\Livewire;

it('sanitizes hostile XSS payloads from article HTML while building deterministic H2/H3 TOC anchors', function (): void {
    $sanitizer = app(BlogHtmlSanitizer::class);

    $dirty = <<<'HTML'
        <h1>Main Heading</h1>
        <p onclick="alert(1)" style="color:red">Intro <a href="javascript:alert(2)">Bad Link</a> and <a href="https://tiqniacom.com/shop">Good Link</a></p>
        <script>alert('xss')</script>
        <iframe src="https://evil.example/embed"></iframe>
        <h2>الخطوة الأولى</h2>
        <img src="javascript:alert(3)" alt="bad">
        <img src="/images/brand/logo.svg" alt="ok" onerror="alert(4)">
        <h3>تفاصيل إضافية</h3>
        <p>Safe paragraph text.</p>
    HTML;

    $rendered = $sanitizer->renderWithToc($dirty);

    expect($rendered['html'])
        ->not->toContain('<script')
        ->not->toContain('<iframe')
        ->not->toContain('onclick=')
        ->not->toContain('onerror=')
        ->not->toContain('style=')
        ->not->toContain('javascript:')
        ->toContain('rel="noopener noreferrer"')
        ->toContain('id="section-1"')
        ->toContain('id="section-2"')
        ->toContain('id="section-3"')
        ->toContain('src="/images/brand/logo.svg"')
        ->and($rendered['toc'])->toHaveCount(3)
        ->and($rendered['toc'][0]['level'])->toBe(2)
        ->and($rendered['toc'][2]['level'])->toBe(3);
});

it('renders bilingual blog index and article pages, enforces scheduled publishing and draft previews, hides unpublished cross-sell items, and updates sitemap.xml', function (): void {
    $this->seed(DatabaseSeeder::class);

    $category = BlogCategory::query()->create([
        'slug' => 'cctv-guides',
        'name' => ['ar' => 'شروحات الكاميرات', 'en' => 'CCTV Guides'],
        'icon' => 'videocam',
        'is_active' => true,
        'sort_order' => 1,
    ]);

    $prodCat = ProductCategory::query()->create([
        'slug' => 'blog-test-cams',
        'name' => ['ar' => 'كاميرات', 'en' => 'Cameras'],
        'is_active' => true,
    ]);
    $pubProduct = Product::query()->create([
        'product_category_id' => $prodCat->id,
        'slug' => 'blog-linked-camera',
        'name' => ['ar' => 'كاميرا 5 ميجا ليلية', 'en' => '5MP Night Camera'],
        'sale_price' => 125000,
        'stock_quantity' => 5,
        'is_published' => true,
    ]);
    $hiddenProduct = Product::query()->create([
        'product_category_id' => $prodCat->id,
        'slug' => 'blog-hidden-camera',
        'name' => ['ar' => 'منتج مخفي سري', 'en' => 'Hidden Secret Product'],
        'sale_price' => 99900,
        'stock_quantity' => 2,
        'is_published' => false,
    ]);
    $service = Service::query()->published()->first();

    $post = BlogPost::query()->create([
        'blog_category_id' => $category->id,
        'slug' => 'fix-cctv-no-signal',
        'title' => ['ar' => 'حل مشكلة No Signal في كاميرات المراقبة', 'en' => 'Fix CCTV No Signal Issue'],
        'excerpt' => ['ar' => 'دليل سريع لفحص الباور والكابل', 'en' => 'Quick guide to check power and cable'],
        'body' => [
            'ar' => '<h2>فحص الباور</h2><p>تأكد من فولتية المحول.</p><h2>فحص كابل BNC</h2><p>تأكد من التوصيل.<script>alert(1)</script></p>',
            'en' => '<h2>Check Power</h2><p>Verify adapter voltage.</p><h2>Check BNC Cable</h2><p>Verify connectors.</p>',
        ],
        'tags' => ['كاميرات', 'DVR'],
        'is_published' => true,
        'published_at' => now()->subHour(),
        'is_featured' => true,
    ]);
    $post->products()->sync([$pubProduct->id, $hiddenProduct->id]);
    if ($service !== null) {
        $post->services()->sync([$service->id]);
    }

    // Scheduled future post + draft post MUST return 404 publicly and stay out of sitemap
    $scheduledPost = BlogPost::query()->create([
        'blog_category_id' => $category->id,
        'slug' => 'future-scheduled-guide',
        'title' => ['ar' => 'مقال مجدول للمستقبل', 'en' => 'Future Scheduled Guide'],
        'body' => ['ar' => '<p>قريباً</p>', 'en' => '<p>Soon</p>'],
        'is_published' => true,
        'published_at' => now()->addDays(2),
    ]);

    $draftPost = BlogPost::query()->create([
        'blog_category_id' => $category->id,
        'slug' => 'unpublished-draft-guide',
        'title' => ['ar' => 'مسودة غير منشورة', 'en' => 'Unpublished Draft'],
        'body' => ['ar' => '<p>مسودة</p>', 'en' => '<p>Draft</p>'],
        'is_published' => false,
    ]);

    // Public bilingual index
    $this->get('/blog')
        ->assertOk()
        ->assertSee('dir="rtl"', false)
        ->assertSee('حل مشكلة No Signal في كاميرات المراقبة')
        ->assertDontSee('مقال مجدول للمستقبل')
        ->assertDontSee('مسودة غير منشورة');

    $this->get('/en/blog')
        ->assertOk()
        ->assertSee('dir="ltr"', false)
        ->assertSee('Fix CCTV No Signal Issue');

    // Public article detail: TechArticle JSON-LD, TOC, published product visible, hidden product hidden, XSS stripped
    $this->get('/blog/fix-cctv-no-signal')
        ->assertOk()
        ->assertSee('"@type":"TechArticle"', false)
        ->assertSee('id="section-1"', false)
        ->assertSee('كاميرا 5 ميجا ليلية')
        ->assertDontSee('منتج مخفي سري')
        ->assertDontSee('<script>alert(1)</script>', false);

    // Scheduled & draft return 404 to guests
    $this->get('/blog/future-scheduled-guide')->assertNotFound();
    $this->get('/blog/unpublished-draft-guide')->assertNotFound();
    $this->get('/blog/unpublished-draft-guide?preview=1')->assertNotFound();

    // Admin with blog_posts.view can preview drafts with X-Robots-Tag: noindex, nofollow
    $blogViewer = User::factory()->withPermissions([AdminPermission::BlogPostsView])->create();
    $this->actingAs($blogViewer)
        ->get('/blog/unpublished-draft-guide?preview=1')
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertSee('مسودة غير منشورة');

    // Sitemap includes published blog post only
    $sitemap = $this->get('/sitemap.xml')->assertOk()->getContent();
    expect($sitemap)
        ->toContain('/blog</loc>')
        ->toContain('/en/blog</loc>')
        ->toContain('/blog/fix-cctv-no-signal</loc>')
        ->toContain('/en/blog/fix-cctv-no-signal</loc>')
        ->not->toContain('future-scheduled-guide')
        ->not->toContain('unpublished-draft-guide');
});

it('registers blog links in SiteLinkCatalog and renders blog_posts in both Page Builder and Flexible Section', function (): void {
    $this->seed(DatabaseSeeder::class);

    $cat = BlogCategory::query()->create([
        'slug' => 'networking',
        'name' => ['ar' => 'الشبكات', 'en' => 'Networking'],
        'is_active' => true,
    ]);
    $post = BlogPost::query()->create([
        'blog_category_id' => $cat->id,
        'slug' => 'cat6-wiring-guide',
        'title' => ['ar' => 'دليل تأسيس شبكات Cat6', 'en' => 'Cat6 Wiring Guide'],
        'body' => ['ar' => '<p>نص المقال</p>', 'en' => '<p>Article body</p>'],
        'is_published' => true,
        'published_at' => now()->subHour(),
    ]);

    expect(SiteLinkCatalog::detectType('/blog'))->toBe('core')
        ->and(SiteLinkCatalog::detectType('/blog?category=networking'))->toBe('blog_category')
        ->and(SiteLinkCatalog::detectType('/blog/cat6-wiring-guide'))->toBe('blog_post')
        ->and(SiteLinkCatalog::optionsForType('blog_post', 'ar'))
        ->toHaveKey('/blog/cat6-wiring-guide');

    $page = Page::query()->create([
        'slug' => 'blog-block-showcase',
        'title' => ['ar' => 'عرض المدونة', 'en' => 'Blog Showcase'],
        'is_published' => true,
        'is_homepage' => false,
        'is_system' => false,
        'sort_order' => 91,
        'sections' => [
            'ar' => [
                [
                    'type' => PageBlockType::BlogPosts->value,
                    'data' => [
                        'heading' => 'أحدث مقالاتنا',
                        'display_mode' => 'latest',
                        'columns' => 3,
                        'limit' => 3,
                        'show_view_all' => true,
                    ],
                ],
                [
                    'type' => PageBlockType::FlexibleSection->value,
                    'data' => [
                        'section_title' => 'قسم مقالات مرن',
                        'widgets' => [
                            [
                                'type' => 'blog_posts',
                                'data' => [
                                    'width' => '12',
                                    'heading' => 'مقال مختار',
                                    'display_mode' => 'selected_posts',
                                    'post_ids' => [$post->id],
                                    'columns' => 2,
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            'en' => [],
        ],
    ]);

    $this->get('/blog-block-showcase')
        ->assertOk()
        ->assertSee('دليل تأسيس شبكات Cat6')
        ->assertSee('/blog/cat6-wiring-guide', false);

    $page->delete();
});

it('enforces default-deny blog permissions and renders Filament blog pages with zero raw ui. keys', function (): void {
    $this->seed(DatabaseSeeder::class);
    Filament::setCurrentPanel('admin');

    $noPerm = User::factory()->withoutPermissions()->create();
    expect($noPerm->can('viewAny', BlogCategory::class))->toBeFalse()
        ->and($noPerm->can('viewAny', BlogPost::class))->toBeFalse();

    $this->actingAs($noPerm);
    expect(ManageBlogSettings::canAccess())->toBeFalse();

    $blogAdmin = User::factory()->withPermissions([
        AdminPermission::BlogCategoriesView,
        AdminPermission::BlogCategoriesCreate,
        AdminPermission::BlogPostsView,
        AdminPermission::BlogPostsCreate,
        AdminPermission::SettingsBlogManage,
    ])->create();

    $this->actingAs($blogAdmin);
    app()->setLocale('ar');
    expect(ManageBlogSettings::canAccess())->toBeTrue();

    Livewire::test(ListBlogCategories::class)->assertOk()->assertDontSee('ui.admin_');
    Livewire::test(CreateBlogCategory::class)->assertOk()->assertDontSee('ui.admin_');
    Livewire::test(ListBlogPosts::class)->assertOk()->assertDontSee('ui.admin_');
    Livewire::test(CreateBlogPost::class)->assertOk()->assertDontSee('ui.admin_');
    Livewire::test(ManageBlogSettings::class)->assertOk()->assertDontSee('ui.admin_');
});

it('renders localized pagination labels and inline SVG icons on /blog without raw translation or icon keys', function (): void {
    $this->seed(DatabaseSeeder::class);

    $category = BlogCategory::query()->firstOrCreate(
        ['slug' => 'laptops-guides'],
        [
            'name' => ['ar' => 'كمبيوتر ولابتوب', 'en' => 'Computers & Laptops'],
            'icon' => 'laptop_windows',
            'is_active' => true,
            'sort_order' => 1,
        ],
    );

    for ($i = 1; $i <= 14; $i++) {
        BlogPost::query()->create([
            'blog_category_id' => $category->id,
            'slug' => 'pagination-check-post-'.$i,
            'title' => ['ar' => 'مقال تجريبي '.$i, 'en' => 'Sample Post '.$i],
            'excerpt' => ['ar' => 'ملخص المقال '.$i, 'en' => 'Post excerpt '.$i],
            'body' => ['ar' => '<p>محتوى المقال</p>', 'en' => '<p>Post body</p>'],
            'is_published' => true,
            'published_at' => now()->subDays($i),
            'sort_order' => $i,
        ]);
    }

    $response = $this->get('/blog')
        ->assertOk()
        ->assertDontSee('pagination.previous')
        ->assertDontSee('pagination.next')
        ->assertDontSee('>article<', false)
        ->assertDontSee('>laptop_windows<', false)
        ->assertDontSee('>calendar_today<', false)
        ->assertSee('السابق')
        ->assertSee('التالي');

    expect(__('pagination.previous', locale: 'ar'))->toContain('السابق')
        ->and(__('pagination.next', locale: 'ar'))->toContain('التالي')
        ->and(__('pagination.previous', locale: 'en'))->toContain('Previous')
        ->and(__('pagination.next', locale: 'en'))->toContain('Next');

    $this->get('/en/blog')
        ->assertOk()
        ->assertDontSee('pagination.previous')
        ->assertDontSee('pagination.next')
        ->assertSee('Previous')
        ->assertSee('Next');

    expect($response->getStatusCode())->toBe(200);
});
