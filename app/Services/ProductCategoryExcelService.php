<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ProductCategory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ProductCategoryExcelService
{
    /** Exact header cells, in order (0-based column index). */
    public const HEADERS = [
        'الاسم بالعربية',
        'الاسم بالإنجليزية',
        'الرابط (Slug)',
        'الترتيب',
        'مفعل',
    ];

    private const MAX_BYTES = 5 * 1024 * 1024; // 5 MB, same as SECURITY.md uploads.

    private const REVIEW_TTL_MINUTES = 30;

    /**
     * Parses and validates an uploaded .xlsx file without writing to the database.
     *
     * @return array{
     *     token: string,
     *     fileName: string,
     *     totalRows: int,
     *     toUpdate: int,
     *     toCreate: int,
     *     skipped: int,
     *     rows: list<array{
     *         row: int,
     *         action: string,
     *         categoryId: ?int,
     *         nameAr: string,
     *         nameEn: ?string,
     *         slug: ?string,
     *         sortOrder: ?int,
     *         isActive: ?bool,
     *         errors: list<string>,
     *         warnings: list<string>
     *     }>
     * }
     */
    public function review(UploadedFile $file): array
    {
        $this->assertValidFile($file);

        $rows = $this->readRows($file);
        $reviewRows = [];
        $toUpdate = 0;
        $toCreate = 0;
        $skipped = 0;

        /** @var array<string, bool> $seenSlugs */
        $seenSlugs = [];
        /** @var array<string, bool> $seenArabicNames */
        $seenArabicNames = [];

        foreach ($rows as $index => $raw) {
            // +2: row 1 is the header, $index is 0-based.
            $rowNumber = $index + 2;
            $parsed = $this->parseRow($raw, $rowNumber, $seenSlugs, $seenArabicNames);

            if ($parsed['action'] === 'update') {
                $toUpdate++;
            } elseif ($parsed['action'] === 'create') {
                $toCreate++;
            } else {
                $skipped++;
            }

            $reviewRows[] = $parsed;
        }

        $review = [
            'token' => (string) Str::uuid(),
            'fileName' => $file->getClientOriginalName(),
            'totalRows' => count($rows),
            'toUpdate' => $toUpdate,
            'toCreate' => $toCreate,
            'skipped' => $skipped,
            'rows' => $reviewRows,
        ];

        Cache::put($this->cacheKey($review['token']), $review, now()->addMinutes(self::REVIEW_TTL_MINUTES));

        return $review;
    }

    /**
     * Applies a previously reviewed import in a single transaction.
     * The token is single-use and forgotten even when nothing is applied.
     *
     * @return array{updated: int, created: int}
     */
    public function confirm(string $token): array
    {
        $review = Cache::pull($this->cacheKey($token));

        if (! is_array($review) || ! isset($review['rows']) || ! is_array($review['rows'])) {
            return ['updated' => 0, 'created' => 0];
        }

        $updated = 0;
        $created = 0;

        DB::transaction(function () use ($review, &$updated, &$created): void {
            /** @var array<int, array<string, mixed>> $rows */
            $rows = $review['rows'];

            foreach ($rows as $row) {
                if ($row['action'] === 'skip' || $row['errors'] !== []) {
                    continue;
                }

                $nameAr = (string) $row['nameAr'];
                $nameEn = is_string($row['nameEn']) && $row['nameEn'] !== '' ? $row['nameEn'] : null;
                $slug = is_string($row['slug']) && $row['slug'] !== '' ? $row['slug'] : null;
                $sortOrder = is_int($row['sortOrder']) ? $row['sortOrder'] : null;
                $isActive = is_bool($row['isActive']) ? $row['isActive'] : null;

                if ($row['action'] === 'update' && is_int($row['categoryId'])) {
                    $category = ProductCategory::query()->find($row['categoryId']);

                    if ($category === null) {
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
                ]);
                $created++;
            }
        });

        return ['updated' => $updated, 'created' => $created];
    }

    /** Streams all product categories as an .xlsx file matching HEADERS. */
    public function export(): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([self::HEADERS], null, 'A1');

        $rowNumber = 2;

        ProductCategory::query()->ordered()->chunk(200, function ($categories) use ($sheet, &$rowNumber): void {
            foreach ($categories as $category) {
                $nameEn = trim((string) $category->getTranslation('name', 'en', false));

                $sheet->fromArray([[
                    $category->getTranslation('name', 'ar', true),
                    $nameEn !== '' ? $nameEn : null,
                    $category->slug,
                    $category->sort_order,
                    $category->is_active ? 'نعم' : 'لا',
                ]], null, 'A'.$rowNumber);
                $rowNumber++;
            }
        });

        $fileName = 'tiqnia-product-categories-'.now()->format('Y-m-d').'.xlsx';

        return response()->streamDownload(function () use ($spreadsheet): void {
            (new Xlsx($spreadsheet))->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function assertValidFile(UploadedFile $file): void
    {
        if (! $file->isValid()
            || $file->getSize() === false
            || $file->getSize() > self::MAX_BYTES
            || ! in_array(strtolower((string) $file->getClientOriginalExtension()), ['xlsx'], true)
        ) {
            throw new InvalidArgumentException('Invalid categories file. Only .xlsx up to 5 MB is accepted.');
        }
    }

    /**
     * @return list<array<int, mixed>>
     */
    private function readRows(UploadedFile $file): array
    {
        $path = $file->getRealPath();

        if ($path === false) {
            return [];
        }

        $spreadsheet = IOFactory::load($path);
        $sheet = $spreadsheet->getActiveSheet();
        $all = $sheet->toArray(null, true, true, false);

        if ($all === []) {
            throw new InvalidArgumentException('The file is empty.');
        }

        $header = array_map(
            static fn ($value): string => trim((string) $value),
            array_slice($all[0], 0, count(self::HEADERS)),
        );

        if ($header !== self::HEADERS) {
            throw new InvalidArgumentException('Header row does not match the categories template (5 columns, same order).');
        }

        $rows = [];

        foreach (array_slice($all, 1) as $rawRow) {
            $cells = array_slice($rawRow, 0, count(self::HEADERS));

            if (array_filter(array_map(static fn ($v): string => trim((string) $v), $cells)) === []) {
                continue;
            }

            $rows[] = $cells;
        }

        return $rows;
    }

    /**
     * @param  array<int, mixed>  $raw
     * @param  array<string, bool>  $seenSlugs
     * @param  array<string, bool>  $seenArabicNames
     * @return array{
     *     row: int,
     *     action: string,
     *     categoryId: ?int,
     *     nameAr: string,
     *     nameEn: ?string,
     *     slug: ?string,
     *     sortOrder: ?int,
     *     isActive: ?bool,
     *     errors: list<string>,
     *     warnings: list<string>
     * }
     */
    private function parseRow(array $raw, int $rowNumber, array &$seenSlugs, array &$seenArabicNames): array
    {
        $errors = [];
        $warnings = [];

        $nameAr = trim((string) ($raw[0] ?? ''));
        $nameEn = trim((string) ($raw[1] ?? ''));
        $slug = strtolower(trim((string) ($raw[2] ?? '')));
        $rawSortOrder = $raw[3] ?? null;
        $rawIsActive = $raw[4] ?? null;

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

        $sortOrder = $this->parseSortOrder($rawSortOrder, $errors);
        $isActive = $this->parseBoolean($rawIsActive, $errors);

        if ($slug !== '' && isset($seenSlugs[$slug])) {
            $errors[] = "Duplicate slug in file: {$slug}.";
        }

        if ($nameAr !== '' && isset($seenArabicNames[$nameAr])) {
            $errors[] = "Duplicate Arabic category name in file: {$nameAr}.";
        }

        $action = 'skip';
        $categoryId = null;

        if ($errors === []) {
            $existing = null;

            if ($slug !== '') {
                $existing = ProductCategory::query()->where('slug', $slug)->first();
            }

            if ($existing === null) {
                $existing = ProductCategory::query()->where('name->ar', $nameAr)->first();
            }

            if ($existing !== null) {
                $action = 'update';
                $categoryId = $existing->id;

                if ($slug !== '' && $slug !== $existing->slug) {
                    $warnings[] = "Slug will be updated from {$existing->slug} to {$slug}.";
                }
            } else {
                $action = 'create';

                if ($slug === '') {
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
            'action' => $action,
            'categoryId' => $categoryId,
            'nameAr' => $nameAr,
            'nameEn' => $nameEn !== '' ? $nameEn : null,
            'slug' => $slug !== '' ? $slug : null,
            'sortOrder' => $sortOrder,
            'isActive' => $isActive,
            'errors' => $errors,
            'warnings' => $warnings,
        ];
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
