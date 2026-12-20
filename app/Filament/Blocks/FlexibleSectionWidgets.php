<?php

declare(strict_types=1);

namespace App\Filament\Blocks;

use App\Filament\Resources\PageResource;
use App\Models\ContentBlock;
use App\Models\Faq;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\Service;
use App\Models\Testimonial;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;

final class FlexibleSectionWidgets
{
    /**
     * All atomic design widgets and live site-module widgets available inside a Flexible Section.
     *
     * @return list<Block>
     */
    public static function all(): array
    {
        return [
            self::headingWidget(),
            self::richTextWidget(),
            self::imageWidget(),
            self::youtubeWidget(),
            self::buttonsWidget(),
            self::iconBoxWidget(),
            self::alertBannerWidget(),
            self::countdownTimerWidget(),
            self::progressBarsWidget(),
            self::blockquoteWidget(),
            self::quickBuyProductWidget(),
            self::spacerWidget(),
            self::storeWidget(),
            self::productBundlesWidget(),
            self::warrantyLookupWidget(),
            self::orderTrackingWidget(),
            self::videoLibraryWidget(),
            self::blogPostsWidget(),
            self::servicesWidget(),
            self::portfolioWidget(),
            self::testimonialsWidget(),
            self::faqsWidget(),
            self::mapContactWidget(),
            self::customLibraryWidget(),
            self::safeHtmlWidget(),
        ];
    }

    /**
     * @return list<Component>
     */
    private static function widgetControls(string $defaultSpan = '12'): array
    {
        return [
            Grid::make(2)
                ->schema([
                    ToggleButtons::make('span')
                        ->label(__('ui.admin_widget_width'))
                        ->options([
                            '12' => '100%',
                            '6' => '50%',
                            '4' => '33%',
                            '3' => '25%',
                        ])
                        ->inline()
                        ->default($defaultSpan)
                        ->required(),
                    Toggle::make('is_visible')
                        ->label(__('ui.admin_is_visible'))
                        ->default(true),
                ]),
        ];
    }

    /**
     * @param  array<string, mixed>|null  $state
     */
    private static function formatLabel(string $baseLabel, ?array $state, ?string $previewField = null): string
    {
        $spanMap = [
            '12' => '100%',
            '6' => '50%',
            '4' => '33%',
            '3' => '25%',
        ];
        $span = $spanMap[(string) ($state['span'] ?? '12')] ?? '100%';
        $parts = [$baseLabel, $span];

        if ($previewField !== null && is_string($state[$previewField] ?? null) && trim($state[$previewField]) !== '') {
            $preview = mb_substr(trim(strip_tags($state[$previewField])), 0, 32);
            $parts[] = $preview;
        }

        if (isset($state['is_visible']) && ! (bool) $state['is_visible']) {
            $parts[] = __('ui.admin_hidden_tag');
        }

        return implode(' · ', $parts);
    }

    private static function headingWidget(): Block
    {
        return Block::make('heading')
            ->label(static fn (?array $state): string => self::formatLabel(__('ui.widget_heading'), $state, 'heading'))
            ->icon(Heroicon::OutlinedH1)
            ->schema([
                ...self::widgetControls('12'),
                Grid::make(3)
                    ->schema([
                        TextInput::make('eyebrow')
                            ->label(__('ui.admin_block_eyebrow'))
                            ->maxLength(120),
                        Select::make('level')
                            ->label(__('ui.admin_widget_heading_level'))
                            ->options([
                                'h2' => 'H2',
                                'h3' => 'H3',
                                'h4' => 'H4',
                            ])
                            ->default('h2')
                            ->required(),
                        Select::make('align')
                            ->label(__('ui.admin_widget_align'))
                            ->options([
                                'start' => __('ui.admin_widget_align_start'),
                                'center' => __('ui.admin_widget_align_center'),
                            ])
                            ->default('start')
                            ->required(),
                        TextInput::make('heading')
                            ->label(__('ui.admin_block_heading'))
                            ->required()
                            ->maxLength(180)
                            ->columnSpan(2),
                        TextInput::make('highlight_text')
                            ->label(__('ui.admin_hero_highlight'))
                            ->maxLength(120),
                    ]),
            ]);
    }

    private static function richTextWidget(): Block
    {
        return Block::make('rich_text')
            ->label(static fn (?array $state): string => self::formatLabel(__('ui.widget_rich_text'), $state))
            ->icon(Heroicon::OutlinedDocumentText)
            ->schema([
                ...self::widgetControls('12'),
                RichEditor::make('content')
                    ->label(__('ui.admin_block_body'))
                    ->toolbarButtons([
                        'bold',
                        'italic',
                        'underline',
                        'bulletList',
                        'orderedList',
                        'link',
                        'blockquote',
                        'h3',
                    ])
                    ->required(),
            ]);
    }

    private static function imageWidget(): Block
    {
        return Block::make('image')
            ->label(static fn (?array $state): string => self::formatLabel(__('ui.widget_image'), $state, 'caption'))
            ->icon(Heroicon::OutlinedPhoto)
            ->schema([
                ...self::widgetControls('6'),
                FileUpload::make('image')
                    ->label(__('ui.admin_block_image'))
                    ->disk('public')
                    ->directory('pages')
                    ->visibility('public')
                    ->image()
                    ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])
                    ->maxSize(3072)
                    ->required(),
                Grid::make(2)
                    ->schema([
                        TextInput::make('alt')
                            ->label(__('ui.admin_image_alt'))
                            ->maxLength(160),
                        TextInput::make('caption')
                            ->label(__('ui.admin_image_caption'))
                            ->maxLength(160),
                        TextInput::make('link_url')
                            ->label(__('ui.admin_nav_url'))
                            ->placeholder('/shop')
                            ->maxLength(255),
                        Select::make('aspect')
                            ->label(__('ui.admin_widget_aspect'))
                            ->options([
                                'auto' => __('ui.admin_widget_aspect_auto'),
                                '16/9' => '16:9',
                                '4/3' => '4:3',
                                '1/1' => '1:1',
                            ])
                            ->default('auto')
                            ->required(),
                    ]),
            ]);
    }

    private static function youtubeWidget(): Block
    {
        return Block::make('youtube')
            ->label(static fn (?array $state): string => self::formatLabel(__('ui.widget_youtube'), $state, 'title'))
            ->icon(Heroicon::OutlinedPlayCircle)
            ->schema([
                ...self::widgetControls('6'),
                Grid::make(2)
                    ->schema([
                        TextInput::make('url')
                            ->label(__('ui.admin_widget_youtube_url'))
                            ->placeholder('https://www.youtube.com/watch?v=...')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('title')
                            ->label(__('ui.admin_item_title'))
                            ->maxLength(160),
                    ]),
            ]);
    }

    private static function buttonsWidget(): Block
    {
        return Block::make('buttons')
            ->label(static fn (?array $state): string => self::formatLabel(__('ui.widget_buttons'), $state))
            ->icon(Heroicon::OutlinedCursorArrowRays)
            ->schema([
                ...self::widgetControls('12'),
                Select::make('align')
                    ->label(__('ui.admin_widget_align'))
                    ->options([
                        'start' => __('ui.admin_widget_align_start'),
                        'center' => __('ui.admin_widget_align_center'),
                    ])
                    ->default('start')
                    ->required(),
                Repeater::make('buttons')
                    ->label(__('ui.widget_buttons'))
                    ->schema([
                        TextInput::make('label')
                            ->label(__('ui.admin_item_title'))
                            ->required()
                            ->maxLength(80),
                        TextInput::make('url')
                            ->label(__('ui.admin_nav_url'))
                            ->placeholder('/contact')
                            ->required()
                            ->maxLength(255),
                        Select::make('style')
                            ->label(__('ui.admin_widget_button_style'))
                            ->options([
                                'primary' => __('ui.admin_widget_btn_primary'),
                                'outline' => __('ui.admin_widget_btn_outline'),
                                'whatsapp' => __('ui.whatsapp_cta'),
                            ])
                            ->default('primary')
                            ->required(),
                    ])
                    ->columns(3)
                    ->default([])
                    ->required(),
            ]);
    }

    private static function iconBoxWidget(): Block
    {
        return Block::make('icon_box')
            ->label(static fn (?array $state): string => self::formatLabel(__('ui.widget_icon_box'), $state, 'title'))
            ->icon(Heroicon::OutlinedSparkles)
            ->schema([
                ...self::widgetControls('4'),
                Grid::make(2)
                    ->schema([
                        Select::make('icon')
                            ->label(__('ui.admin_item_icon'))
                            ->options(PageBuilderBlocks::iconOptions())
                            ->default('verified')
                            ->required(),
                        TextInput::make('title')
                            ->label(__('ui.admin_item_title'))
                            ->required()
                            ->maxLength(120),
                        Textarea::make('description')
                            ->label(__('ui.admin_item_description'))
                            ->rows(2)
                            ->maxLength(300)
                            ->columnSpanFull(),
                        TextInput::make('url')
                            ->label(__('ui.admin_nav_url'))
                            ->maxLength(255)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    private static function spacerWidget(): Block
    {
        return Block::make('spacer')
            ->label(static fn (?array $state): string => self::formatLabel(__('ui.widget_spacer'), $state))
            ->icon(Heroicon::OutlinedMinus)
            ->schema([
                ...self::widgetControls('12'),
                Grid::make(2)
                    ->schema([
                        Select::make('kind')
                            ->label(__('ui.admin_widget_spacer_kind'))
                            ->options([
                                'divider' => __('ui.admin_widget_spacer_divider'),
                                'space' => __('ui.admin_widget_spacer_space'),
                            ])
                            ->default('divider')
                            ->required(),
                        Select::make('size')
                            ->label(__('ui.admin_widget_spacer_size'))
                            ->options([
                                'sm' => 'Small',
                                'md' => 'Medium',
                                'lg' => 'Large',
                            ])
                            ->default('md')
                            ->required(),
                    ]),
            ]);
    }

    private static function storeWidget(): Block
    {
        return Block::make('store_widget')
            ->label(static fn (?array $state): string => self::formatLabel(__('ui.widget_store'), $state, 'heading'))
            ->icon(Heroicon::OutlinedShoppingBag)
            ->schema([
                ...self::widgetControls('12'),
                Grid::make(2)
                    ->schema([
                        TextInput::make('heading')
                            ->label(__('ui.admin_block_heading'))
                            ->maxLength(160),
                        Select::make('display_mode')
                            ->label(__('ui.admin_store_block_display_mode'))
                            ->options([
                                'featured' => __('ui.admin_store_block_mode_featured'),
                                'all' => __('ui.admin_store_block_mode_all'),
                                'category' => __('ui.admin_store_block_mode_category'),
                                'selected_ids' => __('ui.admin_store_block_mode_selected'),
                            ])
                            ->default('featured')
                            ->live()
                            ->required(),
                        Select::make('category_id')
                            ->label(__('ui.admin_product_category'))
                            ->options(static fn (): array => ProductCategory::query()
                                ->active()
                                ->ordered()
                                ->get()
                                ->mapWithKeys(static fn (ProductCategory $cat): array => [
                                    $cat->id => (string) $cat->getTranslation('name', app()->getLocale(), true),
                                ])
                                ->all())
                            ->searchable()
                            ->visible(static fn (Get $get): bool => $get('display_mode') === 'category')
                            ->required(static fn (Get $get): bool => $get('display_mode') === 'category'),
                        Select::make('product_ids')
                            ->label(__('ui.admin_store_block_select_products'))
                            ->multiple()
                            ->searchable()
                            ->options(static fn (): array => Product::query()
                                ->published()
                                ->ordered()
                                ->get()
                                ->mapWithKeys(static function (Product $product): array {
                                    $name = (string) $product->getTranslation('name', app()->getLocale(), true);
                                    $barcode = trim((string) ($product->barcode ?? ''));
                                    $sku = $barcode !== '' ? ' ('.$barcode.')' : '';

                                    return [$product->id => $name.$sku];
                                })
                                ->all())
                            ->visible(static fn (Get $get): bool => $get('display_mode') === 'selected_ids')
                            ->required(static fn (Get $get): bool => $get('display_mode') === 'selected_ids')
                            ->columnSpanFull(),
                        Select::make('columns')
                            ->label(__('ui.admin_block_columns'))
                            ->options([1 => '1', 2 => '2', 3 => '3', 4 => '4'])
                            ->default(3)
                            ->required(),
                        TextInput::make('limit')
                            ->label(__('ui.admin_block_limit'))
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(12)
                            ->default(6)
                            ->visible(static fn (Get $get): bool => $get('display_mode') !== 'selected_ids'),
                        Toggle::make('only_in_stock')
                            ->label(__('ui.admin_store_block_only_in_stock'))
                            ->default(false),
                        Toggle::make('show_view_all')
                            ->label(__('ui.admin_store_block_show_view_all'))
                            ->default(true),
                    ]),
            ]);
    }

    private static function videoLibraryWidget(): Block
    {
        return Block::make('video_library')
            ->label(static fn (?array $state): string => self::formatLabel(__('ui.widget_video_library'), $state, 'heading'))
            ->icon(Heroicon::OutlinedPlayCircle)
            ->schema([
                ...self::widgetControls('12'),
                ...PageBuilderBlocks::youtubeLibraryFields(),
            ]);
    }

    private static function blogPostsWidget(): Block
    {
        return Block::make('blog_posts')
            ->label(static fn (?array $state): string => self::formatLabel(__('ui.widget_blog_posts'), $state, 'heading'))
            ->icon(Heroicon::OutlinedNewspaper)
            ->schema([
                ...self::widgetControls('12'),
                ...PageBuilderBlocks::blogPostsFields(),
            ]);
    }

    private static function productBundlesWidget(): Block
    {
        return Block::make('product_bundles')
            ->label(static fn (?array $state): string => self::formatLabel(__('ui.widget_product_bundles'), $state, 'heading'))
            ->icon(Heroicon::OutlinedGift)
            ->schema([
                ...self::widgetControls('12'),
                ...PageBuilderBlocks::productBundlesFields(),
            ]);
    }

    private static function warrantyLookupWidget(): Block
    {
        return Block::make('warranty_lookup')
            ->label(static fn (?array $state): string => self::formatLabel(__('ui.widget_warranty_lookup'), $state, 'heading'))
            ->icon(Heroicon::OutlinedShieldCheck)
            ->schema([
                ...self::widgetControls('12'),
                ...PageBuilderBlocks::simpleHeadingFields(),
            ]);
    }

    private static function orderTrackingWidget(): Block
    {
        return Block::make('order_tracking')
            ->label(static fn (?array $state): string => self::formatLabel(__('ui.widget_order_tracking'), $state, 'heading'))
            ->icon(Heroicon::OutlinedTruck)
            ->schema([
                ...self::widgetControls('12'),
                ...PageBuilderBlocks::simpleHeadingFields(),
            ]);
    }

    private static function servicesWidget(): Block
    {
        return Block::make('services_widget')
            ->label(static fn (?array $state): string => self::formatLabel(__('ui.widget_services'), $state, 'heading'))
            ->icon(Heroicon::OutlinedWrenchScrewdriver)
            ->schema([
                ...self::widgetControls('12'),
                Grid::make(2)
                    ->schema([
                        TextInput::make('heading')
                            ->label(__('ui.admin_block_heading'))
                            ->maxLength(160),
                        Select::make('display_mode')
                            ->label(__('ui.admin_display_mode'))
                            ->options([
                                'all' => __('ui.admin_block_mode_all_services'),
                                'selected_ids' => __('ui.admin_block_mode_selected'),
                            ])
                            ->default('all')
                            ->live()
                            ->required(),
                        Select::make('service_ids')
                            ->label(__('ui.admin_block_select_services'))
                            ->multiple()
                            ->searchable()
                            ->options(static fn (): array => Service::query()
                                ->published()
                                ->ordered()
                                ->get()
                                ->mapWithKeys(static fn (Service $service): array => [
                                    $service->id => (string) $service->getTranslation('title', app()->getLocale(), true),
                                ])
                                ->all())
                            ->visible(static fn (Get $get): bool => $get('display_mode') === 'selected_ids')
                            ->required(static fn (Get $get): bool => $get('display_mode') === 'selected_ids')
                            ->columnSpanFull(),
                        Toggle::make('show_cta')
                            ->label(__('ui.admin_show_cta'))
                            ->default(true),
                    ]),
            ]);
    }

    private static function portfolioWidget(): Block
    {
        return Block::make('portfolio_widget')
            ->label(static fn (?array $state): string => self::formatLabel(__('ui.widget_portfolio'), $state, 'heading'))
            ->icon(Heroicon::OutlinedBriefcase)
            ->schema([
                ...self::widgetControls('12'),
                Grid::make(2)
                    ->schema([
                        TextInput::make('heading')
                            ->label(__('ui.admin_block_heading'))
                            ->maxLength(160),
                        Select::make('display_mode')
                            ->label(__('ui.admin_display_mode'))
                            ->options([
                                'latest' => __('ui.admin_block_mode_latest'),
                                'category' => __('ui.admin_store_block_mode_category'),
                                'selected_ids' => __('ui.admin_block_mode_selected'),
                            ])
                            ->default('latest')
                            ->live()
                            ->required(),
                        Select::make('category_id')
                            ->label(__('ui.admin_item_category'))
                            ->options(static fn (): array => ProjectCategory::query()
                                ->active()
                                ->ordered()
                                ->get()
                                ->mapWithKeys(static fn (ProjectCategory $cat): array => [
                                    $cat->id => (string) $cat->getTranslation('name', app()->getLocale(), true),
                                ])
                                ->all())
                            ->searchable()
                            ->visible(static fn (Get $get): bool => $get('display_mode') === 'category')
                            ->required(static fn (Get $get): bool => $get('display_mode') === 'category'),
                        Select::make('project_ids')
                            ->label(__('ui.admin_block_select_projects'))
                            ->multiple()
                            ->searchable()
                            ->options(static fn (): array => Project::query()
                                ->published()
                                ->ordered()
                                ->get()
                                ->mapWithKeys(static fn (Project $project): array => [
                                    $project->id => (string) $project->getTranslation('title', app()->getLocale(), true),
                                ])
                                ->all())
                            ->visible(static fn (Get $get): bool => $get('display_mode') === 'selected_ids')
                            ->required(static fn (Get $get): bool => $get('display_mode') === 'selected_ids')
                            ->columnSpanFull(),
                        TextInput::make('limit')
                            ->label(__('ui.admin_items_limit'))
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->maxValue(12)
                            ->default(6)
                            ->visible(static fn (Get $get): bool => $get('display_mode') !== 'selected_ids'),
                        Toggle::make('show_sample_notice')
                            ->label(__('ui.admin_show_sample_notice'))
                            ->default(true),
                    ]),
            ]);
    }

    private static function testimonialsWidget(): Block
    {
        return Block::make('testimonials_widget')
            ->label(static fn (?array $state): string => self::formatLabel(__('ui.widget_testimonials'), $state, 'heading'))
            ->icon(Heroicon::OutlinedChatBubbleBottomCenterText)
            ->schema([
                ...self::widgetControls('12'),
                Grid::make(2)
                    ->schema([
                        TextInput::make('heading')
                            ->label(__('ui.admin_block_heading'))
                            ->maxLength(160),
                        Select::make('display_mode')
                            ->label(__('ui.admin_display_mode'))
                            ->options([
                                'latest' => __('ui.admin_block_mode_latest'),
                                'selected_ids' => __('ui.admin_block_mode_selected'),
                            ])
                            ->default('latest')
                            ->live()
                            ->required(),
                        Select::make('testimonial_ids')
                            ->label(__('ui.admin_block_select_testimonials'))
                            ->multiple()
                            ->searchable()
                            ->options(static fn (): array => Testimonial::query()
                                ->published()
                                ->ordered()
                                ->get()
                                ->mapWithKeys(static fn (Testimonial $item): array => [
                                    $item->id => (string) $item->getTranslation('author_name', app()->getLocale(), true),
                                ])
                                ->all())
                            ->visible(static fn (Get $get): bool => $get('display_mode') === 'selected_ids')
                            ->required(static fn (Get $get): bool => $get('display_mode') === 'selected_ids')
                            ->columnSpanFull(),
                        TextInput::make('limit')
                            ->label(__('ui.admin_items_limit'))
                            ->numeric()
                            ->integer()
                            ->default(6)
                            ->visible(static fn (Get $get): bool => $get('display_mode') !== 'selected_ids'),
                        Toggle::make('only_featured')
                            ->label(__('ui.admin_only_featured'))
                            ->default(false),
                    ]),
            ]);
    }

    private static function faqsWidget(): Block
    {
        return Block::make('faqs_widget')
            ->label(static fn (?array $state): string => self::formatLabel(__('ui.widget_faqs'), $state, 'heading'))
            ->icon(Heroicon::OutlinedQuestionMarkCircle)
            ->schema([
                ...self::widgetControls('12'),
                Grid::make(2)
                    ->schema([
                        TextInput::make('heading')
                            ->label(__('ui.admin_block_heading'))
                            ->maxLength(160),
                        Select::make('display_mode')
                            ->label(__('ui.admin_display_mode'))
                            ->options([
                                'latest' => __('ui.admin_block_mode_latest'),
                                'selected_ids' => __('ui.admin_block_mode_selected'),
                            ])
                            ->default('latest')
                            ->live()
                            ->required(),
                        Select::make('faq_ids')
                            ->label(__('ui.admin_block_select_faqs'))
                            ->multiple()
                            ->searchable()
                            ->options(static fn (): array => Faq::query()
                                ->published()
                                ->ordered()
                                ->get()
                                ->mapWithKeys(static fn (Faq $faq): array => [
                                    $faq->id => (string) $faq->getTranslation('question', app()->getLocale(), true),
                                ])
                                ->all())
                            ->visible(static fn (Get $get): bool => $get('display_mode') === 'selected_ids')
                            ->required(static fn (Get $get): bool => $get('display_mode') === 'selected_ids')
                            ->columnSpanFull(),
                        TextInput::make('limit')
                            ->label(__('ui.admin_items_limit'))
                            ->numeric()
                            ->integer()
                            ->default(10)
                            ->visible(static fn (Get $get): bool => $get('display_mode') !== 'selected_ids'),
                    ]),
            ]);
    }

    private static function mapContactWidget(): Block
    {
        return Block::make('map_contact_widget')
            ->label(static fn (?array $state): string => self::formatLabel(__('ui.widget_map_contact'), $state, 'heading'))
            ->icon(Heroicon::OutlinedMapPin)
            ->schema([
                ...self::widgetControls('12'),
                Grid::make(2)
                    ->schema([
                        TextInput::make('heading')
                            ->label(__('ui.admin_block_heading'))
                            ->maxLength(160),
                        TextInput::make('subheading')
                            ->label(__('ui.admin_block_subheading'))
                            ->maxLength(300),
                        Toggle::make('show_map')
                            ->label(__('ui.map_heading'))
                            ->default(true),
                        Toggle::make('show_hours')
                            ->label(__('ui.working_hours_label'))
                            ->default(true),
                        Toggle::make('show_contact_form')
                            ->label(__('ui.contact_form_heading'))
                            ->default(false),
                    ]),
            ]);
    }

    private static function customLibraryWidget(): Block
    {
        return Block::make('custom_library_block')
            ->label(static fn (?array $state): string => self::formatLabel(__('ui.widget_custom_library'), $state))
            ->icon(Heroicon::OutlinedSquares2x2)
            ->schema([
                ...self::widgetControls('12'),
                Select::make('content_block_id')
                    ->label(__('ui.admin_custom_block_select'))
                    ->helperText(__('ui.admin_custom_block_select_help'))
                    ->options(static fn (): array => ContentBlock::query()
                        ->ordered()
                        ->get()
                        ->mapWithKeys(static function (ContentBlock $block): array {
                            $name = (string) $block->getTranslation('name', app()->getLocale(), true);
                            $suffix = $block->is_active ? '' : ' ('.__('ui.admin_inactive_tag').')';

                            return [$block->id => $name.' — '.$block->key.$suffix];
                        })
                        ->all())
                    ->searchable()
                    ->required(),
            ]);
    }

    private static function safeHtmlWidget(): Block
    {
        return Block::make('safe_html')
            ->label(static fn (?array $state): string => self::formatLabel(__('ui.widget_safe_html'), $state))
            ->icon(Heroicon::OutlinedCodeBracket)
            ->visible(static fn (): bool => PageResource::isSuperAdmin())
            ->schema([
                ...self::widgetControls('12'),
                Textarea::make('html')
                    ->label(__('ui.admin_widget_safe_html_label'))
                    ->helperText(__('ui.admin_widget_safe_html_help'))
                    ->rows(6)
                    ->maxLength(8000)
                    ->required(),
            ]);
    }

    private static function alertBannerWidget(): Block
    {
        return Block::make('alert_banner')
            ->label(static fn (?array $state): string => self::formatLabel(__('ui.widget_alert_banner'), $state, 'title'))
            ->icon(Heroicon::OutlinedBellAlert)
            ->schema([
                ...self::widgetControls('12'),
                Grid::make(2)
                    ->schema([
                        Select::make('tone')
                            ->label(__('ui.admin_widget_alert_tone'))
                            ->options([
                                'info' => __('ui.admin_widget_alert_info'),
                                'success' => __('ui.admin_widget_alert_success'),
                                'warning' => __('ui.admin_widget_alert_warning'),
                                'promo' => __('ui.admin_widget_alert_promo'),
                            ])
                            ->default('info')
                            ->required(),
                        TextInput::make('title')
                            ->label(__('ui.admin_item_title'))
                            ->maxLength(140),
                        Textarea::make('message')
                            ->label(__('ui.admin_block_body'))
                            ->rows(2)
                            ->required()
                            ->maxLength(400)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    private static function countdownTimerWidget(): Block
    {
        return Block::make('countdown_timer')
            ->label(static fn (?array $state): string => self::formatLabel(__('ui.widget_countdown_timer'), $state, 'heading'))
            ->icon(Heroicon::OutlinedClock)
            ->schema([
                ...self::widgetControls('12'),
                Grid::make(2)
                    ->schema([
                        TextInput::make('heading')
                            ->label(__('ui.admin_block_heading'))
                            ->maxLength(160),
                        DateTimePicker::make('target_at')
                            ->label(__('ui.admin_widget_countdown_target'))
                            ->required(),
                        TextInput::make('expired_text')
                            ->label(__('ui.admin_widget_countdown_expired'))
                            ->maxLength(160)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    private static function progressBarsWidget(): Block
    {
        return Block::make('progress_bars')
            ->label(static fn (?array $state): string => self::formatLabel(__('ui.widget_progress_bars'), $state, 'heading'))
            ->icon(Heroicon::OutlinedChartBarSquare)
            ->schema([
                ...self::widgetControls('6'),
                TextInput::make('heading')
                    ->label(__('ui.admin_block_heading'))
                    ->maxLength(160),
                Repeater::make('bars')
                    ->label(__('ui.widget_progress_bars'))
                    ->schema([
                        TextInput::make('label')
                            ->label(__('ui.admin_item_title'))
                            ->required()
                            ->maxLength(100),
                        TextInput::make('percent')
                            ->label(__('ui.admin_widget_progress_percent'))
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->maxValue(100)
                            ->default(80)
                            ->required(),
                    ])
                    ->columns(2)
                    ->default([])
                    ->required(),
            ]);
    }

    private static function blockquoteWidget(): Block
    {
        return Block::make('blockquote')
            ->label(static fn (?array $state): string => self::formatLabel(__('ui.widget_blockquote'), $state, 'author'))
            ->icon(Heroicon::OutlinedChatBubbleLeftRight)
            ->schema([
                ...self::widgetControls('12'),
                Textarea::make('quote')
                    ->label(__('ui.admin_testimonial_quote'))
                    ->rows(3)
                    ->required()
                    ->maxLength(600),
                Grid::make(2)
                    ->schema([
                        TextInput::make('author')
                            ->label(__('ui.admin_testimonial_author'))
                            ->maxLength(100),
                        TextInput::make('role')
                            ->label(__('ui.admin_testimonial_role'))
                            ->maxLength(100),
                    ]),
            ]);
    }

    private static function quickBuyProductWidget(): Block
    {
        return Block::make('quick_buy_product')
            ->label(static fn (?array $state): string => self::formatLabel(__('ui.widget_quick_buy'), $state))
            ->icon(Heroicon::OutlinedShoppingCart)
            ->schema([
                ...self::widgetControls('4'),
                Select::make('product_id')
                    ->label(__('ui.admin_widget_quick_buy_product'))
                    ->options(static fn (): array => Product::query()
                        ->published()
                        ->ordered()
                        ->get()
                        ->mapWithKeys(static function (Product $product): array {
                            $name = (string) $product->getTranslation('name', app()->getLocale(), true);
                            $barcode = trim((string) ($product->barcode ?? ''));
                            $sku = $barcode !== '' ? ' ('.$barcode.')' : '';

                            return [$product->id => $name.$sku];
                        })
                        ->all())
                    ->searchable()
                    ->required(),
            ]);
    }
}
