<?php

declare(strict_types=1);

namespace App\Filament\Blocks;

use App\Enums\BlockBackground;
use App\Enums\PageBlockType;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;

final class PageBuilderBlocks
{
    /**
     * @return list<Block>
     */
    public static function all(): array
    {
        return [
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
    private static function iconOptions(): array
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
            ->label(PageBlockType::Hero->label())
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
            ->label(PageBlockType::AboutSplit->label())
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
            ->label(PageBlockType::ServicesGrid->label())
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
                                'all' => 'All Services',
                                'selected_ids' => 'Custom / Selected Items',
                            ])
                            ->default('all')
                            ->required(),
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
            ->label(PageBlockType::FeaturesGrid->label())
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
            ->label(PageBlockType::ProcessSteps->label())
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
            ->label(PageBlockType::StatsBand->label())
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
            ->label(PageBlockType::FeaturedPortfolio->label())
            ->schema([
                ...self::commonControls('portfolio'),
                Grid::make(2)
                    ->schema([
                        TextInput::make('heading')
                            ->label(__('ui.admin_block_heading'))
                            ->required()
                            ->maxLength(160),
                        TextInput::make('limit')
                            ->label(__('ui.admin_items_limit'))
                            ->numeric()
                            ->integer()
                            ->default(6)
                            ->minValue(1)
                            ->maxValue(12),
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
            ->label(PageBlockType::Testimonials->label())
            ->schema([
                ...self::commonControls('testimonials'),
                Grid::make(2)
                    ->schema([
                        TextInput::make('heading')
                            ->label(__('ui.admin_block_heading'))
                            ->required()
                            ->maxLength(160),
                        TextInput::make('limit')
                            ->label(__('ui.admin_items_limit'))
                            ->numeric()
                            ->integer()
                            ->default(6),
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
            ->label(PageBlockType::FaqAccordion->label())
            ->schema([
                ...self::commonControls('faq'),
                Grid::make(2)
                    ->schema([
                        TextInput::make('heading')
                            ->label(__('ui.admin_block_heading'))
                            ->required()
                            ->maxLength(160),
                        TextInput::make('limit')
                            ->label(__('ui.admin_items_limit'))
                            ->numeric()
                            ->integer()
                            ->default(10),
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
            ->label(PageBlockType::CtaBanner->label())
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
            ->label(PageBlockType::MediaGallery->label())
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
            ->label(PageBlockType::MapContact->label())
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
}
