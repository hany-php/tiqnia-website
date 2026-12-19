<?php

declare(strict_types=1);

namespace App\Services\StoreImport;

use App\Models\ProductCategory;

/**
 * Normalizes Arabic/English POS category labels and resolves shorthand aliases
 * against existing database categories to prevent duplicate categories on import.
 */
final class InventoryCategoryMatcher
{
    /**
     * Canonical POS alias groups so common Arabic shorthand/typos (e.g. "دفي ار", "الابتوب")
     * resolve to the existing database category instead of creating duplicate categories.
     *
     * @var array<string, list<string>>
     */
    private const CATEGORY_ALIAS_GROUPS = [
        'dvr' => [
            'dvr', 'xvr', 'nvr', 'dvr-nvr', 'dvr-xvr', 'dvr/xvr',
            'دفي ار', 'دي في ار', 'دفيار', 'ديفيار', 'دفر',
            'اجهزه تسجيل', 'اجهزه تسجيل dvr', 'اجهزه تسجيل dvr/xvr', 'اجهزه تسجيل dvr / xvr',
            'اجهزه تسجيل dvr/nvr', 'اجهزه تسجيل كاميرات', 'جهاز تسجيل',
        ],
        'laptops' => [
            'laptop', 'laptops', 'notebook',
            'لابتوب', 'لاب توب', 'الابتوب', 'اللابتوب', 'اللاب توب', 'لابتوبات', 'كمبيوتر محمول',
        ],
        'cctv' => [
            'cctv', 'cameras', 'cctv-cameras', 'security-cameras',
            'كاميرات', 'كاميرات مراقبه', 'كاميرات مراقبه cctv', 'كاميرا مراقبه',
        ],
        'desktops' => [
            'desktop', 'desktops', 'desktop-pcs', 'computers', 'pc',
            'كمبيوتر مكتبي', 'اجهزه كمبيوتر', 'كمبيوتر',
        ],
        'monitors' => [
            'monitor', 'monitors', 'screens',
            'شاشات', 'شاشات عرض', 'شاشات كمبيوتر', 'شاشه',
        ],
        'peripherals' => [
            'mice-keyboards', 'keyboards', 'mice', 'peripherals',
            'ماوس وكيبورد', 'فاره ولوحه مفاتيح', 'كيبورد وماوس',
        ],
        'storage' => [
            'hard-disks', 'desktop-hard-disks', 'storage', 'hdd', 'ssd',
            'هاردات', 'هارد ديسك', 'هاردات كمبيوتر', 'هاردات مكتبي', 'هارد',
        ],
        'flash_drives' => [
            'flash-drives', 'flash', 'usb',
            'فلاشات', 'فلاش ميموري', 'فلاشات usb', 'فلاشه',
        ],
        'memory_cards' => [
            'memory-cards', 'sd-cards', 'memory',
            'كروت ميموري', 'كارت ميموري', 'كروت ذاكره', 'ميموري',
        ],
        'ram' => [
            'ram', 'ram-desktop', 'desktop-ram',
            'رامات', 'رامات كمبيوتر', 'رامات مكتبي', 'رام',
        ],
        'pos' => [
            'kashyr', 'cashier', 'pos',
            'كاشير', 'انظمه كاشير', 'اجهزه كاشير', 'نقاط بيع',
        ],
        'accessories' => [
            'computer-accessories', 'accessories',
            'اكسسوارات كمبيوتر منوعه', 'اكسسوارات كمبيوتر', 'اكسسوارات',
        ],
    ];

    public static function normalizeCategoryKey(string $value): string
    {
        $clean = mb_strtolower(trim($value));
        if ($clean === '') {
            return '';
        }

        // Remove Arabic diacritics and tatweel.
        $clean = (string) preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u', '', $clean);
        // Normalize Alef variants, Teh Marbuta, and Alef Maksura.
        $clean = str_replace(
            ['أ', 'إ', 'آ', 'ٱ', 'ة', 'ى', 'ؤ', 'ئ'],
            ['ا', 'ا', 'ا', 'ا', 'ه', 'ي', 'و', 'ي'],
            $clean,
        );
        // Normalize common Arabic spelling variant (اكسسورات -> اكسسوارات).
        $clean = str_replace('اكسسورات', 'اكسسوارات', $clean);
        $clean = (string) preg_replace('/\s+/u', ' ', $clean);

        return trim($clean);
    }

    public static function resolveAliasGroup(string $value): ?string
    {
        $norm = self::normalizeCategoryKey($value);
        if ($norm === '') {
            return null;
        }

        $compact = str_replace([' ', '-', '_', '/'], '', $norm);

        foreach (self::CATEGORY_ALIAS_GROUPS as $groupKey => $aliases) {
            foreach ($aliases as $alias) {
                $normAlias = self::normalizeCategoryKey($alias);
                if ($norm === $normAlias || $compact === str_replace([' ', '-', '_', '/'], '', $normAlias)) {
                    return $groupKey;
                }
            }
        }

        // Substring heuristic for compound names like "أجهزة تسجيل DVR/XVR".
        if (str_contains($norm, 'dvr') || str_contains($norm, 'xvr') || str_contains($norm, 'nvr') || str_contains($norm, 'دفي ار') || str_contains($norm, 'دي في ار')) {
            return 'dvr';
        }

        if (str_contains($norm, 'لابتوب') || str_contains($norm, 'لاب توب') || str_contains($norm, 'الابتوب') || str_contains($norm, 'laptop')) {
            return 'laptops';
        }

        return null;
    }

    /**
     * @param  list<ProductCategory>  $categories
     * @return array<string, ProductCategory>
     */
    public static function buildCategoryLookup(array $categories): array
    {
        $lookup = [];

        foreach ($categories as $category) {
            $lookup['id:'.$category->id] = $category;

            $slug = strtolower(trim($category->slug));
            if ($slug !== '') {
                $lookup['slug:'.$slug] ??= $category;
                $slugGroup = self::resolveAliasGroup($slug);
                if ($slugGroup !== null) {
                    $lookup['alias:'.$slugGroup] ??= $category;
                }
            }

            foreach (['ar', 'en'] as $loc) {
                $name = trim((string) $category->getTranslation('name', $loc, false));
                if ($name === '') {
                    continue;
                }

                $lookup['exact:'.mb_strtolower($name)] ??= $category;
                $norm = self::normalizeCategoryKey($name);
                if ($norm !== '') {
                    $lookup['norm:'.$norm] ??= $category;
                }
                $group = self::resolveAliasGroup($name);
                if ($group !== null) {
                    $lookup['alias:'.$group] ??= $category;
                }
            }
        }

        return $lookup;
    }

    /**
     * @param  array<string, ProductCategory>  $lookup
     */
    public static function matchCategoryFromLookup(string $rawInput, array $lookup): ?ProductCategory
    {
        $trimmed = trim($rawInput);
        if ($trimmed === '') {
            return null;
        }

        if (ctype_digit($trimmed) && isset($lookup['id:'.(int) $trimmed])) {
            return $lookup['id:'.(int) $trimmed];
        }

        $lower = mb_strtolower($trimmed);
        if (isset($lookup['slug:'.$lower])) {
            return $lookup['slug:'.$lower];
        }

        if (isset($lookup['exact:'.$lower])) {
            return $lookup['exact:'.$lower];
        }

        $norm = self::normalizeCategoryKey($trimmed);
        if ($norm !== '' && isset($lookup['norm:'.$norm])) {
            return $lookup['norm:'.$norm];
        }

        $aliasGroup = self::resolveAliasGroup($trimmed);
        if ($aliasGroup !== null && isset($lookup['alias:'.$aliasGroup])) {
            return $lookup['alias:'.$aliasGroup];
        }

        return null;
    }
}
