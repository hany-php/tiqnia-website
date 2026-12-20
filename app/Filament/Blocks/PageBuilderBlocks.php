<?php

declare(strict_types=1);

namespace App\Filament\Blocks;

use App\Enums\BlockBackground;
use App\Enums\PageBlockType;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\ContentBlock;
use App\Models\Faq;
use App\Models\Product;
use App\Models\ProductBundle;
use App\Models\ProductCategory;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\Service;
use App\Models\Testimonial;
use App\Models\YoutubeChannel;
use App\Models\YoutubePlaylist;
use App\Models\YoutubeVideo;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;

final class PageBuilderBlocks
{
    /**
     * @return list<Block>
     */
    public static function all(): array
    {
        return [
            self::flexibleSectionBlock(),
            self::heroBlock(),
            self::aboutSplitBlock(),
            self::servicesGridBlock(),
            self::featuresGridBlock(),
            self::processStepsBlock(),
            self::statsBandBlock(),
            self::featuredPortfolioBlock(),
            self::testimonialsBlock(),
            self::faqAccordionBlock(),
            self::ctaBannerBlock(),
            self::mediaGalleryBlock(),
            self::mapContactBlock(),
            self::storeProductsBlock(),
            self::productBundlesBlock(),
            self::warrantyLookupBlock(),
            self::orderTrackingBlock(),
            self::youtubeVideosBlock(),
            self::blogPostsBlock(),
            self::customBlockBlock(),
        ];
    }

    /**
     * @return list<Component>
     */
    private static function commonControls(?string $defaultAnchor = null): array
    {
        return [
            Grid::make(3)
                ->schema([
                    Toggle::make('is_visible')
                        ->label(__('ui.admin_is_visible'))
                        ->default(true),
                    Select::make('background')
                        ->label(__('ui.admin_block_background'))
                        ->options(BlockBackground::options())
                        ->default(BlockBackground::Default->value)
                        ->required(),
                    TextInput::make('anchor_id')
                        ->label(__('ui.admin_block_anchor'))
                        ->default($defaultAnchor)
                        ->placeholder('services')
                        ->regex('/^[a-z0-9-]+$/')
                        ->maxLength(60),
                ]),
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function iconOptions(): array
    {
        return [
            'computer' => 'Computer / IT',
            'devices' => 'Devices',
            'videocam' => 'CCTV Camera',
            'local_fire_department' => 'Fire Alarm',
            'code' => 'Software & Code',
            'campaign' => 'Digital Marketing',
            'shield' => 'Security Shield',
            'bolt' => 'Fast Performance',
            'verified' => 'Verified Quality',
            'support_agent' => 'Technical Support',
            'handshake' => 'Partnership',
            'check_circle' => 'Checkmark',
            'work' => 'Portfolio / Work',
            'info' => 'Information',
            'public' => 'Web / Global',
        ];
    }

    private static function heroBlock(): Block
    {
        return Block::make(PageBlockType::Hero->value)
            ->label(static fn (?array $state): string => self::blockSummary(PageBlockType::Hero->label(), $state, 'heading'))
            ->icon(Heroicon::OutlinedSparkles)
            ->schema([
                ...self::commonControls(),
                Grid::make(2)
                    ->schema([
                        TextInput::make('badge')
                            ->label(__('ui.admin_hero_badge'))
                            ->maxLength(120),
                        Select::make('layout')
                            ->label(__('ui.admin_block_layout'))
                            ->options([
                                'centered' => 'Centered',
                                'split' => 'Split (Text + Visual)',
                            ])
                            ->default('split')
                            ->required(),
                        TextInput::make('heading')
                            ->label(__('ui.admin_block_heading'))
                            ->required()
                            ->maxLength(180),
                        TextInput::make('highlight_text')
                            ->label(__('ui.admin_hero_highlight'))
                            ->maxLength(120),
                        Textarea::make('subheading')
                            ->label(__('ui.admin_block_subheading'))
                            ->rows(2)
                            ->maxLength(400)
                            ->columnSpanFull(),
                        TextInput::make('primary_cta_label')
                            ->label(__('ui.admin_primary_cta_label'))
                            ->maxLength(80),
                        TextInput::make('primary_cta_url')
                            ->label(__('ui.admin_primary_cta_url'))
                            ->maxLength(255),
                        TextInput::make('secondary_cta_label')
                            ->label(__('ui.admin_secondary_cta_label'))
                            ->maxLength(80),
                        TextInput::make('secondary_cta_url')
                            ->label(__('ui.admin_secondary_cta_url'))
                            ->maxLength(255),
                        FileUpload::make('image')
                            ->label(__('ui.admin_block_image'))
                            ->disk('public')
                            ->directory('pages')
                            ->visibility('public')
                            ->image()
                            ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])
                            ->maxSize(3072)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    private static function aboutSplitBlock(): Block
    {
        return Block::make(PageBlockType::AboutSplit->value)
            ->label(static fn (?array $state): string => self::blockSummary(PageBlockType::AboutSplit->label(), $state, 'heading'))
            ->icon(Heroicon::OutlinedInformationCircle)
            ->schema([
                ...self::commonControls('about'),
                Grid::make(2)
                    ->schema([
                        TextInput::make('eyebrow')
                            ->label(__('ui.admin_about_eyebrow'))
                            ->maxLength(100),
                        Select::make('image_position')
                            ->label(__('ui.admin_image_position'))
                            ->options([
                                'start' => 'Start',
                                'end' => 'End',
                            ])
                            ->default('end')
                            ->required(),
                        TextInput::make('heading')
                            ->label(__('ui.admin_block_heading'))
                            ->required()
                            ->maxLength(180)
                            ->columnSpanFull(),
                        Textarea::make('body')
                            ->label(__('ui.admin_block_body'))
                            ->rows(4)
                            ->required()
                            ->maxLength(2000)
                            ->columnSpanFull(),
                        Repeater::make('highlights')
                            ->label(__('ui.admin_about_highlights'))
                            ->schema([
                                TextInput::make('text')
                                    ->label(__('ui.admin_item_title'))
                                    ->required()
                                    ->maxLength(160),
                            ])
                            ->default([])
                            ->columnSpanFull(),
                        FileUpload::make('image')
                            ->label(__('ui.admin_block_image'))
                            ->disk('public')
                            ->directory('pages')
                            ->visibility('public')
                            ->image()
                            ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])
                            ->maxSize(3072)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    private static function servicesGridBlock(): Block
    {
        return Block::make(PageBlockType::ServicesGrid->value)
            ->label(static fn (?array $state): string => self::blockSummary(PageBlockType::ServicesGrid->label(), $state, 'heading'))
            ->icon(Heroicon::OutlinedWrenchScrewdriver)
            ->schema([
                ...self::commonControls('services'),
                Grid::make(2)
                    ->schema([
                        TextInput::make('heading')
                            ->label(__('ui.admin_block_heading'))
                            ->required()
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
                            ->columnSpanFull(),
                        Textarea::make('subheading')
                            ->label(__('ui.admin_block_subheading'))
                            ->rows(2)
                            ->maxLength(350)
                            ->columnSpanFull(),
                        Toggle::make('show_cta')
                            ->label(__('ui.admin_show_cta'))
                            ->default(true)
                            ->columnSpanFull(),
                        Repeater::make('items')
                            ->label(__('ui.services_links'))
                            ->schema([
                                Select::make('icon')
                                    ->label(__('ui.admin_item_icon'))
                                    ->options(self::iconOptions())
                                    ->default('computer')
                                    ->required(),
                                TextInput::make('title')
                                    ->label(__('ui.admin_item_title'))
                                    ->required()
                                    ->maxLength(120),
                                TextInput::make('url')
                                    ->label(__('ui.admin_nav_url'))
                                    ->placeholder('/#contact')
                                    ->maxLength(255),
                                Textarea::make('description')
                                    ->label(__('ui.admin_item_description'))
                                    ->rows(2)
                                    ->maxLength(300)
                                    ->columnSpanFull(),
                            ])
                            ->columns(3)
                            ->default([])
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    private static function featuresGridBlock(): Block
    {
        return Block::make(PageBlockType::FeaturesGrid->value)
            ->label(static fn (?array $state): string => self::blockSummary(PageBlockType::FeaturesGrid->label(), $state, 'heading'))
            ->icon(Heroicon::OutlinedCheckBadge)
            ->schema([
                ...self::commonControls('features'),
                Grid::make(2)
                    ->schema([
                        TextInput::make('heading')
                            ->label(__('ui.admin_block_heading'))
                            ->required()
                            ->maxLength(160),
                        Select::make('columns')
                            ->label(__('ui.admin_grid_columns'))
                            ->options([
                                2 => '2 Columns',
                                3 => '3 Columns',
                                4 => '4 Columns',
                            ])
                            ->default(3)
                            ->required(),
                        Textarea::make('subheading')
                            ->label(__('ui.admin_block_subheading'))
                            ->rows(2)
                            ->maxLength(350)
                            ->columnSpanFull(),
                        Repeater::make('items')
                            ->label(__('ui.block_features_grid'))
                            ->schema([
                                Select::make('icon')
                                    ->label(__('ui.admin_item_icon'))
                                    ->options(self::iconOptions())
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
                            ])
                            ->columns(2)
                            ->default([])
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    private static function processStepsBlock(): Block
    {
        return Block::make(PageBlockType::ProcessSteps->value)
            ->label(static fn (?array $state): string => self::blockSummary(PageBlockType::ProcessSteps->label(), $state, 'heading'))
            ->icon(Heroicon::OutlinedQueueList)
            ->schema([
                ...self::commonControls('process'),
                TextInput::make('heading')
                    ->label(__('ui.admin_block_heading'))
                    ->required()
                    ->maxLength(160),
                Textarea::make('subheading')
                    ->label(__('ui.admin_block_subheading'))
                    ->rows(2)
                    ->maxLength(350),
                Repeater::make('steps')
                    ->label(__('ui.block_process_steps'))
                    ->schema([
                        TextInput::make('step_number')
                            ->label('#')
                            ->placeholder('01')
                            ->maxLength(10),
                        TextInput::make('title')
                            ->label(__('ui.admin_item_title'))
                            ->required()
                            ->maxLength(120),
                        Textarea::make('description')
                            ->label(__('ui.admin_item_description'))
                            ->rows(2)
                            ->maxLength(300)
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->default([]),
            ]);
    }

    private static function statsBandBlock(): Block
    {
        return Block::make(PageBlockType::StatsBand->value)
            ->label(static fn (?array $state): string => self::blockSummary(PageBlockType::StatsBand->label(), $state, 'heading'))
            ->icon(Heroicon::OutlinedChartBar)
            ->schema([
                ...self::commonControls('stats'),
                TextInput::make('heading')
                    ->label(__('ui.admin_block_heading'))
                    ->maxLength(160),
                Repeater::make('stats')
                    ->label(__('ui.block_stats_band'))
                    ->schema([
                        TextInput::make('value')
                            ->label(__('ui.admin_stat_value'))
                            ->required()
                            ->maxLength(30),
                        TextInput::make('suffix')
                            ->label(__('ui.admin_stat_suffix'))
                            ->placeholder('+')
                            ->maxLength(20),
                        TextInput::make('label')
                            ->label(__('ui.admin_item_title'))
                            ->required()
                            ->maxLength(120),
                    ])
                    ->columns(3)
                    ->default([]),
                Repeater::make('partner_logos')
                    ->label(__('ui.admin_partner_logos'))
                    ->schema([
                        TextInput::make('name')
                            ->label(__('ui.admin_item_title'))
                            ->required()
                            ->maxLength(80),
                    ])
                    ->default([]),
            ]);
    }

    private static function featuredPortfolioBlock(): Block
    {
        return Block::make(PageBlockType::FeaturedPortfolio->value)
            ->label(static fn (?array $state): string => self::blockSummary(PageBlockType::FeaturedPortfolio->label(), $state, 'heading'))
            ->icon(Heroicon::OutlinedBriefcase)
            ->schema([
                ...self::commonControls('portfolio'),
                Grid::make(2)
                    ->schema([
                        TextInput::make('heading')
                            ->label(__('ui.admin_block_heading'))
                            ->required()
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
                            ->default(6)
                            ->minValue(1)
                            ->maxValue(12)
                            ->visible(static fn (Get $get): bool => $get('display_mode') !== 'selected_ids'),
                        Textarea::make('subheading')
                            ->label(__('ui.admin_block_subheading'))
                            ->rows(2)
                            ->maxLength(350)
                            ->columnSpanFull(),
                        Toggle::make('show_sample_notice')
                            ->label(__('ui.admin_show_sample_notice'))
                            ->default(true)
                            ->columnSpanFull(),
                        Repeater::make('items')
                            ->label(__('ui.block_featured_portfolio'))
                            ->schema([
                                TextInput::make('title')
                                    ->label(__('ui.admin_item_title'))
                                    ->required()
                                    ->maxLength(140),
                                TextInput::make('category')
                                    ->label(__('ui.admin_item_category'))
                                    ->maxLength(80),
                                Toggle::make('is_sample')
                                    ->label(__('ui.sample_project_badge'))
                                    ->default(true),
                                Textarea::make('summary')
                                    ->label(__('ui.admin_item_description'))
                                    ->rows(2)
                                    ->maxLength(350)
                                    ->columnSpanFull(),
                            ])
                            ->columns(3)
                            ->default([])
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    private static function testimonialsBlock(): Block
    {
        return Block::make(PageBlockType::Testimonials->value)
            ->label(static fn (?array $state): string => self::blockSummary(PageBlockType::Testimonials->label(), $state, 'heading'))
            ->icon(Heroicon::OutlinedChatBubbleBottomCenterText)
            ->schema([
                ...self::commonControls('testimonials'),
                Grid::make(2)
                    ->schema([
                        TextInput::make('heading')
                            ->label(__('ui.admin_block_heading'))
                            ->required()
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
                        Textarea::make('subheading')
                            ->label(__('ui.admin_block_subheading'))
                            ->rows(2)
                            ->maxLength(350)
                            ->columnSpanFull(),
                        Toggle::make('only_featured')
                            ->label(__('ui.admin_only_featured'))
                            ->default(false)
                            ->columnSpanFull(),
                        Repeater::make('items')
                            ->label(__('ui.block_testimonials'))
                            ->schema([
                                TextInput::make('author')
                                    ->label(__('ui.admin_testimonial_author'))
                                    ->required()
                                    ->maxLength(100),
                                TextInput::make('role')
                                    ->label(__('ui.admin_testimonial_role'))
                                    ->maxLength(100),
                                Textarea::make('quote')
                                    ->label(__('ui.admin_testimonial_quote'))
                                    ->rows(2)
                                    ->required()
                                    ->maxLength(500)
                                    ->columnSpanFull(),
                            ])
                            ->columns(2)
                            ->default([])
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    private static function faqAccordionBlock(): Block
    {
        return Block::make(PageBlockType::FaqAccordion->value)
            ->label(static fn (?array $state): string => self::blockSummary(PageBlockType::FaqAccordion->label(), $state, 'heading'))
            ->icon(Heroicon::OutlinedQuestionMarkCircle)
            ->schema([
                ...self::commonControls('faq'),
                Grid::make(2)
                    ->schema([
                        TextInput::make('heading')
                            ->label(__('ui.admin_block_heading'))
                            ->required()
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
                        Textarea::make('subheading')
                            ->label(__('ui.admin_block_subheading'))
                            ->rows(2)
                            ->maxLength(350)
                            ->columnSpanFull(),
                        Repeater::make('items')
                            ->label(__('ui.block_faq_accordion'))
                            ->schema([
                                TextInput::make('question')
                                    ->label(__('ui.admin_faq_question'))
                                    ->required()
                                    ->maxLength(220),
                                Textarea::make('answer')
                                    ->label(__('ui.admin_faq_answer'))
                                    ->rows(2)
                                    ->required()
                                    ->maxLength(800),
                            ])
                            ->default([])
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    private static function ctaBannerBlock(): Block
    {
        return Block::make(PageBlockType::CtaBanner->value)
            ->label(static fn (?array $state): string => self::blockSummary(PageBlockType::CtaBanner->label(), $state, 'heading'))
            ->icon(Heroicon::OutlinedMegaphone)
            ->schema([
                ...self::commonControls(),
                Grid::make(2)
                    ->schema([
                        TextInput::make('heading')
                            ->label(__('ui.admin_block_heading'))
                            ->required()
                            ->maxLength(160)
                            ->columnSpanFull(),
                        Textarea::make('body')
                            ->label(__('ui.admin_block_body'))
                            ->rows(2)
                            ->maxLength(400)
                            ->columnSpanFull(),
                        TextInput::make('cta_label')
                            ->label(__('ui.admin_primary_cta_label'))
                            ->maxLength(80),
                        TextInput::make('cta_url')
                            ->label(__('ui.admin_primary_cta_url'))
                            ->maxLength(255),
                        Toggle::make('show_phone_button')
                            ->label(__('ui.call_now'))
                            ->default(true),
                        Toggle::make('show_whatsapp_button')
                            ->label(__('ui.whatsapp_cta'))
                            ->default(true),
                    ]),
            ]);
    }

    private static function mediaGalleryBlock(): Block
    {
        return Block::make(PageBlockType::MediaGallery->value)
            ->label(static fn (?array $state): string => self::blockSummary(PageBlockType::MediaGallery->label(), $state, 'heading'))
            ->icon(Heroicon::OutlinedPhoto)
            ->schema([
                ...self::commonControls('gallery'),
                Grid::make(2)
                    ->schema([
                        TextInput::make('heading')
                            ->label(__('ui.admin_block_heading'))
                            ->required()
                            ->maxLength(160),
                        Select::make('layout')
                            ->label(__('ui.admin_block_layout'))
                            ->options([
                                'grid' => 'Grid',
                                'carousel' => 'Carousel',
                            ])
                            ->default('grid')
                            ->required(),
                        Textarea::make('subheading')
                            ->label(__('ui.admin_block_subheading'))
                            ->rows(2)
                            ->maxLength(350)
                            ->columnSpanFull(),
                        Repeater::make('images')
                            ->label(__('ui.block_media_gallery'))
                            ->schema([
                                TextInput::make('image')
                                    ->label(__('ui.admin_block_image'))
                                    ->placeholder('/images/brand/logo.png')
                                    ->required()
                                    ->maxLength(255),
                                TextInput::make('caption')
                                    ->label(__('ui.admin_image_caption'))
                                    ->maxLength(160),
                                TextInput::make('alt')
                                    ->label(__('ui.admin_image_alt'))
                                    ->maxLength(160),
                            ])
                            ->columns(3)
                            ->default([])
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    private static function mapContactBlock(): Block
    {
        return Block::make(PageBlockType::MapContact->value)
            ->label(static fn (?array $state): string => self::blockSummary(PageBlockType::MapContact->label(), $state, 'heading'))
            ->icon(Heroicon::OutlinedMapPin)
            ->schema([
                ...self::commonControls('contact'),
                TextInput::make('heading')
                    ->label(__('ui.admin_block_heading'))
                    ->required()
                    ->maxLength(160),
                Textarea::make('subheading')
                    ->label(__('ui.admin_block_subheading'))
                    ->rows(2)
                    ->maxLength(350),
                Grid::make(3)
                    ->schema([
                        Toggle::make('show_map')
                            ->label(__('ui.map_heading'))
                            ->default(true),
                        Toggle::make('show_hours')
                            ->label(__('ui.working_hours_label'))
                            ->default(true),
                        Toggle::make('show_contact_form')
                            ->label(__('ui.admin_show_contact_form'))
                            ->default(false),
                    ]),
            ]);
    }

    private static function storeProductsBlock(): Block
    {
        return Block::make(PageBlockType::StoreProducts->value)
            ->label(static fn (?array $state): string => self::blockSummary(PageBlockType::StoreProducts->label(), $state, 'heading'))
            ->icon(Heroicon::OutlinedShoppingBag)
            ->schema([
                ...self::commonControls('shop'),
                Grid::make(2)
                    ->schema([
                        TextInput::make('heading')
                            ->label(__('ui.admin_block_heading'))
                            ->maxLength(180),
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
                        Select::make('category_id')
                            ->label(__('ui.admin_product_category'))
                            ->options(static fn (): array => ProductCategory::query()
                                ->active()
                                ->ordered()
                                ->get()
                                ->mapWithKeys(static fn (ProductCategory $category): array => [
                                    $category->id => (string) $category->getTranslation('name', app()->getLocale(), true),
                                ])
                                ->all())
                            ->searchable()
                            ->visible(static fn (Get $get): bool => $get('display_mode') === 'category')
                            ->required(static fn (Get $get): bool => $get('display_mode') === 'category'),
                        Select::make('columns')
                            ->label(__('ui.admin_block_columns'))
                            ->options([
                                2 => '2',
                                3 => '3',
                                4 => '4',
                            ])
                            ->default(3)
                            ->required(),
                        TextInput::make('limit')
                            ->label(__('ui.admin_block_limit'))
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(12)
                            ->default(6)
                            ->required(),
                        Textarea::make('subheading')
                            ->label(__('ui.admin_block_subheading'))
                            ->rows(2)
                            ->maxLength(300)
                            ->columnSpanFull(),
                        Toggle::make('only_in_stock')
                            ->label(__('ui.admin_store_block_only_in_stock'))
                            ->default(false),
                        Toggle::make('show_categories_bar')
                            ->label(__('ui.admin_store_block_show_categories'))
                            ->default(true),
                        Toggle::make('show_view_all')
                            ->label(__('ui.admin_store_block_show_view_all'))
                            ->default(true),
                    ]),
            ]);
    }

    private static function customBlockBlock(): Block
    {
        return Block::make(PageBlockType::CustomBlock->value)
            ->label(static fn (?array $state): string => self::blockSummary(PageBlockType::CustomBlock->label(), $state))
            ->icon(Heroicon::OutlinedSquares2x2)
            ->schema([
                ...self::commonControls(),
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

    /**
     * @param  array<string, mixed>|null  $state
     */
    private static function blockSummary(string $label, ?array $state, ?string $titleField = null): string
    {
        $parts = [$label];

        if ($titleField !== null && is_string($state[$titleField] ?? null) && trim($state[$titleField]) !== '') {
            $parts[] = mb_substr(trim($state[$titleField]), 0, 40);
        }

        if (isset($state['is_visible']) && ! (bool) $state['is_visible']) {
            $parts[] = __('ui.admin_hidden_tag');
        }

        return implode(' — ', $parts);
    }

    private static function flexibleSectionBlock(): Block
    {
        return Block::make(PageBlockType::FlexibleSection->value)
            ->label(static fn (?array $state): string => self::blockSummary(PageBlockType::FlexibleSection->label(), $state, 'section_title'))
            ->icon(Heroicon::OutlinedRectangleGroup)
            ->schema([
                ...self::commonControls(),
                Grid::make(2)
                    ->schema([
                        TextInput::make('section_title')
                            ->label(__('ui.admin_flex_section_title'))
                            ->helperText(__('ui.admin_flex_section_title_help'))
                            ->maxLength(120),
                        Select::make('padding')
                            ->label(__('ui.admin_flex_padding'))
                            ->options([
                                'compact' => __('ui.admin_flex_padding_compact'),
                                'normal' => __('ui.admin_flex_padding_normal'),
                                'spacious' => __('ui.admin_flex_padding_spacious'),
                            ])
                            ->default('normal')
                            ->required(),
                    ]),
                Builder::make('widgets')
                    ->label(__('ui.admin_flex_widgets'))
                    ->blocks(FlexibleSectionWidgets::all())
                    ->blockPickerColumns(2)
                    ->addActionLabel(__('ui.admin_add_flex_widget'))
                    ->collapsed()
                    ->collapsible()
                    ->cloneable()
                    ->reorderableWithButtons()
                    ->default([]),
            ]);
    }

    private static function youtubeVideosBlock(): Block
    {
        return Block::make(PageBlockType::YoutubeVideos->value)
            ->label(static fn (?array $state): string => self::blockSummary(PageBlockType::YoutubeVideos->label(), $state, 'heading'))
            ->icon(Heroicon::OutlinedPlayCircle)
            ->schema([
                ...self::commonControls('videos'),
                ...self::youtubeLibraryFields(),
            ]);
    }

    private static function blogPostsBlock(): Block
    {
        return Block::make(PageBlockType::BlogPosts->value)
            ->label(__('ui.block_blog_posts'))
            ->icon(Heroicon::OutlinedNewspaper)
            ->schema([
                ...self::commonControls('blog'),
                ...self::blogPostsFields(),
            ]);
    }

    private static function productBundlesBlock(): Block
    {
        return Block::make(PageBlockType::ProductBundles->value)
            ->label(__('ui.block_product_bundles'))
            ->icon(Heroicon::OutlinedGift)
            ->schema([
                ...self::commonControls('bundles'),
                ...self::productBundlesFields(),
            ]);
    }

    /**
     * @return list<Component>
     */
    public static function productBundlesFields(): array
    {
        return [
            Grid::make(2)
                ->schema([
                    TextInput::make('heading')
                        ->label(__('ui.admin_block_heading'))
                        ->maxLength(180),
                    Select::make('display_mode')
                        ->label(__('ui.admin_display_mode'))
                        ->options([
                            'all' => __('ui.admin_bundles_block_mode_all'),
                            'featured' => __('ui.admin_bundles_block_mode_featured'),
                            'selected_bundles' => __('ui.admin_bundles_block_mode_selected'),
                        ])
                        ->default('all')
                        ->live()
                        ->required(),
                    Textarea::make('subheading')
                        ->label(__('ui.admin_block_subheading'))
                        ->rows(2)
                        ->maxLength(400)
                        ->columnSpanFull(),
                    Select::make('bundle_ids')
                        ->label(__('ui.admin_bundles_block_select'))
                        ->multiple()
                        ->searchable()
                        ->options(static fn (): array => ProductBundle::query()
                            ->published()
                            ->ordered()
                            ->get()
                            ->mapWithKeys(static fn (ProductBundle $bundle): array => [
                                $bundle->id => (string) $bundle->getTranslation('name', app()->getLocale(), true),
                            ])
                            ->all())
                        ->visible(static fn (Get $get): bool => $get('display_mode') === 'selected_bundles')
                        ->required(static fn (Get $get): bool => $get('display_mode') === 'selected_bundles')
                        ->columnSpanFull(),
                    Select::make('columns')
                        ->label(__('ui.admin_block_columns'))
                        ->options([2 => '2', 3 => '3'])
                        ->default(3)
                        ->required(),
                    TextInput::make('limit')
                        ->label(__('ui.admin_block_limit'))
                        ->numeric()
                        ->minValue(1)
                        ->maxValue(12)
                        ->default(3)
                        ->visible(static fn (Get $get): bool => $get('display_mode') !== 'selected_bundles')
                        ->required(),
                    Toggle::make('show_view_all')
                        ->label(__('ui.admin_bundles_block_show_view_all'))
                        ->default(true),
                ]),
        ];
    }

    private static function warrantyLookupBlock(): Block
    {
        return Block::make(PageBlockType::WarrantyLookup->value)
            ->label(__('ui.block_warranty_lookup'))
            ->icon(Heroicon::OutlinedShieldCheck)
            ->schema([
                ...self::commonControls('warranty'),
                ...self::simpleHeadingFields(),
            ]);
    }

    private static function orderTrackingBlock(): Block
    {
        return Block::make(PageBlockType::OrderTracking->value)
            ->label(__('ui.block_order_tracking'))
            ->icon(Heroicon::OutlinedTruck)
            ->schema([
                ...self::commonControls('track-order'),
                ...self::simpleHeadingFields(),
            ]);
    }

    /**
     * @return list<Component>
     */
    public static function simpleHeadingFields(): array
    {
        return [
            Grid::make(1)
                ->schema([
                    TextInput::make('heading')
                        ->label(__('ui.admin_block_heading'))
                        ->maxLength(180),
                    Textarea::make('subheading')
                        ->label(__('ui.admin_block_subheading'))
                        ->rows(2)
                        ->maxLength(400),
                ]),
        ];
    }

    /**
     * Shared schema fields for both the Page Builder `blog_posts` block
     * and the Flexible Section `blog_posts` widget.
     *
     * @return list<Component>
     */
    public static function blogPostsFields(): array
    {
        return [
            Grid::make(2)
                ->schema([
                    TextInput::make('heading')
                        ->label(__('ui.admin_block_heading'))
                        ->maxLength(180),
                    Select::make('display_mode')
                        ->label(__('ui.admin_display_mode'))
                        ->options([
                            'latest' => __('ui.admin_blog_block_mode_latest'),
                            'featured' => __('ui.admin_blog_block_mode_featured'),
                            'category' => __('ui.admin_blog_block_mode_category'),
                            'selected_posts' => __('ui.admin_blog_block_mode_selected'),
                        ])
                        ->default('latest')
                        ->live()
                        ->required(),
                    Textarea::make('subheading')
                        ->label(__('ui.admin_block_subheading'))
                        ->rows(2)
                        ->maxLength(400)
                        ->columnSpanFull(),
                    Select::make('category_id')
                        ->label(__('ui.admin_blog_category_singular'))
                        ->options(static fn (): array => BlogCategory::query()
                            ->active()
                            ->ordered()
                            ->get()
                            ->mapWithKeys(static fn (BlogCategory $cat): array => [
                                $cat->id => $cat->localizedName(app()->getLocale()),
                            ])
                            ->all())
                        ->searchable()
                        ->visible(static fn (Get $get): bool => $get('display_mode') === 'category')
                        ->required(static fn (Get $get): bool => $get('display_mode') === 'category')
                        ->columnSpanFull(),
                    Select::make('post_ids')
                        ->label(__('ui.admin_blog_block_select_posts'))
                        ->multiple()
                        ->searchable()
                        ->options(static fn (): array => BlogPost::query()
                            ->published()
                            ->ordered()
                            ->get()
                            ->mapWithKeys(static fn (BlogPost $post): array => [
                                $post->id => $post->localizedTitle(app()->getLocale()),
                            ])
                            ->all())
                        ->visible(static fn (Get $get): bool => $get('display_mode') === 'selected_posts')
                        ->required(static fn (Get $get): bool => $get('display_mode') === 'selected_posts')
                        ->columnSpanFull(),
                    Select::make('columns')
                        ->label(__('ui.admin_block_columns'))
                        ->options([2 => '2', 3 => '3'])
                        ->default(3)
                        ->required(),
                    TextInput::make('limit')
                        ->label(__('ui.admin_block_limit'))
                        ->numeric()
                        ->minValue(1)
                        ->maxValue(12)
                        ->default(3)
                        ->visible(static fn (Get $get): bool => $get('display_mode') !== 'selected_posts')
                        ->required(),
                    Toggle::make('show_view_all')
                        ->label(__('ui.admin_blog_block_show_view_all'))
                        ->default(true),
                ]),
        ];
    }

    /**
     * Shared schema fields for both the Page Builder `youtube_videos` block
     * and the Flexible Section `video_library` widget.
     *
     * @return list<Component>
     */
    public static function youtubeLibraryFields(): array
    {
        return [
            Grid::make(2)
                ->schema([
                    TextInput::make('heading')
                        ->label(__('ui.admin_block_heading'))
                        ->maxLength(180),
                    Select::make('display_mode')
                        ->label(__('ui.admin_video_block_mode'))
                        ->options([
                            'latest_featured' => __('ui.admin_video_block_mode_latest_featured'),
                            'single_video' => __('ui.admin_video_block_mode_single_video'),
                            'selected_videos' => __('ui.admin_video_block_mode_selected_videos'),
                            'single_channel' => __('ui.admin_video_block_mode_single_channel'),
                            'selected_channels' => __('ui.admin_video_block_mode_selected_channels'),
                            'single_playlist' => __('ui.admin_video_block_mode_single_playlist'),
                            'selected_playlists' => __('ui.admin_video_block_mode_selected_playlists'),
                        ])
                        ->default('latest_featured')
                        ->live()
                        ->required(),
                    Select::make('video_id')
                        ->label(__('ui.admin_video_block_select_video'))
                        ->options(static fn (): array => YoutubeVideo::query()
                            ->published()
                            ->ordered()
                            ->get()
                            ->mapWithKeys(static fn (YoutubeVideo $video): array => [
                                $video->id => $video->localizedTitle(app()->getLocale()),
                            ])
                            ->all())
                        ->searchable()
                        ->visible(static fn (Get $get): bool => $get('display_mode') === 'single_video')
                        ->required(static fn (Get $get): bool => $get('display_mode') === 'single_video')
                        ->columnSpanFull(),
                    Select::make('video_ids')
                        ->label(__('ui.admin_video_block_select_videos'))
                        ->multiple()
                        ->searchable()
                        ->options(static fn (): array => YoutubeVideo::query()
                            ->published()
                            ->ordered()
                            ->get()
                            ->mapWithKeys(static fn (YoutubeVideo $video): array => [
                                $video->id => $video->localizedTitle(app()->getLocale()),
                            ])
                            ->all())
                        ->visible(static fn (Get $get): bool => $get('display_mode') === 'selected_videos')
                        ->required(static fn (Get $get): bool => $get('display_mode') === 'selected_videos')
                        ->columnSpanFull(),
                    Select::make('channel_id')
                        ->label(__('ui.admin_video_block_select_channel'))
                        ->options(static fn (): array => YoutubeChannel::query()
                            ->published()
                            ->ordered()
                            ->get()
                            ->mapWithKeys(static fn (YoutubeChannel $channel): array => [
                                $channel->id => $channel->localizedTitle(app()->getLocale()),
                            ])
                            ->all())
                        ->searchable()
                        ->visible(static fn (Get $get): bool => $get('display_mode') === 'single_channel')
                        ->required(static fn (Get $get): bool => $get('display_mode') === 'single_channel')
                        ->columnSpanFull(),
                    Select::make('channel_ids')
                        ->label(__('ui.admin_video_block_select_channels'))
                        ->multiple()
                        ->searchable()
                        ->options(static fn (): array => YoutubeChannel::query()
                            ->published()
                            ->ordered()
                            ->get()
                            ->mapWithKeys(static fn (YoutubeChannel $channel): array => [
                                $channel->id => $channel->localizedTitle(app()->getLocale()),
                            ])
                            ->all())
                        ->visible(static fn (Get $get): bool => $get('display_mode') === 'selected_channels')
                        ->required(static fn (Get $get): bool => $get('display_mode') === 'selected_channels')
                        ->columnSpanFull(),
                    Select::make('playlist_id')
                        ->label(__('ui.admin_video_block_select_playlist'))
                        ->options(static fn (): array => YoutubePlaylist::query()
                            ->published()
                            ->ordered()
                            ->get()
                            ->mapWithKeys(static fn (YoutubePlaylist $playlist): array => [
                                $playlist->id => $playlist->localizedTitle(app()->getLocale()),
                            ])
                            ->all())
                        ->searchable()
                        ->visible(static fn (Get $get): bool => $get('display_mode') === 'single_playlist')
                        ->required(static fn (Get $get): bool => $get('display_mode') === 'single_playlist')
                        ->columnSpanFull(),
                    Select::make('playlist_ids')
                        ->label(__('ui.admin_video_block_select_playlists'))
                        ->multiple()
                        ->searchable()
                        ->options(static fn (): array => YoutubePlaylist::query()
                            ->published()
                            ->ordered()
                            ->get()
                            ->mapWithKeys(static fn (YoutubePlaylist $playlist): array => [
                                $playlist->id => $playlist->localizedTitle(app()->getLocale()),
                            ])
                            ->all())
                        ->visible(static fn (Get $get): bool => $get('display_mode') === 'selected_playlists')
                        ->required(static fn (Get $get): bool => $get('display_mode') === 'selected_playlists')
                        ->columnSpanFull(),
                    Select::make('layout_style')
                        ->label(__('ui.admin_video_block_layout_style'))
                        ->options([
                            'grid' => __('ui.admin_video_block_layout_grid'),
                            'featured_list' => __('ui.admin_video_block_layout_featured_list'),
                        ])
                        ->default('grid')
                        ->visible(static fn (Get $get): bool => ! in_array($get('display_mode'), ['single_video', 'selected_channels', 'selected_playlists'], true))
                        ->required(),
                    Select::make('columns')
                        ->label(__('ui.admin_block_columns'))
                        ->options([2 => '2', 3 => '3', 4 => '4'])
                        ->default(3)
                        ->visible(static fn (Get $get): bool => $get('display_mode') !== 'single_video')
                        ->required(),
                    TextInput::make('limit')
                        ->label(__('ui.admin_block_limit'))
                        ->numeric()
                        ->minValue(1)
                        ->maxValue(12)
                        ->default(6)
                        ->visible(static fn (Get $get): bool => in_array($get('display_mode'), ['latest_featured', 'single_channel', 'single_playlist'], true))
                        ->required(),
                    Toggle::make('only_featured')
                        ->label(__('ui.admin_video_block_only_featured'))
                        ->default(false)
                        ->visible(static fn (Get $get): bool => $get('display_mode') === 'latest_featured'),
                    Textarea::make('subheading')
                        ->label(__('ui.admin_block_subheading'))
                        ->rows(2)
                        ->maxLength(300)
                        ->columnSpanFull(),
                    Toggle::make('play_inline')
                        ->label(__('ui.admin_video_block_play_inline'))
                        ->default(false)
                        ->visible(static fn (Get $get): bool => ! in_array($get('display_mode'), ['single_video', 'selected_channels'], true)),
                    Toggle::make('show_description')
                        ->label(__('ui.admin_video_block_show_desc'))
                        ->default(true),
                    Toggle::make('show_date')
                        ->label(__('ui.admin_video_block_show_date'))
                        ->default(true)
                        ->visible(static fn (Get $get): bool => $get('display_mode') !== 'selected_channels'),
                    Toggle::make('show_view_all')
                        ->label(__('ui.admin_video_block_show_view_all'))
                        ->default(true),
                ]),
        ];
    }
}
