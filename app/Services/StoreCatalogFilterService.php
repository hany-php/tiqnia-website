<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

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
        ],
        'hikvision' => [
            'badge' => 'Hikvision',
            'ar' => 'هيكفيجن (Hikvision)',
            'en' => 'Hikvision',
            'patterns' => ['/\bhikvision\b/iu', '/هيكفيجن/u', '/هيك\s*فيجن/u', '/\bds-2c[ed]/iu'],
        ],
        'unv' => [
            'badge' => 'UNV',
            'ar' => 'يونيفيو (UNV)',
            'en' => 'Uniview (UNV)',
            'patterns' => ['/\bunv\b/iu', '/\buniview\b/iu', '/يوني\s*فيو/u', '/ينيفيو/u'],
        ],
        'uniarch' => [
            'badge' => 'Uniarch',
            'ar' => 'يوني آرش (Uniarch)',
            'en' => 'Uniarch',
            'patterns' => ['/\buniarch\b/iu', '/يوني\s*[أاآ]رش/u'],
        ],
        'hilook' => [
            'badge' => 'HiLook',
            'ar' => 'هاي لوك (HiLook)',
            'en' => 'HiLook',
            'patterns' => ['/\bhilook\b/iu', '/هاي\s*لوك/u', '/\bthc-[tb]\d+/iu'],
        ],
        'dell' => [
            'badge' => 'Dell',
            'ar' => 'ديل (Dell)',
            'en' => 'Dell',
            'patterns' => ['/\bdell\b/iu', '/\bdeil\b/iu', '/\bديل\b/u'],
        ],
        'hp' => [
            'badge' => 'HP',
            'ar' => 'إتش بي (HP)',
            'en' => 'HP',
            'patterns' => ['/\bhp\b/iu', '/\bh\.p\b/iu', '/[إا]تش\s*بي/u'],
        ],
        'lenovo' => [
            'badge' => 'Lenovo',
            'ar' => 'لينوفو (Lenovo)',
            'en' => 'Lenovo',
            'patterns' => ['/\blenovo\b/iu', '/لينوفو/u', '/لينفوفو/u'],
        ],
        'asus' => [
            'badge' => 'ASUS',
            'ar' => 'أسوس (ASUS)',
            'en' => 'ASUS',
            'patterns' => ['/\basus\b/iu', '/[أا]سوس/u', '/اسيوس/u'],
        ],
        'acer' => [
            'badge' => 'Acer',
            'ar' => 'أيسر (Acer)',
            'en' => 'Acer',
            'patterns' => ['/\bacer\b/iu', '/[أا]يسر/u', '/ايسير/u'],
        ],
        'toshiba' => [
            'badge' => 'Toshiba',
            'ar' => 'توشيبا (Toshiba)',
            'en' => 'Toshiba',
            'patterns' => ['/\btoshiba\b/iu', '/توشيبا/u'],
        ],
        'nec' => [
            'badge' => 'NEC',
            'ar' => 'إن إي سي (NEC)',
            'en' => 'NEC',
            'patterns' => ['/\bnec\b/iu', '/ان\s*اي\s*سي/u'],
        ],
        'compaq' => [
            'badge' => 'Compaq',
            'ar' => 'كومباك (Compaq)',
            'en' => 'Compaq',
            'patterns' => ['/\bcompaq\b/iu', '/كومباك/u', '/كومبك/u'],
        ],
        'logitech' => [
            'badge' => 'Logitech',
            'ar' => 'لوجيتك (Logitech)',
            'en' => 'Logitech',
            'patterns' => ['/\blogitech\b/iu', '/لوجيتك/u'],
        ],
        'samsung' => [
            'badge' => 'Samsung',
            'ar' => 'سامسونج (Samsung)',
            'en' => 'Samsung',
            'patterns' => ['/\bsamsung\b/iu', '/سامسونج/u'],
        ],
        'lg' => [
            'badge' => 'LG',
            'ar' => 'إل جي (LG)',
            'en' => 'LG',
            'patterns' => ['/\blg\b/iu', '/[إا]ل\s*جي/u'],
        ],
        'sony' => [
            'badge' => 'Sony',
            'ar' => 'سوني (Sony)',
            'en' => 'Sony',
            'patterns' => ['/\bsony\b/iu', '/سوني/u'],
        ],
        'razer' => [
            'badge' => 'Razer',
            'ar' => 'ريزر (Razer)',
            'en' => 'Razer',
            'patterns' => ['/\brazer\b/iu', '/ريزر/u'],
        ],
        'apple' => [
            'badge' => 'Apple',
            'ar' => 'آبل / آيفون (Apple)',
            'en' => 'Apple / iPhone',
            'patterns' => ['/\bapple\b/iu', '/\biphone\b/iu', '/[آا]يفون/u'],
        ],
        'panasonic' => [
            'badge' => 'Panasonic',
            'ar' => 'باناسونيك (Panasonic)',
            'en' => 'Panasonic',
            'patterns' => ['/\bpanasonic\b/iu', '/باناسونيك/u'],
        ],
        'gamma' => [
            'badge' => 'Gamma',
            'ar' => 'جاما (Gamma)',
            'en' => 'Gamma',
            'patterns' => ['/\bgamma\b/iu', '/جاما/u'],
        ],
        'utopia' => [
            'badge' => 'Utopia',
            'ar' => 'يوتوبيا (Utopia)',
            'en' => 'Utopia',
            'patterns' => ['/\butopia\b/iu', '/\butopiq\b/iu', '/يوتوبيا/u'],
        ],
        'wd' => [
            'badge' => 'WD',
            'ar' => 'ويسترن (Western)',
            'en' => 'Western Digital',
            'patterns' => ['/\bwestern\b/iu', '/\bwd\b/iu', '/ويسترن/u'],
        ],
        'alfa' => [
            'badge' => 'Alfa',
            'ar' => 'ألفا (Alfa)',
            'en' => 'Alfa',
            'patterns' => ['/\balfa\b/iu', '/[أا]لفا/u'],
        ],
        'realme' => [
            'badge' => 'Realme',
            'ar' => 'ريلمي (Realme)',
            'en' => 'Realme',
            'patterns' => ['/\brealme\b/iu', '/ريلمي/u'],
        ],
        'kingston' => [
            'badge' => 'Kingston',
            'ar' => 'كينجستون (Kingston)',
            'en' => 'Kingston',
            'patterns' => ['/\bkingston\b/iu', '/كينجستون/u'],
        ],
        'sandisk' => [
            'badge' => 'SanDisk',
            'ar' => 'سانديسك (SanDisk)',
            'en' => 'SanDisk',
            'patterns' => ['/\bsandisk\b/iu', '/سانديسك/u'],
        ],
        'tplink' => [
            'badge' => 'TP-Link',
            'ar' => 'تي بي لينك (TP-Link)',
            'en' => 'TP-Link',
            'patterns' => ['/\btp-?link\b/iu', '/تي\s*بي\s*لينك/u'],
        ],
        'ezviz' => [
            'badge' => 'EZVIZ',
            'ar' => 'إيزفيز (EZVIZ)',
            'en' => 'EZVIZ',
            'patterns' => ['/\bezviz\b/iu', '/[إا]يزفيز/u'],
        ],
        'imou' => [
            'badge' => 'Imou',
            'ar' => 'إيمو (Imou)',
            'en' => 'Imou',
            'patterns' => ['/\bimou\b/iu', '/[إا]يمو/u'],
        ],
        'epson' => [
            'badge' => 'Epson',
            'ar' => 'إبسون (Epson)',
            'en' => 'Epson',
            'patterns' => ['/\bepson\b/iu', '/[إا]بسون/u'],
        ],
        'canon' => [
            'badge' => 'Canon',
            'ar' => 'كانون (Canon)',
            'en' => 'Canon',
            'patterns' => ['/\bcanon\b/iu', '/كانون/u'],
        ],
    ];

    /**
     * Quick model/specification presets with bilingual labels and match patterns.
     *
     * @var array<string, array{query: string, ar: string, en: string, patterns: list<string>}>
     */
    private const QUICK_SPECS = [
        '2mp' => ['query' => '2MP', 'ar' => '2 ميجا (2MP)', 'en' => '2MP', 'patterns' => ['/\b2\s*mp\b/iu', '/2\s*ميجا/u']],
        '5mp' => ['query' => '5MP', 'ar' => '5 ميجا (5MP)', 'en' => '5MP', 'patterns' => ['/\b5\s*mp\b/iu', '/5\s*ميجا/u']],
        '3k' => ['query' => '3K', 'ar' => 'دقة 3K', 'en' => '3K', 'patterns' => ['/\b3k\b/iu']],
        'bullet' => ['query' => 'Bullet', 'ar' => 'خارجي (Bullet)', 'en' => 'Outdoor / Bullet', 'patterns' => ['/\bbullet\b/iu', '/\boutdoor\b/iu', '/خارجي/u']],
        'dome' => ['query' => 'Dome', 'ar' => 'داخلي (Dome)', 'en' => 'Indoor / Dome', 'patterns' => ['/\bdome\b/iu', '/\bindoor\b/iu', '/داخلي/u']],
        '4ch' => ['query' => '4CH', 'ar' => '4 قنوات (4CH)', 'en' => '4CH', 'patterns' => ['/\b4\s*(?:ch|cam)\b/iu', '/4\s*كاميرا/u']],
        '8ch' => ['query' => '8CH', 'ar' => '8 قنوات (8CH)', 'en' => '8CH', 'patterns' => ['/\b8\s*(?:ch|cam)\b/iu', '/8\s*كاميرا/u']],
        'core-i7' => ['query' => 'Core i7', 'ar' => 'Core i7', 'en' => 'Core i7', 'patterns' => ['/\bi7\b/iu', '/كوار\s*اي\s*7/u', '/كور\s*اي\s*7/u']],
        'core-i5' => ['query' => 'Core i5', 'ar' => 'Core i5', 'en' => 'Core i5', 'patterns' => ['/\bi5\b/iu', '/كوار\s*اي\s*5/u', '/كور\s*اي\s*5/u']],
        'core-i3' => ['query' => 'Core i3', 'ar' => 'Core i3', 'en' => 'Core i3', 'patterns' => ['/\bi3\b/iu', '/كوار\s*اي\s*3/u', '/كور\s*اي\s*3/u']],
        'ssd' => ['query' => 'SSD', 'ar' => 'هارد SSD', 'en' => 'SSD', 'patterns' => ['/\bssd\b/iu']],
        'hdd' => ['query' => 'HDD', 'ar' => 'هارد HDD', 'en' => 'HDD', 'patterns' => ['/\bhdd\b/iu']],
        'ddr4' => ['query' => 'DDR4', 'ar' => 'DDR4', 'en' => 'DDR4', 'patterns' => ['/\bddr4\b/iu']],
        'ddr3' => ['query' => 'DDR3', 'ar' => 'DDR3', 'en' => 'DDR3', 'patterns' => ['/\bddr3\b/iu']],
        'hdmi' => ['query' => 'HDMI', 'ar' => 'HDMI', 'en' => 'HDMI', 'patterns' => ['/\bhdmi\b/iu', '/\bcable\s+hd\b/iu']],
        'type-c' => ['query' => 'Type-C', 'ar' => 'Type-C', 'en' => 'Type-C', 'patterns' => ['/type-?c/iu']],
        'bluetooth' => ['query' => 'Bluetooth', 'ar' => 'بلوتوث', 'en' => 'Bluetooth', 'patterns' => ['/bluetooth/iu', '/bltooth/iu', '/بلوتوث/u']],
        'wireless' => ['query' => 'Wireless', 'ar' => 'لاسلكي (Wireless)', 'en' => 'Wireless', 'patterns' => ['/wire?less/iu', '/لاسلكي/u']],
        'gaming' => ['query' => 'Gaming', 'ar' => 'جيمنج (Gaming)', 'en' => 'Gaming', 'patterns' => ['/gaming/iu', '/gamepad/iu']],
    ];

    /**
     * Parses and sanitizes all public filter query parameters from the HTTP request.
     *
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
    public function parseFilters(Request $request, string $defaultSort = 'default'): array
    {
        $rawCategory = $request->query('category');
        $category = is_string($rawCategory) && preg_match('/^[a-z0-9-]+$/', $rawCategory) === 1
            ? $rawCategory
            : null;

        $q = is_string($request->query('q'))
            ? mb_substr(trim((string) $request->query('q')), 0, 100)
            : '';

        $rawBrand = is_string($request->query('brand')) ? strtolower(trim((string) $request->query('brand'))) : '';
        $brand = array_key_exists($rawBrand, self::BRANDS) ? $rawBrand : null;

        $model = is_string($request->query('model'))
            ? mb_substr(trim((string) $request->query('model')), 0, 80)
            : '';

        $minPrice = $this->parsePriceInput($request->query('min_price'));
        $maxPrice = $this->parsePriceInput($request->query('max_price'));

        if ($minPrice !== null && $maxPrice !== null && $minPrice > $maxPrice) {
            [$minPrice, $maxPrice] = [$maxPrice, $minPrice];
        }

        $inStock = in_array((string) $request->query('in_stock'), ['1', 'true', 'on'], true);
        $featured = in_array((string) $request->query('featured'), ['1', 'true', 'on'], true);

        $fallbackSort = in_array($defaultSort, ['default', 'price_asc', 'price_desc', 'newest', 'name_asc'], true)
            ? $defaultSort
            : 'default';

        $rawSort = $request->query('sort');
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
     * Returns all matching product IDs for the current filter state, plus dynamic facet data
     * (categories with counts, brands with counts, quick model/spec chips, price bounds, and active filter pills).
     *
     * @param  array{category: ?string, q: string, brand: ?string, model: string, min_price: ?int, max_price: ?int, in_stock: bool, featured: bool, sort: string}  $filters
     * @return array{
     *     matchingIds: list<int>,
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
        $index = $this->cachedPublishedIndex($placeholderResolver);

        $categoryCounts = [];
        foreach ($index['products'] as $entry) {
            if ($entry['categorySlug'] !== '') {
                $categoryCounts[$entry['categorySlug']] = ($categoryCounts[$entry['categorySlug']] ?? 0) + 1;
            }
        }

        $categories = [];
        foreach ($index['categories'] as $cat) {
            $count = $categoryCounts[$cat['slug']] ?? 0;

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

        // Scope brand & quick-spec facets to the selected category (so clicking "Laptops" shows Dell/Lenovo/ASUS/HP).
        $categoryScoped = array_values(array_filter(
            $index['products'],
            static fn (array $entry): bool => $filters['category'] === null || $entry['categorySlug'] === $filters['category'],
        ));

        $brandCounts = [];
        $minPiasters = null;
        $maxPiasters = null;

        foreach ($categoryScoped as $entry) {
            if ($entry['brand'] !== null) {
                $brandCounts[$entry['brand']] = ($brandCounts[$entry['brand']] ?? 0) + 1;
            }

            if ($entry['salePrice'] > 0) {
                $minPiasters = $minPiasters === null ? $entry['salePrice'] : min($minPiasters, $entry['salePrice']);
                $maxPiasters = $maxPiasters === null ? $entry['salePrice'] : max($maxPiasters, $entry['salePrice']);
            }
        }

        arsort($brandCounts);
        $brands = [];
        foreach ($brandCounts as $slug => $count) {
            $meta = self::BRANDS[$slug];
            $brands[] = [
                'slug' => $slug,
                'badge' => $meta['badge'],
                'label' => $locale === 'en' ? $meta['en'] : $meta['ar'],
                'count' => $count,
            ];
        }

        // Ensure currently selected brand stays visible even if count is 0 within another filter.
        if ($filters['brand'] !== null && ! array_key_exists($filters['brand'], $brandCounts)) {
            $meta = self::BRANDS[$filters['brand']];
            $brands[] = [
                'slug' => $filters['brand'],
                'badge' => $meta['badge'],
                'label' => $locale === 'en' ? $meta['en'] : $meta['ar'],
                'count' => 0,
            ];
        }

        // Dynamic quick spec/model chips for the active category scope.
        $specCounts = [];
        foreach ($categoryScoped as $entry) {
            foreach ($entry['specs'] as $specKey) {
                $specCounts[$specKey] = ($specCounts[$specKey] ?? 0) + 1;
            }
        }

        arsort($specCounts);
        $quickSpecs = [];
        $activeModelLower = mb_strtolower($filters['model']);

        foreach (array_slice($specCounts, 0, 10, true) as $specKey => $count) {
            $spec = self::QUICK_SPECS[$specKey];
            $quickSpecs[] = [
                'key' => $specKey,
                'query' => $spec['query'],
                'label' => $locale === 'en' ? $spec['en'] : $spec['ar'],
                'count' => $count,
                'active' => $activeModelLower === mb_strtolower($spec['query']),
            ];
        }

        // Resolve matching product IDs across all active filters.
        $minBoundPiasters = $filters['min_price'] !== null ? Money::toPiasters((float) $filters['min_price']) : null;
        $maxBoundPiasters = $filters['max_price'] !== null ? Money::toPiasters((float) $filters['max_price']) : null;

        $matchingIds = [];
        foreach ($categoryScoped as $entry) {
            if ($filters['brand'] !== null && $entry['brand'] !== $filters['brand']) {
                continue;
            }

            if ($filters['in_stock'] && ! $entry['inStock']) {
                continue;
            }

            if ($filters['featured'] && ! $entry['isFeatured']) {
                continue;
            }

            if ($minBoundPiasters !== null && $entry['salePrice'] < $minBoundPiasters) {
                continue;
            }

            if ($maxBoundPiasters !== null && $entry['salePrice'] > $maxBoundPiasters) {
                continue;
            }

            if ($filters['model'] !== '' && ! $this->matchesModelQuery($entry, $filters['model'])) {
                continue;
            }

            if ($filters['q'] !== '' && ! $this->matchesSearchQuery($entry, $filters['q'])) {
                continue;
            }

            $matchingIds[] = $entry['id'];
        }

        $activeChips = $this->buildActiveChips($filters, $categories, $locale, $shopBaseUrl);

        return [
            'matchingIds' => $matchingIds,
            'totalPublished' => count($index['products']),
            'categories' => $categories,
            'brands' => $brands,
            'quickSpecs' => $quickSpecs,
            'priceBounds' => [
                'min' => $minPiasters !== null ? (int) floor($minPiasters / 100) : 0,
                'max' => $maxPiasters !== null ? (int) ceil($maxPiasters / 100) : 0,
            ],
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
     * @return array{
     *     categories: list<array{slug: string, nameAr: string, nameEn: string, icon: string}>,
     *     products: list<array{
     *         id: int,
     *         categorySlug: string,
     *         salePrice: int,
     *         inStock: bool,
     *         isFeatured: bool,
     *         brand: ?string,
     *         specs: list<string>,
     *         searchText: string
     *     }>
     * }
     */
    private function cachedPublishedIndex(ProductPlaceholderResolver $placeholderResolver): array
    {
        $version = SiteShellData::contentVersion();

        /** @var array{categories: list<array{slug: string, nameAr: string, nameEn: string, icon: string}>, products: list<array{id: int, categorySlug: string, salePrice: int, inStock: bool, isFeatured: bool, brand: ?string, specs: list<string>, searchText: string}>} */
        return Cache::remember(
            'tiqnia.store_catalog_index.v'.$version,
            now()->addMinutes(30),
            function () use ($placeholderResolver): array {
                $categories = ProductCategory::query()
                    ->active()
                    ->ordered()
                    ->get()
                    ->map(static fn (ProductCategory $category): array => [
                        'slug' => $category->slug,
                        'nameAr' => (string) $category->getTranslation('name', 'ar', true),
                        'nameEn' => (string) $category->getTranslation('name', 'en', true),
                        'icon' => $placeholderResolver->iconForCategory($category),
                    ])
                    ->values()
                    ->all();

                $products = Product::query()
                    ->published()
                    ->select([
                        'id',
                        'product_category_id',
                        'barcode',
                        'name',
                        'description',
                        'sale_price',
                        'stock_quantity',
                        'is_featured',
                    ])
                    ->with('category:id,slug,name')
                    ->get()
                    ->map(function (Product $product): array {
                        $searchText = $this->searchableTextForProduct($product);
                        $brand = $this->detectBrandSlug($searchText);
                        $specs = $this->detectSpecs($searchText);

                        return [
                            'id' => $product->id,
                            'categorySlug' => (string) ($product->category->slug ?? ''),
                            'salePrice' => (int) $product->sale_price,
                            'inStock' => ! $product->isOutOfStock(),
                            'isFeatured' => (bool) $product->is_featured,
                            'brand' => $brand,
                            'specs' => $specs,
                            'searchText' => mb_strtolower($searchText),
                        ];
                    })
                    ->values()
                    ->all();

                return [
                    'categories' => $categories,
                    'products' => $products,
                ];
            },
        );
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

    /**
     * @param  array{id: int, categorySlug: string, salePrice: int, inStock: bool, isFeatured: bool, brand: ?string, specs: list<string>, searchText: string}  $entry
     */
    private function matchesModelQuery(array $entry, string $modelQuery): bool
    {
        $normalized = mb_strtolower(trim($modelQuery));

        foreach (self::QUICK_SPECS as $key => $spec) {
            if ($normalized === mb_strtolower($spec['query']) || $normalized === $key) {
                return in_array($key, $entry['specs'], true)
                    || str_contains($entry['searchText'], $normalized);
            }
        }

        return $this->matchesAllTokens($entry, $normalized);
    }

    /**
     * @param  array{id: int, categorySlug: string, salePrice: int, inStock: bool, isFeatured: bool, brand: ?string, specs: list<string>, searchText: string}  $entry
     */
    private function matchesSearchQuery(array $entry, string $query): bool
    {
        return $this->matchesAllTokens($entry, mb_strtolower(trim($query)));
    }

    /**
     * Matches every whitespace-separated token against product text, brand aliases, or quick-spec aliases.
     *
     * @param  array{id: int, categorySlug: string, salePrice: int, inStock: bool, isFeatured: bool, brand: ?string, specs: list<string>, searchText: string}  $entry
     */
    private function matchesAllTokens(array $entry, string $normalizedQuery): bool
    {
        $tokens = preg_split('/\s+/u', $normalizedQuery, -1, PREG_SPLIT_NO_EMPTY);

        if ($tokens === false || $tokens === []) {
            return true;
        }

        foreach ($tokens as $token) {
            if (str_contains($entry['searchText'], $token)) {
                continue;
            }

            // Cross-language brand match (e.g., searching "ديل" matches "DELL 6540", or "hikvision" matches "هيكفيجن").
            $tokenBrand = $this->detectBrandSlug($token);
            if ($tokenBrand !== null && $entry['brand'] === $tokenBrand) {
                continue;
            }

            // Spec alias match (e.g., searching "i7" matches "كوار اي 7").
            $matchedSpec = false;
            foreach (self::QUICK_SPECS as $specKey => $spec) {
                foreach ($spec['patterns'] as $pattern) {
                    if (preg_match($pattern, $token) === 1 && in_array($specKey, $entry['specs'], true)) {
                        $matchedSpec = true;
                        break 2;
                    }
                }
            }

            if ($matchedSpec) {
                continue;
            }

            return false;
        }

        return true;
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
