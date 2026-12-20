<?php

declare(strict_types=1);

use App\Enums\BlockBackground;
use App\Enums\PageBlockType;
use App\Filament\Resources\PageResource;
use App\Filament\Resources\PageResource\Pages\CreatePage;
use App\Filament\Resources\PageResource\Pages\EditPage;
use App\Filament\Resources\PageResource\Pages\ListPages;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\ContentBlock;
use App\Models\Page;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\PageSeeder;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;

it('seeds home and about system pages idempotently and renders both locales cleanly', function (): void {
    $this->seed(DatabaseSeeder::class);
    $this->seed(PageSeeder::class);

    expect(Page::query()->whereIn('slug', ['home', 'about'])->count())->toBe(2);

    $this->get('/')
        ->assertOk()
        ->assertSee('data-block-type="hero"', false)
        ->assertSee('data-block-type="services_grid"', false)
        ->assertSee('data-block-type="faq_accordion"', false)
        ->assertSee('data-testid="sample-project-badge"', false);

    $this->get('/en')
        ->assertOk()
        ->assertSee('Your Trusted Technology Partner')
        ->assertSee('Representative Sample');

    $this->get('/about')
        ->assertOk()
        ->assertSee('قصتنا ورسالتنا');

    $this->get('/en/about')
        ->assertOk()
        ->assertSee('Our Story & Mission');

    $this->get('/home')->assertRedirect('/')->assertStatus(301);
    $this->get('/en/home')->assertRedirect('/en')->assertStatus(301);
});

it('renders all 12 page builder blocks in Arabic and English and degrades safely when optional fields are omitted', function (): void {
    $customBlock = ContentBlock::query()->create([
        'key' => 'showcase-custom-block',
        'name' => ['ar' => 'بلوك استعراضي', 'en' => 'Showcase Block'],
        'layout' => 'text_only',
        'heading' => ['ar' => 'عنوان بلوك مخصص', 'en' => 'Custom Block Heading'],
        'body' => ['ar' => 'محتوى تجريبي للبلوك المخصص.', 'en' => 'Custom block sample body.'],
        'is_active' => true,
        'sort_order' => 1,
    ]);

    $blogCategory = BlogCategory::query()->create([
        'slug' => 'showcase-guides',
        'name' => ['ar' => 'شروحات تقنية', 'en' => 'Tech Guides'],
        'is_active' => true,
        'sort_order' => 1,
    ]);

    BlogPost::query()->create([
        'blog_category_id' => $blogCategory->id,
        'slug' => 'showcase-blog-post',
        'title' => ['ar' => 'مقال تجريبي للمدونة', 'en' => 'Showcase Blog Post'],
        'excerpt' => ['ar' => 'ملخص تجريبي.', 'en' => 'Sample excerpt.'],
        'body' => ['ar' => '<p>محتوى تجريبي.</p>', 'en' => '<p>Sample body.</p>'],
        'is_published' => true,
        'published_at' => now()->subHour(),
    ]);

    $page = Page::query()->create([
        'slug' => 'all-blocks-showcase',
        'title' => ['ar' => 'عرض القوالب', 'en' => 'Blocks Showcase'],
        'is_system' => false,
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
                        'badge' => '',
                        'heading' => 'عنوان هيرو تجريبي',
                        'highlight_text' => '',
                        'subheading' => '',
                        'primary_cta_label' => 'زر آمن',
                        'primary_cta_url' => 'javascript:alert(1)',
                        'secondary_cta_label' => '',
                        'secondary_cta_url' => '',
                    ],
                ],
                [
                    'type' => PageBlockType::AboutSplit->value,
                    'data' => [
                        'is_visible' => true,
                        'background' => BlockBackground::Muted->value,
                        'heading' => 'قسم نبذة تجريبي',
                        'body' => 'فقرة تعريفية واضحة.',
                        'highlights' => [],
                    ],
                ],
                [
                    'type' => PageBlockType::ServicesGrid->value,
                    'data' => [
                        'is_visible' => true,
                        'background' => BlockBackground::Default->value,
                        'heading' => 'شبكة خدمات',
                        'items' => [
                            ['icon' => 'computer', 'title' => 'تجهيز شبكات', 'description' => 'وصف مختصر', 'url' => '/#contact'],
                        ],
                    ],
                ],
                [
                    'type' => PageBlockType::FeaturesGrid->value,
                    'data' => [
                        'is_visible' => true,
                        'background' => BlockBackground::BrandGradient->value,
                        'heading' => 'مميزاتنا',
                        'columns' => 2,
                        'items' => [
                            ['icon' => 'shield', 'title' => 'حماية عالية', 'description' => 'تأمين شامل'],
                        ],
                    ],
                ],
                [
                    'type' => PageBlockType::ProcessSteps->value,
                    'data' => [
                        'is_visible' => true,
                        'background' => BlockBackground::Default->value,
                        'heading' => 'خطوات التنفيذ',
                        'steps' => [
                            ['step_number' => '01', 'title' => 'المعاينة', 'description' => 'زيارة الموقع'],
                        ],
                    ],
                ],
                [
                    'type' => PageBlockType::StatsBand->value,
                    'data' => [
                        'is_visible' => true,
                        'background' => BlockBackground::Dark->value,
                        'heading' => '',
                        'stats' => [
                            ['value' => '99', 'suffix' => '%', 'label' => 'رضا العملاء'],
                        ],
                        'partner_logos' => [],
                    ],
                ],
                [
                    'type' => PageBlockType::FeaturedPortfolio->value,
                    'data' => [
                        'is_visible' => true,
                        'background' => BlockBackground::Default->value,
                        'heading' => 'مشاريع مختارة',
                        'limit' => 3,
                        'show_sample_notice' => true,
                        'items' => [
                            ['title' => 'مشروع كاميرات', 'category' => 'أمن', 'summary' => 'ملخص', 'is_sample' => true],
                        ],
                    ],
                ],
                [
                    'type' => PageBlockType::Testimonials->value,
                    'data' => [
                        'is_visible' => true,
                        'heading' => 'شهادات مخفية لعدم وجود عناصر',
                        'items' => [],
                    ],
                ],
                [
                    'type' => PageBlockType::Testimonials->value,
                    'data' => [
                        'is_visible' => true,
                        'background' => BlockBackground::Muted->value,
                        'heading' => 'آراء عملائنا',
                        'items' => [
                            ['author' => 'م. أحمد', 'role' => 'مدير شركة', 'quote' => 'خدمة ممتازة ودقة في المواعيد'],
                        ],
                    ],
                ],
                [
                    'type' => PageBlockType::FaqAccordion->value,
                    'data' => [
                        'is_visible' => true,
                        'background' => BlockBackground::Default->value,
                        'heading' => 'أسئلة مكررة',
                        'items' => [
                            ['question' => 'هل يوجد ضمان؟', 'answer' => 'نعم ضمان معتمد.'],
                        ],
                    ],
                ],
                [
                    'type' => PageBlockType::BlogPosts->value,
                    'data' => [
                        'is_visible' => true,
                        'heading' => 'أحدث المقالات التقنية',
                        'display_mode' => 'latest',
                        'limit' => 3,
                        'columns' => '3',
                    ],
                ],
                [
                    'type' => PageBlockType::CtaBanner->value,
                    'data' => [
                        'is_visible' => true,
                        'heading' => 'ابدأ مشروعك الآن',
                        'body' => 'فريقنا جاهز لخدمتك',
                        'cta_label' => 'تواصل الآن',
                        'cta_url' => '/#contact',
                        'show_phone_button' => true,
                        'show_whatsapp_button' => true,
                    ],
                ],
                [
                    'type' => PageBlockType::MediaGallery->value,
                    'data' => [
                        'is_visible' => true,
                        'heading' => 'معرض الصور المتحرك',
                        'layout' => 'carousel',
                        'images' => [
                            ['image' => '/images/brand/logo.png', 'caption' => 'شعار تقنية', 'alt' => 'شعار تقنية'],
                            ['image' => '/images/brand/favicon.png', 'caption' => 'أيقونة تقنية', 'alt' => 'أيقونة تقنية'],
                        ],
                    ],
                ],
                [
                    'type' => PageBlockType::MapContact->value,
                    'data' => [
                        'is_visible' => true,
                        'heading' => 'بيانات التواصل',
                        'show_map' => true,
                        'show_hours' => false,
                    ],
                ],
                [
                    'type' => PageBlockType::StoreProducts->value,
                    'data' => [
                        'is_visible' => true,
                        'heading' => 'منتجات المتجر',
                        'display_mode' => 'all',
                        'limit' => 3,
                    ],
                ],
                [
                    'type' => PageBlockType::ProductBundles->value,
                    'data' => [
                        'is_visible' => true,
                        'heading' => 'باقات وعروض المنتجات',
                        'display_mode' => 'all',
                        'limit' => 3,
                    ],
                ],
                [
                    'type' => PageBlockType::WarrantyLookup->value,
                    'data' => [
                        'is_visible' => true,
                        'heading' => 'الاستعلام عن الضمان',
                    ],
                ],
                [
                    'type' => PageBlockType::OrderTracking->value,
                    'data' => [
                        'is_visible' => true,
                        'heading' => 'تتبع طلبك',
                    ],
                ],
                [
                    'type' => PageBlockType::YoutubeVideos->value,
                    'data' => [
                        'is_visible' => true,
                        'heading' => 'مكتبة الفيديو',
                        'display_mode' => 'latest_featured',
                        'limit' => 3,
                    ],
                ],
                [
                    'type' => PageBlockType::CustomBlock->value,
                    'data' => [
                        'is_visible' => true,
                        'content_block_id' => $customBlock->id,
                    ],
                ],
                [
                    'type' => PageBlockType::FlexibleSection->value,
                    'data' => [
                        'is_visible' => true,
                        'section_title' => 'قسم مرن تجريبي',
                        'padding' => 'normal',
                        'widgets' => [
                            [
                                'type' => 'heading',
                                'data' => [
                                    'is_visible' => true,
                                    'span' => '12',
                                    'heading' => 'عنوان القسم المرن',
                                ],
                            ],
                        ],
                    ],
                ],
                [
                    'type' => PageBlockType::CtaBanner->value,
                    'data' => [
                        'is_visible' => false,
                        'heading' => 'قسم مخفي لا يجب ظهوره',
                    ],
                ],
            ],
            'en' => [
                [
                    'type' => PageBlockType::Hero->value,
                    'data' => [
                        'is_visible' => true,
                        'layout' => 'split',
                        'heading' => 'English Showcase Hero',
                        'subheading' => 'Complete block validation',
                    ],
                ],
                [
                    'type' => PageBlockType::FaqAccordion->value,
                    'data' => [
                        'is_visible' => true,
                        'heading' => 'English FAQ Block',
                        'items' => [
                            ['question' => 'Do you provide warranty?', 'answer' => 'Yes, official warranty applies.'],
                        ],
                    ],
                ],
            ],
        ],
    ]);

    $arResponse = $this->get('/'.$page->slug)->assertOk();
    // Second request verifies cached page view-model deserializes plain DTOs safely (no incomplete Eloquent objects).
    $this->get('/'.$page->slug)->assertOk()->assertSee('data-block-type="product_bundles"', false);

    foreach (PageBlockType::cases() as $blockType) {
        $arResponse->assertSee('data-block-type="'.$blockType->value.'"', false);
    }

    $arResponse
        ->assertSee('عنوان هيرو تجريبي')
        ->assertSee('آراء عملائنا')
        ->assertDontSee('شهادات مخفية لعدم وجود عناصر')
        ->assertDontSee('قسم مخفي لا يجب ظهوره')
        ->assertDontSee('javascript:alert(1)', false);

    $this->get('/en/'.$page->slug)
        ->assertOk()
        ->assertSee('English Showcase Hero')
        ->assertSee('English FAQ Block');
});

it('returns 404 to guests for unpublished draft pages and allows preview only for authenticated admins', function (): void {
    $this->seed(DatabaseSeeder::class);
    $admin = User::query()->firstOrFail();

    Page::query()->create([
        'slug' => 'draft-landing',
        'title' => ['ar' => 'مسودة تجريبية', 'en' => 'Draft Landing'],
        'is_system' => false,
        'is_published' => false,
        'sections' => [
            'ar' => [
                [
                    'type' => PageBlockType::Hero->value,
                    'data' => [
                        'is_visible' => true,
                        'heading' => 'محتوى مسودة سرية',
                    ],
                ],
            ],
            'en' => [
                [
                    'type' => PageBlockType::Hero->value,
                    'data' => [
                        'is_visible' => true,
                        'heading' => 'Secret Draft Content',
                    ],
                ],
            ],
        ],
    ]);

    // Guests cannot access draft pages even with ?preview=1
    $this->get('/draft-landing')->assertNotFound();
    $this->get('/draft-landing?preview=1')->assertNotFound();
    $this->get('/en/draft-landing?preview=1')->assertNotFound();

    // Authenticated admins still get 404 without ?preview=1, and 200 with ?preview=1
    $this->actingAs($admin)->get('/draft-landing')->assertNotFound();
    $this->actingAs($admin)
        ->get('/draft-landing?preview=1')
        ->assertOk()
        ->assertSee('data-testid="page-preview-banner"', false)
        ->assertSee('محتوى مسودة سرية');

    $this->actingAs($admin)
        ->get('/en/draft-landing?preview=1')
        ->assertOk()
        ->assertSee('data-testid="page-preview-banner"', false)
        ->assertSee('Secret Draft Content');
});

it('enforces PagePolicy and protects system pages from deletion', function (): void {
    $this->seed(DatabaseSeeder::class);
    $admin = User::query()->firstOrFail();
    $homePage = Page::query()->where('slug', 'home')->firstOrFail();

    $customPage = Page::query()->create([
        'slug' => 'custom-deletable',
        'title' => ['ar' => 'صفحة مخصصة', 'en' => 'Custom Page'],
        'is_system' => false,
        'is_published' => true,
        'sections' => ['ar' => [], 'en' => []],
    ]);

    $unsavedUser = User::factory()->make();
    expect(Gate::forUser($unsavedUser)->allows('viewAny', Page::class))->toBeFalse()
        ->and(Gate::forUser($unsavedUser)->allows('update', $customPage))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('viewAny', Page::class))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('delete', $homePage))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('delete', $customPage))->toBeTrue();

    expect($homePage->delete())->toBeFalse()
        ->and(Page::query()->where('slug', 'home')->exists())->toBeTrue();
});

it('allows admin to manage bilingual pages via Filament PageResource', function (): void {
    $this->seed(DatabaseSeeder::class);
    $admin = User::query()->firstOrFail();
    Filament::setCurrentPanel('admin');

    $this->get(PageResource::getUrl('index'))->assertRedirect('/admin/login');

    Livewire::actingAs($admin)
        ->test(ListPages::class)
        ->assertOk()
        ->assertCanSeeTableRecords(Page::query()->get());

    Livewire::actingAs($admin)
        ->test(CreatePage::class)
        ->fillForm([
            'title' => 'صفحة خدمة جديدة',
            'slug' => 'new-campaign',
            'is_published' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $created = Page::query()->where('slug', 'new-campaign')->firstOrFail();

    Livewire::actingAs($admin)
        ->test(EditPage::class, ['record' => $created->getKey()])
        ->assertOk();
});
