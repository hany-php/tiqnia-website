<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Product;
use App\Models\ProductCategory;

/**
 * Resolves expressive category-aware placeholder artwork and Material icon metadata
 * for products and categories that do not yet have uploaded imagery.
 *
 * Priority chain for placeholder artwork:
 *   1. Product's manually chosen placeholder_icon (admin allowlist)
 *   2. Category's manually chosen placeholder_icon (admin allowlist)
 *   3. Automatic category-slug and Arabic/English keyword detection
 *   4. Generic Tiqnia tech-product illustration fallback
 */
final class ProductPlaceholderResolver
{
    /**
     * Exact category-slug mappings to visual archetypes.
     *
     * @var array<string, string>
     */
    private const CATEGORY_SLUG_MAP = [
        'cctv-cameras' => 'cctv',
        'cameras' => 'cctv',
        'security-cameras' => 'cctv',
        'dvr' => 'dvr',
        'nvr' => 'dvr',
        'xvr' => 'dvr',
        'laptops' => 'laptop',
        'laptop' => 'laptop',
        'desktop-pcs' => 'desktop',
        'desktops' => 'desktop',
        'computers' => 'desktop',
        'monitors' => 'monitor',
        'screens' => 'monitor',
        'mice-keyboards' => 'peripherals',
        'keyboards' => 'peripherals',
        'mice' => 'peripherals',
        'desktop-hard-disks' => 'storage',
        'hard-disks' => 'storage',
        'storage' => 'storage',
        'ssd' => 'storage',
        'flash-drives' => 'usb_flash',
        'memory-cards' => 'memory_card',
        'ram-desktop' => 'ram',
        'ram' => 'ram',
        'kashyr' => 'pos',
        'pos' => 'pos',
        'cashier' => 'pos',
        'networking' => 'network',
        'routers' => 'network',
        'printers' => 'pos',
        'fire-alarm' => 'cctv',
        'computer-accessories' => 'accessories',
    ];

    /**
     * Metadata per visual archetype: Material icon key, brand tint tone, and bilingual admin labels.
     *
     * @var array<string, array{icon: string, tone: string, ar: string, en: string}>
     */
    private const ARCHETYPES = [
        'cctv' => ['icon' => 'videocam', 'tone' => 'primary', 'ar' => 'كاميرات مراقبة (CCTV)', 'en' => 'CCTV Security Camera'],
        'dvr' => ['icon' => 'hard_drive', 'tone' => 'primary', 'ar' => 'أجهزة تسجيل DVR / XVR', 'en' => 'DVR / XVR Recorder'],
        'laptop' => ['icon' => 'laptop', 'tone' => 'secondary', 'ar' => 'لابتوب (Laptop)', 'en' => 'Laptop'],
        'desktop' => ['icon' => 'computer', 'tone' => 'primary', 'ar' => 'كمبيوتر مكتبي (Desktop PC)', 'en' => 'Desktop PC'],
        'monitor' => ['icon' => 'monitor', 'tone' => 'secondary', 'ar' => 'شاشات عرض (Monitor)', 'en' => 'Monitor / Display'],
        'peripherals' => ['icon' => 'keyboard', 'tone' => 'secondary', 'ar' => 'فأرة ولوحة مفاتيح', 'en' => 'Keyboard & Mouse'],
        'storage' => ['icon' => 'hard_drive', 'tone' => 'primary', 'ar' => 'هاردات و SSD', 'en' => 'Hard Disk / SSD'],
        'usb_flash' => ['icon' => 'usb', 'tone' => 'accent', 'ar' => 'فلاشات USB', 'en' => 'USB Flash Drive'],
        'memory_card' => ['icon' => 'sd_card', 'tone' => 'accent', 'ar' => 'كروت ميموري (SD Card)', 'en' => 'Memory / SD Card'],
        'ram' => ['icon' => 'memory', 'tone' => 'primary', 'ar' => 'رامات (RAM)', 'en' => 'RAM Memory'],
        'pos' => ['icon' => 'point_of_sale', 'tone' => 'accent', 'ar' => 'أجهزة كاشير وباركود (POS)', 'en' => 'POS / Cashier Hardware'],
        'audio' => ['icon' => 'headphones', 'tone' => 'accent', 'ar' => 'سماعات وصوتيات', 'en' => 'Headphones & Audio'],
        'gaming' => ['icon' => 'sports_esports', 'tone' => 'accent', 'ar' => 'ألعاب وجيمنج (Gaming)', 'en' => 'Gaming & Controllers'],
        'network' => ['icon' => 'router', 'tone' => 'secondary', 'ar' => 'شبكات وواي فاي وراوتر', 'en' => 'Networking & Wi-Fi'],
        'cable_power' => ['icon' => 'cable', 'tone' => 'secondary', 'ar' => 'كابلات وشواحن وطاقة', 'en' => 'Cables, Chargers & Power'],
        'accessories' => ['icon' => 'devices', 'tone' => 'secondary', 'ar' => 'إكسسوارات كمبيوتر منوعة', 'en' => 'Computer Accessories'],
        'printer' => ['icon' => 'print', 'tone' => 'primary', 'ar' => 'طابعات وماكينات تصوير', 'en' => 'Printers & Scanners'],
        'scanner' => ['icon' => 'qr_code_scanner', 'tone' => 'primary', 'ar' => 'قارئات باركود و QR', 'en' => 'Barcode & QR Scanners'],
        'smartphone' => ['icon' => 'smartphone', 'tone' => 'secondary', 'ar' => 'هواتف وإكسسوارات موبايل', 'en' => 'Smartphones & Mobile'],
        'tablet' => ['icon' => 'tablet', 'tone' => 'secondary', 'ar' => 'تابلت وأجهزة لوحية', 'en' => 'Tablets'],
        'smartwatch' => ['icon' => 'watch', 'tone' => 'accent', 'ar' => 'ساعات ذكية', 'en' => 'Smartwatches'],
        'speaker' => ['icon' => 'speaker', 'tone' => 'accent', 'ar' => 'سبيكر ومكبرات صوت', 'en' => 'Speakers & Sound'],
        'microphone' => ['icon' => 'mic', 'tone' => 'accent', 'ar' => 'ميكروفونات وبث', 'en' => 'Microphones'],
        'ups_battery' => ['icon' => 'battery_charging_full', 'tone' => 'primary', 'ar' => 'بطاريات و UPS وطاقة احتياطية', 'en' => 'UPS & Batteries'],
        'power_strip' => ['icon' => 'power', 'tone' => 'secondary', 'ar' => 'مشتركات ومحولات كهرباء', 'en' => 'Power Strips & Adapters'],
        'fire_alarm' => ['icon' => 'local_fire_department', 'tone' => 'accent', 'ar' => 'أنظمة إنذار حريق', 'en' => 'Fire Alarm Systems'],
        'security_system' => ['icon' => 'security', 'tone' => 'primary', 'ar' => 'أنظمة أمان وحماية', 'en' => 'Security Systems'],
        'sensor' => ['icon' => 'sensors', 'tone' => 'accent', 'ar' => 'حساسات وكواشف حركة', 'en' => 'Sensors & Detectors'],
        'smart_lock' => ['icon' => 'lock', 'tone' => 'primary', 'ar' => 'أقفال ذكية وأكسس كنترول', 'en' => 'Smart Locks & Access Control'],
        'switch_hub' => ['icon' => 'hub', 'tone' => 'secondary', 'ar' => 'سويتشات وموزعات USB/شبكة', 'en' => 'Switches & Hubs'],
        'wifi' => ['icon' => 'wifi', 'tone' => 'secondary', 'ar' => 'مقويات وأجهزة Wi-Fi', 'en' => 'Wi-Fi Devices'],
        'bluetooth' => ['icon' => 'bluetooth', 'tone' => 'secondary', 'ar' => 'أجهزة بلوتوث', 'en' => 'Bluetooth Devices'],
        'smart_tv' => ['icon' => 'tv', 'tone' => 'primary', 'ar' => 'شاشات سمارت وتلفزيون', 'en' => 'Smart TVs & Screens'],
        'photo_camera' => ['icon' => 'photo_camera', 'tone' => 'primary', 'ar' => 'كاميرات تصوير ويب وفوتو', 'en' => 'Webcams & Photo Cameras'],
        'tools' => ['icon' => 'build', 'tone' => 'secondary', 'ar' => 'أدوات صيانة وتركيب', 'en' => 'Maintenance & Tools'],
        'bundle' => ['icon' => 'shopping_bag', 'tone' => 'accent', 'ar' => 'باقات وعروض مجمعة', 'en' => 'Bundles & Packages'],
        'generic' => ['icon' => 'inventory_2', 'tone' => 'primary', 'ar' => 'منتج تقني عام (افتراضي)', 'en' => 'General Tech Product'],
    ];

    /**
     * Returns all allowlisted visual archetype keys.
     *
     * @return list<string>
     */
    public static function archetypeKeys(): array
    {
        return array_keys(self::ARCHETYPES);
    }

    public static function isValidArchetype(?string $key): bool
    {
        if ($key === null || trim($key) === '') {
            return false;
        }

        $normalized = strtolower(trim($key));

        return array_key_exists($normalized, self::ARCHETYPES)
            || MaterialSymbolCatalog::exists($normalized);
    }

    public static function sanitizeArchetype(?string $key): ?string
    {
        if ($key === null) {
            return null;
        }

        $normalized = strtolower(trim($key));

        if (array_key_exists($normalized, self::ARCHETYPES)) {
            return $normalized;
        }

        return MaterialSymbolCatalog::sanitize($normalized);
    }

    /**
     * Returns localized options for Filament Select pickers (Material icon + illustration archetype).
     *
     * @return array<string, string>
     */
    public static function options(?string $locale = null): array
    {
        $resolvedLocale = $locale ?? app()->getLocale();
        $options = [];

        foreach (self::ARCHETYPES as $key => $meta) {
            $label = $resolvedLocale === 'en' ? $meta['en'] : $meta['ar'];
            $options[$key] = $label.' ('.$meta['icon'].')';
        }

        return $options;
    }

    /**
     * Returns rich HTML options (with live Material Symbol preview) for the 37 curated archetypes.
     *
     * @return array<string, string>
     */
    public static function richOptions(?string $locale = null): array
    {
        $resolvedLocale = $locale ?? app()->getLocale();
        $options = [];

        foreach (self::ARCHETYPES as $key => $meta) {
            $label = $resolvedLocale === 'en' ? $meta['en'] : $meta['ar'];
            $options[$key] = MaterialSymbolCatalog::renderOptionHtml($meta['icon'], $label);
        }

        return $options;
    }

    /**
     * Searches both the 37 curated archetypes (Arabic & English) and all ~3,945 official
     * Google Material Symbols Outlined icons for live Filament searchable Select pickers.
     *
     * @return array<string, string>
     */
    public static function searchRichOptions(string $search, ?string $locale = null, int $limit = 50): array
    {
        $needle = mb_strtolower(trim($search));
        $resolvedLocale = $locale ?? app()->getLocale();

        if ($needle === '') {
            return self::richOptions($resolvedLocale);
        }

        $options = [];

        foreach (self::ARCHETYPES as $key => $meta) {
            $haystack = mb_strtolower($key.' '.$meta['icon'].' '.$meta['ar'].' '.$meta['en']);
            if (str_contains($haystack, $needle)) {
                $label = $resolvedLocale === 'en' ? $meta['en'] : $meta['ar'];
                $options[$key] = MaterialSymbolCatalog::renderOptionHtml($meta['icon'], $label);
            }
        }

        $remaining = max(0, $limit - count($options));
        if ($remaining > 0) {
            foreach (MaterialSymbolCatalog::searchSymbolOptions($needle, $remaining + 10) as $symbol => $html) {
                if (array_key_exists($symbol, $options)) {
                    continue;
                }

                $options[$symbol] = $html;
                if (count($options) >= $limit) {
                    break;
                }
            }
        }

        return $options;
    }

    public static function richLabelFor(?string $key, ?string $locale = null): ?string
    {
        $sanitized = self::sanitizeArchetype($key);
        if ($sanitized === null) {
            return null;
        }

        $resolvedLocale = $locale ?? app()->getLocale();
        if (isset(self::ARCHETYPES[$sanitized])) {
            $meta = self::ARCHETYPES[$sanitized];
            $label = $resolvedLocale === 'en' ? $meta['en'] : $meta['ar'];

            return MaterialSymbolCatalog::renderOptionHtml($meta['icon'], $label);
        }

        return MaterialSymbolCatalog::labelHtmlForSymbol($sanitized, $resolvedLocale);
    }

    public static function labelFor(?string $key, ?string $locale = null): ?string
    {
        $sanitized = self::sanitizeArchetype($key);

        if ($sanitized === null) {
            return null;
        }

        $resolvedLocale = $locale ?? app()->getLocale();

        if (isset(self::ARCHETYPES[$sanitized])) {
            return $resolvedLocale === 'en'
                ? self::ARCHETYPES[$sanitized]['en']
                : self::ARCHETYPES[$sanitized]['ar'];
        }

        return MaterialSymbolCatalog::humanize($sanitized);
    }

    /**
     * Resolves placeholder artwork metadata for a product model, honoring manual
     * product/category Material archetype overrides before falling back to auto-detection.
     *
     * @return array{archetype: string, icon: string, tone: string}
     */
    public function forProduct(Product $product): array
    {
        $manualProduct = self::sanitizeArchetype($product->placeholder_icon);
        if ($manualProduct !== null) {
            return $this->resolveManualMeta($manualProduct);
        }

        $manualCategory = self::sanitizeArchetype($product->category?->placeholder_icon);
        if ($manualCategory !== null) {
            return $this->resolveManualMeta($manualCategory);
        }

        $categorySlug = (string) ($product->category->slug ?? '');
        $categoryText = trim(
            (string) ($product->category?->getTranslation('name', 'ar', false) ?? '').' '.
            (string) ($product->category?->getTranslation('name', 'en', false) ?? '')
        );
        $productText = trim(
            (string) $product->getTranslation('name', 'ar', false).' '.
            (string) $product->getTranslation('name', 'en', false).' '.
            (string) ($product->barcode ?? '')
        );

        return $this->resolve($categorySlug, $categoryText, $productText);
    }

    /**
     * Resolves the Material icon name for a category pill/filter item.
     */
    public function iconForCategory(ProductCategory $category): string
    {
        $manual = self::sanitizeArchetype($category->placeholder_icon);
        if ($manual !== null) {
            return self::ARCHETYPES[$manual]['icon'] ?? $manual;
        }

        $categoryText = trim(
            (string) $category->getTranslation('name', 'ar', false).' '.
            (string) $category->getTranslation('name', 'en', false)
        );

        $resolved = $this->resolve($category->slug, $categoryText, '');

        return $resolved['icon'];
    }

    /**
     * @return array{archetype: string, icon: string, tone: string}
     */
    private function resolveManualMeta(string $key): array
    {
        if (isset(self::ARCHETYPES[$key])) {
            return $this->archetypeMeta($key);
        }

        return [
            'archetype' => 'symbol',
            'icon' => $key,
            'tone' => 'primary',
        ];
    }

    /**
     * Resolves archetype metadata from raw category slug, category label, and product text.
     *
     * @return array{archetype: string, icon: string, tone: string}
     */
    public function resolve(string $categorySlug, string $categoryText = '', string $productText = ''): array
    {
        $slug = strtolower(trim($categorySlug));
        $archetype = self::CATEGORY_SLUG_MAP[$slug] ?? null;

        // For broad "accessories" categories, refine the artwork using the product's own keywords.
        if ($archetype === 'accessories' && $productText !== '') {
            $refined = $this->matchAccessorySubtype($productText);
            if ($refined !== null) {
                $archetype = $refined;
            }
        }

        if ($archetype === null) {
            $archetype = $this->matchByKeywords($categoryText.' '.$slug);
        }

        if ($archetype === null && $productText !== '') {
            $archetype = $this->matchByKeywords($productText) ?? $this->matchAccessorySubtype($productText);
        }

        return $this->archetypeMeta($archetype ?? 'generic');
    }

    /**
     * @return array{archetype: string, icon: string, tone: string}
     */
    private function archetypeMeta(string $archetype): array
    {
        $final = array_key_exists($archetype, self::ARCHETYPES) ? $archetype : 'generic';
        $meta = self::ARCHETYPES[$final];

        return [
            'archetype' => $final,
            'icon' => $meta['icon'],
            'tone' => $meta['tone'],
        ];
    }

    private function matchByKeywords(string $haystack): ?string
    {
        $text = mb_strtolower($haystack);

        $rules = [
            'cctv' => ['كاميرا', 'كاميرة', 'مراقبة', 'cctv', 'camera', 'bullet', 'dome', 'hikvision', 'dahua', 'uniarch', 'hilook'],
            'dvr' => ['دفي ار', 'دي في ار', 'مسجل', 'dvr', 'xvr', 'nvr'],
            'laptop' => ['لابتوب', 'الابتوب', 'لاب توب', 'laptop', 'notebook'],
            'desktop' => ['مكتبي', 'كمبيوتر', 'كيسة', 'desktop', 'workstation', 'pc '],
            'monitor' => ['شاشات', 'شاشة', 'monitor', 'display'],
            'peripherals' => ['فارة', 'فأرة', 'ماوس', 'لوحة مفاتيح', 'كيبورد', 'mouse', 'keyboard'],
            'storage' => ['هارد', 'ssd', 'hdd', 'nvme', 'قرص'],
            'usb_flash' => ['فلاش', 'flash', 'thumb drive'],
            'memory_card' => ['مموري', 'ميموري', 'كارت', 'sdc', 'microsd', 'memory card'],
            'ram' => ['رام', 'ddr3', 'ddr4', 'ddr5', ' ram', 'ram '],
            'pos' => ['كاشير', 'باركود', 'درج نقدية', 'طابعة كاشير', 'pos', 'cashier', 'receipt'],
            'network' => ['راوتر', 'سويتش', 'شبكة', 'شبكات', 'router', 'switch', 'wifi', 'wi-fi', 'wireless'],
            'accessories' => ['اكسسوار', 'إكسسوار', 'اكسسور', 'accessories'],
        ];

        foreach ($rules as $archetype => $keywords) {
            foreach ($keywords as $keyword) {
                if (str_contains($text, $keyword)) {
                    return $archetype;
                }
            }
        }

        return null;
    }

    private function matchAccessorySubtype(string $productText): ?string
    {
        $text = mb_strtolower($productText);

        $subtypes = [
            'gaming' => ['gamepad', 'gaming', 'gam point', 'pad ', 'razer', 'هزاز', 'زوجي'],
            'audio' => ['headphone', 'speaker', 'mic ', 'سماعة', 'مايك', 'sp ', 'sub '],
            'network' => ['wifi', 'wi-fi', 'wireless', 'bluetooth', 'antenna', 'rg45', 'rj45', 'انترنت', 'بلوتوث', 'واي فاي', 'رسيفر'],
            'cable_power' => ['cable', 'hdmi', 'vga', 'charger', 'power', 'battery', 'convert', 'spliter', 'splitter', 'hub', 'مشترك', 'كابل', 'شاحن', 'بطارية', 'سلك', 'dc '],
        ];

        foreach ($subtypes as $archetype => $keywords) {
            foreach ($keywords as $keyword) {
                if (str_contains($text, $keyword)) {
                    return $archetype;
                }
            }
        }

        return null;
    }
}
