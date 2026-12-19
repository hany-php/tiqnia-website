<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\MaterialSymbolRegistry;

/**
 * Self-hosted catalog of all verified Google Material Symbols Outlined names (material-symbols@0.49.0).
 *
 * Keeps core public pages zero-overhead by distinguishing icons already embedded as inline SVGs
 * in `<x-ui.material-icon>` from extended Material Symbols that require the on-demand WOFF2 font.
 */
final class MaterialSymbolCatalog
{
    /**
     * Curated default icons for trust badges in Store Settings.
     *
     * @var array<string, array{ar: string, en: string}>
     */
    private const TRUST_BADGE_DEFAULTS = [
        'payments' => ['ar' => 'الدفع كاش / المدفوعات', 'en' => 'Payments / Cash'],
        'local_shipping' => ['ar' => 'الشحن والتوصيل', 'en' => 'Local Shipping'],
        'verified' => ['ar' => 'ضمان وأصلية', 'en' => 'Verified Warranty'],
        'support_agent' => ['ar' => 'دعم فني مباشر', 'en' => 'Support Agent'],
        'storefront' => ['ar' => 'الاستلام من المحل', 'en' => 'Storefront Pickup'],
        'shield' => ['ar' => 'حماية وأمان', 'en' => 'Protection Shield'],
        'bolt' => ['ar' => 'سرعة التنفيذ', 'en' => 'Fast Service'],
        'check_circle' => ['ar' => 'تأكيد وجودة', 'en' => 'Quality Check'],
        'handshake' => ['ar' => 'ثقة والتزام', 'en' => 'Trusted Partner'],
        'workspace_premium' => ['ar' => 'جودة مميزة', 'en' => 'Premium Quality'],
        'schedule' => ['ar' => 'مواعيد دقيقة', 'en' => 'On-Time Schedule'],
        'credit_score' => ['ar' => 'أسعار عادلة', 'en' => 'Fair Pricing'],
    ];

    /**
     * Curated default Material Symbols for portfolio projects and project categories.
     *
     * @var array<string, array{ar: string, en: string}>
     */
    private const PORTFOLIO_ICON_DEFAULTS = [
        'videocam' => ['ar' => 'كاميرات مراقبة وأمن', 'en' => 'CCTV & Security'],
        'computer' => ['ar' => 'أجهزة كمبيوتر وصيانة', 'en' => 'Computers & Maintenance'],
        'local_fire_department' => ['ar' => 'أنظمة إنذار وحريق', 'en' => 'Fire Alarm & Safety'],
        'code' => ['ar' => 'برمجيات وتطوير مواقع', 'en' => 'Software & Web Dev'],
        'campaign' => ['ar' => 'تسويق رقمي وحملات', 'en' => 'Digital Marketing'],
        'router' => ['ar' => 'شبكات وواي فاي', 'en' => 'Networking & Wi-Fi'],
        'security' => ['ar' => 'أنظمة حماية وأمان', 'en' => 'Security Systems'],
        'point_of_sale' => ['ar' => 'أنظمة كاشير ومحاسبة', 'en' => 'POS & Accounting'],
        'sensors' => ['ar' => 'أنظمة ذكية وحساسات', 'en' => 'Smart Systems & Sensors'],
        'hub' => ['ar' => 'بنية تحتية وربط شبكات', 'en' => 'Network Infrastructure'],
        'build' => ['ar' => 'تركيبات وصيانة ميدانية', 'en' => 'Field Installation'],
        'work' => ['ar' => 'مشروع تقني عام', 'en' => 'General Tech Project'],
    ];

    /**
     * Returns all verified Google Material Symbols Outlined names (~3,945 icons).
     *
     * @return list<string>
     */
    public static function all(): array
    {
        return MaterialSymbolRegistry::all();
    }

    public static function count(): int
    {
        return MaterialSymbolRegistry::count();
    }

    public static function exists(?string $name): bool
    {
        return MaterialSymbolRegistry::exists($name);
    }

    public static function sanitize(?string $name): ?string
    {
        return MaterialSymbolRegistry::sanitize($name);
    }

    public static function isInlineSvg(string $name): bool
    {
        return MaterialSymbolRegistry::isInlineSvg($name);
    }

    /**
     * Returns true ONLY if at least one icon in the list is a verified extended Material Symbol
     * not embedded as an inline SVG, signaling the layout to load the self-hosted WOFF2 stylesheet.
     *
     * @param  iterable<string|null>  $iconNames
     */
    public static function needsFontForIcons(iterable $iconNames): bool
    {
        return MaterialSymbolRegistry::needsFontForIcons($iconNames);
    }

    /**
     * Builds default rich HTML options for the Filament Trust Badge icon selector.
     *
     * @return array<string, string>
     */
    public static function trustBadgeDefaultOptions(?string $locale = null): array
    {
        $resolvedLocale = $locale ?? app()->getLocale();
        $options = [];

        foreach (self::TRUST_BADGE_DEFAULTS as $symbol => $labels) {
            $label = $resolvedLocale === 'en' ? $labels['en'] : $labels['ar'];
            $options[$symbol] = self::renderOptionHtml($symbol, $label);
        }

        return $options;
    }

    /**
     * Builds default rich HTML options for Portfolio Project & Category icon selectors.
     *
     * @return array<string, string>
     */
    public static function portfolioDefaultOptions(?string $locale = null): array
    {
        $resolvedLocale = $locale ?? app()->getLocale();
        $options = [];

        foreach (self::PORTFOLIO_ICON_DEFAULTS as $symbol => $labels) {
            $label = $resolvedLocale === 'en' ? $labels['en'] : $labels['ar'];
            $options[$symbol] = self::renderOptionHtml($symbol, $label);
        }

        return $options;
    }

    /**
     * Searches all ~3,945 Material Symbols (matching underscores or spaces) for Filament Select.
     *
     * @return array<string, string>
     */
    public static function searchSymbolOptions(string $search, int $limit = 50): array
    {
        $needle = strtolower(trim($search));
        if ($needle === '') {
            return self::trustBadgeDefaultOptions();
        }

        $tokens = array_values(array_filter(
            preg_split('/[\s_-]+/', $needle) ?: [],
            static fn (string $token): bool => $token !== '',
        ));

        $exact = [];
        $starts = [];
        $contains = [];

        foreach (self::all() as $symbol) {
            if ($symbol === $needle || str_replace('_', ' ', $symbol) === $needle) {
                $exact[] = $symbol;

                continue;
            }

            $matchedAll = true;
            foreach ($tokens as $token) {
                if (! str_contains($symbol, $token)) {
                    $matchedAll = false;
                    break;
                }
            }

            if (! $matchedAll) {
                continue;
            }

            if (str_starts_with($symbol, $tokens[0] ?? $needle)) {
                $starts[] = $symbol;
            } else {
                $contains[] = $symbol;
            }
        }

        $merged = array_slice([...$exact, ...$starts, ...$contains], 0, $limit);
        $options = [];

        foreach ($merged as $symbol) {
            $options[$symbol] = self::renderOptionHtml($symbol, self::humanize($symbol));
        }

        return $options;
    }

    public static function labelHtmlForSymbol(?string $symbol, ?string $locale = null): ?string
    {
        $sanitized = self::sanitize($symbol);
        if ($sanitized === null) {
            return null;
        }

        $resolvedLocale = $locale ?? app()->getLocale();
        if (isset(self::TRUST_BADGE_DEFAULTS[$sanitized])) {
            $label = $resolvedLocale === 'en'
                ? self::TRUST_BADGE_DEFAULTS[$sanitized]['en']
                : self::TRUST_BADGE_DEFAULTS[$sanitized]['ar'];

            return self::renderOptionHtml($sanitized, $label);
        }

        if (isset(self::PORTFOLIO_ICON_DEFAULTS[$sanitized])) {
            $label = $resolvedLocale === 'en'
                ? self::PORTFOLIO_ICON_DEFAULTS[$sanitized]['en']
                : self::PORTFOLIO_ICON_DEFAULTS[$sanitized]['ar'];

            return self::renderOptionHtml($sanitized, $label);
        }

        return self::renderOptionHtml($sanitized, self::humanize($sanitized));
    }

    public static function renderOptionHtml(string $symbolName, string $label): string
    {
        $safeSymbol = e($symbolName);
        $safeLabel = e($label);

        return '<span class="tiqnia-ms-option">'
            .'<span class="material-symbols-outlined tiqnia-ms-option-icon" aria-hidden="true">'.$safeSymbol.'</span>'
            .'<span>'.$safeLabel.' <span class="tiqnia-ms-option-meta">('.$safeSymbol.')</span></span>'
            .'</span>';
    }

    public static function humanize(string $symbol): string
    {
        return ucwords(str_replace('_', ' ', $symbol));
    }
}
