<?php

declare(strict_types=1);

use App\Filament\Resources\FaqResource\Pages\ListFaqs;
use App\Filament\Resources\NavigationItemResource\Pages\ListNavigationItems;
use App\Filament\Resources\PageResource\Pages\ListPages;
use App\Filament\Resources\ProjectCategoryResource\Pages\ListProjectCategories;
use App\Filament\Resources\ProjectResource\Pages\ListProjects;
use App\Filament\Resources\ServiceResource\Pages\ListServices;
use App\Filament\Resources\TestimonialResource\Pages\ListTestimonials;
use App\Filament\Widgets\TiqniaOverviewWidget;
use App\Models\Faq;
use App\Models\NavigationItem;
use App\Models\Page;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\Service;
use App\Models\Testimonial;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

it('seeds 5 services, 5 categories, 10 sample projects with WebP covers, and 6 FAQs idempotently', function (): void {
    Storage::fake('public');

    $this->seed(DatabaseSeeder::class);
    $this->seed(CatalogSeeder::class);

    expect(Service::query()->count())->toBe(5)
        ->and(ProjectCategory::query()->count())->toBe(5)
        ->and(Project::query()->count())->toBe(10)
        ->and(Project::query()->where('is_sample', true)->count())->toBe(10)
        ->and(Faq::query()->count())->toBe(6);

    $project = Project::query()->where('slug', 'retail-cctv-network')->firstOrFail();
    $media = $project->getFirstMedia('cover');

    expect($media)->not->toBeNull()
        ->and($media?->hasGeneratedConversion('card'))->toBeTrue()
        ->and($media?->hasGeneratedConversion('hero'))->toBeTrue()
        ->and($media?->hasGeneratedConversion('thumb'))->toBeTrue()
        ->and($project->coverUrl('card'))->toContain('.webp');
});

it('renders bilingual services catalog and detail views cleanly and hides unpublished services', function (): void {
    Storage::fake('public');
    $this->seed(DatabaseSeeder::class);

    $this->get('/services')
        ->assertOk()
        ->assertSee('توريد وصيانة أجهزة الكمبيوتر والشبكات')
        ->assertSee('/services/cameras', false);

    $this->get('/en/services')
        ->assertOk()
        ->assertSee('CCTV Surveillance Systems')
        ->assertSee('/en/services/cameras', false);

    $this->get('/services/cameras')
        ->assertOk()
        ->assertSee('أنظمة كاميرات المراقبة (CCTV)')
        ->assertSee('احجز معاينة مجانية للكاميرات');

    $this->get('/en/services/cameras')
        ->assertOk()
        ->assertSee('CCTV Surveillance Systems')
        ->assertSee('Book a Free CCTV Survey');

    Service::query()->create([
        'slug' => 'hidden-draft-service',
        'icon' => 'shield',
        'title' => ['ar' => 'خدمة مخفية', 'en' => 'Hidden Service'],
        'short_description' => ['ar' => 'مخفية', 'en' => 'Hidden'],
        'full_description' => ['ar' => 'تفاصيل مخفية', 'en' => 'Hidden details'],
        'is_published' => false,
        'sort_order' => 99,
    ]);

    $this->get('/services/hidden-draft-service')->assertNotFound();
    $this->get('/en/services/hidden-draft-service')->assertNotFound();
    $this->get('/contact')->assertRedirect('/#contact');
    $this->get('/en/contact')->assertRedirect('/en/#contact');
});

it('filters portfolio projects by category cleanly and displays transparent sample badges accurately', function (): void {
    Storage::fake('public');
    $this->seed(DatabaseSeeder::class);

    $this->get('/portfolio')
        ->assertOk()
        ->assertSee('نظام مراقبة 4K متكامل لمركز تجاري')
        ->assertSee('متجر إلكتروني متكامل')
        ->assertSee('data-testid="sample-project-badge"', false);

    $this->get('/portfolio?category=fire-safety')
        ->assertOk()
        ->assertSee('منظومة إنذار حريق معنونة لمبنى إداري 5 طوابق')
        ->assertDontSee('منصة متجر إلكتروني متكامل وإدارة طلبات وشحن');

    $this->get('/en/portfolio?category=software-web')
        ->assertOk()
        ->assertSee('Custom Accounting, Billing')
        ->assertDontSee('4K Integrated CCTV Network for Retail Store');

    $this->get('/portfolio/retail-cctv-network')
        ->assertOk()
        ->assertSee('data-testid="sample-project-badge"', false)
        ->assertSee('التحدي ونطاق المشروع')
        ->assertSee('الحل الهندسي المنفذ');

    $nonSampleCategory = ProjectCategory::query()->firstOrFail();
    Project::query()->create([
        'project_category_id' => $nonSampleCategory->id,
        'slug' => 'verified-client-deployment',
        'title' => ['ar' => 'مشروع عميل موثق', 'en' => 'Verified Client Deployment'],
        'summary' => ['ar' => 'ملخص فعلي', 'en' => 'Real summary'],
        'challenge' => ['ar' => 'تحدي حقيقي', 'en' => 'Real challenge'],
        'solution' => ['ar' => 'حل فعلي', 'en' => 'Real solution'],
        'results' => ['ar' => 'نتيجة فعلية', 'en' => 'Real result'],
        'is_sample' => false,
        'is_published' => true,
        'sort_order' => 110,
    ]);

    $this->get('/portfolio/verified-client-deployment')
        ->assertOk()
        ->assertSee('مشروع عميل موثق')
        ->assertDontSee('data-testid="sample-project-badge"', false);
});

it('enforces default-deny authorization policies across all phase 3 catalog models', function (): void {
    Storage::fake('public');
    $this->seed(DatabaseSeeder::class);

    $admin = User::query()->firstOrFail();
    $guest = User::factory()->make();

    $service = Service::query()->firstOrFail();
    $category = ProjectCategory::query()->firstOrFail();
    $project = Project::query()->firstOrFail();
    $faq = Faq::query()->firstOrFail();
    $testimonial = Testimonial::query()->create([
        'author_name' => ['ar' => 'أحمد', 'en' => 'Ahmed'],
        'author_role' => ['ar' => 'مدير', 'en' => 'Manager'],
        'quote' => ['ar' => 'تجربة ممتازة', 'en' => 'Great service'],
        'rating' => 5,
        'is_published' => true,
        'is_featured' => true,
        'sort_order' => 10,
    ]);

    foreach ([$service, $category, $project, $faq, $testimonial] as $model) {
        expect(Gate::forUser($guest)->allows('viewAny', $model::class))->toBeFalse()
            ->and(Gate::forUser($guest)->allows('create', $model::class))->toBeFalse()
            ->and(Gate::forUser($guest)->allows('update', $model))->toBeFalse()
            ->and(Gate::forUser($guest)->allows('delete', $model))->toBeFalse()
            ->and(Gate::forUser($guest)->allows('reorder', $model::class))->toBeFalse()
            ->and(Gate::forUser($admin)->allows('viewAny', $model::class))->toBeTrue()
            ->and(Gate::forUser($admin)->allows('update', $model))->toBeTrue()
            ->and(Gate::forUser($admin)->allows('reorder', $model::class))->toBeTrue();
    }
});

it('renders enhanced Filament admin dashboard and supports drag-and-drop plus manual sort_order editing', function (): void {
    Storage::fake('public');
    $this->seed(DatabaseSeeder::class);

    $admin = User::query()->firstOrFail();
    Filament::setCurrentPanel('admin');

    $this->actingAs($admin)->get('/admin')
        ->assertOk()
        ->assertSee('tiqnia-topbar-theme-switcher', false)
        ->assertSee('tiqnia-admin-brand', false);

    expect(Filament::getPanel('admin')->hasDarkMode())->toBeTrue()
        ->and(Filament::getPanel('admin')->getDefaultThemeMode()->value)->toBe('light');

    Livewire::actingAs($admin)
        ->test(TiqniaOverviewWidget::class)
        ->assertOk();

    $pages = Page::query()->ordered()->get();
    expect($pages->count())->toBeGreaterThanOrEqual(2);

    $firstPage = $pages->first();
    $secondPage = $pages->last();

    // Toggle reordering mode and drag-and-drop reorder on Pages
    Livewire::actingAs($admin)
        ->test(ListPages::class)
        ->assertOk()
        ->assertSee(__('ui.admin_reorder_start'))
        ->call('toggleTableReordering')
        ->assertSee(__('ui.admin_reorder_done'))
        ->call('reorderTable', [(string) $secondPage->getKey(), (string) $firstPage->getKey()]);

    expect($secondPage->fresh()?->sort_order)->toBe(1)
        ->and($firstPage->fresh()?->sort_order)->toBe(2);

    // Manual numeric sort_order update via inline TextInputColumn on Pages
    Livewire::actingAs($admin)
        ->test(ListPages::class)
        ->call('updateTableColumnState', 'sort_order', (string) $firstPage->getKey(), '55');

    expect($firstPage->fresh()?->sort_order)->toBe(55);

    // Drag-and-drop + manual numeric sort_order update on Navigation Items
    $navItems = NavigationItem::query()->ordered()->take(2)->get();
    $navFirst = $navItems[0];
    $navSecond = $navItems[1];

    Livewire::actingAs($admin)
        ->test(ListNavigationItems::class)
        ->assertOk()
        ->call('reorderTable', [(string) $navSecond->getKey(), (string) $navFirst->getKey()])
        ->call('updateTableColumnState', 'sort_order', (string) $navFirst->getKey(), '77');

    expect($navFirst->fresh()?->sort_order)->toBe(77);

    // Phase 3 Resource list & sort_order verification
    $service = Service::query()->firstOrFail();
    $category = ProjectCategory::query()->firstOrFail();
    $project = Project::query()->firstOrFail();
    $faq = Faq::query()->firstOrFail();

    Livewire::actingAs($admin)->test(ListServices::class)->assertOk()
        ->call('updateTableColumnState', 'sort_order', (string) $service->getKey(), '33');
    Livewire::actingAs($admin)->test(ListProjectCategories::class)->assertOk()
        ->call('updateTableColumnState', 'sort_order', (string) $category->getKey(), '44');
    Livewire::actingAs($admin)->test(ListProjects::class)->assertOk()
        ->call('updateTableColumnState', 'sort_order', (string) $project->getKey(), '66');
    Livewire::actingAs($admin)->test(ListFaqs::class)->assertOk()
        ->call('updateTableColumnState', 'sort_order', (string) $faq->getKey(), '88');
    Livewire::actingAs($admin)->test(ListTestimonials::class)->assertOk();

    expect($service->fresh()?->sort_order)->toBe(33)
        ->and($category->fresh()?->sort_order)->toBe(44)
        ->and($project->fresh()?->sort_order)->toBe(66)
        ->and($faq->fresh()?->sort_order)->toBe(88);
});
