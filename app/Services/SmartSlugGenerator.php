<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * Generates clean, SEO-friendly ASCII slugs (`^[a-z0-9-]+$`) from Arabic, English,
 * or mixed Arabic+English titles using a curated tech-store glossary + phonetic
 * transliteration fallback, with optional DB uniqueness suffixing (`-2`, `-3`, ...).
 */
final class SmartSlugGenerator
{
    /**
     * Multi-word and single-word Arabic -> English tech/store glossary.
     * Longer phrases MUST come before shorter words so phrase matches win first.
     *
     * @var array<string, string>
     */
    private const ARABIC_GLOSSARY = [
        'كاميرا مراقبة' => 'cctv camera',
        'كاميرات مراقبة' => 'cctv cameras',
        'انذار حريق' => 'fire alarm',
        'إنذار حريق' => 'fire alarm',
        'جهاز بصمة' => 'biometric attendance',
        'بصمة حضور' => 'attendance device',
        'جهاز تسجيل' => 'dvr recorder',
        'كارت ميموري' => 'memory card',
        'كارت ميمورى' => 'memory card',
        'باور سبلاي' => 'power supply',
        'واي فاي' => 'wifi',
        'كابل شبكة' => 'network cable',
        'سلك شبكة' => 'network cable',
        'قرص صلب' => 'hard disk',
        'هارد ديسك' => 'hard disk',
        'هارد خارجي' => 'external hdd',
        'هارد داخلي' => 'internal hdd',
        'فلاش ميموري' => 'flash drive',
        'فلاشة' => 'flash drive',
        'كاميرا' => 'camera',
        'كاميرات' => 'cameras',
        'مراقبة' => 'cctv',
        'شاشة' => 'monitor',
        'شاشات' => 'monitors',
        'لابتوب' => 'laptop',
        'لاب توب' => 'laptop',
        'كمبيوتر' => 'computer',
        'كيسة' => 'pc case',
        'كيبورد' => 'keyboard',
        'لوحة مفاتيح' => 'keyboard',
        'ماوس' => 'mouse',
        'فأرة' => 'mouse',
        'راوتر' => 'router',
        'سويتش' => 'switch',
        'اكسس بوينت' => 'access point',
        'أكسس بوينت' => 'access point',
        'كابل' => 'cable',
        'سلك' => 'cable',
        'محول' => 'adapter',
        'أدابتر' => 'adapter',
        'ادابتر' => 'adapter',
        'شاحن' => 'charger',
        'بطارية' => 'battery',
        'سماعة' => 'headset',
        'سماعات' => 'speakers',
        'ميكروفون' => 'microphone',
        'طابعة' => 'printer',
        'ماسح ضوئي' => 'scanner',
        'باركود' => 'barcode',
        'رامات' => 'ram',
        'رام' => 'ram',
        'معالج' => 'processor',
        'بروسيسور' => 'processor',
        'ماذربورد' => 'motherboard',
        'هارد' => 'hdd',
        'كارت' => 'card',
        'ميموري' => 'memory',
        'حامل' => 'mount',
        'صندوق' => 'box',
        'بوكس' => 'box',
        'علبة' => 'box',
        'جيجا' => 'gb',
        'تيرا' => 'tb',
        'ميجا' => 'mp',
        'وات' => 'w',
        'فولت' => 'v',
        'امبير' => 'a',
        'أمبير' => 'a',
        'متر' => 'm',
        'خارجية' => 'outdoor',
        'خارجي' => 'outdoor',
        'داخلية' => 'indoor',
        'داخلي' => 'indoor',
        'ليلية' => 'night vision',
        'ليلي' => 'night vision',
        'لاسلكي' => 'wireless',
        'لاسلكية' => 'wireless',
        'سلكي' => 'wired',
        'بلوتوث' => 'bluetooth',
        'ملون' => 'color',
        'ملونة' => 'color',
        'الوان' => 'color',
        'ألوان' => 'color',
        'صوت' => 'audio',
        'مايك' => 'mic',
        'اصلي' => 'original',
        'أصلي' => 'original',
        'جديد' => 'new',
        'استيراد' => 'imported',
        'معدن' => 'metal',
        'بلاستيك' => 'plastic',
        'متحركة' => 'ptz',
        'متحرك' => 'ptz',
        'دوارة' => 'ptz',
        'شبكة' => 'network',
        'انترنت' => 'internet',
        'إنترنت' => 'internet',
        'مكتب' => 'office',
        'مكتبي' => 'desktop',
        'العاب' => 'gaming',
        'ألعاب' => 'gaming',
        'جيمنج' => 'gaming',
        'سريع' => 'fast',
        'ذكي' => 'smart',
        'ذكية' => 'smart',
        'منزلي' => 'home',
        'منزلية' => 'home',
    ];

    /**
     * Fallback Arabic-letter -> Latin phonetic map for any word not in the glossary.
     *
     * @var array<string, string>
     */
    private const ARABIC_TRANSLITERATION = [
        'أ' => 'a', 'إ' => 'e', 'آ' => 'a', 'ا' => 'a', 'ى' => 'a',
        'ب' => 'b', 'ت' => 't', 'ث' => 'th', 'ج' => 'g', 'ح' => 'h',
        'خ' => 'kh', 'د' => 'd', 'ذ' => 'z', 'ر' => 'r', 'ز' => 'z',
        'س' => 's', 'ش' => 'sh', 'ص' => 's', 'ض' => 'd', 'ط' => 't',
        'ظ' => 'z', 'ع' => 'a', 'غ' => 'gh', 'ف' => 'f', 'ق' => 'q',
        'ك' => 'k', 'ل' => 'l', 'م' => 'm', 'ن' => 'n', 'ه' => 'h',
        'ة' => 'a', 'و' => 'w', 'ؤ' => 'o', 'ي' => 'y', 'ئ' => 'e',
        'ء' => '',
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
        '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
    ];

    /**
     * Generate a clean ASCII slug from an Arabic, English, or mixed title.
     */
    public static function generate(string $title, ?string $englishFallback = null, int $maxLength = 90): string
    {
        $source = trim((string) $englishFallback) !== '' ? trim((string) $englishFallback) : trim($title);

        if ($source === '') {
            return '';
        }

        // Strip Arabic diacritics (tashkeel) and tatweel
        $cleaned = preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u', '', $source) ?? $source;

        // Replace known Arabic tech/store phrases with clean English SEO words
        foreach (self::ARABIC_GLOSSARY as $arabic => $english) {
            if (str_contains($cleaned, $arabic)) {
                $cleaned = str_replace($arabic, ' '.$english.' ', $cleaned);
            }
        }

        // Transliterate any remaining Arabic characters & Eastern Arabic numerals
        $cleaned = strtr($cleaned, self::ARABIC_TRANSLITERATION);

        $slug = Str::slug($cleaned);
        $slug = preg_replace('/[^a-z0-9-]+/', '-', strtolower($slug)) ?? '';
        $slug = trim((string) (preg_replace('/-+/', '-', $slug) ?? ''), '-');

        if (strlen($slug) > $maxLength) {
            $slug = rtrim(substr($slug, 0, $maxLength), '-');
        }

        return $slug;
    }

    /**
     * Generate a guaranteed-unique slug for the given Eloquent model class.
     *
     * @param  class-string<Model>  $modelClass
     */
    public static function generateUnique(
        string $modelClass,
        string $title,
        ?string $englishFallback = null,
        ?int $ignoreId = null,
        string $column = 'slug',
        int $maxLength = 90,
    ): string {
        $base = self::generate($title, $englishFallback, $maxLength);
        if ($base === '') {
            $base = 'item';
        }

        $candidate = $base;
        $counter = 2;

        while (self::slugExists($modelClass, $column, $candidate, $ignoreId)) {
            $suffix = '-'.$counter;
            $trimmedBase = rtrim(substr($base, 0, max(1, $maxLength - strlen($suffix))), '-');
            $candidate = $trimmedBase.$suffix;
            $counter++;
        }

        return $candidate;
    }

    /**
     * @param  class-string<Model>  $modelClass
     */
    private static function slugExists(string $modelClass, string $column, string $slug, ?int $ignoreId): bool
    {
        $query = $modelClass::query();

        if (in_array(SoftDeletes::class, class_uses_recursive($modelClass), true)) {
            $query->withoutGlobalScopes();
        }

        $query->where($column, $slug);

        if ($ignoreId !== null) {
            $query->whereKeyNot($ignoreId);
        }

        return $query->exists();
    }
}
