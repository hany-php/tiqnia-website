<?php

declare(strict_types=1);

use App\Enums\PageBlockType;
use App\Filament\Blocks\FlexibleSectionWidgets;
use App\Filament\Resources\PageResource\Pages\PageStudio;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\Page;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Forms\Components\Builder\Block;
use Livewire\Livewire;

it('keeps Visual Page Studio block and flexible widget catalogs in 100% parity with PageBlockType and FlexibleSectionWidgets', function (): void {
    $superAdmin = User::factory()->create(['is_super_admin' => true, 'is_active' => true]);
    $this->actingAs($superAdmin);

    $studio = new PageStudio;

    $studioBlockTypes = array_column($studio->blockCatalog(), 'type');
    $expectedBlockTypes = array_map(static fn (PageBlockType $case): string => $case->value, PageBlockType::cases());

    $missingBlocks = array_values(array_diff($expectedBlockTypes, $studioBlockTypes));
    expect($missingBlocks)->toBe([], 'Missing PageBlockType entries in PageStudio::blockCatalog(): '.implode(', ', $missingBlocks));

    $studioWidgetTypes = array_column($studio->flexWidgetCatalog(), 'type');
    $expectedWidgetTypes = array_map(static fn (Block $block): string => $block->getName(), FlexibleSectionWidgets::all());

    $missingWidgets = array_values(array_diff($expectedWidgetTypes, $studioWidgetTypes));
    expect($missingWidgets)->toBe([], 'Missing FlexibleSectionWidgets entries in PageStudio::flexWidgetCatalog(): '.implode(', ', $missingWidgets));
});

it('renders blog_posts in Visual Page Studio and allows adding it as both a section block and a flexible widget', function (): void {
    $admin = User::factory()->create(['is_super_admin' => true, 'is_active' => true]);
    $page = Page::query()->create([
        'slug' => 'studio-blog-parity-test',
        'title' => ['ar' => 'صفحة اختبار الاستوديو', 'en' => 'Studio Parity Test Page'],
        'sections' => ['ar' => [], 'en' => []],
        'is_published' => true,
        'is_system' => false,
    ]);

    $this->actingAs($admin);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    app()->setLocale('ar');

    $category = BlogCategory::query()->create([
        'slug' => 'studio-blog-cat',
        'name' => ['ar' => 'تصنيف تجريبي', 'en' => 'Sample Category'],
        'is_active' => true,
        'sort_order' => 1,
    ]);

    $post = BlogPost::query()->create([
        'blog_category_id' => $category->id,
        'slug' => 'studio-manual-post',
        'title' => ['ar' => 'مقال مختار يدوياً', 'en' => 'Manually Selected Post'],
        'excerpt' => ['ar' => 'ملخص', 'en' => 'Excerpt'],
        'body' => ['ar' => '<p>محتوى</p>', 'en' => '<p>Body</p>'],
        'is_published' => true,
        'published_at' => now()->subHour(),
    ]);

    Livewire::test(PageStudio::class, ['record' => $page->getKey()])
        ->assertOk()
        ->assertSee(__('ui.block_blog_posts'))
        ->assertSee(__('ui.widget_blog_posts'))
        ->assertDontSee('ui.block_')
        ->assertDontSee('ui.widget_')
        ->call('addBlock', PageBlockType::BlogPosts->value)
        ->assertSet('sections.0.type', PageBlockType::BlogPosts->value)
        ->set('sections.0.data.display_mode', 'selected_posts')
        ->call('toggleBlogPostId', $post->id)
        ->assertSet('sections.0.data.post_ids', [$post->id])
        ->call('addInnerElement', 'blog_posts')
        ->assertSet('sections.1.type', PageBlockType::FlexibleSection->value)
        ->assertSet('sections.1.data.widgets.0.type', 'blog_posts')
        ->set('sections.1.data.widgets.0.data.display_mode', 'selected_posts')
        ->call('toggleFlexBlogPostId', 0, $post->id)
        ->assertSet('sections.1.data.widgets.0.data.post_ids', [$post->id])
        ->assertSee(__('ui.block_product_bundles'))
        ->assertSee(__('ui.block_warranty_lookup'))
        ->assertSee(__('ui.block_order_tracking'))
        ->call('addBlock', PageBlockType::ProductBundles->value)
        ->assertSet('sections.2.type', PageBlockType::ProductBundles->value)
        ->call('addBlock', PageBlockType::WarrantyLookup->value)
        ->assertSet('sections.3.type', PageBlockType::WarrantyLookup->value)
        ->call('addBlock', PageBlockType::OrderTracking->value)
        ->assertSet('sections.4.type', PageBlockType::OrderTracking->value);
});
