<?php

declare(strict_types=1);

namespace App\Enums;

enum PageBlockType: string
{
    case Hero = 'hero';
    case AboutSplit = 'about_split';
    case ServicesGrid = 'services_grid';
    case FeaturesGrid = 'features_grid';
    case ProcessSteps = 'process_steps';
    case StatsBand = 'stats_band';
    case FeaturedPortfolio = 'featured_portfolio';
    case Testimonials = 'testimonials';
    case FaqAccordion = 'faq_accordion';
    case CtaBanner = 'cta_banner';
    case MediaGallery = 'media_gallery';
    case MapContact = 'map_contact';
    case StoreProducts = 'store_products';
    case ProductBundles = 'product_bundles';
    case WarrantyLookup = 'warranty_lookup';
    case OrderTracking = 'order_tracking';
    case YoutubeVideos = 'youtube_videos';
    case BlogPosts = 'blog_posts';
    case CustomBlock = 'custom_block';
    case FlexibleSection = 'flexible_section';

    public function label(): string
    {
        return match ($this) {
            self::Hero => __('ui.block_hero'),
            self::AboutSplit => __('ui.block_about_split'),
            self::ServicesGrid => __('ui.block_services_grid'),
            self::FeaturesGrid => __('ui.block_features_grid'),
            self::ProcessSteps => __('ui.block_process_steps'),
            self::StatsBand => __('ui.block_stats_band'),
            self::FeaturedPortfolio => __('ui.block_featured_portfolio'),
            self::Testimonials => __('ui.block_testimonials'),
            self::FaqAccordion => __('ui.block_faq_accordion'),
            self::CtaBanner => __('ui.block_cta_banner'),
            self::MediaGallery => __('ui.block_media_gallery'),
            self::MapContact => __('ui.block_map_contact'),
            self::StoreProducts => __('ui.block_store_products'),
            self::ProductBundles => __('ui.block_product_bundles'),
            self::WarrantyLookup => __('ui.block_warranty_lookup'),
            self::OrderTracking => __('ui.block_order_tracking'),
            self::YoutubeVideos => __('ui.block_youtube_videos'),
            self::BlogPosts => __('ui.block_blog_posts'),
            self::CustomBlock => __('ui.block_custom_block'),
            self::FlexibleSection => __('ui.block_flexible_section'),
        };
    }

    public function viewName(): string
    {
        return 'blocks.'.$this->value;
    }
}
