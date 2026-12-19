<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Provides smart storefront filtering, brand/company detection, model/spec matching,
 * dynamic facet counts, and active filter chip construction for the public shop.
 *
 * SECURITY: Never selects or exposes cost_price, min_stock, track_serial, or internal_note.
 */
final class StoreCatalogFilterService
{
    /**
     * Allowlisted brand/company catalog with bilingual names and POS alias regexes.
     *
     * @var array<string, array{badge: string, ar: string, en: string, patterns: list<string>}>
     */
    private const BRANDS = [
        'dahua' => [
            'badge' => 'Dahua',
            'ar' => 'داهوا (Dahua)',
            'en' => 'Dahua',
            'patterns' => ['/\bdahua\b/iu', '/داهوا/u', '/داهو\b/u', '/\bdh-hac\b/iu'],
            'terms' => ['dahua', 'داهوا', 'داهو', 'dh-hac'],
        ],
        'hikvision' => [
            'badge' => 'Hikvision',
            'ar' => 'هيكفيجن (Hikvision)',
            'en' => 'Hikvision',
            'patterns' => ['/\bhikvision\b/iu', '/هيكفيجن/u', '/هيك\s*فيجن/u', '/\bds-2c[ed]/iu'],
            'terms' => ['hikvision', 'هيكفيجن', 'هيك فيجن', 'ds-2ce', 'ds-2cd'],
        ],
        'unv' => [
            'badge' => 'UNV',
            'ar' => 'يونيفيو (UNV)',
            'en' => 'Uniview (UNV)',
            'patterns' => ['/\bunv\b/iu', '/\buniview\b/iu', '/يوني\s*فيو/u', '/ينيفيو/u'],
            'terms' => ['unv', 'uniview', 'يونيفيو', 'يوني فيو', 'ينيفيو'],
        ],
        'uniarch' => [
            'badge' => 'Uniarch',
            'ar' => 'يوني آرش (Uniarch)',
            'en' => 'Uniarch',
            'patterns' => ['/\buniarch\b/iu', '/يوني\s*[أاآ]رش/u'],
            'terms' => ['uniarch', 'يوني أرش', 'يوني ارش', 'يونيآرش'],
        ],
        'hilook' => [
            'badge' => 'HiLook',
            'ar' => 'هاي لوك (HiLook)',
            'en' => 'HiLook',
            'patterns' => ['/\bhilook\b/iu', '/هاي\s*لوك/u', '/\bthc-[tb]\d+/iu'],
            'terms' => ['hilook', 'هاي لوك', 'thc-t', 'thc-b'],
        ],
        'dell' => [
            'badge' => 'Dell',
            'ar' => 'ديل (Dell)',
            'en' => 'Dell',
            'patterns' => ['/\bdell\b/iu', '/\bdeil\b/iu', '/\bديل\b/u'],
            'terms' => ['dell', 'deil', 'ديل'],
        ],
        'hp' => [
            'badge' => 'HP',
            'ar' => 'إتش بي (HP)',
            'en' => 'HP',
            'patterns' => ['/\bhp\b/iu', '/\bh\.p\b/iu', '/[إا]تش\s*بي/u'],
            'terms' => ['hp', 'h.p', 'إتش بي', 'اتش بي'],
        ],
        'lenovo' => [
            'badge' => 'Lenovo',
            'ar' => 'لينوفو (Lenovo)',
            'en' => 'Lenovo',
            'patterns' => ['/\blenovo\b/iu', '/لينوفو/u', '/لينفوفو/u'],
            'terms' => ['lenovo', 'لينوفو', 'لينفوفو'],
        ],
        'asus' => [
            'badge' => 'ASUS',
            'ar' => 'أسوس (ASUS)',
            'en' => 'ASUS',
            'patterns' => ['/\basus\b/iu', '/[أا]سوس/u', '/اسيوس/u'],
            'terms' => ['asus', 'أسوس', 'اسوس', 'اسيوس'],
        ],
        'acer' => [
            'badge' => 'Acer',
            'ar' => 'أيسر (Acer)',
            'en' => 'Acer',
            'patterns' => ['/\bacer\b/iu', '/[أا]يسر/u', '/ايسير/u'],
            'terms' => ['acer', 'أيسر', 'ايسر', 'ايسير'],
        ],
        'toshiba' => [
            'badge' => 'Toshiba',
            'ar' => 'توشيبا (Toshiba)',
            'en' => 'Toshiba',
            'patterns' => ['/\btoshiba\b/iu', '/توشيبا/u'],
            'terms' => ['toshiba', 'توشيبا'],
        ],
        'nec' => [
            'badge' => 'NEC',
            'ar' => 'إن إي سي (NEC)',
            'en' => 'NEC',
            'patterns' => ['/\bnec\b/iu', '/ان\s*اي\s*سي/u'],
            'terms' => ['nec', 'ان اي سي'],
        ],
        'compaq' => [
            'badge' => 'Compaq',
            'ar' => 'كومباك (Compaq)',
            'en' => 'Compaq',
            'patterns' => ['/\bcompaq\b/iu', '/كومباك/u', '/كومبك/u'],
            'terms' => ['compaq', 'كومباك', 'كومبك'],
        ],
        'logitech' => [
            'badge' => 'Logitech',
            'ar' => 'لوجيتك (Logitech)',
            'en' => 'Logitech',
            'patterns' => ['/\blogitech\b/iu', '/لوجيتك/u'],
            'terms' => ['logitech', 'لوجيتك'],
        ],
        'samsung' => [
            'badge' => 'Samsung',
            'ar' => 'سامسونج (Samsung)',
            'en' => 'Samsung',
            'patterns' => ['/\bsamsung\b/iu', '/سامسونج/u'],
            'terms' => ['samsung', 'سامسونج'],
        ],
        'lg' => [
            'badge' => 'LG',
            'ar' => 'إل جي (LG)',
            'en' => 'LG',
            'patterns' => ['/\blg\b/iu', '/[إا]ل\s*جي/u'],
            'terms' => ['lg', 'إل جي', 'ال جي'],
        ],
        'sony' => [
            'badge' => 'Sony',
            'ar' => 'سوني (Sony)',
            'en' => 'Sony',
            'patterns' => ['/\bsony\b/iu', '/سوني/u'],
            'terms' => ['sony', 'سوني'],
        ],
        'razer' => [
            'badge' => 'Razer',
            'ar' => 'ريزر (Razer)',
            'en' => 'Razer',
            'patterns' => ['/\brazer\b/iu', '/ريزر/u'],
            'terms' => ['razer', 'ريزر'],
        ],
        'apple' => [
            'badge' => 'Apple',
            'ar' => 'آبل / آيفون (Apple)',
            'en' => 'Apple / iPhone',
            'patterns' => ['/\bapple\b/iu', '/\biphone\b/iu', '/[آا]يفون/u'],
            'terms' => ['apple', 'iphone', 'آيفون', 'ايفون'],
        ],
        'panasonic' => [
            'badge' => 'Panasonic',
            'ar' => 'باناسونيك (Panasonic)',
            'en' => 'Panasonic',
            'patterns' => ['/\bpanasonic\b/iu', '/باناسونيك/u'],
            'terms' => ['panasonic', 'باناسونيك'],
        ],
        'gamma' => [
            'badge' => 'Gamma',
            'ar' => 'جاما (Gamma)',
            'en' => 'Gamma',
            'patterns' => ['/\bgamma\b/iu', '/جاما/u'],
            'terms' => ['gamma', 'جاما'],
        ],
        'utopia' => [
            'badge' => 'Utopia',
            'ar' => 'يوتوبيا (Utopia)',
            'en' => 'Utopia',
            'patterns' => ['/\butopia\b/iu', '/\butopiq\b/iu', '/يوتوبيا/u'],
            'terms' => ['utopia', 'utopiq', 'يوتوبيا'],
        ],
        'wd' => [
            'badge' => 'WD',
            'ar' => 'ويسترن (Western)',
            'en' => 'Western Digital',
            'patterns' => ['/\bwestern\b/iu', '/\bwd\b/iu', '/ويسترن/u'],
            'terms' => ['western', 'wd', 'ويسترن'],
        ],
        'alfa' => [
            'badge' => 'Alfa',
            'ar' => 'ألفا (Alfa)',
            'en' => 'Alfa',
            'patterns' => ['/\balfa\b/iu', '/[أا]لفا/u'],
            'terms' => ['alfa', 'ألفا', 'الفا'],
        ],
        'realme' => [
            'badge' => 'Realme',
            'ar' => 'ريلمي (Realme)',
            'en' => 'Realme',
            'patterns' => ['/\brealme\b/iu', '/ريلمي/u'],
            'terms' => ['realme', 'ريلمي'],
        ],
        'kingston' => [
            'badge' => 'Kingston',
            'ar' => 'كينجستون (Kingston)',
            'en' => 'Kingston',
            'patterns' => ['/\bkingston\b/iu', '/كينجستون/u'],
            'terms' => ['kingston', 'كينجستون'],
        ],
        'sandisk' => [
            'badge' => 'SanDisk',
            'ar' => 'سانديسك (SanDisk)',
            'en' => 'SanDisk',
            'patterns' => ['/\bsandisk\b/iu', '/سانديسك/u'],
            'terms' => ['sandisk', 'سانديسك'],
        ],
        'tplink' => [
            'badge' => 'TP-Link',
            'ar' => 'تي بي لينك (TP-Link)',
            'en' => 'TP-Link',
            'patterns' => ['/\btp-?link\b/iu', '/تي\s*بي\s*لينك/u'],
            'terms' => ['tp-link', 'tplink', 'تي بي لينك'],
        ],
        'ezviz' => [
            'badge' => 'EZVIZ',
            'ar' => 'إيزفيز (EZVIZ)',
            'en' => 'EZVIZ',
            'patterns' => ['/\bezviz\b/iu', '/[إا]يزفيز/u'],
            'terms' => ['ezviz', 'إيزفيز', 'ايزفيز'],
        ],
        'imou' => [
            'badge' => 'Imou',
            'ar' => 'إيمو (Imou)',
            'en' => 'Imou',
            'patterns' => ['/\bimou\b/iu', '/[إا]يمو/u'],
            'terms' => ['imou', 'إيمو', 'ايمو'],
        ],
        'epson' => [
            'badge' => 'Epson',
            'ar' => 'إبسون (Epson)',
            'en' => 'Epson',
            'patterns' => ['/\bepson\b/iu', '/[إا]بسون/u'],
            'terms' => ['epson', 'إبسون', 'ابسون'],
        ],
        'canon' => [
            'badge' => 'Canon',
            'ar' => 'كانون (Canon)',
            'en' => 'Canon',
            'patterns' => ['/\bcanon\b/iu', '/كانون/u'],
            'terms' => ['canon', 'كانون'],
        ],
    ];

    /**
     * Quick model/specification presets with bilingual labels and match patterns.
     *
     * @var array<string, array{query: string, ar: string, en: string, patterns: list<string>, terms: list<string>}>
     */
    private const QUICK_SPECS = [
        '2mp' => ['query' => '2MP', 'ar' => '2 ميجا (2MP)', 'en' => '2MP', 'patterns' => ['/\b2\s*mp\b/iu', '/2\s*ميجا/u'], 'terms' => ['2mp', '2 mp', '2 ميجا', '2ميجا']],
        '5mp' => ['query' => '5MP', 'ar' => '5 ميجا (5MP)', 'en' => '5MP', 'patterns' => ['/\b5\s*mp\b/iu', '/5\s*ميجا/u'], 'terms' => ['5mp', '5 mp', '5 ميجا', '5ميجا']],
        '3k' => ['query' => '3K', 'ar' => 'دقة 3K', 'en' => '3K', 'patterns' => ['/\b3k\b/iu'], 'terms' => ['3k']],
        'bullet' => ['query' => 'Bullet', 'ar' => 'خارجي (Bullet)', 'en' => 'Outdoor / Bullet', 'patterns' => ['/\bbullet\b/iu', '/\boutdoor\b/iu', '/خارجي/u'], 'terms' => ['bullet', 'outdoor', 'خارجي']],
        'dome' => ['query' => 'Dome', 'ar' => 'داخلي (Dome)', 'en' => 'Indoor / Dome', 'patterns' => ['/\bdome\b/iu', '/\bindoor\b/iu', '/داخلي/u'], 'terms' => ['dome', 'indoor', 'داخلي']],
        '4ch' => ['query' => '4CH', 'ar' => '4 قنوات (4CH)', 'en' => '4CH', 'patterns' => ['/\b4\s*(?:ch|cam)\b/iu', '/4\s*كاميرا/u'], 'terms' => ['4ch', '4 ch', '4cam', '4 cam', '4 كاميرا']],
        '8ch' => ['query' => '8CH', 'ar' => '8 قنوات (8CH)', 'en' => '8CH', 'patterns' => ['/\b8\s*(?:ch|cam)\b/iu', '/8\s*كاميرا/u'], 'terms' => ['8ch', '8 ch', '8cam', '8 cam', '8 كاميرا']],
        'core-i7' => ['query' => 'Core i7', 'ar' => 'Core i7', 'en' => 'Core i7', 'patterns' => ['/\bi7\b/iu', '/كوار\s*اي\s*7/u', '/كور\s*اي\s*7/u'], 'terms' => ['i7', 'core i7', 'كوار اي 7', 'كور اي 7']],
        'core-i5' => ['query' => 'Core i5', 'ar' => 'Core i5', 'en' => 'Core i5', 'patterns' => ['/\bi5\b/iu', '/كوار\s*اي\s*5/u', '/كور\s*اي\s*5/u'], 'terms' => ['i5', 'core i5', 'كوار اي 5', 'كور اي 5']],
        'core-i3' => ['query' => 'Core i3', 'ar' => 'Core i3', 'en' => 'Core i3', 'patterns' => ['/\bi3\b/iu', '/كوار\s*اي\s*3/u', '/كور\s*اي\s*3/u'], 'terms' => ['i3', 'core i3', 'كوار اي 3', 'كور اي 3']],
        'ssd' => ['query' => 'SSD', 'ar' => 'هارد SSD', 'en' => 'SSD', 'patterns' => ['/\bssd\b/iu'], 'terms' => ['ssd']],
        'hdd' => ['query' => 'HDD', 'ar' => 'هارد HDD', 'en' => 'HDD', 'patterns' => ['/\bhdd\b/iu'], 'terms' => ['hdd']],
        'ddr4' => ['query' => 'DDR4', 'ar' => 'DDR4', 'en' => 'DDR4', 'patterns' => ['/\bddr4\b/iu'], 'terms' => ['ddr4']],
        'ddr3' => ['query' => 'DDR3', 'ar' => 'DDR3', 'en' => 'DDR3', 'patterns' => ['/\bddr3\b/iu'], 'terms' => ['ddr3']],
        'hdmi' => ['query' => 'HDMI', 'ar' => 'HDMI', 'en' => 'HDMI', 'patterns' => ['/\bhdmi\b/iu', '/\bcable\s+hd\b/iu'], 'terms' => ['hdmi', 'cable hd']],
        'type-c' => ['query' => 'Type-C', 'ar' => 'Type-C', 'en' => 'Type-C', 'patterns' => ['/type-?c/iu'], 'terms' => ['type-c', 'typec']],
        'bluetooth' => ['query' => 'Bluetooth', 'ar' => 'بلوتوث', 'en' => 'Bluetooth', 'patterns' => ['/bluetooth/iu', '/bltooth/iu', '/بلوتوث/u'], 'terms' => ['bluetooth', 'bltooth', 'بلوتوث']],
        'wireless' => ['query' => 'Wireless', 'ar' => 'لاسلكي (Wireless)', 'en' => 'Wireless', 'patterns' => ['/wire?less/iu', '/لاسلكي/u'], 'terms' => ['wireless', 'wirelss', 'لاسلكي']],
        'gaming' => ['query' => 'Gaming', 'ar' => 'جيمنج (Gaming)', 'en' => 'Gaming', 'patterns' => ['/gaming/iu', '/gamepad/iu'], 'terms' => ['gaming', 'gamepad']],
    ];

    /**
     * Parses and sanitizes plain query values (without coupling the service to HTTP Request).
     *
     * @param  array<string, mixed>  $query
     * @return array{
     *     category: ?string,
     *     q: string,
     *     brand: ?string,
     *     model: string,
     *     min_price: ?int,
     *     max_price: ?int,
     *     in_stock: bool,
     *     featured: bool,
     *     sort: string
     * }
     */
    public function parseFilterValues(array $query, string $defaultSort = 'default'): array
    {
        $rawCategory = $query['category'] ?? null;
        $category = is_string($rawCategory) && preg_match('/^[a-z0-9-]+$/', $rawCategory) === 1
            ? $rawCategory
            : null;

        $rawQ = $query['q'] ?? null;
        $q = is_string($rawQ)
            ? mb_substr(trim($rawQ), 0, 100)
            : '';

        $rawBrandInput = $query['brand'] ?? null;
        $rawBrand = is_string($rawBrandInput) ? strtolower(trim($rawBrandInput)) : '';
        $brand = array_key_exists($rawBrand, self::BRANDS) ? $rawBrand : null;

        $rawModel = $query['model'] ?? null;
        $model = is_string($rawModel)
            ? mb_substr(trim($rawModel), 0, 80)
            : '';

        $minPrice = $this->parsePriceInput($query['min_price'] ?? null);
        $maxPrice = $this->parsePriceInput($query['max_price'] ?? null);

        if ($minPrice !== null && $maxPrice !== null && $minPrice > $maxPrice) {
            [$minPrice, $maxPrice] = [$maxPrice, $minPrice];
        }

        $inStock = in_array((string) ($query['in_stock'] ?? ''), ['1', 'true', 'on'], true);
        $featured = in_array((string) ($query['featured'] ?? ''), ['1', 'true', 'on'], true);

        $fallbackSort = in_array($defaultSort, ['default', 'price_asc', 'price_desc', 'newest', 'name_asc'], true)
            ? $defaultSort
            : 'default';

        $rawSort = $query['sort'] ?? null;
        $sort = in_array($rawSort, ['default', 'price_asc', 'price_desc', 'newest', 'name_asc'], true)
            ? (string) $rawSort
            : $fallbackSort;

        return [
            'category' => $category,
            'q' => $q,
            'brand' => $brand,
            'model' => $model,
            'min_price' => $minPrice,
            'max_price' => $maxPrice,
            'in_stock' => $inStock,
            'featured' => $featured,
            'sort' => $sort,
        ];
    }

    /**
     * Applies all active catalog filters directly at the SQL query level so pagination
     * runs natively in the database without loading or passing catalog-wide ID arrays.
     *
     * @param  Builder<Product>  $query
     * @param  array{category: ?string, q: string, brand: ?string, model: string, min_price: ?int, max_price: ?int, in_stock: bool, featured: bool, sort: string}  $filters
     */
    public function applyFiltersToQuery(Builder $query, array $filters): void
    {
        if ($filters['category'] !== null) {
            $categorySlug = $filters['category'];
            $query->whereHas('category', static fn (Builder $catQuery): Builder => $catQuery
                ->where('slug', $categorySlug)
                ->where('is_active', true));
        }

        if ($filters['in_stock']) {
            $query->where('stock_quantity', '>', 0);
        }

        if ($filters['featured']) {
            $query->where('is_featured', true);
        }

        if ($filters['min_price'] !== null) {
            $query->where('sale_price', '>=', Money::toPiasters((float) $filters['min_price']));
        }

        if ($filters['max_price'] !== null) {
            $query->where('sale_price', '<=', Money::toPiasters((float) $filters['max_price']));
        }

        if ($filters['brand'] !== null) {
            $brandTerms = self::BRANDS[$filters['brand']]['terms'] ?? [];
            if ($brandTerms !== []) {
                $this->applyAnyTermSqlMatch($query, $brandTerms);
            }
        }

        if ($filters['model'] !== '') {
            $this->applyModelQuerySqlFilter($query, $filters['model']);
        }

        if ($filters['q'] !== '') {
            $this->applyTokenizedSqlSearch($query, $filters['q']);
        }
    }

    /**
     * Detects the primary brand/company metadata for a single product.
     *
     * @return array{slug: string, badge: string, label: string}|null
     */
    public function detectBrandForProduct(Product $product, string $locale = 'ar'): ?array
    {
        $haystack = $this->searchableTextForProduct($product);
        $slug = $this->detectBrandSlug($haystack);

        if ($slug === null) {
            return null;
        }

        $brand = self::BRANDS[$slug];

        return [
            'slug' => $slug,
            'badge' => $brand['badge'],
            'label' => $locale === 'en' ? $brand['en'] : $brand['ar'],
        ];
    }

    /**
     * Detects brand slug from arbitrary normalized text.
     */
    public function detectBrandSlug(string $text): ?string
    {
        if (trim($text) === '') {
            return null;
        }

        foreach (self::BRANDS as $slug => $meta) {
            foreach ($meta['patterns'] as $pattern) {
                if (preg_match($pattern, $text) === 1) {
                    return $slug;
                }
            }
        }

        return null;
    }

    /**
     * Returns dynamic facet metadata (categories with counts, brands with counts,
     * quick model/spec chips, price bounds, and active filter pills) without materializing matching product ID lists.
     *
     * @param  array{category: ?string, q: string, brand: ?string, model: string, min_price: ?int, max_price: ?int, in_stock: bool, featured: bool, sort: string}  $filters
     * @return array{
     *     totalPublished: int,
     *     categories: list<array{slug: string, name: string, icon: string, count: int}>,
     *     brands: list<array{slug: string, badge: string, label: string, count: int}>,
     *     quickSpecs: list<array{key: string, query: string, label: string, count: int, active: bool}>,
     *     priceBounds: array{min: int, max: int},
     *     activeFilterCount: int,
     *     activeChips: list<array{label: string, removeUrl: string}>
     * }
     */
    public function analyze(
        array $filters,
        string $locale,
        string $shopBaseUrl,
        ProductPlaceholderResolver $placeholderResolver,
        bool $hideEmptyCategories = true,
    ): array {
        $summary = $this->cachedFacetSummary($filters['category'], $placeholderResolver);

        $categories = [];
        foreach ($summary['categories'] as $cat) {
            $count = $cat['count'];

            if ($hideEmptyCategories && $count === 0 && $filters['category'] !== $cat['slug']) {
                continue;
            }

            $categories[] = [
                'slug' => $cat['slug'],
                'name' => $locale === 'en' ? $cat['nameEn'] : $cat['nameAr'],
                'icon' => $cat['icon'],
                'count' => $count,
            ];
        }

        $brandCounts = $summary['brandCounts'];
        $brands = [];
        foreach ($brandCounts as $slug => $count) {
            if (! array_key_exists($slug, self::BRANDS)) {
                continue;
            }
            $meta = self::BRANDS[$slug];
            $brands[] = [
                'slug' => $slug,
                'badge' => $meta['badge'],
                'label' => $locale === 'en' ? $meta['en'] : $meta['ar'],
                'count' => $count,
            ];
        }

        if ($filters['brand'] !== null && ! array_key_exists($filters['brand'], $brandCounts)) {
            $meta = self::BRANDS[$filters['brand']];
            $brands[] = [
                'slug' => $filters['brand'],
                'badge' => $meta['badge'],
                'label' => $locale === 'en' ? $meta['en'] : $meta['ar'],
                'count' => 0,
            ];
        }

        $quickSpecs = [];
        $activeModelLower = mb_strtolower($filters['model']);
        foreach ($summary['specCounts'] as $specKey => $count) {
            if (! array_key_exists($specKey, self::QUICK_SPECS)) {
                continue;
            }
            $spec = self::QUICK_SPECS[$specKey];
            $quickSpecs[] = [
                'key' => $specKey,
                'query' => $spec['query'],
                'label' => $locale === 'en' ? $spec['en'] : $spec['ar'],
                'count' => $count,
                'active' => $activeModelLower === mb_strtolower($spec['query']),
            ];
        }

        $activeChips = $this->buildActiveChips($filters, $categories, $locale, $shopBaseUrl);

        return [
            'totalPublished' => $summary['totalPublished'],
            'categories' => $categories,
            'brands' => $brands,
            'quickSpecs' => $quickSpecs,
            'priceBounds' => $summary['priceBounds'],
            'activeFilterCount' => count($activeChips),
            'activeChips' => $activeChips,
        ];
    }

    /**
     * Builds a clean query URL from the current filters with optional overrides/removals.
     *
     * @param  array{category: ?string, q: string, brand: ?string, model: string, min_price: ?int, max_price: ?int, in_stock: bool, featured: bool, sort: string}  $filters
     * @param  array<string, mixed>  $overrides
     */
    public function buildUrl(string $shopBaseUrl, array $filters, array $overrides = []): string
    {
        $merged = array_merge($filters, $overrides);

        $params = [];
        if (is_string($merged['category'] ?? null) && $merged['category'] !== '') {
            $params['category'] = $merged['category'];
        }
        if (is_string($merged['q'] ?? null) && trim($merged['q']) !== '') {
            $params['q'] = trim($merged['q']);
        }
        if (is_string($merged['brand'] ?? null) && $merged['brand'] !== '') {
            $params['brand'] = $merged['brand'];
        }
        if (is_string($merged['model'] ?? null) && trim($merged['model']) !== '') {
            $params['model'] = trim($merged['model']);
        }
        if (is_int($merged['min_price'] ?? null)) {
            $params['min_price'] = $merged['min_price'];
        }
        if (is_int($merged['max_price'] ?? null)) {
            $params['max_price'] = $merged['max_price'];
        }
        if (($merged['in_stock'] ?? false) === true) {
            $params['in_stock'] = '1';
        }
        if (($merged['featured'] ?? false) === true) {
            $params['featured'] = '1';
        }
        if (is_string($merged['sort'] ?? null) && $merged['sort'] !== '' && $merged['sort'] !== 'default') {
            $params['sort'] = $merged['sort'];
        }

        return $params === [] ? $shopBaseUrl : $shopBaseUrl.'?'.http_build_query($params);
    }

    /**
     * Caches only compact aggregate counts/bounds per category scope using bounded chunked scanning.
     *
     * @return array{
     *     totalPublished: int,
     *     categories: list<array{slug: string, nameAr: string, nameEn: string, icon: string, count: int}>,
     *     brandCounts: array<string, int>,
     *     specCounts: array<string, int>,
     *     priceBounds: array{min: int, max: int}
     * }
     */
    private function cachedFacetSummary(?string $categorySlug, ProductPlaceholderResolver $placeholderResolver): array
    {
        $version = SiteShellData::contentVersion();
        $scopeKey = $categorySlug ?? 'all';

        /** @var array{totalPublished: int, categories: list<array{slug: string, nameAr: string, nameEn: string, icon: string, count: int}>, brandCounts: array<string, int>, specCounts: array<string, int>, priceBounds: array{min: int, max: int}} */
        return Cache::remember(
            "tiqnia.store_catalog_facets.v{$version}.{$scopeKey}",
            now()->addMinutes(30),
            function () use ($categorySlug, $placeholderResolver): array {
                $categoryCounts = DB::table('products')
                    ->where('is_published', true)
                    ->whereNotNull('product_category_id')
                    ->groupBy('product_category_id')
                    ->selectRaw('product_category_id, COUNT(*) as cnt')
                    ->pluck('cnt', 'product_category_id')
                    ->all();

                $categories = ProductCategory::query()
                    ->active()
                    ->ordered()
                    ->get()
                    ->map(static fn (ProductCategory $category): array => [
                        'slug' => $category->slug,
                        'nameAr' => (string) $category->getTranslation('name', 'ar', true),
                        'nameEn' => $category->displayName('en'),
                        'icon' => $placeholderResolver->iconForCategory($category),
                        'count' => (int) ($categoryCounts[$category->id] ?? 0),
                    ])
                    ->values()
                    ->all();

                $totalPublished = (int) Product::query()->published()->count();

                $boundsQuery = DB::table('products')
                    ->where('products.is_published', true)
                    ->where('products.sale_price', '>', 0);

                if ($categorySlug !== null) {
                    $boundsQuery->join('product_categories', 'product_categories.id', '=', 'products.product_category_id')
                        ->where('product_categories.slug', $categorySlug)
                        ->where('product_categories.is_active', true);
                }

                $boundsRow = $boundsQuery
                    ->selectRaw('MIN(products.sale_price) as min_price, MAX(products.sale_price) as max_price')
                    ->first();

                $minPiasters = $boundsRow && $boundsRow->min_price !== null ? (int) $boundsRow->min_price : null;
                $maxPiasters = $boundsRow && $boundsRow->max_price !== null ? (int) $boundsRow->max_price : null;

                $brandCounts = [];
                $specCounts = [];

                Product::query()
                    ->published()
                    ->when($categorySlug !== null, static function (Builder $q) use ($categorySlug): void {
                        $q->whereHas('category', static fn (Builder $catQuery): Builder => $catQuery
                            ->where('slug', $categorySlug)
                            ->where('is_active', true));
                    })
                    ->select(['id', 'product_category_id', 'barcode', 'name', 'description'])
                    ->with('category:id,slug,name')
                    ->chunkById(200, function ($chunk) use (&$brandCounts, &$specCounts): void {
                        foreach ($chunk as $product) {
                            $searchText = $this->searchableTextForProduct($product);
                            $brand = $this->detectBrandSlug($searchText);
                            if ($brand !== null) {
                                $brandCounts[$brand] = ($brandCounts[$brand] ?? 0) + 1;
                            }

                            foreach ($this->detectSpecs($searchText) as $specKey) {
                                $specCounts[$specKey] = ($specCounts[$specKey] ?? 0) + 1;
                            }
                        }
                    });

                arsort($brandCounts);
                arsort($specCounts);

                return [
                    'totalPublished' => $totalPublished,
                    'categories' => $categories,
                    'brandCounts' => $brandCounts,
                    'specCounts' => array_slice($specCounts, 0, 10, true),
                    'priceBounds' => [
                        'min' => $minPiasters !== null ? (int) floor($minPiasters / 100) : 0,
                        'max' => $maxPiasters !== null ? (int) ceil($maxPiasters / 100) : 0,
                    ],
                ];
            },
        );
    }

    /**
     * @param  Builder<Product>  $query
     */
    private function applyModelQuerySqlFilter(Builder $query, string $modelQuery): void
    {
        $normalized = mb_strtolower(trim($modelQuery));

        foreach (self::QUICK_SPECS as $key => $spec) {
            if ($normalized === mb_strtolower($spec['query']) || $normalized === $key) {
                $terms = array_values(array_unique(array_merge([$normalized], $spec['terms'])));
                $this->applyAnyTermSqlMatch($query, $terms);

                return;
            }
        }

        $this->applyTokenizedSqlSearch($query, $normalized);
    }

    /**
     * @param  Builder<Product>  $query
     */
    private function applyTokenizedSqlSearch(Builder $query, string $rawQuery): void
    {
        $normalized = mb_strtolower(trim($rawQuery));
        $tokens = preg_split('/\s+/u', $normalized, -1, PREG_SPLIT_NO_EMPTY);

        if ($tokens === false || $tokens === []) {
            return;
        }

        foreach ($tokens as $token) {
            $terms = [$token];

            $tokenBrand = $this->detectBrandSlug($token);
            if ($tokenBrand !== null) {
                $terms = array_merge($terms, self::BRANDS[$tokenBrand]['terms']);
            }

            foreach (self::QUICK_SPECS as $spec) {
                foreach ($spec['patterns'] as $pattern) {
                    if (preg_match($pattern, $token) === 1) {
                        $terms = array_merge($terms, $spec['terms']);
                        break;
                    }
                }
            }

            $this->applyAnyTermSqlMatch($query, array_values(array_unique($terms)));
        }
    }

    /**
     * Matches at least one term across decoded bilingual product/category fields via SQL LIKE.
     *
     * @param  Builder<Product>  $query
     * @param  list<string>  $terms
     */
    private function applyAnyTermSqlMatch(Builder $query, array $terms): void
    {
        $productHaystackSql = "LOWER(COALESCE(json_extract(products.name, '$.ar'), '') || ' ' || COALESCE(json_extract(products.name, '$.en'), '') || ' ' || COALESCE(json_extract(products.description, '$.ar'), '') || ' ' || COALESCE(json_extract(products.description, '$.en'), '') || ' ' || COALESCE(products.barcode, ''))";
        $categoryHaystackSql = "LOWER(COALESCE(json_extract(product_categories.name, '$.ar'), '') || ' ' || COALESCE(json_extract(product_categories.name, '$.en'), ''))";

        $query->where(function (Builder $groupQuery) use ($terms, $productHaystackSql, $categoryHaystackSql): void {
            foreach ($terms as $term) {
                $trimmed = mb_strtolower(trim($term));
                if ($trimmed === '') {
                    continue;
                }

                $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $trimmed).'%';

                $groupQuery
                    ->orWhereRaw("{$productHaystackSql} LIKE ? ESCAPE '!'", [$like])
                    ->orWhereExists(static function ($subQuery) use ($categoryHaystackSql, $like): void {
                        $subQuery->select(DB::raw(1))
                            ->from('product_categories')
                            ->whereColumn('product_categories.id', 'products.product_category_id')
                            ->whereRaw("{$categoryHaystackSql} LIKE ? ESCAPE '!'", [$like]);
                    });
            }
        });
    }

    private function searchableTextForProduct(Product $product): string
    {
        $parts = [
            (string) $product->getTranslation('name', 'ar', false),
            (string) $product->getTranslation('name', 'en', false),
            (string) $product->getTranslation('description', 'ar', false),
            (string) $product->getTranslation('description', 'en', false),
            (string) ($product->barcode ?? ''),
            (string) ($product->category?->getTranslation('name', 'ar', false) ?? ''),
            (string) ($product->category?->getTranslation('name', 'en', false) ?? ''),
        ];

        return trim(implode(' ', array_filter($parts, static fn (string $v): bool => $v !== '')));
    }

    /**
     * @return list<string>
     */
    private function detectSpecs(string $text): array
    {
        $matched = [];

        foreach (self::QUICK_SPECS as $key => $spec) {
            foreach ($spec['patterns'] as $pattern) {
                if (preg_match($pattern, $text) === 1) {
                    $matched[] = $key;
                    break;
                }
            }
        }

        return $matched;
    }

    private function parsePriceInput(mixed $raw): ?int
    {
        if (! is_string($raw) && ! is_numeric($raw)) {
            return null;
        }

        $trimmed = trim((string) $raw);
        if ($trimmed === '' || ! is_numeric($trimmed)) {
            return null;
        }

        $value = (int) floor((float) $trimmed);

        if ($value < 0 || $value > 1_000_000) {
            return null;
        }

        return $value;
    }

    /**
     * @param  array{category: ?string, q: string, brand: ?string, model: string, min_price: ?int, max_price: ?int, in_stock: bool, featured: bool, sort: string}  $filters
     * @param  list<array{slug: string, name: string, icon: string, count: int}>  $categories
     * @return list<array{label: string, removeUrl: string}>
     */
    private function buildActiveChips(array $filters, array $categories, string $locale, string $shopBaseUrl): array
    {
        $chips = [];
        $currency = (string) __('ui.admin_currency_egp', locale: $locale);

        if ($filters['category'] !== null) {
            $categoryLabel = $filters['category'];
            foreach ($categories as $cat) {
                if ($cat['slug'] === $filters['category']) {
                    $categoryLabel = $cat['name'];
                    break;
                }
            }
            $chips[] = [
                'label' => __('ui.store_filter_chip_category', ['value' => $categoryLabel], $locale),
                'removeUrl' => $this->buildUrl($shopBaseUrl, $filters, ['category' => null]),
            ];
        }

        if ($filters['brand'] !== null) {
            $brandMeta = self::BRANDS[$filters['brand']];
            $chips[] = [
                'label' => __('ui.store_filter_chip_brand', ['value' => $locale === 'en' ? $brandMeta['en'] : $brandMeta['ar']], $locale),
                'removeUrl' => $this->buildUrl($shopBaseUrl, $filters, ['brand' => null]),
            ];
        }

        if ($filters['model'] !== '') {
            $chips[] = [
                'label' => __('ui.store_filter_chip_model', ['value' => $filters['model']], $locale),
                'removeUrl' => $this->buildUrl($shopBaseUrl, $filters, ['model' => '']),
            ];
        }

        if ($filters['q'] !== '') {
            $chips[] = [
                'label' => __('ui.store_filter_chip_search', ['value' => $filters['q']], $locale),
                'removeUrl' => $this->buildUrl($shopBaseUrl, $filters, ['q' => '']),
            ];
        }

        if ($filters['min_price'] !== null || $filters['max_price'] !== null) {
            $priceLabel = match (true) {
                $filters['min_price'] !== null && $filters['max_price'] !== null => $filters['min_price'].' – '.$filters['max_price'].' '.$currency,
                $filters['min_price'] !== null => __('ui.store_filter_price_from', ['price' => $filters['min_price'].' '.$currency], $locale),
                default => __('ui.store_filter_price_to', ['price' => $filters['max_price'].' '.$currency], $locale),
            };
            $chips[] = [
                'label' => __('ui.store_filter_chip_price', ['value' => $priceLabel], $locale),
                'removeUrl' => $this->buildUrl($shopBaseUrl, $filters, ['min_price' => null, 'max_price' => null]),
            ];
        }

        if ($filters['in_stock']) {
            $chips[] = [
                'label' => (string) __('ui.store_filter_in_stock_only', locale: $locale),
                'removeUrl' => $this->buildUrl($shopBaseUrl, $filters, ['in_stock' => false]),
            ];
        }

        if ($filters['featured']) {
            $chips[] = [
                'label' => (string) __('ui.store_filter_featured_only', locale: $locale),
                'removeUrl' => $this->buildUrl($shopBaseUrl, $filters, ['featured' => false]),
            ];
        }

        return $chips;
    }
}
