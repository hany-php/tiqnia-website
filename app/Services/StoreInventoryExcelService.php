<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Settings\StoreSettings;
use App\Support\Money;
use App\Support\SpreadsheetFileReader;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class StoreInventoryExcelService
{
    /** Primary POS-compatible header cells, in order. */
    public const HEADERS = [
        'الكود / SKU',
        'اسم المنتج',
        'التصنيف',
        'سعر البيع',
        'التكلفة',
        'الكمية',
        'الحد الأدنى',
        'متتبع بالسيريال (0/1)',
        'ملاحظات',
        'الاسم بالإنجليزية',
        'الوصف بالعربية',
        'الوصف بالإنجليزية',
        'عنوان SEO بالعربية',
        'عنوان SEO بالإنجليزية',
        'وصف SEO بالعربية',
        'وصف SEO بالإنجليزية',
    ];

    /** Legacy 9-column store header cells (auto-detected on import for backward compatibility). */
    public const LEGACY_HEADERS = [
        'الاسم',
        'باركود',
        'سعر البيع (جنيه)',
        'التكلفة (جنيه)',
        'هامش الربح (جنيه)',
        'فئة نقطة البيع',
        'الكمية في اليد',
        'قيمة المخزون بسعر البيع (جنيه)',
        'ملاحظة',
    ];

    /**
     * Header aliases for POS format matching (normalized lowercase).
     *
     * @var array<string, list<string>>
     */
    private const POS_HEADER_ALIASES = [
        'sku' => ['الكود / sku', 'الكود/sku', 'الكود', 'sku', 'باركود', 'barcode'],
        'name' => ['اسم المنتج', 'الاسم', 'product name', 'name'],
        'category' => ['التصنيف', 'الفئة', 'التصنيف / الفئة', 'فئة نقطة البيع', 'category'],
        'sale_price' => ['سعر البيع', 'السعر', 'سعر البيع (جنيه)', 'sale price', 'price'],
        'cost_price' => ['التكلفة', 'سعر التكلفة', 'التكلفة (جنيه)', 'cost', 'cost price'],
        'quantity' => ['الكمية', 'الكمية في اليد', 'المخزون', 'quantity', 'stock'],
        'min_stock' => ['الحد الأدنى', 'الحد الادنى', 'حد التنبيه', 'min stock'],
        'track_serial' => ['متتبع بالسيريال (0/1)', 'متتبع بالسيريال', 'السيريال', 'سيريال', 'track serial', 'serial'],
        'note' => ['ملاحظات', 'ملاحظة', 'notes', 'note'],
        'placeholder_icon' => ['الأيقونة', 'الايقونة', 'الشكل التعبيري', 'icon', 'placeholder_icon', 'placeholder icon'],
        'name_en' => ['الاسم بالإنجليزية', 'الاسم بالانجليزية', 'اسم المنتج بالإنجليزية', 'اسم المنتج بالانجليزية', 'english name', 'name_en', 'name en'],
        'description_ar' => ['الوصف بالعربية', 'الوصف', 'وصف المنتج', 'description_ar', 'arabic description'],
        'description_en' => ['الوصف بالإنجليزية', 'الوصف بالانجليزية', 'english description', 'description_en', 'description en'],
        'seo_title_ar' => ['عنوان seo بالعربية', 'عنوان السيو بالعربية', 'seo_title_ar', 'seo title ar'],
        'seo_title_en' => ['عنوان seo بالإنجليزية', 'عنوان seo بالانجليزية', 'عنوان السيو بالإنجليزية', 'seo_title_en', 'seo title en'],
        'seo_description_ar' => ['وصف seo بالعربية', 'وصف السيو بالعربية', 'seo_description_ar', 'seo description ar'],
        'seo_description_en' => ['وصف seo بالإنجليزية', 'وصف seo بالانجليزية', 'وصف السيو بالإنجليزية', 'seo_description_en', 'seo description en'],
    ];

    private const REVIEW_TTL_MINUTES = 30;

    /**
     * Parses, validates, and diffs an uploaded .xlsx or .csv file without writing to the database.
     *
     * @return array{
     *     type: string,
     *     format: string,
     *     token: string,
     *     fileName: string,
     *     totalRows: int,
     *     newCount: int,
     *     modifiedCount: int,
     *     unchangedCount: int,
     *     errorCount: int,
     *     toUpdate: int,
     *     toCreate: int,
     *     skipped: int,
     *     rows: list<array{
     *         row: int,
     *         status: string,
     *         action: string,
     *         productId: ?int,
     *         name: string,
     *         barcode: ?string,
     *         category: ?string,
     *         categoryIsNew: bool,
     *         salePriceEgp: ?float,
     *         costPriceEgp: ?float,
     *         quantity: ?int,
     *         minStock: ?int,
     *         trackSerial: ?bool,
     *         note: ?string,
     *         placeholderIcon: ?string,
     *         nameEn: ?string,
     *         descriptionAr: ?string,
     *         descriptionEn: ?string,
     *         seoTitleAr: ?string,
     *         seoTitleEn: ?string,
     *         seoDescriptionAr: ?string,
     *         seoDescriptionEn: ?string,
     *         changes: list<array{field: string, labelKey: string, from: string, to: string}>,
     *         errors: list<string>,
     *         warnings: list<string>
     *     }>
     * }
     */
    public function review(UploadedFile $file): array
    {
        SpreadsheetFileReader::assertValidFile($file, 'inventory file');

        ['format' => $format, 'columnMap' => $columnMap, 'rows' => $rawRows] = $this->extractRows($file);

        $defaultMinStock = app(StoreSettings::class)->low_stock_threshold;

        /** @var list<ProductCategory> $allCategories */
        $allCategories = ProductCategory::query()->orderBy('id')->get()->all();
        /** @var array<string, ProductCategory> $categoriesByAr */
        $categoriesByAr = self::buildCategoryLookup($allCategories);

        /** @var array<string, Product> $productsByBarcodeExact */
        $productsByBarcodeExact = [];
        /** @var array<string, Product> $productsByBarcodeLower */
        $productsByBarcodeLower = [];
        /** @var array<string, Product> $productsByNameAr */
        $productsByNameAr = [];

        foreach (Product::query()->with('category')->get() as $product) {
            $barcode = trim((string) $product->barcode);
            if ($barcode !== '') {
                $productsByBarcodeExact[$barcode] ??= $product;
                $productsByBarcodeLower[mb_strtolower($barcode)] ??= $product;
            }

            $arName = trim((string) $product->getTranslation('name', 'ar', false));
            if ($arName !== '') {
                $productsByNameAr[$arName] ??= $product;
            }
        }

        $reviewRows = [];
        $newCount = 0;
        $modifiedCount = 0;
        $unchangedCount = 0;
        $errorCount = 0;

        /** @var array<string, int> $seenSkus */
        $seenSkus = [];

        foreach ($rawRows as $entry) {
            $parsed = $this->parseRow(
                raw: $entry['cells'],
                rowNumber: $entry['rowNumber'],
                format: $format,
                columnMap: $columnMap,
                defaultMinStock: $defaultMinStock,
                categoriesByAr: $categoriesByAr,
                productsByBarcodeExact: $productsByBarcodeExact,
                productsByBarcodeLower: $productsByBarcodeLower,
                productsByNameAr: $productsByNameAr,
                seenSkus: $seenSkus,
            );

            match ($parsed['status']) {
                'new' => $newCount++,
                'modified' => $modifiedCount++,
                'unchanged' => $unchangedCount++,
                default => $errorCount++,
            };

            $reviewRows[] = $parsed;
        }

        $review = [
            'type' => 'products',
            'format' => $format,
            'token' => (string) Str::uuid(),
            'fileName' => $file->getClientOriginalName(),
            'totalRows' => count($reviewRows),
            'newCount' => $newCount,
            'modifiedCount' => $modifiedCount,
            'unchangedCount' => $unchangedCount,
            'errorCount' => $errorCount,
            'toCreate' => $newCount,
            'toUpdate' => $modifiedCount,
            'skipped' => $errorCount,
            'rows' => $reviewRows,
        ];

        Cache::put($this->cacheKey($review['token']), $review, now()->addMinutes(self::REVIEW_TTL_MINUTES));
        $this->storeReviewBackup($review['token'], $review);

        return $review;
    }

    /**
     * Applies a previously reviewed import (all new/modified rows by default, or only $selectedRows).
     * The token is single-use: it is forgotten even when nothing is applied.
     *
     * @param  list<int>|null  $selectedRows
     * @param  array<string, mixed>|null  $fallbackReview
     * @return array{updated: int, created: int, categoriesCreated: int, skipped: int, skipReasons: list<string>, expired: bool}
     */
    public function confirm(string $token, ?array $selectedRows = null, bool $publishNew = false, ?array $fallbackReview = null): array
    {
        $review = Cache::pull($this->cacheKey($token));
        $backup = $this->pullReviewBackup($token);

        if (! is_array($review) || ! isset($review['rows']) || ! is_array($review['rows'])) {
            $review = $backup;
        }

        if ((! is_array($review) || ! isset($review['rows']) || ! is_array($review['rows']))
            && is_array($fallbackReview)
            && isset($fallbackReview['rows'])
            && is_array($fallbackReview['rows'])) {
            $review = $fallbackReview;
        }

        if (! is_array($review) || ! isset($review['rows']) || ! is_array($review['rows'])) {
            return [
                'updated' => 0,
                'created' => 0,
                'categoriesCreated' => 0,
                'skipped' => 0,
                'skipReasons' => [],
                'expired' => true,
            ];
        }

        $selectedLookup = $selectedRows !== null
            ? array_fill_keys(array_map(static fn (mixed $v): int => (int) $v, $selectedRows), true)
            : null;

        $format = is_string($review['format'] ?? null) ? $review['format'] : 'pos';
        $updated = 0;
        $created = 0;
        $categoriesCreated = 0;
        $skipped = 0;
        /** @var list<string> $skipReasons */
        $skipReasons = [];

        DB::transaction(function () use (
            $review,
            $selectedLookup,
            $publishNew,
            $format,
            &$updated,
            &$created,
            &$categoriesCreated,
            &$skipped,
            &$skipReasons,
        ): void {
            /** @var list<ProductCategory> $allCategories */
            $allCategories = ProductCategory::query()->orderBy('id')->get()->all();
            /** @var array<string, ProductCategory> $categoryCache */
            $categoryCache = self::buildCategoryLookup($allCategories);

            /** @var array<int, array<string, mixed>> $rows */
            $rows = $review['rows'];

            foreach ($rows as $row) {
                if (($row['errors'] ?? []) !== []) {
                    continue;
                }

                $rowNumber = (int) ($row['row'] ?? 0);
                $status = (string) ($row['status'] ?? 'error');

                if ($selectedLookup !== null) {
                    if (! isset($selectedLookup[$rowNumber])) {
                        continue;
                    }
                } elseif (! in_array($status, ['new', 'modified'], true)) {
                    continue;
                }

                $categoryName = is_string($row['category'] ?? null) ? trim($row['category']) : '';
                $category = null;

                if (is_int($row['categoryId'] ?? null)) {
                    $category = ProductCategory::query()->find($row['categoryId']);
                }

                if ($category === null && $categoryName !== '') {
                    $category = self::matchCategoryFromLookup($categoryName, $categoryCache);

                    if ($category === null) {
                        $category = ProductCategory::query()->create([
                            'slug' => $this->newCategorySlug($categoryName),
                            'name' => ['ar' => $categoryName],
                            'sort_order' => 0,
                            'is_active' => true,
                        ]);
                        $allCategories[] = $category;
                        $categoryCache = self::buildCategoryLookup($allCategories);
                        $categoriesCreated++;
                    }
                }

                $product = null;

                if (is_int($row['productId'] ?? null)) {
                    $product = Product::query()->find($row['productId']);
                }

                // Also resolve SKU created earlier in the same import batch.
                $barcode = is_string($row['barcode'] ?? null) && $row['barcode'] !== '' ? $row['barcode'] : null;

                if ($product === null && $barcode !== null) {
                    $product = Product::query()->where('barcode', $barcode)->first();
                }

                $attributes = [
                    'barcode' => $barcode,
                    'sale_price' => Money::toPiasters((float) $row['salePriceEgp']),
                    'cost_price' => $row['costPriceEgp'] === null
                        ? null
                        : Money::toPiasters((float) $row['costPriceEgp']),
                    'stock_quantity' => (int) $row['quantity'],
                    'internal_note' => $row['note'],
                ];

                if ($category !== null) {
                    $attributes['product_category_id'] = $category->id;
                }

                if ($format === 'pos') {
                    if (is_int($row['minStock'] ?? null)) {
                        $attributes['min_stock'] = $row['minStock'];
                    }

                    if (is_bool($row['trackSerial'] ?? null)) {
                        $attributes['track_serial'] = $row['trackSerial'];
                    }

                    $placeholderIcon = is_string($row['placeholderIcon'] ?? null) && $row['placeholderIcon'] !== ''
                        ? ProductPlaceholderResolver::sanitizeArchetype($row['placeholderIcon'])
                        : null;

                    if ($placeholderIcon !== null) {
                        $attributes['placeholder_icon'] = $placeholderIcon;
                    }
                }

                if ($product !== null) {
                    $product->forceFill($attributes);
                    $product->setTranslation('name', 'ar', (string) $row['name']);
                    $this->applyOptionalTranslations($product, $row);
                    $product->save();
                    $updated++;

                    continue;
                }

                if ($category === null) {
                    $skipped++;
                    $skipReasons[] = "Row {$rowNumber}: missing category for new product.";

                    continue;
                }

                $createdProduct = Product::query()->create(array_merge($attributes, [
                    'product_category_id' => $category->id,
                    'slug' => $this->newProductSlug((string) $row['name'], $barcode),
                    'name' => ['ar' => (string) $row['name']],
                    'min_stock' => is_int($row['minStock'] ?? null) ? $row['minStock'] : null,
                    'track_serial' => is_bool($row['trackSerial'] ?? null) ? $row['trackSerial'] : false,
                    'is_published' => $publishNew,
                    'sort_order' => 0,
                ]));
                $this->applyOptionalTranslations($createdProduct, $row);
                $createdProduct->save();
                $created++;
            }
        });

        SiteShellData::flushCache();

        return [
            'updated' => $updated,
            'created' => $created,
            'categoriesCreated' => $categoriesCreated,
            'skipped' => $skipped,
            'skipReasons' => $skipReasons,
            'expired' => false,
        ];
    }

    /**
     * Streams products (all or only $selectedIds) as .xlsx.
     *
     * @param  list<int>|null  $selectedIds
     */
    public function export(?array $selectedIds = null): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([self::HEADERS], null, 'A1');

        $defaultMinStock = app(StoreSettings::class)->low_stock_threshold;
        $rowNumber = 2;

        Product::query()->when($selectedIds !== null, static fn ($q) => $q->whereIn('id', $selectedIds))->with('category')->ordered()->chunk(200, function ($products) use ($sheet, &$rowNumber, $defaultMinStock): void {
            foreach ($products as $product) {
                $saleEgp = Money::toEgp($product->sale_price);
                $costEgp = $product->cost_price === null ? null : Money::toEgp($product->cost_price);

                $sheet->fromArray([[
                    $product->barcode ?? '',
                    $product->getTranslation('name', 'ar', true),
                    $product->category?->getTranslation('name', 'ar', true) ?? '',
                    $saleEgp,
                    $costEgp,
                    $product->stock_quantity,
                    $product->effectiveMinStock($defaultMinStock),
                    $product->track_serial ? 1 : 0,
                    $product->internal_note ?? '',
                    (string) $product->getTranslation('name', 'en', false),
                    (string) $product->getTranslation('description', 'ar', false),
                    (string) $product->getTranslation('description', 'en', false),
                    (string) $product->getTranslation('seo_title', 'ar', false),
                    (string) $product->getTranslation('seo_title', 'en', false),
                    (string) $product->getTranslation('seo_description', 'ar', false),
                    (string) $product->getTranslation('seo_description', 'en', false),
                ]], null, 'A'.$rowNumber, true);
                $rowNumber++;
            }
        });

        $fileName = 'products-'.now()->format('Y-m-d').'.xlsx';

        return SpreadsheetFileReader::streamXlsx($spreadsheet, $fileName, count(self::HEADERS));
    }

    /** Streams a ready-to-fill POS-compatible products .xlsx template with one sample row. */
    public function downloadTemplate(): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            self::HEADERS,
            [
                'SKU-1001',
                'شاحن سريع 65 واط',
                'إكسسوارات',
                450,
                300,
                15,
                3,
                0,
                'صنف تجريبي',
                '65W Fast Charger',
                'شاحن سريع بقدرة 65 واط متوافق مع اللابتوب والهواتف.',
                '65W USB-C fast charger compatible with laptops and smartphones.',
                'شاحن سريع 65 واط أصلي | تقنية',
                '65W Fast USB-C Charger | Tiqnia',
                'اشترِ شاحن سريع 65 واط بضمان من شركة تقنية بطهطا وسوهاج.',
                'Buy genuine 65W USB-C fast charger with warranty from Tiqnia.',
            ],
        ], null, 'A1', true);

        return SpreadsheetFileReader::streamXlsx($spreadsheet, 'products-template.xlsx', count(self::HEADERS));
    }

    /**
     * @return array{
     *     format: string,
     *     columnMap: array<string, int>,
     *     rows: list<array{rowNumber: int, cells: array<int, mixed>}>
     * }
     */
    private function extractRows(UploadedFile $file): array
    {
        $all = SpreadsheetFileReader::readAllRows($file);

        if ($all === []) {
            throw new InvalidArgumentException('The file is empty.');
        }

        $rawHeader = $all[0];
        $normalizedHeader = array_map(
            static fn (mixed $v): string => SpreadsheetFileReader::normalizeHeader($v),
            $rawHeader,
        );

        $normalizedLegacy = array_map(
            static fn (string $v): string => SpreadsheetFileReader::normalizeHeader($v),
            self::LEGACY_HEADERS,
        );

        $format = 'pos';
        $columnMap = [];

        if (array_slice($normalizedHeader, 0, count($normalizedLegacy)) === $normalizedLegacy) {
            $format = 'legacy';
            $columnMap = [
                'name' => 0,
                'sku' => 1,
                'sale_price' => 2,
                'cost_price' => 3,
                'margin' => 4,
                'category' => 5,
                'quantity' => 6,
                'stock_value' => 7,
                'note' => 8,
            ];
        } else {
            foreach ($normalizedHeader as $index => $cell) {
                if ($cell === '') {
                    continue;
                }

                foreach (self::POS_HEADER_ALIASES as $field => $aliases) {
                    if (! isset($columnMap[$field]) && in_array($cell, $aliases, true)) {
                        $columnMap[$field] = $index;
                        break;
                    }
                }
            }

            if (! isset($columnMap['name'], $columnMap['sale_price'], $columnMap['quantity'])) {
                throw new InvalidArgumentException(
                    'Header row does not match the products template (expected columns: الكود / SKU, اسم المنتج, التصنيف, سعر البيع, التكلفة, الكمية, الحد الأدنى, متتبع بالسيريال (0/1), ملاحظات).'
                );
            }
        }

        $rows = [];

        foreach (array_slice($all, 1) as $offset => $rawRow) {
            $hasContent = false;

            foreach ($rawRow as $cell) {
                if (trim((string) $cell) !== '') {
                    $hasContent = true;
                    break;
                }
            }

            if (! $hasContent) {
                continue;
            }

            $rows[] = [
                'rowNumber' => $offset + 2,
                'cells' => $rawRow,
            ];
        }

        return [
            'format' => $format,
            'columnMap' => $columnMap,
            'rows' => $rows,
        ];
    }

    /**
     * @param  array<int, mixed>  $raw
     * @param  array<string, int>  $columnMap
     * @param  array<string, ProductCategory>  $categoriesByAr
     * @param  array<string, Product>  $productsByBarcodeExact
     * @param  array<string, Product>  $productsByBarcodeLower
     * @param  array<string, Product>  $productsByNameAr
     * @param  array<string, int>  $seenSkus
     * @return array{
     *     row: int,
     *     status: string,
     *     action: string,
     *     productId: ?int,
     *     name: string,
     *     barcode: ?string,
     *     category: ?string,
     *     categoryId: ?int,
     *     categoryIsNew: bool,
     *     salePriceEgp: ?float,
     *     costPriceEgp: ?float,
     *     quantity: ?int,
     *     minStock: ?int,
     *     trackSerial: ?bool,
     *     note: ?string,
     *     placeholderIcon: ?string,
     *     nameEn: ?string,
     *     descriptionAr: ?string,
     *     descriptionEn: ?string,
     *     seoTitleAr: ?string,
     *     seoTitleEn: ?string,
     *     seoDescriptionAr: ?string,
     *     seoDescriptionEn: ?string,
     *     changes: list<array{field: string, labelKey: string, from: string, to: string}>,
     *     errors: list<string>,
     *     warnings: list<string>
     * }
     */
    private function parseRow(
        array $raw,
        int $rowNumber,
        string $format,
        array $columnMap,
        int $defaultMinStock,
        array $categoriesByAr,
        array $productsByBarcodeExact,
        array $productsByBarcodeLower,
        array $productsByNameAr,
        array &$seenSkus,
    ): array {
        $errors = [];
        $warnings = [];

        $cell = static fn (string $field): mixed => isset($columnMap[$field]) ? ($raw[$columnMap[$field]] ?? null) : null;

        $barcode = trim((string) ($cell('sku') ?? ''));
        $name = trim((string) ($cell('name') ?? ''));
        $categoryName = trim((string) ($cell('category') ?? ''));
        $sale = $this->toFloat($cell('sale_price'));
        $cost = $this->toFloat($cell('cost_price'));
        $quantity = $this->toInt($cell('quantity'));
        $minStock = $format === 'pos' ? $this->parseNonNegativeInt($cell('min_stock'), $errors, 'Minimum stock must be a whole number >= 0.') : null;
        $trackSerial = $format === 'pos' ? $this->parseSerialFlag($cell('track_serial'), $errors) : null;
        $note = trim((string) ($cell('note') ?? ''));
        $rawIcon = $format === 'pos' ? trim((string) ($cell('placeholder_icon') ?? '')) : '';
        $placeholderIcon = null;
        $nameEn = isset($columnMap['name_en']) ? trim((string) ($cell('name_en') ?? '')) : null;
        $descriptionAr = isset($columnMap['description_ar']) ? trim((string) ($cell('description_ar') ?? '')) : null;
        $descriptionEn = isset($columnMap['description_en']) ? trim((string) ($cell('description_en') ?? '')) : null;
        $seoTitleAr = isset($columnMap['seo_title_ar']) ? trim((string) ($cell('seo_title_ar') ?? '')) : null;
        $seoTitleEn = isset($columnMap['seo_title_en']) ? trim((string) ($cell('seo_title_en') ?? '')) : null;
        $seoDescriptionAr = isset($columnMap['seo_description_ar']) ? trim((string) ($cell('seo_description_ar') ?? '')) : null;
        $seoDescriptionEn = isset($columnMap['seo_description_en']) ? trim((string) ($cell('seo_description_en') ?? '')) : null;

        if ($nameEn === '') {
            $nameEn = null;
        }
        if ($descriptionAr === '') {
            $descriptionAr = null;
        }
        if ($descriptionEn === '') {
            $descriptionEn = null;
        }
        if ($seoTitleAr === '') {
            $seoTitleAr = null;
        }
        if ($seoTitleEn === '') {
            $seoTitleEn = null;
        }
        if ($seoDescriptionAr === '') {
            $seoDescriptionAr = null;
        }
        if ($seoDescriptionEn === '') {
            $seoDescriptionEn = null;
        }

        if ($rawIcon !== '') {
            $placeholderIcon = ProductPlaceholderResolver::sanitizeArchetype($rawIcon);
            if ($placeholderIcon === null) {
                $errors[] = 'Unknown placeholder icon key: '.$rawIcon.'.';
            }
        }

        if ($name === '') {
            $errors[] = 'Missing product name.';
        } elseif (mb_strlen($name) > 200) {
            $errors[] = 'Product name is too long (max 200).';
        }

        if (mb_strlen($barcode) > 100) {
            $errors[] = 'SKU / barcode is too long (max 100).';
        }

        if ($sale === null || $sale < 0) {
            $errors[] = 'Sale price must be a number >= 0.';
        }

        if ($cost !== null && $cost < 0) {
            $errors[] = 'Cost must be a number >= 0.';
        }

        if ($quantity === null) {
            $errors[] = 'Quantity must be a whole number.';
        } elseif ($quantity < 0) {
            $warnings[] = 'Negative stock quantity.';
        }

        if (mb_strlen($note) > 500) {
            $errors[] = 'Note is too long (max 500).';
        }

        if ($format === 'legacy') {
            $margin = $this->toFloat($cell('margin'));
            $stockValue = $this->toFloat($cell('stock_value'));

            if ($cost !== null && $sale !== null && $margin !== null
                && abs($margin - ($sale - $cost)) > 0.01
            ) {
                $warnings[] = 'Margin does not match sale price minus cost; it will be recomputed.';
            }

            if ($stockValue !== null && $sale !== null && $quantity !== null
                && abs($stockValue - ($sale * $quantity)) > 0.01
            ) {
                $warnings[] = 'Stock value does not match sale price x quantity; it will be recomputed.';
            }
        }

        $existing = $this->findExistingProduct(
            barcode: $barcode,
            name: $name,
            productsByBarcodeExact: $productsByBarcodeExact,
            productsByBarcodeLower: $productsByBarcodeLower,
            productsByNameAr: $productsByNameAr,
        );

        $categoryIsNew = false;
        $categoryTooLong = mb_strlen($categoryName) > 160;

        if ($categoryName === '') {
            if ($existing === null) {
                $errors[] = 'Missing category.';
            }
        } elseif ($categoryTooLong) {
            $errors[] = 'Category name is too long (max 160).';
        }

        $matchedCategory = $categoryName !== '' ? self::matchCategoryFromLookup($categoryName, $categoriesByAr) : null;

        if ($categoryName !== '' && ! $categoryTooLong && $matchedCategory === null) {
            $categoryIsNew = true;
            $warnings[] = "New category will be created automatically: {$categoryName}";
        }

        if ($barcode !== '') {
            $skuKey = mb_strtolower($barcode);
            if (isset($seenSkus[$skuKey])) {
                $warnings[] = "Duplicate SKU in file (same as row {$seenSkus[$skuKey]}).";
            } else {
                $seenSkus[$skuKey] = $rowNumber;
            }
        }

        $status = 'error';
        $action = 'skip';
        $productId = null;
        $changes = [];

        if ($errors === []) {
            if ($existing !== null) {
                $productId = $existing->id;
                $changes = $this->diffProduct(
                    existing: $existing,
                    format: $format,
                    defaultMinStock: $defaultMinStock,
                    name: $name,
                    barcode: $barcode !== '' ? $barcode : null,
                    categoryName: $matchedCategory !== null ? trim((string) $matchedCategory->getTranslation('name', 'ar', false)) : ($categoryName !== '' ? $categoryName : null),
                    matchedCategoryId: $matchedCategory?->id,
                    salePriceEgp: (float) $sale,
                    costPriceEgp: $cost,
                    quantity: (int) $quantity,
                    minStock: $minStock,
                    trackSerial: $trackSerial,
                    note: $note !== '' ? $note : null,
                    placeholderIcon: $placeholderIcon,
                    nameEn: $nameEn,
                    descriptionAr: $descriptionAr,
                    descriptionEn: $descriptionEn,
                    seoTitleAr: $seoTitleAr,
                    seoTitleEn: $seoTitleEn,
                    seoDescriptionAr: $seoDescriptionAr,
                    seoDescriptionEn: $seoDescriptionEn,
                );

                if ($changes === []) {
                    $status = 'unchanged';
                    $action = 'unchanged';
                } else {
                    $status = 'modified';
                    $action = 'update';
                }
            } else {
                $status = 'new';
                $action = 'create';
            }
        }

        return [
            'row' => $rowNumber,
            'status' => $status,
            'action' => $action,
            'productId' => $productId,
            'name' => $name,
            'barcode' => $barcode !== '' ? $barcode : null,
            'category' => $matchedCategory !== null ? trim((string) $matchedCategory->getTranslation('name', 'ar', false)) : ($categoryName !== '' ? $categoryName : null),
            'categoryId' => $matchedCategory?->id,
            'categoryIsNew' => $categoryIsNew,
            'salePriceEgp' => $sale,
            'costPriceEgp' => $cost,
            'quantity' => $quantity,
            'minStock' => $minStock,
            'trackSerial' => $trackSerial,
            'note' => $note !== '' ? $note : null,
            'placeholderIcon' => $placeholderIcon,
            'nameEn' => $nameEn,
            'descriptionAr' => $descriptionAr,
            'descriptionEn' => $descriptionEn,
            'seoTitleAr' => $seoTitleAr,
            'seoTitleEn' => $seoTitleEn,
            'seoDescriptionAr' => $seoDescriptionAr,
            'seoDescriptionEn' => $seoDescriptionEn,
            'changes' => $changes,
            'errors' => $errors,
            'warnings' => $warnings,
        ];
    }

    /**
     * @param  array<string, Product>  $productsByBarcodeExact
     * @param  array<string, Product>  $productsByBarcodeLower
     * @param  array<string, Product>  $productsByNameAr
     */
    private function findExistingProduct(
        string $barcode,
        string $name,
        array $productsByBarcodeExact,
        array $productsByBarcodeLower,
        array $productsByNameAr,
    ): ?Product {
        if ($barcode !== '') {
            if (isset($productsByBarcodeExact[$barcode])) {
                return $productsByBarcodeExact[$barcode];
            }

            $lower = mb_strtolower($barcode);
            if (isset($productsByBarcodeLower[$lower])) {
                return $productsByBarcodeLower[$lower];
            }
        }

        if ($name !== '' && isset($productsByNameAr[$name])) {
            $candidate = $productsByNameAr[$name];
            $existingBarcode = trim((string) $candidate->barcode);

            // Only fall back to Arabic name match if incoming SKU is blank OR existing record has no conflicting SKU.
            if ($barcode === '' || $existingBarcode === '' || mb_strtolower($existingBarcode) === mb_strtolower($barcode)) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * @return list<array{field: string, labelKey: string, from: string, to: string}>
     */
    private function diffProduct(
        Product $existing,
        string $format,
        int $defaultMinStock,
        string $name,
        ?string $barcode,
        ?string $categoryName,
        ?int $matchedCategoryId,
        float $salePriceEgp,
        ?float $costPriceEgp,
        int $quantity,
        ?int $minStock,
        ?bool $trackSerial,
        ?string $note,
        ?string $placeholderIcon = null,
        ?string $nameEn = null,
        ?string $descriptionAr = null,
        ?string $descriptionEn = null,
        ?string $seoTitleAr = null,
        ?string $seoTitleEn = null,
        ?string $seoDescriptionAr = null,
        ?string $seoDescriptionEn = null,
    ): array {
        $changes = [];

        $currentName = trim((string) $existing->getTranslation('name', 'ar', false));
        if ($currentName !== $name) {
            $changes[] = [
                'field' => 'name',
                'labelKey' => 'ui.admin_item_title',
                'from' => $currentName !== '' ? $currentName : '—',
                'to' => $name,
            ];
        }

        $currentBarcode = trim((string) $existing->barcode);
        $incomingBarcode = $barcode ?? '';
        if ($currentBarcode !== $incomingBarcode) {
            $changes[] = [
                'field' => 'barcode',
                'labelKey' => 'ui.admin_product_sku',
                'from' => $currentBarcode !== '' ? $currentBarcode : '—',
                'to' => $incomingBarcode !== '' ? $incomingBarcode : '—',
            ];
        }

        $currentCategory = trim((string) $existing->category?->getTranslation('name', 'ar', false));
        $categoryChanged = $matchedCategoryId !== null
            ? ($existing->product_category_id !== $matchedCategoryId)
            : ($categoryName !== null && $currentCategory !== $categoryName);
        if ($categoryName !== null && $categoryChanged) {
            $changes[] = [
                'field' => 'category',
                'labelKey' => 'ui.admin_product_category',
                'from' => $currentCategory !== '' ? $currentCategory : '—',
                'to' => $categoryName,
            ];
        }

        $incomingSalePiasters = Money::toPiasters($salePriceEgp);
        if ($existing->sale_price !== $incomingSalePiasters) {
            $changes[] = [
                'field' => 'sale_price',
                'labelKey' => 'ui.admin_product_sale_price',
                'from' => $this->formatNumber(Money::toEgp($existing->sale_price)),
                'to' => $this->formatNumber($salePriceEgp),
            ];
        }

        $incomingCostPiasters = $costPriceEgp === null ? null : Money::toPiasters($costPriceEgp);
        if ($existing->cost_price !== $incomingCostPiasters) {
            $changes[] = [
                'field' => 'cost_price',
                'labelKey' => 'ui.admin_product_cost_price',
                'from' => $existing->cost_price === null ? '—' : $this->formatNumber(Money::toEgp($existing->cost_price)),
                'to' => $costPriceEgp === null ? '—' : $this->formatNumber($costPriceEgp),
            ];
        }

        if ($existing->stock_quantity !== $quantity) {
            $changes[] = [
                'field' => 'stock_quantity',
                'labelKey' => 'ui.admin_product_quantity_short',
                'from' => (string) $existing->stock_quantity,
                'to' => (string) $quantity,
            ];
        }

        if ($format === 'pos') {
            if ($minStock !== null && $existing->effectiveMinStock($defaultMinStock) !== $minStock) {
                $changes[] = [
                    'field' => 'min_stock',
                    'labelKey' => 'ui.admin_product_min_stock',
                    'from' => (string) $existing->effectiveMinStock($defaultMinStock),
                    'to' => (string) $minStock,
                ];
            }

            if ($trackSerial !== null && (bool) $existing->track_serial !== $trackSerial) {
                $changes[] = [
                    'field' => 'track_serial',
                    'labelKey' => 'ui.admin_product_track_serial_short',
                    'from' => $existing->track_serial ? '1' : '0',
                    'to' => $trackSerial ? '1' : '0',
                ];
            }

            if ($placeholderIcon !== null && $existing->placeholder_icon !== $placeholderIcon) {
                $changes[] = [
                    'field' => 'placeholder_icon',
                    'labelKey' => 'ui.admin_placeholder_icon_short',
                    'from' => $existing->placeholder_icon ?? '—',
                    'to' => $placeholderIcon,
                ];
            }
        }

        $currentNote = trim((string) $existing->internal_note);
        $incomingNote = $note ?? '';
        if ($currentNote !== $incomingNote) {
            $changes[] = [
                'field' => 'internal_note',
                'labelKey' => 'ui.admin_import_col_notes',
                'from' => $currentNote !== '' ? $currentNote : '—',
                'to' => $incomingNote !== '' ? $incomingNote : '—',
            ];
        }

        $translationChecks = [
            ['field' => 'name_en', 'attr' => 'name', 'locale' => 'en', 'labelKey' => 'ui.admin_product_name_en', 'value' => $nameEn],
            ['field' => 'description_ar', 'attr' => 'description', 'locale' => 'ar', 'labelKey' => 'ui.admin_product_description_ar', 'value' => $descriptionAr],
            ['field' => 'description_en', 'attr' => 'description', 'locale' => 'en', 'labelKey' => 'ui.admin_product_description_en', 'value' => $descriptionEn],
            ['field' => 'seo_title_ar', 'attr' => 'seo_title', 'locale' => 'ar', 'labelKey' => 'ui.admin_seo_title_ar', 'value' => $seoTitleAr],
            ['field' => 'seo_title_en', 'attr' => 'seo_title', 'locale' => 'en', 'labelKey' => 'ui.admin_seo_title_en', 'value' => $seoTitleEn],
            ['field' => 'seo_description_ar', 'attr' => 'seo_description', 'locale' => 'ar', 'labelKey' => 'ui.admin_seo_description_ar', 'value' => $seoDescriptionAr],
            ['field' => 'seo_description_en', 'attr' => 'seo_description', 'locale' => 'en', 'labelKey' => 'ui.admin_seo_description_en', 'value' => $seoDescriptionEn],
        ];

        foreach ($translationChecks as $check) {
            if ($check['value'] === null || $check['value'] === '') {
                continue;
            }

            $currentVal = trim((string) $existing->getTranslation($check['attr'], $check['locale'], false));
            if ($currentVal !== $check['value']) {
                $changes[] = [
                    'field' => $check['field'],
                    'labelKey' => $check['labelKey'],
                    'from' => $currentVal !== '' ? $currentVal : '—',
                    'to' => $check['value'],
                ];
            }
        }

        return $changes;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function applyOptionalTranslations(Product $product, array $row): void
    {
        $map = [
            'nameEn' => ['name', 'en'],
            'descriptionAr' => ['description', 'ar'],
            'descriptionEn' => ['description', 'en'],
            'seoTitleAr' => ['seo_title', 'ar'],
            'seoTitleEn' => ['seo_title', 'en'],
            'seoDescriptionAr' => ['seo_description', 'ar'],
            'seoDescriptionEn' => ['seo_description', 'en'],
        ];

        foreach ($map as $rowKey => [$attribute, $locale]) {
            $value = $row[$rowKey] ?? null;
            if (is_string($value) && trim($value) !== '') {
                $product->setTranslation($attribute, $locale, trim($value));
            }
        }
    }

    private function formatNumber(float $value): string
    {
        $formatted = number_format($value, 2, '.', '');

        return rtrim(rtrim($formatted, '0'), '.');
    }

    private function toFloat(mixed $value): ?float
    {
        if ($value === null) {
            return null;
        }

        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        $text = str_replace(',', '', trim((string) $value));

        if ($text === '' || ! is_numeric($text)) {
            return null;
        }

        return (float) $text;
    }

    private function toInt(mixed $value): ?int
    {
        $float = $this->toFloat($value);

        if ($float === null || $float !== (float) (int) $float) {
            return null;
        }

        return (int) $float;
    }

    /**
     * @param  list<string>  $errors
     */
    private function parseNonNegativeInt(mixed $value, array &$errors, string $errorMessage): ?int
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        $int = $this->toInt($value);

        if ($int === null || $int < 0) {
            $errors[] = $errorMessage;

            return null;
        }

        return $int;
    }

    /**
     * @param  list<string>  $errors
     */
    private function parseSerialFlag(mixed $value, array &$errors): ?bool
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        if (is_bool($value)) {
            return $value;
        }

        $normalized = mb_strtolower(trim((string) $value));

        if (in_array($normalized, ['1', 'true', 'yes', 'y', 'نعم'], true)) {
            return true;
        }

        if (in_array($normalized, ['0', 'false', 'no', 'n', 'لا'], true)) {
            return false;
        }

        $errors[] = 'Serial tracking must be 0 or 1.';

        return null;
    }

    private function newProductSlug(string $name, ?string $barcode): string
    {
        $slug = '';

        if ($barcode !== null && $barcode !== '') {
            $slug = Str::slug($barcode);
        }

        if ($slug === '') {
            $slug = Str::slug($name);
        }

        if ($slug === '') {
            $slug = 'product';
        }

        $base = substr($slug, 0, 90);
        $candidate = $base;
        $i = 2;

        while (Product::query()->where('slug', $candidate)->exists()) {
            $candidate = $base.'-'.$i;
            $i++;
        }

        return $candidate;
    }

    private function newCategorySlug(string $nameAr): string
    {
        $slug = Str::slug($nameAr);

        if ($slug === '') {
            $slug = 'category';
        }

        $base = substr($slug, 0, 90);
        $candidate = $base;
        $i = 2;

        while (ProductCategory::query()->where('slug', $candidate)->exists()) {
            $candidate = $base.'-'.$i;
            $i++;
        }

        return $candidate;
    }

    public function cancelReview(string $token): void
    {
        Cache::forget($this->cacheKey($token));
        $this->pullReviewBackup($token);
    }

    /**
     * @param  array<string, mixed>  $review
     */
    private function storeReviewBackup(string $token, array $review): void
    {
        try {
            $json = json_encode($review, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            Storage::disk('local')->put($this->backupPath($token), $json);
        } catch (\Throwable) {
            // Cache remains primary store; disk backup is best-effort.
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    private function pullReviewBackup(string $token): ?array
    {
        $path = $this->backupPath($token);

        try {
            if (! Storage::disk('local')->exists($path)) {
                return null;
            }

            $raw = Storage::disk('local')->get($path);
            Storage::disk('local')->delete($path);

            if (! is_string($raw) || $raw === '') {
                return null;
            }

            $decoded = json_decode($raw, true);

            return is_array($decoded) ? $decoded : null;
        } catch (\Throwable) {
            return null;
        }
    }

    private function backupPath(string $token): string
    {
        $safe = preg_replace('/[^a-zA-Z0-9_-]/', '', $token) ?: 'unknown';

        return 'tmp-store-reviews/'.$safe.'.json';
    }

    public static function normalizeCategoryKey(string $value): string
    {
        $clean = mb_strtolower(trim($value));
        if ($clean === '') {
            return '';
        }

        // Remove Arabic diacritics and tatweel
        $clean = (string) preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u', '', $clean);
        // Normalize Alef variants, Teh Marbuta, and Alef Maksura
        $clean = str_replace(
            ['أ', 'إ', 'آ', 'ٱ', 'ة', 'ى', 'ؤ', 'ئ'],
            ['ا', 'ا', 'ا', 'ا', 'ه', 'ي', 'و', 'ي'],
            $clean,
        );
        // Normalize common Arabic spelling variant (اكسسورات -> اكسسوارات)
        $clean = str_replace('اكسسورات', 'اكسسوارات', $clean);
        $clean = (string) preg_replace('/\s+/u', ' ', $clean);

        return trim($clean);
    }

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

    private static function resolveAliasGroup(string $value): ?string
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

        // Substring heuristic for compound names like "أجهزة تسجيل DVR/XVR"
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
    private static function buildCategoryLookup(array $categories): array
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

            $ar = trim((string) $category->getTranslation('name', 'ar', false));
            if ($ar !== '') {
                $lookup['exact:'.mb_strtolower($ar)] ??= $category;
                $normAr = self::normalizeCategoryKey($ar);
                if ($normAr !== '') {
                    $lookup['norm:'.$normAr] ??= $category;
                }
                $arGroup = self::resolveAliasGroup($ar);
                if ($arGroup !== null) {
                    $lookup['alias:'.$arGroup] ??= $category;
                }
            }

            $en = trim((string) $category->getTranslation('name', 'en', false));
            if ($en !== '') {
                $lookup['exact:'.mb_strtolower($en)] ??= $category;
                $normEn = self::normalizeCategoryKey($en);
                if ($normEn !== '') {
                    $lookup['norm:'.$normEn] ??= $category;
                }
                $enGroup = self::resolveAliasGroup($en);
                if ($enGroup !== null) {
                    $lookup['alias:'.$enGroup] ??= $category;
                }
            }
        }

        return $lookup;
    }

    /**
     * @param  array<string, ProductCategory>  $lookup
     */
    private static function matchCategoryFromLookup(string $rawInput, array $lookup): ?ProductCategory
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

    private function cacheKey(string $token): string
    {
        return 'store.import_review.'.$token;
    }
}
