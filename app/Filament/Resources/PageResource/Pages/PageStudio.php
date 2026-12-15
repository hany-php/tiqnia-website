<?php

declare(strict_types=1);

namespace App\Filament\Resources\PageResource\Pages;

use App\Enums\BlockBackground;
use App\Enums\BorderRadiusStyle;
use App\Enums\PageBlockType;
use App\Enums\ThemeFont;
use App\Filament\Resources\PageResource;
use App\Http\Controllers\PageStudioPreviewController;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\ContentBlock;
use App\Models\Page;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use App\Services\SiteLinkCatalog;
use App\Services\SiteShellData;
use App\Services\ThemeCssGenerator;
use App\Settings\ThemeSettings;
use App\Support\TiqniaConfig;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page as FilamentResourcePage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class PageStudio extends FilamentResourcePage
{
    use InteractsWithRecord;
    use WithFileUploads;

    protected static string $resource = PageResource::class;

    protected string $view = 'filament.pages.page-studio';

    public string $activeLocale = 'ar';

    public string $activeTab = 'blocks';

    public string $viewport = 'desktop';

    public ?int $selectedIndex = null;

    public ?int $selectedWidgetIndex = null;

    public ?int $openStyleWidgetIndex = null;

    public int $previewNonce = 1;

    /** @var list<array<string, mixed>> */
    public array $sections = [];

    /** @var list<list<array<string, mixed>>> */
    public array $history = [];

    public int $historyIndex = -1;

    /** @var array<string, mixed> */
    public array $themeForm = [];

    public mixed $studioUpload = null;

    public string $uploadTarget = '';

    public bool $mediaModalOpen = false;

    public string $mediaModalTarget = '';

    public string $mediaSearch = '';

    public string $mediaFilter = 'all';

    /** @var list<string> */
    public array $selectedMediaUrls = [];

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);

        if (! $this->record instanceof Page || ! Gate::allows('update', $this->record)) {
            abort(403);
        }

        $this->activeLocale = TiqniaConfig::defaultLocale();
        $this->loadLocaleSections();
        $this->loadThemeForm();
        $this->syncDraftCache();
    }

    public function getTitle(): string
    {
        $page = $this->getPageRecord();

        return __('ui.admin_page_studio_title').' — '.(string) $page->getTranslation('title', $this->activeLocale, true);
    }

    public function switchLocale(string $locale): void
    {
        if (! in_array($locale, TiqniaConfig::locales(), true) || $locale === $this->activeLocale) {
            return;
        }

        $this->activeLocale = $locale;
        $this->selectedIndex = null;
        $this->loadLocaleSections();
        $this->syncDraftCache();
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['blocks', 'customize', 'theme'], true)) {
            $this->activeTab = $tab;
        }
    }

    public function setViewport(string $viewport): void
    {
        if (in_array($viewport, ['desktop', 'mobile'], true)) {
            $this->viewport = $viewport;
        }
    }

    public function selectSection(int $index): void
    {
        if (isset($this->sections[$index])) {
            if ($this->selectedIndex !== $index) {
                $this->selectedWidgetIndex = null;
                $this->openStyleWidgetIndex = null;
            }
            $this->selectedIndex = $index;
            $this->activeTab = 'customize';
        }
    }

    public function selectWidget(int $sectionIndex, int $widgetIndex): void
    {
        if (isset($this->sections[$sectionIndex]['data']['widgets'][$widgetIndex])) {
            $this->selectedIndex = $sectionIndex;
            $this->selectedWidgetIndex = $widgetIndex;
            $this->activeTab = 'customize';
        }
    }

    public function toggleStylePanel(int $widgetIndex): void
    {
        $this->selectedWidgetIndex = $widgetIndex;
        $this->openStyleWidgetIndex = $this->openStyleWidgetIndex === $widgetIndex ? null : $widgetIndex;
    }

    public function reorderSection(int $fromIndex, int $toIndex): void
    {
        if ($fromIndex === $toIndex || ! isset($this->sections[$fromIndex], $this->sections[$toIndex])) {
            return;
        }

        $moved = array_splice($this->sections, $fromIndex, 1);
        array_splice($this->sections, $toIndex, 0, $moved);
        $this->selectedIndex = $toIndex;
        $this->pushHistory();
        $this->syncDraftCache();
    }

    public function reorderFlexWidget(int $sectionIndex, int $fromIndex, int $toIndex): void
    {
        if ($fromIndex === $toIndex || ! isset($this->sections[$sectionIndex]['data']['widgets'][$fromIndex], $this->sections[$sectionIndex]['data']['widgets'][$toIndex])) {
            return;
        }

        $widgets = $this->sections[$sectionIndex]['data']['widgets'];
        $moved = array_splice($widgets, $fromIndex, 1);
        array_splice($widgets, $toIndex, 0, $moved);
        $this->sections[$sectionIndex]['data']['widgets'] = array_values($widgets);
        $this->selectedIndex = $sectionIndex;
        $this->selectedWidgetIndex = $toIndex;
        if ($this->openStyleWidgetIndex === $fromIndex) {
            $this->openStyleWidgetIndex = $toIndex;
        }
        $this->pushHistory();
        $this->syncDraftCache();
    }

    public function deleteFlexWidgetFromPreview(int $sectionIndex, int $widgetIndex): void
    {
        if (! isset($this->sections[$sectionIndex]['data']['widgets'][$widgetIndex])) {
            return;
        }

        $this->selectedIndex = $sectionIndex;
        $this->deleteFlexWidget($widgetIndex);
        $this->selectedWidgetIndex = null;
        $this->openStyleWidgetIndex = null;
    }

    public function addBlock(string $blockType): void
    {
        $type = PageBlockType::tryFrom($blockType);
        if ($type === null) {
            return;
        }

        $this->sections[] = [
            'type' => $type->value,
            'data' => $this->defaultDataForBlock($type),
        ];

        $this->selectedIndex = count($this->sections) - 1;
        $this->activeTab = 'customize';
        $this->pushHistory();
        $this->syncDraftCache();
    }

    public function moveSection(int $index, string $direction): void
    {
        $target = $direction === 'up' ? $index - 1 : $index + 1;

        if (! isset($this->sections[$index], $this->sections[$target])) {
            return;
        }

        $temp = $this->sections[$index];
        $this->sections[$index] = $this->sections[$target];
        $this->sections[$target] = $temp;
        $this->selectedIndex = $target;

        $this->pushHistory();
        $this->syncDraftCache();
    }

    public function duplicateSection(int $index): void
    {
        if (! isset($this->sections[$index])) {
            return;
        }

        array_splice($this->sections, $index + 1, 0, [$this->sections[$index]]);
        $this->selectedIndex = $index + 1;
        $this->pushHistory();
        $this->syncDraftCache();
    }

    public function toggleSectionVisibility(int $index): void
    {
        if (! isset($this->sections[$index])) {
            return;
        }

        $current = (bool) ($this->sections[$index]['data']['is_visible'] ?? true);
        $this->sections[$index]['data']['is_visible'] = ! $current;
        $this->pushHistory();
        $this->syncDraftCache();
    }

    public function deleteSection(int $index): void
    {
        if (! isset($this->sections[$index])) {
            return;
        }

        array_splice($this->sections, $index, 1);

        if ($this->selectedIndex === $index) {
            $this->selectedIndex = count($this->sections) > 0 ? max(0, $index - 1) : null;
        } elseif ($this->selectedIndex !== null && $this->selectedIndex > $index) {
            $this->selectedIndex--;
        }

        $this->pushHistory();
        $this->syncDraftCache();
    }

    public function updateSelectedSection(): void
    {
        $this->pushHistory();
        $this->syncDraftCache();
    }

    public function addInnerElement(string $widgetType): void
    {
        if (
            $this->selectedIndex === null
            || ! isset($this->sections[$this->selectedIndex])
            || ($this->sections[$this->selectedIndex]['type'] ?? '') !== PageBlockType::FlexibleSection->value
        ) {
            $this->sections[] = [
                'type' => PageBlockType::FlexibleSection->value,
                'data' => [
                    'is_visible' => true,
                    'background' => BlockBackground::Default->value,
                    'section_title' => __('ui.block_flexible_section'),
                    'padding' => 'normal',
                    'widgets' => [],
                ],
            ];
            $this->selectedIndex = count($this->sections) - 1;
        }

        $this->addFlexWidget($widgetType);
        $this->activeTab = 'customize';
    }

    public function addFlexWidget(string $widgetType): void
    {
        if ($this->selectedIndex === null || ! isset($this->sections[$this->selectedIndex])) {
            return;
        }

        if (($this->sections[$this->selectedIndex]['type'] ?? '') !== PageBlockType::FlexibleSection->value) {
            return;
        }

        $defaults = $this->defaultDataForFlexWidget($widgetType);
        if ($defaults === null) {
            return;
        }

        $widgets = is_array($this->sections[$this->selectedIndex]['data']['widgets'] ?? null)
            ? $this->sections[$this->selectedIndex]['data']['widgets']
            : [];

        $widgets[] = [
            'type' => $widgetType,
            'data' => $defaults,
        ];

        $this->sections[$this->selectedIndex]['data']['widgets'] = array_values($widgets);
        $this->pushHistory();
        $this->syncDraftCache();
    }

    public function resetFlexWidgetStyle(int $widgetIndex): void
    {
        if ($this->selectedIndex === null || ! isset($this->sections[$this->selectedIndex]['data']['widgets'][$widgetIndex])) {
            return;
        }

        foreach (['style_text_color', 'style_eyebrow_color', 'style_eyebrow_size', 'style_accent_color', 'style_border_color', 'style_bg_color', 'style_font_size', 'style_align', 'style_padding', 'style_radius', 'style_shadow'] as $key) {
            unset($this->sections[$this->selectedIndex]['data']['widgets'][$widgetIndex]['data'][$key]);
        }

        $this->pushHistory();
        $this->syncDraftCache();
    }

    public function setFlexWidgetSpan(int $widgetIndex, string $span): void
    {
        if ($this->selectedIndex === null || ! in_array($span, ['12', '6', '4', '3'], true)) {
            return;
        }

        if (! isset($this->sections[$this->selectedIndex]['data']['widgets'][$widgetIndex])) {
            return;
        }

        $this->sections[$this->selectedIndex]['data']['widgets'][$widgetIndex]['data']['span'] = $span;
        $this->pushHistory();
        $this->syncDraftCache();
    }

    public function moveFlexWidget(int $widgetIndex, string $direction): void
    {
        if ($this->selectedIndex === null) {
            return;
        }

        $widgets = $this->sections[$this->selectedIndex]['data']['widgets'] ?? null;
        if (! is_array($widgets)) {
            return;
        }

        $target = $direction === 'up' ? $widgetIndex - 1 : $widgetIndex + 1;
        if (! isset($widgets[$widgetIndex], $widgets[$target])) {
            return;
        }

        $temp = $widgets[$widgetIndex];
        $widgets[$widgetIndex] = $widgets[$target];
        $widgets[$target] = $temp;

        $this->sections[$this->selectedIndex]['data']['widgets'] = array_values($widgets);
        $this->pushHistory();
        $this->syncDraftCache();
    }

    public function deleteFlexWidget(int $widgetIndex): void
    {
        if ($this->selectedIndex === null) {
            return;
        }

        $widgets = $this->sections[$this->selectedIndex]['data']['widgets'] ?? null;
        if (! is_array($widgets) || ! isset($widgets[$widgetIndex])) {
            return;
        }

        array_splice($widgets, $widgetIndex, 1);
        $this->sections[$this->selectedIndex]['data']['widgets'] = array_values($widgets);
        $this->pushHistory();
        $this->syncDraftCache();
    }

    public function addFlexSubItem(int $widgetIndex, string $listKey): void
    {
        if ($this->selectedIndex === null || ! isset($this->sections[$this->selectedIndex]['data']['widgets'][$widgetIndex])) {
            return;
        }

        $list = is_array($this->sections[$this->selectedIndex]['data']['widgets'][$widgetIndex]['data'][$listKey] ?? null)
            ? $this->sections[$this->selectedIndex]['data']['widgets'][$widgetIndex]['data'][$listKey]
            : [];

        if ($listKey === 'buttons') {
            $list[] = ['label' => __('ui.learn_more'), 'url' => '/contact', 'style' => 'primary'];
        } elseif ($listKey === 'bars') {
            $list[] = ['label' => __('ui.widget_progress_bars'), 'percent' => 85];
        }

        $this->sections[$this->selectedIndex]['data']['widgets'][$widgetIndex]['data'][$listKey] = array_values($list);
        $this->pushHistory();
        $this->syncDraftCache();
    }

    public function deleteFlexSubItem(int $widgetIndex, string $listKey, int $itemIndex): void
    {
        if ($this->selectedIndex === null || ! isset($this->sections[$this->selectedIndex]['data']['widgets'][$widgetIndex]['data'][$listKey][$itemIndex])) {
            return;
        }

        $list = $this->sections[$this->selectedIndex]['data']['widgets'][$widgetIndex]['data'][$listKey];
        array_splice($list, $itemIndex, 1);
        $this->sections[$this->selectedIndex]['data']['widgets'][$widgetIndex]['data'][$listKey] = array_values($list);
        $this->pushHistory();
        $this->syncDraftCache();
    }

    /**
     * @return array<int, string>
     */
    public function publishedProductOptions(): array
    {
        return Product::query()
            ->published()
            ->ordered()
            ->get()
            ->mapWithKeys(fn (Product $p): array => [
                $p->id => (string) $p->getTranslation('name', $this->activeLocale, true).(trim((string) ($p->barcode ?? '')) !== '' ? ' ('.trim((string) $p->barcode).')' : ''),
            ])
            ->all();
    }

    /**
     * @return array<int, string>
     */
    public function activeCategoryOptions(): array
    {
        return ProductCategory::query()
            ->active()
            ->ordered()
            ->get()
            ->mapWithKeys(fn (ProductCategory $c): array => [
                $c->id => (string) $c->getTranslation('name', $this->activeLocale, true),
            ])
            ->all();
    }

    /**
     * @return array<int, string>
     */
    public function activeBlogCategoryOptions(): array
    {
        return BlogCategory::query()
            ->active()
            ->ordered()
            ->get()
            ->mapWithKeys(fn (BlogCategory $c): array => [
                $c->id => (string) $c->getTranslation('name', $this->activeLocale, true),
            ])
            ->all();
    }

    /**
     * @return array<int, string>
     */
    public function publishedBlogPostOptions(): array
    {
        return BlogPost::query()
            ->published()
            ->ordered()
            ->get()
            ->mapWithKeys(fn (BlogPost $p): array => [
                $p->id => (string) $p->getTranslation('title', $this->activeLocale, true),
            ])
            ->all();
    }

    /**
     * @return array<int, string>
     */
    /**
     * @return array<string, array<string, string>>
     */
    public function siteLinkOptions(): array
    {
        return SiteLinkCatalog::groupedOptions($this->activeLocale);
    }

    /**
     * @return array<int, string>
     */
    public function customBlockOptions(): array
    {
        return ContentBlock::query()
            ->active()
            ->ordered()
            ->get()
            ->mapWithKeys(fn (ContentBlock $b): array => [
                $b->id => (string) $b->getTranslation('name', $this->activeLocale, true),
            ])
            ->all();
    }

    /**
     * @return list<array{type: string, label: string}>
     */
    public function flexWidgetCatalog(): array
    {
        $widgets = [
            ['type' => 'heading', 'label' => __('ui.widget_heading')],
            ['type' => 'rich_text', 'label' => __('ui.widget_rich_text')],
            ['type' => 'image', 'label' => __('ui.widget_image')],
            ['type' => 'youtube', 'label' => __('ui.widget_youtube')],
            ['type' => 'buttons', 'label' => __('ui.widget_buttons')],
            ['type' => 'icon_box', 'label' => __('ui.widget_icon_box')],
            ['type' => 'alert_banner', 'label' => __('ui.widget_alert_banner')],
            ['type' => 'countdown_timer', 'label' => __('ui.widget_countdown_timer')],
            ['type' => 'progress_bars', 'label' => __('ui.widget_progress_bars')],
            ['type' => 'blockquote', 'label' => __('ui.widget_blockquote')],
            ['type' => 'quick_buy_product', 'label' => __('ui.widget_quick_buy')],
            ['type' => 'spacer', 'label' => __('ui.widget_spacer')],
            ['type' => 'store_widget', 'label' => __('ui.widget_store')],
            ['type' => 'video_library', 'label' => __('ui.widget_video_library')],
            ['type' => 'blog_posts', 'label' => __('ui.widget_blog_posts')],
            ['type' => 'services_widget', 'label' => __('ui.widget_services')],
            ['type' => 'portfolio_widget', 'label' => __('ui.widget_portfolio')],
            ['type' => 'testimonials_widget', 'label' => __('ui.widget_testimonials')],
            ['type' => 'faqs_widget', 'label' => __('ui.widget_faqs')],
            ['type' => 'map_contact_widget', 'label' => __('ui.widget_map_contact')],
            ['type' => 'custom_library_block', 'label' => __('ui.widget_custom_library')],
        ];

        if (PageResource::isSuperAdmin()) {
            $widgets[] = ['type' => 'safe_html', 'label' => __('ui.widget_safe_html')];
        }

        return $widgets;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function defaultDataForFlexWidget(string $widgetType): ?array
    {
        $firstProductId = Product::query()->published()->ordered()->value('id');
        $firstBlockId = ContentBlock::query()->active()->ordered()->value('id');

        return match ($widgetType) {
            'heading' => ['is_visible' => true, 'span' => '12', 'eyebrow' => '', 'level' => 'h2', 'align' => 'start', 'heading' => __('ui.widget_heading'), 'highlight_text' => ''],
            'rich_text' => ['is_visible' => true, 'span' => '12', 'content' => '<p>'.__('ui.widget_rich_text').'</p>'],
            'image' => ['is_visible' => true, 'span' => '6', 'image' => '/images/brand/logo.png', 'alt' => '', 'caption' => '', 'link_url' => '', 'aspect' => '16/9'],
            'youtube' => ['is_visible' => true, 'span' => '6', 'url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'title' => __('ui.widget_youtube')],
            'buttons' => ['is_visible' => true, 'span' => '12', 'align' => 'start', 'buttons' => [['label' => __('ui.learn_more'), 'url' => '/contact', 'style' => 'primary']]],
            'icon_box' => ['is_visible' => true, 'span' => '4', 'icon' => 'verified', 'title' => __('ui.widget_icon_box'), 'description' => '', 'url' => ''],
            'alert_banner' => ['is_visible' => true, 'span' => '12', 'tone' => 'promo', 'title' => __('ui.widget_alert_banner'), 'message' => __('ui.widget_alert_banner')],
            'countdown_timer' => ['is_visible' => true, 'span' => '12', 'heading' => __('ui.widget_countdown_timer'), 'target_at' => now()->addDays(7)->format('Y-m-d\TH:i'), 'expired_text' => ''],
            'progress_bars' => ['is_visible' => true, 'span' => '6', 'heading' => __('ui.widget_progress_bars'), 'bars' => [['label' => 'جودة التنفيذ', 'percent' => 95]]],
            'blockquote' => ['is_visible' => true, 'span' => '12', 'quote' => __('ui.widget_blockquote'), 'author' => '', 'role' => ''],
            'quick_buy_product' => ['is_visible' => true, 'span' => '4', 'product_id' => $firstProductId],
            'spacer' => ['is_visible' => true, 'span' => '12', 'kind' => 'divider', 'size' => 'md'],
            'store_widget' => ['is_visible' => true, 'span' => '12', 'heading' => __('ui.widget_store'), 'display_mode' => 'all', 'category_id' => null, 'columns' => 3, 'limit' => 3, 'only_in_stock' => false, 'show_view_all' => true],
            'video_library' => ['is_visible' => true, 'span' => '12', 'heading' => __('ui.widget_video_library'), 'display_mode' => 'latest_featured', 'layout_style' => 'grid', 'columns' => 3, 'limit' => 6, 'play_inline' => false, 'show_description' => true, 'show_date' => true, 'show_view_all' => true],
            'blog_posts' => ['is_visible' => true, 'span' => '12', 'heading' => __('ui.widget_blog_posts'), 'subheading' => '', 'display_mode' => 'latest', 'category_id' => null, 'columns' => '3', 'limit' => 3, 'show_view_all' => true],
            'services_widget' => ['is_visible' => true, 'span' => '12', 'heading' => __('ui.widget_services'), 'display_mode' => 'all', 'show_cta' => true],
            'portfolio_widget' => ['is_visible' => true, 'span' => '12', 'heading' => __('ui.widget_portfolio'), 'display_mode' => 'latest', 'limit' => 3, 'show_sample_notice' => true],
            'testimonials_widget' => ['is_visible' => true, 'span' => '12', 'heading' => __('ui.widget_testimonials'), 'display_mode' => 'latest', 'limit' => 4, 'only_featured' => false],
            'faqs_widget' => ['is_visible' => true, 'span' => '12', 'heading' => __('ui.widget_faqs'), 'display_mode' => 'latest', 'limit' => 4],
            'map_contact_widget' => ['is_visible' => true, 'span' => '12', 'heading' => __('ui.widget_map_contact'), 'subheading' => '', 'show_map' => true, 'show_hours' => true, 'show_contact_form' => false],
            'custom_library_block' => ['is_visible' => true, 'span' => '12', 'content_block_id' => $firstBlockId],
            'safe_html' => PageResource::isSuperAdmin() ? ['is_visible' => true, 'span' => '12', 'html' => '<div class="p-4"></div>'] : null,
            default => null,
        };
    }

    public function setUploadTarget(string $target): void
    {
        $this->uploadTarget = $target;
    }

    public function updatedStudioUpload(): void
    {
        if (! $this->studioUpload instanceof TemporaryUploadedFile) {
            return;
        }

        $this->validate([
            'studioUpload' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);

        $path = $this->studioUpload->store('pages/studio', 'public');
        $this->studioUpload = null;

        if (! is_string($path) || $path === '') {
            return;
        }

        $this->applyImageToTarget($this->uploadTarget, '/storage/'.ltrim($path, '/'));
    }

    public function openMediaLibrary(string $target): void
    {
        $this->mediaModalTarget = $target;
        $this->uploadTarget = $target;
        $this->mediaSearch = '';
        $this->mediaFilter = 'all';
        $this->selectedMediaUrls = [];
        $this->mediaModalOpen = true;
    }

    public function closeMediaLibrary(): void
    {
        $this->mediaModalOpen = false;
    }

    public function toggleMediaSelection(string $url): void
    {
        if (in_array($url, $this->selectedMediaUrls, true)) {
            $this->selectedMediaUrls = array_values(array_diff($this->selectedMediaUrls, [$url]));
        } else {
            $this->selectedMediaUrls[] = $url;
        }
    }

    public function confirmSelectedMedia(): void
    {
        if ($this->selectedMediaUrls === []) {
            $this->mediaModalOpen = false;

            return;
        }

        $target = $this->mediaModalTarget;
        $urls = $this->selectedMediaUrls;
        $this->selectedMediaUrls = [];
        $this->mediaModalOpen = false;

        if ($target === 'gallery') {
            foreach ($urls as $url) {
                $this->addGalleryImage($url);
            }

            return;
        }

        if (str_starts_with($target, 'flex:') && $this->selectedIndex !== null) {
            $wIdx = (int) substr($target, 5);
            $first = array_shift($urls);
            $this->applyImageToTarget($target, $first);

            foreach ($urls as $offset => $extraUrl) {
                $widgets = $this->sections[$this->selectedIndex]['data']['widgets'] ?? [];
                if (! is_array($widgets)) {
                    break;
                }
                $newWidget = [
                    'type' => 'image',
                    'data' => [
                        'is_visible' => true,
                        'span' => '6',
                        'image' => $extraUrl,
                        'alt' => '',
                        'caption' => '',
                        'link_url' => '',
                        'aspect' => '16/9',
                    ],
                ];
                array_splice($widgets, $wIdx + 1 + $offset, 0, [$newWidget]);
                $this->sections[$this->selectedIndex]['data']['widgets'] = array_values($widgets);
            }

            if ($urls !== []) {
                $this->pushHistory();
                $this->syncDraftCache();
            }
        }
    }

    public function insertBlockAt(string $blockType, ?int $atIndex = null): void
    {
        $type = PageBlockType::tryFrom($blockType);
        if ($type === null) {
            return;
        }

        $newBlock = [
            'type' => $type->value,
            'data' => $this->defaultDataForBlock($type),
        ];

        if ($atIndex !== null && $atIndex >= 0 && $atIndex <= count($this->sections)) {
            array_splice($this->sections, $atIndex, 0, [$newBlock]);
            $this->selectedIndex = $atIndex;
        } else {
            $this->sections[] = $newBlock;
            $this->selectedIndex = count($this->sections) - 1;
        }

        $this->selectedWidgetIndex = null;
        $this->openStyleWidgetIndex = null;
        $this->activeTab = 'customize';
        $this->pushHistory();
        $this->syncDraftCache();
    }

    public function insertInnerElementAt(string $widgetType, ?int $sectionIndex = null, ?int $atWidgetIndex = null): void
    {
        $defaults = $this->defaultDataForFlexWidget($widgetType);
        if ($defaults === null) {
            return;
        }

        if (
            $sectionIndex === null
            || ! isset($this->sections[$sectionIndex])
            || ($this->sections[$sectionIndex]['type'] ?? '') !== PageBlockType::FlexibleSection->value
        ) {
            $this->sections[] = [
                'type' => PageBlockType::FlexibleSection->value,
                'data' => [
                    'is_visible' => true,
                    'background' => BlockBackground::Default->value,
                    'section_title' => __('ui.block_flexible_section'),
                    'padding' => 'normal',
                    'widgets' => [],
                ],
            ];
            $sectionIndex = count($this->sections) - 1;
            $atWidgetIndex = 0;
        }

        $widgets = is_array($this->sections[$sectionIndex]['data']['widgets'] ?? null)
            ? $this->sections[$sectionIndex]['data']['widgets']
            : [];

        $newWidget = [
            'type' => $widgetType,
            'data' => $defaults,
        ];

        if ($atWidgetIndex !== null && $atWidgetIndex >= 0 && $atWidgetIndex <= count($widgets)) {
            array_splice($widgets, $atWidgetIndex, 0, [$newWidget]);
            $this->selectedWidgetIndex = $atWidgetIndex;
        } else {
            $widgets[] = $newWidget;
            $this->selectedWidgetIndex = count($widgets) - 1;
        }

        $this->sections[$sectionIndex]['data']['widgets'] = array_values($widgets);
        $this->selectedIndex = $sectionIndex;
        $this->activeTab = 'customize';
        $this->pushHistory();
        $this->syncDraftCache();
    }

    public function selectLibraryImage(string $target, string $url): void
    {
        $this->applyImageToTarget($target, $url);
        $this->mediaModalOpen = false;
    }

    public function addGalleryImage(string $url = '/images/brand/logo.png'): void
    {
        if ($this->selectedIndex === null || ! isset($this->sections[$this->selectedIndex])) {
            return;
        }

        $images = is_array($this->sections[$this->selectedIndex]['data']['images'] ?? null)
            ? $this->sections[$this->selectedIndex]['data']['images']
            : [];

        $images[] = ['image' => $url, 'caption' => '', 'alt' => ''];
        $this->sections[$this->selectedIndex]['data']['images'] = array_values($images);
        $this->pushHistory();
        $this->syncDraftCache();
    }

    public function deleteGalleryImage(int $imageIndex): void
    {
        if ($this->selectedIndex === null || ! isset($this->sections[$this->selectedIndex]['data']['images'][$imageIndex])) {
            return;
        }

        $images = $this->sections[$this->selectedIndex]['data']['images'];
        array_splice($images, $imageIndex, 1);
        $this->sections[$this->selectedIndex]['data']['images'] = array_values($images);
        $this->pushHistory();
        $this->syncDraftCache();
    }

    public function toggleStoreProductId(int $productId): void
    {
        if ($this->selectedIndex === null || ! isset($this->sections[$this->selectedIndex])) {
            return;
        }

        $ids = array_map('intval', is_array($this->sections[$this->selectedIndex]['data']['product_ids'] ?? null)
            ? $this->sections[$this->selectedIndex]['data']['product_ids']
            : []);

        if (in_array($productId, $ids, true)) {
            $ids = array_values(array_diff($ids, [$productId]));
        } else {
            $ids[] = $productId;
        }

        $this->sections[$this->selectedIndex]['data']['product_ids'] = $ids;
        $this->pushHistory();
        $this->syncDraftCache();
    }

    public function toggleFlexStoreProductId(int $widgetIndex, int $productId): void
    {
        if ($this->selectedIndex === null || ! isset($this->sections[$this->selectedIndex]['data']['widgets'][$widgetIndex])) {
            return;
        }

        $ids = array_map('intval', is_array($this->sections[$this->selectedIndex]['data']['widgets'][$widgetIndex]['data']['product_ids'] ?? null)
            ? $this->sections[$this->selectedIndex]['data']['widgets'][$widgetIndex]['data']['product_ids']
            : []);

        if (in_array($productId, $ids, true)) {
            $ids = array_values(array_diff($ids, [$productId]));
        } else {
            $ids[] = $productId;
        }

        $this->sections[$this->selectedIndex]['data']['widgets'][$widgetIndex]['data']['product_ids'] = $ids;
        $this->pushHistory();
        $this->syncDraftCache();
    }

    public function toggleBlogPostId(int $postId): void
    {
        if ($this->selectedIndex === null || ! isset($this->sections[$this->selectedIndex])) {
            return;
        }

        $ids = array_map('intval', is_array($this->sections[$this->selectedIndex]['data']['post_ids'] ?? null)
            ? $this->sections[$this->selectedIndex]['data']['post_ids']
            : []);

        if (in_array($postId, $ids, true)) {
            $ids = array_values(array_diff($ids, [$postId]));
        } else {
            $ids[] = $postId;
        }

        $this->sections[$this->selectedIndex]['data']['post_ids'] = $ids;
        $this->pushHistory();
        $this->syncDraftCache();
    }

    public function toggleFlexBlogPostId(int $widgetIndex, int $postId): void
    {
        if ($this->selectedIndex === null || ! isset($this->sections[$this->selectedIndex]['data']['widgets'][$widgetIndex])) {
            return;
        }

        $ids = array_map('intval', is_array($this->sections[$this->selectedIndex]['data']['widgets'][$widgetIndex]['data']['post_ids'] ?? null)
            ? $this->sections[$this->selectedIndex]['data']['widgets'][$widgetIndex]['data']['post_ids']
            : []);

        if (in_array($postId, $ids, true)) {
            $ids = array_values(array_diff($ids, [$postId]));
        } else {
            $ids[] = $postId;
        }

        $this->sections[$this->selectedIndex]['data']['widgets'][$widgetIndex]['data']['post_ids'] = $ids;
        $this->pushHistory();
        $this->syncDraftCache();
    }

    /**
     * @return list<array{url: string, thumb: string, label: string, group: string}>
     */
    public function siteMediaLibrary(): array
    {
        $items = [
            ['url' => '/images/brand/logo.png', 'thumb' => '/images/brand/logo.png', 'label' => 'Tiqnia Logo', 'group' => 'pages'],
        ];
        $seen = ['/images/brand/logo.png' => true];

        foreach (['pages/studio', 'pages', 'content-blocks'] as $dir) {
            if (! Storage::disk('public')->exists($dir)) {
                continue;
            }

            foreach (Storage::disk('public')->files($dir) as $file) {
                $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                    continue;
                }

                $url = '/storage/'.ltrim($file, '/');
                if (! isset($seen[$url])) {
                    $seen[$url] = true;
                    $items[] = ['url' => $url, 'thumb' => $url, 'label' => basename($file), 'group' => 'pages'];
                }
            }
        }

        $mediaRecords = Media::query()->latest('id')->get();
        foreach ($mediaRecords as $media) {
            $fullUrl = $media->getUrl();
            $parsedFull = parse_url($fullUrl, PHP_URL_PATH);
            $cleanUrl = is_string($parsedFull) && $parsedFull !== '' ? $parsedFull : $fullUrl;

            $thumbUrl = $media->hasGeneratedConversion('thumb') ? $media->getUrl('thumb') : $cleanUrl;
            $parsedThumb = parse_url($thumbUrl, PHP_URL_PATH);
            $cleanThumb = is_string($parsedThumb) && $parsedThumb !== '' ? $parsedThumb : $cleanUrl;

            $group = match (true) {
                str_contains($media->model_type, 'Product') => 'products',
                str_contains($media->model_type, 'Project'), str_contains($media->model_type, 'Service') => 'projects',
                default => 'pages',
            };

            if (! isset($seen[$cleanUrl])) {
                $seen[$cleanUrl] = true;
                $items[] = [
                    'url' => $cleanUrl,
                    'thumb' => $cleanThumb,
                    'label' => (string) ($media->name !== '' ? $media->name : $media->file_name),
                    'group' => $group,
                ];
            }
        }

        $search = mb_strtolower(trim($this->mediaSearch));

        return array_values(array_filter($items, function (array $item) use ($search): bool {
            if ($this->mediaFilter !== 'all' && $item['group'] !== $this->mediaFilter) {
                return false;
            }

            if ($search !== '' && ! str_contains(mb_strtolower($item['label']), $search)) {
                return false;
            }

            return true;
        }));
    }

    private function applyImageToTarget(string $target, string $url): void
    {
        if ($this->selectedIndex === null || ! isset($this->sections[$this->selectedIndex])) {
            return;
        }

        if ($target === 'gallery') {
            $this->addGalleryImage($url);

            return;
        }

        if (str_starts_with($target, 'flex:')) {
            $wIdx = (int) substr($target, 5);
            if (isset($this->sections[$this->selectedIndex]['data']['widgets'][$wIdx])) {
                $this->sections[$this->selectedIndex]['data']['widgets'][$wIdx]['data']['image'] = $url;
                $this->pushHistory();
                $this->syncDraftCache();
            }
        }
    }

    /**
     * @return list<array{type: string, label: string, category: string}>
     */
    public function blockCatalog(): array
    {
        return [
            ['type' => PageBlockType::FlexibleSection->value, 'label' => PageBlockType::FlexibleSection->label(), 'category' => 'flexible'],
            ['type' => PageBlockType::Hero->value, 'label' => PageBlockType::Hero->label(), 'category' => 'layout'],
            ['type' => PageBlockType::AboutSplit->value, 'label' => PageBlockType::AboutSplit->label(), 'category' => 'layout'],
            ['type' => PageBlockType::FeaturesGrid->value, 'label' => PageBlockType::FeaturesGrid->label(), 'category' => 'layout'],
            ['type' => PageBlockType::ProcessSteps->value, 'label' => PageBlockType::ProcessSteps->label(), 'category' => 'layout'],
            ['type' => PageBlockType::StatsBand->value, 'label' => PageBlockType::StatsBand->label(), 'category' => 'layout'],
            ['type' => PageBlockType::CtaBanner->value, 'label' => PageBlockType::CtaBanner->label(), 'category' => 'layout'],
            ['type' => PageBlockType::MediaGallery->value, 'label' => PageBlockType::MediaGallery->label(), 'category' => 'layout'],
            ['type' => PageBlockType::StoreProducts->value, 'label' => PageBlockType::StoreProducts->label(), 'category' => 'modules'],
            ['type' => PageBlockType::YoutubeVideos->value, 'label' => PageBlockType::YoutubeVideos->label(), 'category' => 'modules'],
            ['type' => PageBlockType::BlogPosts->value, 'label' => PageBlockType::BlogPosts->label(), 'category' => 'modules'],
            ['type' => PageBlockType::ServicesGrid->value, 'label' => PageBlockType::ServicesGrid->label(), 'category' => 'modules'],
            ['type' => PageBlockType::FeaturedPortfolio->value, 'label' => PageBlockType::FeaturedPortfolio->label(), 'category' => 'modules'],
            ['type' => PageBlockType::Testimonials->value, 'label' => PageBlockType::Testimonials->label(), 'category' => 'modules'],
            ['type' => PageBlockType::FaqAccordion->value, 'label' => PageBlockType::FaqAccordion->label(), 'category' => 'modules'],
            ['type' => PageBlockType::MapContact->value, 'label' => PageBlockType::MapContact->label(), 'category' => 'modules'],
            ['type' => PageBlockType::CustomBlock->value, 'label' => PageBlockType::CustomBlock->label(), 'category' => 'modules'],
        ];
    }

    public function undo(): void
    {
        if ($this->historyIndex <= 0) {
            return;
        }

        $this->historyIndex--;
        $this->sections = $this->history[$this->historyIndex];
        $this->selectedIndex = count($this->sections) > 0 ? min($this->selectedIndex ?? 0, count($this->sections) - 1) : null;
        $this->syncDraftCache();
    }

    public function redo(): void
    {
        if ($this->historyIndex >= count($this->history) - 1) {
            return;
        }

        $this->historyIndex++;
        $this->sections = $this->history[$this->historyIndex];
        $this->selectedIndex = count($this->sections) > 0 ? min($this->selectedIndex ?? 0, count($this->sections) - 1) : null;
        $this->syncDraftCache();
    }

    public function discard(): void
    {
        $this->loadLocaleSections();
        $this->selectedIndex = count($this->sections) > 0 ? 0 : null;
        $this->syncDraftCache();

        Notification::make()
            ->title(__('ui.admin_studio_discarded'))
            ->info()
            ->send();
    }

    public function save(): void
    {
        $page = $this->getPageRecord();
        $page->setTranslation('sections', $this->activeLocale, $this->sections);
        $page->save();
        $this->syncDraftCache();

        Notification::make()
            ->title(__('ui.admin_studio_saved'))
            ->success()
            ->send();

        $this->dispatch('tiqnia-studio-saved', fallbackUrl: PageResource::getUrl('edit', ['record' => $page]).'?tab=builder');
    }

    public function applyThemePreset(string $presetKey): void
    {
        $presets = ThemeCssGenerator::presets();
        if (! isset($presets[$presetKey])) {
            return;
        }

        $this->themeForm['color_preset'] = $presetKey;
        $this->themeForm['primary_color'] = $presets[$presetKey]['primary'];
        $this->themeForm['secondary_color'] = $presets[$presetKey]['secondary'];
        $this->themeForm['accent_color'] = $presets[$presetKey]['accent'];
        $this->themeForm['surface_color'] = $presets[$presetKey]['surface'];
        $this->themeForm['text_color'] = $presets[$presetKey]['text'];
    }

    public function saveTheme(): void
    {
        $user = auth()->user();
        if (! (($user instanceof User && $user->can('settings.theme.manage')) || ($user instanceof User && $user->is_super_admin))) {
            abort(403);
        }

        /** @var ThemeSettings $settings */
        $settings = app(ThemeSettings::class);
        $css = app(ThemeCssGenerator::class);

        $settings->color_preset = (string) ($this->themeForm['color_preset'] ?? 'custom');
        $settings->primary_color = $css->sanitizeHex((string) ($this->themeForm['primary_color'] ?? ''), ThemeCssGenerator::DEFAULT_PRIMARY);
        $settings->secondary_color = $css->sanitizeHex((string) ($this->themeForm['secondary_color'] ?? ''), ThemeCssGenerator::DEFAULT_SECONDARY);
        $settings->accent_color = $css->sanitizeHex((string) ($this->themeForm['accent_color'] ?? ''), ThemeCssGenerator::DEFAULT_ACCENT);
        $settings->surface_color = $css->sanitizeHex((string) ($this->themeForm['surface_color'] ?? ''), ThemeCssGenerator::DEFAULT_SURFACE);
        $settings->text_color = $css->sanitizeHex((string) ($this->themeForm['text_color'] ?? ''), ThemeCssGenerator::DEFAULT_TEXT);
        $settings->font_family = ThemeFont::tryFromOrDefault((string) ($this->themeForm['font_family'] ?? ''))->value;
        $settings->border_radius_style = BorderRadiusStyle::tryFromOrDefault((string) ($this->themeForm['border_radius_style'] ?? ''))->value;
        $settings->body_font_size = max(13, min(20, (int) ($this->themeForm['body_font_size'] ?? 16)));
        $settings->page_layout = in_array($this->themeForm['page_layout'] ?? 'full', ['full', 'boxed'], true)
            ? (string) $this->themeForm['page_layout']
            : 'full';
        $settings->save();

        SiteShellData::flushCache();
        $this->previewNonce++;

        Notification::make()
            ->title(__('ui.admin_studio_theme_saved'))
            ->success()
            ->send();
    }

    public function previewUrl(): string
    {
        $page = $this->getPageRecord();

        return route('admin.pages.studio-preview', [
            'page' => $page->getKey(),
            'locale' => $this->activeLocale,
            'selected' => $this->selectedIndex,
            'selectedWidget' => $this->selectedWidgetIndex,
            'v' => $this->previewNonce,
        ]);
    }

    private function loadLocaleSections(): void
    {
        $page = $this->getPageRecord();
        $raw = $page->getTranslation('sections', $this->activeLocale, false);

        if (! is_array($raw) || ! array_is_list($raw)) {
            $raw = $page->getTranslation('sections', TiqniaConfig::defaultLocale(), false);
        }

        $this->sections = is_array($raw) && array_is_list($raw) ? $raw : [];
        $this->history = [$this->sections];
        $this->historyIndex = 0;
        $this->selectedIndex = count($this->sections) > 0 ? 0 : null;
    }

    private function loadThemeForm(): void
    {
        /** @var ThemeSettings $settings */
        $settings = app(ThemeSettings::class);

        $this->themeForm = [
            'color_preset' => $settings->color_preset,
            'primary_color' => $settings->primary_color,
            'secondary_color' => $settings->secondary_color,
            'accent_color' => $settings->accent_color,
            'surface_color' => $settings->surface_color,
            'text_color' => $settings->text_color,
            'font_family' => $settings->font_family,
            'border_radius_style' => $settings->border_radius_style,
            'body_font_size' => $settings->body_font_size,
            'page_layout' => $settings->page_layout,
        ];
    }

    private function pushHistory(): void
    {
        $this->history = array_slice($this->history, 0, $this->historyIndex + 1);
        $this->history[] = $this->sections;
        $this->historyIndex = count($this->history) - 1;
    }

    private function syncDraftCache(): void
    {
        $userId = (int) auth()->id();
        $pageId = (int) $this->getPageRecord()->getKey();
        $key = PageStudioPreviewController::draftCacheKey($userId, $pageId, $this->activeLocale);

        Cache::put($key, $this->sections, now()->addMinutes(30));
        $this->previewNonce++;
        $this->dispatch('tiqnia-studio-refresh', url: $this->previewUrl());
    }

    /**
     * @return array<string, mixed>
     */
    private function defaultDataForBlock(PageBlockType $type): array
    {
        $base = [
            'is_visible' => true,
            'background' => BlockBackground::Default->value,
        ];

        return match ($type) {
            PageBlockType::Hero => $base + ['layout' => 'split', 'heading' => __('ui.block_hero'), 'subheading' => ''],
            PageBlockType::AboutSplit => $base + ['heading' => __('ui.block_about_split'), 'body' => '', 'image_position' => 'end'],
            PageBlockType::ServicesGrid => $base + ['heading' => __('ui.block_services_grid'), 'display_mode' => 'all', 'show_cta' => true],
            PageBlockType::FeaturesGrid => $base + ['heading' => __('ui.block_features_grid'), 'columns' => 3, 'items' => []],
            PageBlockType::ProcessSteps => $base + ['heading' => __('ui.block_process_steps'), 'steps' => []],
            PageBlockType::StatsBand => $base + ['heading' => __('ui.block_stats_band'), 'stats' => []],
            PageBlockType::FeaturedPortfolio => $base + ['heading' => __('ui.block_featured_portfolio'), 'display_mode' => 'latest', 'limit' => 6, 'show_sample_notice' => true],
            PageBlockType::Testimonials => $base + ['heading' => __('ui.block_testimonials'), 'display_mode' => 'latest', 'limit' => 6],
            PageBlockType::FaqAccordion => $base + ['heading' => __('ui.block_faq_accordion'), 'display_mode' => 'latest', 'limit' => 6],
            PageBlockType::CtaBanner => $base + ['heading' => __('ui.block_cta_banner'), 'body' => '', 'show_phone_button' => true, 'show_whatsapp_button' => true],
            PageBlockType::MediaGallery => $base + ['heading' => __('ui.block_media_gallery'), 'layout' => 'grid', 'images' => []],
            PageBlockType::MapContact => $base + ['heading' => __('ui.block_map_contact'), 'show_map' => true, 'show_hours' => true, 'show_contact_form' => false],
            PageBlockType::StoreProducts => $base + ['heading' => __('ui.block_store_products'), 'display_mode' => 'all', 'columns' => 3, 'limit' => 6, 'show_categories_bar' => true, 'show_view_all' => true],
            PageBlockType::YoutubeVideos => $base + ['heading' => __('ui.block_youtube_videos'), 'display_mode' => 'latest_featured', 'layout_style' => 'grid', 'columns' => 3, 'limit' => 6, 'play_inline' => false, 'show_description' => true, 'show_date' => true, 'show_view_all' => true],
            PageBlockType::BlogPosts => $base + ['heading' => __('ui.block_blog_posts'), 'display_mode' => 'latest', 'columns' => 3, 'limit' => 3, 'show_view_all' => true],
            PageBlockType::CustomBlock => $base + ['content_block_id' => null],
            PageBlockType::FlexibleSection => $base + [
                'section_title' => __('ui.block_flexible_section'),
                'padding' => 'normal',
                'widgets' => [
                    [
                        'type' => 'heading',
                        'data' => [
                            'is_visible' => true,
                            'span' => '12',
                            'level' => 'h2',
                            'align' => 'center',
                            'heading' => __('ui.block_flexible_section'),
                        ],
                    ],
                ],
            ],
        };
    }

    private function getPageRecord(): Page
    {
        /** @var Page $record */
        $record = $this->getRecord();

        return $record;
    }
}
