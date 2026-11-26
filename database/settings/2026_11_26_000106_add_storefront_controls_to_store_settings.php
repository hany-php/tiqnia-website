<?php

declare(strict_types=1);

use App\Settings\StoreSettings;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('store.enable_cart', true);
        $this->migrator->add('store.enable_whatsapp_inquiry', true);
        $this->migrator->add('store.show_hero_banner', true);
        $this->migrator->add('store.hero_badge', [
            'ar' => 'متجر تقنية الرسمي · طهطا — سوهاج',
            'en' => 'Official Tiqnia Store · Tahta, Sohag',
        ]);
        $this->migrator->add('store.hero_title', [
            'ar' => 'المتجر',
            'en' => 'Store',
        ]);
        $this->migrator->add('store.hero_subtitle', [
            'ar' => 'كاميرات مراقبة وأجهزة كمبيوتر ولابتوب وإكسسوارات أصلية من محل تقنية في طهطا.',
            'en' => 'Original CCTV cameras, computers, laptops, and accessories from Tiqnia in Tahta.',
        ]);
        $this->migrator->add('store.show_hero_search', true);
        $this->migrator->add('store.show_trust_badges', true);
        $this->migrator->add('store.trust_badges', StoreSettings::defaultTrustBadges());
        $this->migrator->add('store.show_category_strip', true);
        $this->migrator->add('store.hide_empty_categories', true);
        $this->migrator->add('store.show_filters_sidebar', true);
        $this->migrator->add('store.sidebar_position', 'start');
        $this->migrator->add('store.filter_blocks', StoreSettings::defaultFilterBlocks());
        $this->migrator->add('store.price_presets', StoreSettings::defaultPricePresets());
        $this->migrator->add('store.products_per_page', 24);
        $this->migrator->add('store.desktop_columns', 3);
        $this->migrator->add('store.default_sort', 'default');
        $this->migrator->add('store.card_style', 'elevated');
        $this->migrator->add('store.placeholder_style', 'illustrated');
        $this->migrator->add('store.show_card_brand_badge', true);
        $this->migrator->add('store.show_card_sku', true);
        $this->migrator->add('store.show_card_stock_badge', true);
        $this->migrator->add('store.show_related_products', true);
    }
};
