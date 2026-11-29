<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ProductCategory;
use App\Support\SpreadsheetFileReader;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ProductCategoryExcelService
{
    /** Primary POS-compatible header cells, in order. */
    public const HEADERS = [
        'اسم التصنيف',
        'الاسم بالإنجليزية',
        'عدد المنتجات',
    ];

    /** Legacy 5-column header cells (auto-detected on import for backward compatibility). */
    public const LEGACY_HEADERS = [
        'الاسم بالعربية',
        'الاسم بالإنجليزية',
        'الرابط (Slug)',
        'الترتيب',
        'مفعل',
    ];

    /**
     * @var array<string, list<string>>
     */
    private const POS_HEADER_ALIASES = [
        'name_ar' => ['اسم التصنيف', 'التصنيف', 'اسم الفئة', 'الفئة', 'category', 'category name'],
        'name_en' => ['الاسم بالإنجليزية', 'الاسم بالانجليزية', 'english name', 'name_en', 'name en'],
        'slug' => ['الرابط (slug)', 'الرابط', 'slug'],
        'products_count' => ['عدد المنتجات', 'المنتجات', 'products count', 'count'],
        'placeholder_icon' => ['الأيقونة', 'الايقونة', 'الشكل التعبيري', 'icon', 'placeholder_icon', 'placeholder icon'],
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
     *         categoryId: ?int,
     *         nameAr: string,
     *         nameEn: ?string,
     *         slug: ?string,
     *         sortOrder: ?int,
     *         isActive: ?bool,
     *         placeholderIcon: ?string,
     *         productsCount: ?int,
     *         changes: list<array{field: string, labelKey: string, from: string, to: string}>,
     *         errors: list<string>,
     *         warnings: list<string>
     *     }>
     * }
     */
    public function review(UploadedFile $file): array
    {
        SpreadsheetFileReader::assertValidFile($file, 'categories file');

        ['format' => $format, 'columnMap' => $columnMap, 'rows' => $rawRows] = $this->extractRows($file);

        /** @var array<string, ProductCategory> $bySlug */
        $bySlug = [];
        /** @var array<string, ProductCategory> $byNameAr */
        $byNameAr = [];

        foreach (ProductCategory::query()->withCount('products')->get() as $category) {
            $bySlug[$category->slug] = $category;
            $ar = trim((string) $category->getTranslation('name', 'ar', false));
            if ($ar !== '') {
                $byNameAr[$ar] = $category;
            }
        }

        $reviewRows = [];
        $newCount = 0;
        $modifiedCount = 0;
        $unchangedCount = 0;
        $errorCount = 0;

        /** @var array<string, bool> $seenSlugs */
        $seenSlugs = [];
        /** @var array<string, bool> $seenArabicNames */
        $seenArabicNames = [];

        foreach ($rawRows as $entry) {
            $parsed = $this->parseRow(
                raw: $entry['cells'],
                rowNumber: $entry['rowNumber'],
                format: $format,
                columnMap: $columnMap,
                bySlug: $bySlug,
                byNameAr: $byNameAr,
                seenSlugs: $seenSlugs,
                seenArabicNames: $seenArabicNames,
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
            'type' => 'categories',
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

        return $review;
    }

    /**
     * Applies a previously reviewed import in a single transaction.
     * The token is single-use and forgotten even when nothing is applied.
     *
     * @param  list<int>|null  $selectedRows
     * @return array{updated: int, created: int}
     */
    public function confirm(string $token, ?array $selectedRows = null): array
    {
        $review = Cache::pull($this->cacheKey($token));

        if (! is_array($review) || ! isset($review['rows']) || ! is_array($review['rows'])) {
            return ['updated' => 0, 'created' => 0];
        }

        $selectedLookup = $selectedRows !== null
            ? array_fill_keys(array_map(static fn (mixed $v): int => (int) $v, $selectedRows), true)
            : null;

        $updated = 0;
        $created = 0;

        DB::transaction(function () use ($review, $selectedLookup, &$updated, &$created): void {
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

                $nameAr = (string) $row['nameAr'];
                $nameEn = is_string($row['nameEn'] ?? null) && $row['nameEn'] !== '' ? $row['nameEn'] : null;
                $slug = is_string($row['slug'] ?? null) && $row['slug'] !== '' ? $row['slug'] : null;
                $sortOrder = is_int($row['sortOrder'] ?? null) ? $row['sortOrder'] : null;
                $isActive = is_bool($row['isActive'] ?? null) ? $row['isActive'] : null;
                $placeholderIcon = is_string($row['placeholderIcon'] ?? null) && $row['placeholderIcon'] !== ''
                    ? ProductPlaceholderResolver::sanitizeArchetype($row['placeholderIcon'])
                    : null;

                $category = null;

                if (is_int($row['categoryId'] ?? null)) {
                    $category = ProductCategory::query()->find($row['categoryId']);
                }

                if ($category === null) {
                    $category = ProductCategory::query()->where('name->ar', $nameAr)->first();
                }

                if ($category !== null) {
                    // If nothing changed in POS format, skip redundant updates cleanly.
                    if ($status === 'unchanged' && $nameEn === null && $slug === null && $sortOrder === null && $isActive === null && $placeholderIcon === null) {
                        continue;
                    }

                    $category->setTranslation('name', 'ar', $nameAr);

                    if ($nameEn !== null) {
                        $category->setTranslation('name', 'en', $nameEn);
                    }

                    if ($slug !== null && $slug !== $category->slug) {
                        $slugTaken = ProductCategory::query()
                            ->where('slug', $slug)
                            ->where('id', '!=', $category->id)
                            ->exists();

                        if (! $slugTaken) {
                            $category->slug = $slug;
                        }
                    }

                    if ($sortOrder !== null) {
                        $category->sort_order = $sortOrder;
                    }

                    if ($isActive !== null) {
                        $category->is_active = $isActive;
                    }

                    if ($placeholderIcon !== null) {
                        $category->placeholder_icon = $placeholderIcon;
                    }

                    $category->save();
                    $updated++;

                    continue;
                }

                $translations = ['ar' => $nameAr];

                if ($nameEn !== null) {
                    $translations['en'] = $nameEn;
                }

                $resolvedSlug = ($slug !== null && ! ProductCategory::query()->where('slug', $slug)->exists())
                    ? $slug
                    : $this->newSlug($nameEn, $nameAr);

                ProductCategory::query()->create([
                    'slug' => $resolvedSlug,
                    'name' => $translations,
                    'sort_order' => $sortOrder ?? 0,
                    'is_active' => $isActive ?? true,
                    'placeholder_icon' => $placeholderIcon,
                ]);
                $created++;
            }
        });

        SiteShellData::flushCache();

        return ['updated' => $updated, 'created' => $created];
    }

    /**
     * Streams product categories (all or only $selectedIds) as an .xlsx file.
     *
     * @param  list<int>|null  $selectedIds
     */
    public function export(?array $selectedIds = null): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([self::HEADERS], null, 'A1');

        $rowNumber = 2;

        ProductCategory::query()->when($selectedIds !== null, static fn ($q) => $q->whereIn('id', $selectedIds))->withCount('products')->ordered()->chunk(200, function ($categories) use ($sheet, &$rowNumber): void {
            foreach ($categories as $category) {
                $sheet->fromArray([[
                    $category->getTranslation('name', 'ar', true),
                    (string) $category->getTranslation('name', 'en', false),
                    (int) $category->products_count,
                ]], null, 'A'.$rowNumber, true);
                $rowNumber++;
            }
        });

        $fileName = 'categories-'.now()->format('Y-m-d').'.xlsx';

        return SpreadsheetFileReader::streamXlsx($spreadsheet, $fileName, count(self::HEADERS));
    }

    /** Streams a ready-to-fill POS-compatible categories .xlsx template with one sample row. */
    public function downloadTemplate(): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            self::HEADERS,
            ['إكسسوارات الهواتف', 'Phone Accessories', 0],
        ], null, 'A1', true);

        return SpreadsheetFileReader::streamXlsx($spreadsheet, 'categories-template.xlsx', count(self::HEADERS));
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
                'name_ar' => 0,
                'name_en' => 1,
                'slug' => 2,
                'sort_order' => 3,
                'is_active' => 4,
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

            if (! isset($columnMap['name_ar'])) {
                throw new InvalidArgumentException(
                    'Header row does not match the categories template (expected column: اسم التصنيف).'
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
     * @param  array<string, ProductCategory>  $bySlug
     * @param  array<string, ProductCategory>  $byNameAr
     * @param  array<string, bool>  $seenSlugs
     * @param  array<string, bool>  $seenArabicNames
     * @return array{
     *     row: int,
     *     status: string,
     *     action: string,
     *     categoryId: ?int,
     *     nameAr: string,
     *     nameEn: ?string,
     *     slug: ?string,
     *     sortOrder: ?int,
     *     isActive: ?bool,
     *     placeholderIcon: ?string,
     *     productsCount: ?int,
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
        array $bySlug,
        array $byNameAr,
        array &$seenSlugs,
        array &$seenArabicNames,
    ): array {
        $errors = [];
        $warnings = [];

        $cell = static fn (string $field): mixed => isset($columnMap[$field]) ? ($raw[$columnMap[$field]] ?? null) : null;

        $nameAr = trim((string) ($cell('name_ar') ?? ''));
        $nameEn = trim((string) ($cell('name_en') ?? ''));
        $slug = strtolower(trim((string) ($cell('slug') ?? '')));
        $sortOrder = $format === 'legacy' ? $this->parseSortOrder($cell('sort_order'), $errors) : null;
        $isActive = $format === 'legacy' ? $this->parseBoolean($cell('is_active'), $errors) : null;
        $productsCountRaw = $cell('products_count');
        $productsCount = is_numeric($productsCountRaw) ? (int) $productsCountRaw : null;
        $rawIcon = trim((string) ($cell('placeholder_icon') ?? ''));
        $placeholderIcon = null;

        if ($rawIcon !== '') {
            $placeholderIcon = ProductPlaceholderResolver::sanitizeArchetype($rawIcon);
            if ($placeholderIcon === null) {
                $errors[] = 'Unknown placeholder icon key: '.$rawIcon.'.';
            }
        }

        if ($nameAr === '') {
            $errors[] = 'Missing Arabic category name.';
        } elseif (mb_strlen($nameAr) > 160) {
            $errors[] = 'Arabic category name is too long (max 160).';
        }

        if ($nameEn !== '' && mb_strlen($nameEn) > 160) {
            $errors[] = 'English category name is too long (max 160).';
        }

        if ($slug !== '') {
            if (strlen($slug) > 100) {
                $errors[] = 'Slug is too long (max 100).';
            } elseif (preg_match('/^[a-z0-9-]+$/', $slug) !== 1) {
                $errors[] = 'Slug must contain only lowercase English letters, digits, and hyphens.';
            }
        }

        if ($format === 'legacy') {
            if ($slug !== '' && isset($seenSlugs[$slug])) {
                $errors[] = "Duplicate slug in file: {$slug}.";
            }

            if ($nameAr !== '' && isset($seenArabicNames[$nameAr])) {
                $errors[] = "Duplicate Arabic category name in file: {$nameAr}.";
            }
        }

        $status = 'error';
        $action = 'skip';
        $categoryId = null;
        $changes = [];

        if ($errors === []) {
            $existing = null;

            if ($slug !== '' && isset($bySlug[$slug])) {
                $existing = $bySlug[$slug];
            }

            if ($existing === null && isset($byNameAr[$nameAr])) {
                $existing = $byNameAr[$nameAr];
            }

            if ($format === 'pos' && isset($seenArabicNames[$nameAr])) {
                // Duplicate in POS file — safely skipped.
                $status = 'unchanged';
                $action = 'unchanged';
                $categoryId = $existing?->id;
                $warnings[] = 'Duplicate category in file — will be skipped safely.';
            } elseif ($existing !== null) {
                $categoryId = $existing->id;
                $productsCount ??= (int) ($existing->products_count ?? 0);

                $changes = $this->diffCategory(
                    existing: $existing,
                    nameAr: $nameAr,
                    nameEn: $nameEn !== '' ? $nameEn : null,
                    slug: $slug !== '' ? $slug : null,
                    sortOrder: $sortOrder,
                    isActive: $isActive,
                    placeholderIcon: $placeholderIcon,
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

                if ($format === 'legacy' && $slug === '') {
                    $warnings[] = 'Slug is empty and will be generated automatically.';
                }
            }

            if ($slug !== '') {
                $seenSlugs[$slug] = true;
            }

            $seenArabicNames[$nameAr] = true;
        }

        return [
            'row' => $rowNumber,
            'status' => $status,
            'action' => $action,
            'categoryId' => $categoryId,
            'nameAr' => $nameAr,
            'nameEn' => $nameEn !== '' ? $nameEn : null,
            'slug' => $slug !== '' ? $slug : null,
            'sortOrder' => $sortOrder,
            'isActive' => $isActive,
            'placeholderIcon' => $placeholderIcon,
            'productsCount' => $productsCount,
            'changes' => $changes,
            'errors' => $errors,
            'warnings' => $warnings,
        ];
    }

    /**
     * @return list<array{field: string, labelKey: string, from: string, to: string}>
     */
    private function diffCategory(
        ProductCategory $existing,
        string $nameAr,
        ?string $nameEn,
        ?string $slug,
        ?int $sortOrder,
        ?bool $isActive,
        ?string $placeholderIcon = null,
    ): array {
        $changes = [];

        $currentAr = trim((string) $existing->getTranslation('name', 'ar', false));
        if ($currentAr !== $nameAr) {
            $changes[] = [
                'field' => 'name_ar',
                'labelKey' => 'ui.admin_category_col_name_ar',
                'from' => $currentAr !== '' ? $currentAr : '—',
                'to' => $nameAr,
            ];
        }

        if ($nameEn !== null) {
            $currentEn = trim((string) $existing->getTranslation('name', 'en', false));
            if ($currentEn !== $nameEn) {
                $changes[] = [
                    'field' => 'name_en',
                    'labelKey' => 'ui.admin_category_col_name_en',
                    'from' => $currentEn !== '' ? $currentEn : '—',
                    'to' => $nameEn,
                ];
            }
        }

        if ($slug !== null && $slug !== $existing->slug) {
            $changes[] = [
                'field' => 'slug',
                'labelKey' => 'ui.admin_page_slug',
                'from' => $existing->slug,
                'to' => $slug,
            ];
        }

        if ($sortOrder !== null && $existing->sort_order !== $sortOrder) {
            $changes[] = [
                'field' => 'sort_order',
                'labelKey' => 'ui.admin_category_col_sort_order',
                'from' => (string) $existing->sort_order,
                'to' => (string) $sortOrder,
            ];
        }

        if ($isActive !== null && $existing->is_active !== $isActive) {
            $changes[] = [
                'field' => 'is_active',
                'labelKey' => 'ui.admin_is_active',
                'from' => $existing->is_active ? '1' : '0',
                'to' => $isActive ? '1' : '0',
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

        return $changes;
    }

    /**
     * @param  list<string>  $errors
     */
    private function parseSortOrder(mixed $value, array &$errors): ?int
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        if (is_numeric($value) && (float) $value === (float) (int) $value && (int) $value >= 0) {
            return (int) $value;
        }

        $errors[] = 'Sort order must be a whole number >= 0.';

        return null;
    }

    /**
     * @param  list<string>  $errors
     */
    private function parseBoolean(mixed $value, array &$errors): ?bool
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        if (is_bool($value)) {
            return $value;
        }

        $normalized = mb_strtolower(trim((string) $value));

        if (in_array($normalized, ['1', 'true', 'yes', 'y', 'نعم', 'مفعل', 'نشط'], true)) {
            return true;
        }

        if (in_array($normalized, ['0', 'false', 'no', 'n', 'لا', 'غير مفعل', 'غير نشط'], true)) {
            return false;
        }

        $errors[] = 'Active status must be yes/no (نعم/لا) or 1/0.';

        return null;
    }

    private function newSlug(?string $nameEn, string $nameAr): string
    {
        $slug = '';

        if ($nameEn !== null && $nameEn !== '') {
            $slug = Str::slug($nameEn);
        }

        if ($slug === '') {
            $slug = Str::slug($nameAr);
        }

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

    private function cacheKey(string $token): string
    {
        return 'store.category_import_review.'.$token;
    }
}
