<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class StoreSettings extends Settings
{
    /** Tahta delivery fee in piasters. */
    public int $tahta_delivery_fee = 0;

    /** Stock at or below this quantity counts as "low stock" in the panel. */
    public int $low_stock_threshold = 3;

    /** Default uppercase prefix prepended to auto-generated promo coupon codes. */
    public string $coupon_code_prefix = 'TQ-';

    /** Editable shipping carrier names offered in the "Record shipment" admin action. */
    /** @var list<string> */
    public array $shipping_carriers = ['Bosta', 'Aramex', 'Egypt Post', 'Tiqnia Courier'];

    /** Phase 15: Returns window (Egypt Consumer Protection Law default: 14 days). */
    public int $return_window_days = 14;

    /** Phase 15: Customer email notifications on order status changes. */
    public bool $status_emails_enabled = true;

    /** Phase 15: Automated post-delivery review request emails. */
    public bool $review_request_enabled = true;

    public int $review_request_days = 3;

    /** Master toggles for storefront purchasing & inquiry modes. */
    public bool $enable_cart = true;

    public bool $enable_whatsapp_inquiry = true;

    /** Phase 10: Optional customer accounts (guest checkout stays enabled by default). */
    public bool $enable_customer_accounts = true;

    public bool $allow_guest_checkout = true;

    /** Hero banner & category discovery controls. */
    public bool $show_hero_banner = true;

    /** @phpstan-var array<string, string> */
    public array $hero_badge = [
        'ar' => 'متجر تقنية الرسمي · طهطا — سوهاج',
        'en' => 'Official Tiqnia Store · Tahta, Sohag',
    ];

    /** @phpstan-var array<string, string> */
    public array $hero_title = [
        'ar' => 'المتجر',
        'en' => 'Store',
    ];

    /** @phpstan-var array<string, string> */
    public array $hero_subtitle = [
        'ar' => 'كاميرات مراقبة وأجهزة كمبيوتر ولابتوب وإكسسوارات أصلية من محل تقنية في طهطا.',
        'en' => 'Original CCTV cameras, computers, laptops, and accessories from Tiqnia in Tahta.',
    ];

    public bool $show_hero_search = true;

    public bool $show_trust_badges = true;

    /** @phpstan-var array<int|string, array<string, mixed>> */
    public array $trust_badges = [];

    public bool $show_category_strip = true;

    public bool $hide_empty_categories = true;

    /** Filter sidebar & customizable/reorderable filter blocks. */
    public bool $show_filters_sidebar = true;

    /** 'start' | 'end' (logical inline side respecting RTL/LTR). */
    public string $sidebar_position = 'start';

    /** @phpstan-var array<int|string, array<string, mixed>> */
    public array $filter_blocks = [];

    /** @phpstan-var array<int|string, array<string, mixed>> */
    public array $price_presets = [];

    /** Product grid, sorting, and card presentation controls. */
    public int $products_per_page = 24;

    /** 2 | 3 | 4 columns on desktop. */
    public int $desktop_columns = 3;

    /** 'default' | 'price_asc' | 'price_desc' | 'newest' | 'name_asc' */
    public string $default_sort = 'default';

    /** 'elevated' | 'bordered' | 'compact' */
    public string $card_style = 'elevated';

    /** 'illustrated' | 'minimal_icon' */
    public string $placeholder_style = 'illustrated';

    public bool $show_card_brand_badge = true;

    public bool $show_card_sku = true;

    public bool $show_card_stock_badge = true;

    public bool $show_related_products = true;

    public static function group(): string
    {
        return 'store';
    }

    /**
     * @param  array<string, string>  $values
     */
    public function localizedValue(array $values, string $locale, string $fallback = ''): string
    {
        $primary = trim((string) ($values[$locale] ?? ''));
        if ($primary !== '') {
            return $primary;
        }

        $ar = trim((string) ($values['ar'] ?? ''));
        if ($ar !== '') {
            return $ar;
        }

        $en = trim((string) ($values['en'] ?? ''));

        return $en !== '' ? $en : $fallback;
    }

    /**
     * Default filter block order & visibility used when none are configured.
     *
     * @return list<array{type: string, enabled: bool, default_open: bool, title_ar: ?string, title_en: ?string}>
     */
    public static function defaultFilterBlocks(): array
    {
        return [
            ['type' => 'model', 'enabled' => true, 'default_open' => true, 'title_ar' => null, 'title_en' => null],
            ['type' => 'brand', 'enabled' => true, 'default_open' => true, 'title_ar' => null, 'title_en' => null],
            ['type' => 'category', 'enabled' => true, 'default_open' => true, 'title_ar' => null, 'title_en' => null],
            ['type' => 'price', 'enabled' => true, 'default_open' => true, 'title_ar' => null, 'title_en' => null],
            ['type' => 'availability', 'enabled' => true, 'default_open' => true, 'title_ar' => null, 'title_en' => null],
        ];
    }

    /**
     * @return list<array{icon: string, label_ar: string, label_en: string}>
     */
    public static function defaultTrustBadges(): array
    {
        return [
            ['icon' => 'payments', 'label_ar' => 'الدفع كاش عند الاستلام', 'label_en' => 'Cash on delivery'],
            ['icon' => 'local_shipping', 'label_ar' => 'استلام من المحل أو توصيل طهطا', 'label_en' => 'Shop pickup or Tahta delivery'],
            ['icon' => 'verified', 'label_ar' => 'دعم فني وضمان محلي', 'label_en' => 'Local warranty & support'],
            ['icon' => 'support_agent', 'label_ar' => 'استشارة وطلب فوري عبر واتساب', 'label_en' => 'Instant WhatsApp assistance'],
        ];
    }

    /**
     * @return list<array{label_ar: string, label_en: string, min_egp: ?int, max_egp: ?int}>
     */
    public static function defaultPricePresets(): array
    {
        return [
            ['label_ar' => 'أقل من 250 ج.م', 'label_en' => 'Under 250 EGP', 'min_egp' => null, 'max_egp' => 250],
            ['label_ar' => '250 – 1,000 ج.م', 'label_en' => '250 – 1,000 EGP', 'min_egp' => 250, 'max_egp' => 1000],
            ['label_ar' => '1,000 – 5,000 ج.م', 'label_en' => '1,000 – 5,000 EGP', 'min_egp' => 1000, 'max_egp' => 5000],
            ['label_ar' => 'أكثر من 5,000 ج.م', 'label_en' => 'Over 5,000 EGP', 'min_egp' => 5000, 'max_egp' => null],
        ];
    }

    /**
     * Returns validated, sanitized filter blocks for rendering in the storefront.
     *
     * @return list<array{type: string, enabled: bool, default_open: bool, title_ar: ?string, title_en: ?string}>
     */
    public function activeFilterBlocks(): array
    {
        $allowed = ['model', 'brand', 'category', 'price', 'availability'];
        $raw = $this->filter_blocks !== [] ? $this->filter_blocks : self::defaultFilterBlocks();
        $result = [];

        foreach ($raw as $block) {
            $type = is_string($block['type'] ?? null) ? $block['type'] : '';
            if (! in_array($type, $allowed, true) || ! (bool) ($block['enabled'] ?? true)) {
                continue;
            }

            $titleAr = is_string($block['title_ar'] ?? null) && trim($block['title_ar']) !== '' ? trim($block['title_ar']) : null;
            $titleEn = is_string($block['title_en'] ?? null) && trim($block['title_en']) !== '' ? trim($block['title_en']) : null;

            $result[] = [
                'type' => $type,
                'enabled' => true,
                'default_open' => (bool) ($block['default_open'] ?? true),
                'title_ar' => $titleAr,
                'title_en' => $titleEn,
            ];
        }

        return $result;
    }

    public function resolvedPerPage(): int
    {
        return in_array($this->products_per_page, [12, 24, 36, 48], true) ? $this->products_per_page : 24;
    }

    public function resolvedDesktopColumns(): int
    {
        return in_array($this->desktop_columns, [2, 3, 4], true) ? $this->desktop_columns : 3;
    }

    public function resolvedDefaultSort(): string
    {
        return in_array($this->default_sort, ['default', 'price_asc', 'price_desc', 'newest', 'name_asc'], true)
            ? $this->default_sort
            : 'default';
    }

    public function resolvedCardStyle(): string
    {
        return in_array($this->card_style, ['elevated', 'bordered', 'compact'], true)
            ? $this->card_style
            : 'elevated';
    }

    public function resolvedPlaceholderStyle(): string
    {
        return in_array($this->placeholder_style, ['illustrated', 'minimal_icon'], true)
            ? $this->placeholder_style
            : 'illustrated';
    }

    public function resolvedCouponPrefix(): string
    {
        $clean = mb_strtoupper(trim($this->coupon_code_prefix));
        $sanitized = preg_replace('/[^A-Z0-9_-]/', '', $clean) ?? '';

        return mb_substr($sanitized, 0, 12);
    }
}
