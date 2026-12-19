<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\NavigationLocation;
use App\Models\Faq;
use App\Models\NavigationItem;
use App\Models\Page;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\Service;
use App\Models\Testimonial;
use App\Services\SectionExcel\SectionRowExporter;
use App\Services\SectionExcel\SectionRowImporter;
use App\Settings\StoreSettings;
use App\Support\Money;
use App\Support\SpreadsheetFileReader;
use BackedEnum;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class SectionExcelService
{
    public const SECTION_SERVICES = 'services';

    public const SECTION_PROJECTS = 'projects';

    public const SECTION_PROJECT_CATEGORIES = 'project_categories';

    public const SECTION_PAGES = 'pages';

    public const SECTION_FAQS = 'faqs';

    public const SECTION_TESTIMONIALS = 'testimonials';

    public const SECTION_NAVIGATION_ITEMS = 'navigation_items';

    public const SECTION_PRODUCTS = 'products';

    public const SECTION_PRODUCT_CATEGORIES = 'product_categories';

    private const REVIEW_TTL_MINUTES = 30;

    /**
     * @var array<string, list<string>>
     */
    public const HEADERS = [
        self::SECTION_SERVICES => [
            'Slug',
            'العنوان بالعربية',
            'العنوان بالإنجليزية',
            'الوصف المختصر بالعربية',
            'الوصف المختصر بالإنجليزية',
            'الوصف الكامل بالعربية',
            'الوصف الكامل بالإنجليزية',
            'نص الزر بالعربية',
            'نص الزر بالإنجليزية',
            'عنوان SEO بالعربية',
            'عنوان SEO بالإنجليزية',
            'وصف SEO بالعربية',
            'وصف SEO بالإنجليزية',
            'الترتيب',
            'منشور (0/1)',
        ],
        self::SECTION_PROJECTS => [
            'Slug',
            'سلاغ التصنيف',
            'سلاغ الخدمة',
            'العنوان بالعربية',
            'العنوان بالإنجليزية',
            'الملخص بالعربية',
            'الملخص بالإنجليزية',
            'التحدي بالعربية',
            'التحدي بالإنجليزية',
            'الحل بالعربية',
            'الحل بالإنجليزية',
            'الموقع بالعربية',
            'الموقع بالإنجليزية',
            'سنة التنفيذ',
            'عنوان SEO بالعربية',
            'عنوان SEO بالإنجليزية',
            'وصف SEO بالعربية',
            'وصف SEO بالإنجليزية',
            'نموذج توضيحي (0/1)',
            'مميز (0/1)',
            'الترتيب',
            'منشور (0/1)',
        ],
        self::SECTION_PROJECT_CATEGORIES => [
            'Slug',
            'الاسم بالعربية',
            'الاسم بالإنجليزية',
            'الترتيب',
            'مفعل (0/1)',
        ],
        self::SECTION_PAGES => [
            'Slug',
            'العنوان بالعربية',
            'العنوان بالإنجليزية',
            'عنوان SEO بالعربية',
            'عنوان SEO بالإنجليزية',
            'وصف SEO بالعربية',
            'وصف SEO بالإنجليزية',
            'منشور (0/1)',
        ],
        self::SECTION_FAQS => [
            'ID',
            'سلاغ الخدمة',
            'السؤال بالعربية',
            'السؤال بالإنجليزية',
            'الإجابة بالعربية',
            'الإجابة بالإنجليزية',
            'الترتيب',
            'منشور (0/1)',
        ],
        self::SECTION_TESTIMONIALS => [
            'ID',
            'الاسم بالعربية',
            'الاسم بالإنجليزية',
            'الصفة بالعربية',
            'الصفة بالإنجليزية',
            'رأي العميل بالعربية',
            'رأي العميل بالإنجليزية',
            'التقييم (1-5)',
            'مميز (0/1)',
            'الترتيب',
            'منشور (0/1)',
        ],
        self::SECTION_NAVIGATION_ITEMS => [
            'ID',
            'الموقع',
            'العنوان بالعربية',
            'العنوان بالإنجليزية',
            'الرابط',
            'فتح في تبويب جديد (0/1)',
            'زر بارز (0/1)',
            'الترتيب',
            'ظاهر (0/1)',
        ],
    ];

    private readonly SectionRowExporter $rowExporter;

    private readonly SectionRowImporter $rowImporter;

    public function __construct(
        private readonly SafeUrlValidator $urlValidator,
        ?SectionRowExporter $rowExporter = null,
        ?SectionRowImporter $rowImporter = null,
    ) {
        $this->rowExporter = $rowExporter ?? new SectionRowExporter;
        $this->rowImporter = $rowImporter ?? new SectionRowImporter($this->urlValidator);
    }

    /**
     * Returns [columnIndex => headerLabel] for selectable export columns
     * (index 0 is the mandatory identifier column always included for safe re-import).
     *
     * @return array<int, string>
     */
    public function columnOptions(string $section): array
    {
        $headers = $this->headersForSection($section);
        $options = [];

        foreach ($headers as $idx => $label) {
            if ($idx === 0) {
                continue;
            }
            $options[$idx] = $label;
        }

        return $options;
    }

    /**
     * @return list<string>
     */
    public function headersForSection(string $section): array
    {
        if ($section === self::SECTION_PRODUCTS) {
            return StoreInventoryExcelService::HEADERS;
        }

        if ($section === self::SECTION_PRODUCT_CATEGORIES) {
            return ProductCategoryExcelService::HEADERS;
        }

        if (! isset(self::HEADERS[$section])) {
            throw new InvalidArgumentException("Unsupported section: {$section}");
        }

        return self::HEADERS[$section];
    }

    /**
     * Builds the full-page Export Preview table across all 9 supported sections.
     *
     * @return array{
     *     columns: list<string>,
     *     rows: list<array{id: int, cells: list<string>}>
     * }
     */
    public function exportPreview(string $section): array
    {
        $headers = $this->headersForSection($section);
        $entries = $this->entriesForSection($section, null);

        $previewRows = array_map(
            static fn (array $entry): array => [
                'id' => $entry['id'],
                'cells' => array_map(
                    static fn (mixed $v): string => Str::limit(trim((string) ($v instanceof BackedEnum ? $v->value : ($v ?? ''))), 80),
                    $entry['cells'],
                ),
            ],
            $entries,
        );

        return [
            'columns' => $headers,
            'rows' => $previewRows,
        ];
    }

    /**
     * Exports all or selected rows and all or selected columns (always keeping column 0 identifier).
     *
     * @param  list<int>|null  $selectedIds
     * @param  list<int>|null  $selectedColumns
     */
    public function export(string $section, ?array $selectedIds = null, ?array $selectedColumns = null): StreamedResponse
    {
        if ($selectedColumns === null) {
            if ($section === self::SECTION_PRODUCTS) {
                return app(StoreInventoryExcelService::class)->export($selectedIds);
            }

            if ($section === self::SECTION_PRODUCT_CATEGORIES) {
                return app(ProductCategoryExcelService::class)->export($selectedIds);
            }
        }

        $allHeaders = $this->headersForSection($section);
        $maxIndex = count($allHeaders) - 1;

        if ($selectedColumns !== null && $selectedColumns !== []) {
            $indices = [0];
            foreach ($selectedColumns as $colIdx) {
                if ($colIdx >= 1 && $colIdx <= $maxIndex && ! in_array($colIdx, $indices, true)) {
                    $indices[] = $colIdx;
                }
            }
            sort($indices);
        } else {
            $indices = range(0, $maxIndex);
        }

        $headers = array_map(static fn (int $i): string => $allHeaders[$i], $indices);
        $entries = $this->entriesForSection($section, $selectedIds);

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([$headers], null, 'A1');

        $rowNumber = 2;
        foreach ($entries as $entry) {
            $projected = array_map(static function (int $i) use ($entry): mixed {
                $val = $entry['cells'][$i] ?? '';

                return $val instanceof BackedEnum ? $val->value : $val;
            }, $indices);
            $sheet->fromArray([$projected], null, 'A'.$rowNumber, true);
            $rowNumber++;
        }

        $filePrefix = str_replace('_', '-', $section);
        $fileName = $filePrefix.'-'.now()->format('Y-m-d').'.xlsx';

        return SpreadsheetFileReader::streamXlsx($spreadsheet, $fileName, count($headers));
    }

    /**
     * Loads a previously cached import review by token (used when redirecting from upload popup to full-page review).
     *
     * @return array{
     *     token: string,
     *     section: string,
     *     fileName: string,
     *     columns: list<string>,
     *     presentIndices: list<int>,
     *     totalRows: int,
     *     newCount: int,
     *     modifiedCount: int,
     *     unchangedCount: int,
     *     errorCount: int,
     *     rows: list<array{
     *         rowNumber: int,
     *         status: string,
     *         label: string,
     *         error: ?string,
     *         changes: list<array{label: string, from: string, to: string}>,
     *         cells: list<string>,
     *         raw: array<int, mixed>
     *     }>
     * }|null
     */
    public function loadReview(string $section, string $token): ?array
    {
        if ($token === '') {
            return null;
        }

        $cached = Cache::get($this->reviewCacheKey($token));

        if (! is_array($cached) || ($cached['section'] ?? '') !== $section) {
            return null;
        }

        /** @var array{token: string, section: string, fileName: string, columns: list<string>, presentIndices: list<int>, totalRows: int, newCount: int, modifiedCount: int, unchangedCount: int, errorCount: int, rows: list<array{rowNumber: int, status: string, label: string, error: ?string, changes: list<array{label: string, from: string, to: string}>, cells: list<string>, raw: array<int, mixed>}>} $cached */
        return $cached;
    }

    /**
     * Parses, validates, and diffs an uploaded file (full or partial-column export) against the database without writing.
     *
     * @return array{
     *     token: string,
     *     section: string,
     *     fileName: string,
     *     columns: list<string>,
     *     presentIndices: list<int>,
     *     totalRows: int,
     *     newCount: int,
     *     modifiedCount: int,
     *     unchangedCount: int,
     *     errorCount: int,
     *     rows: list<array{
     *         rowNumber: int,
     *         status: string,
     *         label: string,
     *         error: ?string,
     *         changes: list<array{label: string, from: string, to: string}>,
     *         cells: list<string>,
     *         raw: array<int, mixed>
     *     }>
     * }
     */
    public function review(string $section, UploadedFile $file): array
    {
        if (! isset(self::HEADERS[$section])) {
            throw new InvalidArgumentException("Unsupported section: {$section}");
        }

        $all = SpreadsheetFileReader::readAllRows($file);

        if ($all === []) {
            throw new InvalidArgumentException('The uploaded file is empty.');
        }

        $sectionHeaders = self::HEADERS[$section];
        $headerLookup = [];
        foreach ($sectionHeaders as $canonicalIdx => $label) {
            $headerLookup[SpreadsheetFileReader::normalizeHeader($label)] = $canonicalIdx;
        }

        $incomingMap = [];
        $unknownHeaders = [];
        foreach ($all[0] as $fileColIdx => $rawHeader) {
            $norm = SpreadsheetFileReader::normalizeHeader($rawHeader);
            if ($norm === '') {
                continue;
            }
            if (isset($headerLookup[$norm])) {
                $canonicalIdx = $headerLookup[$norm];
                $incomingMap[$canonicalIdx] = $fileColIdx;
            } else {
                $unknownHeaders[] = $norm;
            }
        }

        // Reject an uploaded file whose header row exactly matches a different section's full template.
        $normalizedIncoming = array_values(array_filter(
            array_map(static fn (mixed $h): string => SpreadsheetFileReader::normalizeHeader($h), $all[0]),
            static fn (string $h): bool => $h !== '',
        ));
        foreach (self::HEADERS as $otherSection => $otherHeaders) {
            if ($otherSection === $section) {
                continue;
            }
            if ($normalizedIncoming === array_map(static fn (string $h): string => SpreadsheetFileReader::normalizeHeader($h), $otherHeaders)) {
                throw new InvalidArgumentException(
                    'Header row does not match this section export template. Please export this section first, edit the file, and re-upload it.'
                );
            }
        }

        if (! isset($incomingMap[0]) || count($incomingMap) < 2 || $unknownHeaders !== []) {
            throw new InvalidArgumentException(
                'Header row does not match this section export template. Please export this section first, edit the file, and re-upload it.'
            );
        }

        $presentIndices = array_keys($incomingMap);
        sort($presentIndices);
        $displayColumns = array_map(static fn (int $i): string => $sectionHeaders[$i], $presentIndices);

        $rows = [];
        $newCount = 0;
        $modifiedCount = 0;
        $unchangedCount = 0;
        $errorCount = 0;

        foreach (array_slice($all, 1) as $offset => $fileRow) {
            $rowNumber = $offset + 2;

            if ($this->isEmptyRow($fileRow)) {
                continue;
            }

            // Build canonical sparse row indexed by canonical column index (missing columns omitted)
            $canonicalRow = [];
            $displayCells = [];
            foreach ($presentIndices as $canonicalIdx) {
                $val = $fileRow[$incomingMap[$canonicalIdx]] ?? null;
                $canonicalRow[$canonicalIdx] = $val;
                $displayCells[] = Str::limit(trim((string) ($val ?? '')), 70);
            }

            $inspected = $this->inspectRow($section, $canonicalRow, $presentIndices, $rowNumber);

            match ($inspected['status']) {
                'new' => $newCount++,
                'modified' => $modifiedCount++,
                'unchanged' => $unchangedCount++,
                default => $errorCount++,
            };

            $rows[] = [
                'rowNumber' => $rowNumber,
                'status' => $inspected['status'],
                'label' => $inspected['label'],
                'error' => $inspected['error'],
                'changes' => $inspected['changes'],
                'cells' => $displayCells,
                'raw' => $canonicalRow,
            ];
        }

        $token = (string) Str::uuid();
        $payload = [
            'token' => $token,
            'section' => $section,
            'fileName' => $file->getClientOriginalName(),
            'columns' => $displayColumns,
            'presentIndices' => $presentIndices,
            'totalRows' => count($rows),
            'newCount' => $newCount,
            'modifiedCount' => $modifiedCount,
            'unchangedCount' => $unchangedCount,
            'errorCount' => $errorCount,
            'rows' => $rows,
        ];

        Cache::put($this->reviewCacheKey($token), $payload, now()->addMinutes(self::REVIEW_TTL_MINUTES));

        return $payload;
    }

    /**
     * Applies only the selected rows (and only the columns present in the uploaded file).
     *
     * @param  list<int>|null  $selectedRows
     * @return array{created: int, updated: int, skipped: int, errors: list<string>}
     */
    public function confirm(string $section, string $token, ?array $selectedRows = null): array
    {
        $review = Cache::pull($this->reviewCacheKey($token));

        if (! is_array($review) || ($review['section'] ?? '') !== $section || ! is_array($review['rows'] ?? null)) {
            throw new InvalidArgumentException('Import review session expired. Please upload the file again.');
        }

        $selectedLookup = $selectedRows !== null ? array_fill_keys($selectedRows, true) : null;
        $created = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];

        DB::transaction(function () use ($section, $review, $selectedLookup, &$created, &$updated, &$skipped, &$errors): void {
            /** @var list<array{rowNumber: int, status: string, label: string, error: ?string, changes: list<array{label: string, from: string, to: string}>, cells: list<string>, raw: array<int, mixed>}> $rows */
            $rows = $review['rows'];

            foreach ($rows as $entry) {
                $rowNumber = $entry['rowNumber'];

                if ($entry['status'] === 'error') {
                    if ($entry['error'] !== null) {
                        $errors[] = $entry['error'];
                    }
                    $skipped++;

                    continue;
                }

                if ($selectedLookup !== null) {
                    if (! isset($selectedLookup[$rowNumber])) {
                        $skipped++;

                        continue;
                    }
                } elseif (! in_array($entry['status'], ['new', 'modified'], true)) {
                    $skipped++;

                    continue;
                }

                $outcome = match ($section) {
                    self::SECTION_SERVICES => $this->importServiceRow($entry['raw'], $rowNumber, $errors),
                    self::SECTION_PROJECTS => $this->importProjectRow($entry['raw'], $rowNumber, $errors),
                    self::SECTION_PROJECT_CATEGORIES => $this->importProjectCategoryRow($entry['raw'], $rowNumber, $errors),
                    self::SECTION_PAGES => $this->importPageRow($entry['raw'], $rowNumber, $errors),
                    self::SECTION_FAQS => $this->importFaqRow($entry['raw'], $rowNumber, $errors),
                    self::SECTION_TESTIMONIALS => $this->importTestimonialRow($entry['raw'], $rowNumber, $errors),
                    self::SECTION_NAVIGATION_ITEMS => $this->importNavigationItemRow($entry['raw'], $rowNumber, $errors),
                    default => 'skipped',
                };

                match ($outcome) {
                    'created' => $created++,
                    'updated' => $updated++,
                    default => $skipped++,
                };
            }
        });

        SiteShellData::flushCache();

        return [
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
            'errors' => $errors,
        ];
    }

    /**
     * @return array{created: int, updated: int, skipped: int, errors: list<string>}
     */
    public function import(string $section, UploadedFile $file): array
    {
        $review = $this->review($section, $file);

        return $this->confirm($section, $review['token']);
    }

    /**
     * @param  array<int, mixed>  $row
     * @param  list<int>  $presentIndices
     * @return array{status: string, label: string, error: ?string, changes: list<array{label: string, from: string, to: string}>}
     */
    private function inspectRow(string $section, array $row, array $presentIndices, int $rowNumber): array
    {
        $headers = self::HEADERS[$section];
        $diffIndices = array_values(array_filter($presentIndices, static fn (int $i): bool => $i !== 0));

        if ($section === self::SECTION_SERVICES) {
            $slug = strtolower(trim((string) ($row[0] ?? '')));
            if ($slug === '' || preg_match('/^[a-z0-9-]+$/', $slug) !== 1) {
                return ['status' => 'error', 'label' => "Row {$rowNumber}", 'error' => "Row {$rowNumber}: Invalid or empty service slug.", 'changes' => []];
            }
            $existing = Service::query()->where('slug', $slug)->first();
            $titleAr = trim((string) ($row[1] ?? ''));
            if ($existing === null) {
                if ($titleAr === '') {
                    return ['status' => 'error', 'label' => "Row {$rowNumber}", 'error' => "Row {$rowNumber}: Missing Arabic title for new service.", 'changes' => []];
                }

                return ['status' => 'new', 'label' => $titleAr." ({$slug})", 'error' => null, 'changes' => []];
            }
            $changes = $this->diffCells($headers, $this->serviceCells($existing), $row, $diffIndices);

            return ['status' => $changes === [] ? 'unchanged' : 'modified', 'label' => ($titleAr !== '' ? $titleAr : $slug)." ({$slug})", 'error' => null, 'changes' => $changes];
        }

        if ($section === self::SECTION_PROJECTS) {
            $slug = strtolower(trim((string) ($row[0] ?? '')));
            if ($slug === '' || preg_match('/^[a-z0-9-]+$/', $slug) !== 1) {
                return ['status' => 'error', 'label' => "Row {$rowNumber}", 'error' => "Row {$rowNumber}: Invalid or empty project slug.", 'changes' => []];
            }
            $existing = Project::query()->with(['category:id,slug', 'service:id,slug'])->where('slug', $slug)->first();
            $titleAr = trim((string) ($row[3] ?? ''));
            if ($existing === null) {
                if ($titleAr === '') {
                    return ['status' => 'error', 'label' => "Row {$rowNumber}", 'error' => "Row {$rowNumber}: Missing Arabic project title.", 'changes' => []];
                }

                return ['status' => 'new', 'label' => $titleAr." ({$slug})", 'error' => null, 'changes' => []];
            }
            $changes = $this->diffCells($headers, $this->projectCells($existing), $row, $diffIndices);

            return ['status' => $changes === [] ? 'unchanged' : 'modified', 'label' => ($titleAr !== '' ? $titleAr : $slug)." ({$slug})", 'error' => null, 'changes' => $changes];
        }

        if ($section === self::SECTION_PROJECT_CATEGORIES) {
            $slug = strtolower(trim((string) ($row[0] ?? '')));
            $nameAr = trim((string) ($row[1] ?? ''));
            $nameEn = trim((string) ($row[2] ?? ''));
            $resolvedSlug = $slug !== '' ? $slug : (Str::slug($nameEn !== '' ? $nameEn : $nameAr) ?: '');
            if ($resolvedSlug === '' || preg_match('/^[a-z0-9-]+$/', $resolvedSlug) !== 1) {
                return ['status' => 'error', 'label' => "Row {$rowNumber}", 'error' => "Row {$rowNumber}: Invalid or empty category slug.", 'changes' => []];
            }
            $existing = ProjectCategory::query()->where('slug', $resolvedSlug)->first();
            if ($existing === null) {
                if ($nameAr === '') {
                    return ['status' => 'error', 'label' => "Row {$rowNumber}", 'error' => "Row {$rowNumber}: Missing Arabic category name.", 'changes' => []];
                }

                return ['status' => 'new', 'label' => $nameAr." ({$resolvedSlug})", 'error' => null, 'changes' => []];
            }
            $changes = $this->diffCells($headers, $this->projectCategoryCells($existing), $row, $diffIndices);

            return ['status' => $changes === [] ? 'unchanged' : 'modified', 'label' => ($nameAr !== '' ? $nameAr : $resolvedSlug)." ({$resolvedSlug})", 'error' => null, 'changes' => $changes];
        }

        if ($section === self::SECTION_PAGES) {
            $slug = strtolower(trim((string) ($row[0] ?? '')));
            if ($slug === '' || preg_match('/^[a-z0-9-]+$/', $slug) !== 1) {
                return ['status' => 'error', 'label' => "Row {$rowNumber}", 'error' => "Row {$rowNumber}: Invalid or empty page slug.", 'changes' => []];
            }
            $existing = Page::query()->where('slug', $slug)->first();
            if ($existing === null) {
                return ['status' => 'error', 'label' => "Row {$rowNumber} ({$slug})", 'error' => "Row {$rowNumber}: Page '{$slug}' does not exist.", 'changes' => []];
            }
            $changes = $this->diffCells($headers, $this->pageCells($existing), $row, $diffIndices);
            $titleAr = trim((string) ($row[1] ?? ''));

            return ['status' => $changes === [] ? 'unchanged' : 'modified', 'label' => ($titleAr !== '' ? $titleAr : $slug)." (/{$slug})", 'error' => null, 'changes' => $changes];
        }

        if ($section === self::SECTION_FAQS) {
            $idRaw = trim((string) ($row[0] ?? ''));
            $existing = ($idRaw !== '' && is_numeric($idRaw)) ? Faq::query()->with('service:id,slug')->find((int) $idRaw) : null;
            $qAr = trim((string) ($row[2] ?? ''));
            $aAr = trim((string) ($row[4] ?? ''));
            if ($existing === null) {
                if ($qAr === '' || $aAr === '') {
                    return ['status' => 'error', 'label' => "Row {$rowNumber}", 'error' => "Row {$rowNumber}: Missing Arabic question or answer.", 'changes' => []];
                }

                return ['status' => 'new', 'label' => Str::limit($qAr, 60), 'error' => null, 'changes' => []];
            }
            $changes = $this->diffCells($headers, $this->faqCells($existing), $row, $diffIndices);

            return ['status' => $changes === [] ? 'unchanged' : 'modified', 'label' => Str::limit($qAr !== '' ? $qAr : "#{$existing->id}", 60), 'error' => null, 'changes' => $changes];
        }

        if ($section === self::SECTION_TESTIMONIALS) {
            $idRaw = trim((string) ($row[0] ?? ''));
            $existing = ($idRaw !== '' && is_numeric($idRaw)) ? Testimonial::query()->find((int) $idRaw) : null;
            $authorAr = trim((string) ($row[1] ?? ''));
            $quoteAr = trim((string) ($row[5] ?? ''));
            if ($existing === null) {
                if ($authorAr === '' || $quoteAr === '') {
                    return ['status' => 'error', 'label' => "Row {$rowNumber}", 'error' => "Row {$rowNumber}: Missing Arabic author name or quote.", 'changes' => []];
                }

                return ['status' => 'new', 'label' => $authorAr, 'error' => null, 'changes' => []];
            }
            $changes = $this->diffCells($headers, $this->testimonialCells($existing), $row, $diffIndices);

            return ['status' => $changes === [] ? 'unchanged' : 'modified', 'label' => $authorAr !== '' ? $authorAr : "#{$existing->id}", 'error' => null, 'changes' => $changes];
        }

        if ($section === self::SECTION_NAVIGATION_ITEMS) {
            $idRaw = trim((string) ($row[0] ?? ''));
            $existing = ($idRaw !== '' && is_numeric($idRaw)) ? NavigationItem::query()->find((int) $idRaw) : null;
            $locRaw = array_key_exists(1, $row) ? strtolower(trim((string) ($row[1] ?? ''))) : null;
            $url = array_key_exists(4, $row) ? trim((string) ($row[4] ?? '')) : null;
            if ($locRaw !== null && $locRaw !== '' && NavigationLocation::tryFrom($locRaw) === null) {
                return ['status' => 'error', 'label' => "Row {$rowNumber}", 'error' => "Row {$rowNumber}: Invalid navigation location.", 'changes' => []];
            }
            if ($url !== null && $url !== '' && ! $this->urlValidator->isSafeNavigationUrl($url)) {
                return ['status' => 'error', 'label' => "Row {$rowNumber}", 'error' => "Row {$rowNumber}: Unsafe URL '{$url}'.", 'changes' => []];
            }
            $labelAr = trim((string) ($row[2] ?? ''));
            if ($existing === null) {
                if ($locRaw === null || $locRaw === '' || $labelAr === '' || $url === null || $url === '') {
                    return ['status' => 'error', 'label' => "Row {$rowNumber}", 'error' => "Row {$rowNumber}: Missing required fields for new navigation item.", 'changes' => []];
                }

                return ['status' => 'new', 'label' => $labelAr." ({$url})", 'error' => null, 'changes' => []];
            }
            $changes = $this->diffCells($headers, $this->navigationItemCells($existing), $row, $diffIndices);

            return ['status' => $changes === [] ? 'unchanged' : 'modified', 'label' => $labelAr !== '' ? $labelAr : "#{$existing->id}", 'error' => null, 'changes' => $changes];
        }

        return ['status' => 'error', 'label' => "Row {$rowNumber}", 'error' => "Unsupported section {$section}.", 'changes' => []];
    }

    /**
     * @param  list<string>  $headers
     * @param  list<mixed>  $current
     * @param  array<int, mixed>  $incoming
     * @param  list<int>  $indices
     * @return list<array{label: string, from: string, to: string}>
     */
    private function diffCells(array $headers, array $current, array $incoming, array $indices): array
    {
        $changes = [];

        foreach ($indices as $i) {
            if (! array_key_exists($i, $incoming)) {
                continue;
            }

            $to = trim((string) ($incoming[$i] ?? ''));
            $fromVal = $current[$i] ?? '';
            $from = trim((string) ($fromVal instanceof BackedEnum ? $fromVal->value : $fromVal));

            if ($to === '' || $to === $from) {
                continue;
            }

            $changes[] = [
                'label' => $headers[$i] ?? "Col {$i}",
                'from' => $from !== '' ? Str::limit($from, 45) : '—',
                'to' => Str::limit($to, 45),
            ];
        }

        return $changes;
    }

    private function reviewCacheKey(string $token): string
    {
        return 'tiqnia.section_excel_review.'.$token;
    }

    /**
     * @param  list<int>|null  $selectedIds
     * @return list<array{id: int, cells: list<mixed>}>
     */
    private function entriesForSection(string $section, ?array $selectedIds): array
    {
        return match ($section) {
            self::SECTION_PRODUCTS => $this->exportProductsEntries($selectedIds),
            self::SECTION_PRODUCT_CATEGORIES => $this->exportProductCategoriesEntries($selectedIds),
            self::SECTION_SERVICES => $this->exportServicesEntries($selectedIds),
            self::SECTION_PROJECTS => $this->exportProjectsEntries($selectedIds),
            self::SECTION_PROJECT_CATEGORIES => $this->exportProjectCategoriesEntries($selectedIds),
            self::SECTION_PAGES => $this->exportPagesEntries($selectedIds),
            self::SECTION_FAQS => $this->exportFaqsEntries($selectedIds),
            self::SECTION_TESTIMONIALS => $this->exportTestimonialsEntries($selectedIds),
            self::SECTION_NAVIGATION_ITEMS => $this->exportNavigationItemsEntries($selectedIds),
            default => throw new InvalidArgumentException("Unsupported section: {$section}"),
        };
    }

    /**
     * @param  list<int>|null  $selectedIds
     * @return list<array{id: int, cells: list<mixed>}>
     */
    private function exportProductsEntries(?array $selectedIds): array
    {
        $defaultMinStock = app(StoreSettings::class)->low_stock_threshold;

        return Product::query()
            ->when($selectedIds !== null, static fn ($q) => $q->whereIn('id', $selectedIds))
            ->with('category')
            ->ordered()
            ->get()
            ->map(static fn (Product $product): array => [
                'id' => $product->id,
                'cells' => [
                    $product->barcode ?? '',
                    $product->getTranslation('name', 'ar', true),
                    $product->category !== null ? $product->category->getTranslation('name', 'ar', true) : '',
                    Money::toEgp($product->sale_price),
                    $product->cost_price === null ? null : Money::toEgp($product->cost_price),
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
                ],
            ])
            ->values()
            ->all();
    }

    /**
     * @param  list<int>|null  $selectedIds
     * @return list<array{id: int, cells: list<mixed>}>
     */
    private function exportProductCategoriesEntries(?array $selectedIds): array
    {
        return ProductCategory::query()
            ->when($selectedIds !== null, static fn ($q) => $q->whereIn('id', $selectedIds))
            ->withCount('products')
            ->ordered()
            ->get()
            ->map(static fn (ProductCategory $category): array => [
                'id' => $category->id,
                'cells' => [
                    $category->getTranslation('name', 'ar', true),
                    (string) $category->getTranslation('name', 'en', false),
                    (int) $category->products_count,
                ],
            ])
            ->values()
            ->all();
    }

    /** @return list<mixed> */
    private function serviceCells(Service $service): array
    {
        return $this->rowExporter->serviceCells($service);
    }

    /** @return list<mixed> */
    private function projectCells(Project $project): array
    {
        return $this->rowExporter->projectCells($project);
    }

    /** @return list<mixed> */
    private function projectCategoryCells(ProjectCategory $category): array
    {
        return $this->rowExporter->projectCategoryCells($category);
    }

    /** @return list<mixed> */
    private function pageCells(Page $page): array
    {
        return $this->rowExporter->pageCells($page);
    }

    /** @return list<mixed> */
    private function faqCells(Faq $faq): array
    {
        return $this->rowExporter->faqCells($faq);
    }

    /** @return list<mixed> */
    private function testimonialCells(Testimonial $item): array
    {
        return $this->rowExporter->testimonialCells($item);
    }

    /** @return list<mixed> */
    private function navigationItemCells(NavigationItem $item): array
    {
        return $this->rowExporter->navigationItemCells($item);
    }

    /**
     * @param  list<int>|null  $selectedIds
     * @return list<array{id: int, cells: list<mixed>}>
     */
    private function exportServicesEntries(?array $selectedIds): array
    {
        return $this->rowExporter->exportServicesEntries($selectedIds);
    }

    /**
     * @param  list<int>|null  $selectedIds
     * @return list<array{id: int, cells: list<mixed>}>
     */
    private function exportProjectsEntries(?array $selectedIds): array
    {
        return $this->rowExporter->exportProjectsEntries($selectedIds);
    }

    /**
     * @param  list<int>|null  $selectedIds
     * @return list<array{id: int, cells: list<mixed>}>
     */
    private function exportProjectCategoriesEntries(?array $selectedIds): array
    {
        return $this->rowExporter->exportProjectCategoriesEntries($selectedIds);
    }

    /**
     * @param  list<int>|null  $selectedIds
     * @return list<array{id: int, cells: list<mixed>}>
     */
    private function exportPagesEntries(?array $selectedIds): array
    {
        return $this->rowExporter->exportPagesEntries($selectedIds);
    }

    /**
     * @param  list<int>|null  $selectedIds
     * @return list<array{id: int, cells: list<mixed>}>
     */
    private function exportFaqsEntries(?array $selectedIds): array
    {
        return $this->rowExporter->exportFaqsEntries($selectedIds);
    }

    /**
     * @param  list<int>|null  $selectedIds
     * @return list<array{id: int, cells: list<mixed>}>
     */
    private function exportTestimonialsEntries(?array $selectedIds): array
    {
        return $this->rowExporter->exportTestimonialsEntries($selectedIds);
    }

    /**
     * @param  list<int>|null  $selectedIds
     * @return list<array{id: int, cells: list<mixed>}>
     */
    private function exportNavigationItemsEntries(?array $selectedIds): array
    {
        return $this->rowExporter->exportNavigationItemsEntries($selectedIds);
    }

    /**
     * @param  array<int, mixed>  $row
     * @param  list<string>  $errors
     */
    private function importServiceRow(array $row, int $rowNumber, array &$errors): string
    {
        return $this->rowImporter->importServiceRow($row, $rowNumber, $errors);
    }

    /**
     * @param  array<int, mixed>  $row
     * @param  list<string>  $errors
     */
    private function importProjectRow(array $row, int $rowNumber, array &$errors): string
    {
        return $this->rowImporter->importProjectRow($row, $rowNumber, $errors);
    }

    /**
     * @param  array<int, mixed>  $row
     * @param  list<string>  $errors
     */
    private function importProjectCategoryRow(array $row, int $rowNumber, array &$errors): string
    {
        return $this->rowImporter->importProjectCategoryRow($row, $rowNumber, $errors);
    }

    /**
     * @param  array<int, mixed>  $row
     * @param  list<string>  $errors
     */
    private function importPageRow(array $row, int $rowNumber, array &$errors): string
    {
        return $this->rowImporter->importPageRow($row, $rowNumber, $errors);
    }

    /**
     * @param  array<int, mixed>  $row
     * @param  list<string>  $errors
     */
    private function importFaqRow(array $row, int $rowNumber, array &$errors): string
    {
        return $this->rowImporter->importFaqRow($row, $rowNumber, $errors);
    }

    /**
     * @param  array<int, mixed>  $row
     * @param  list<string>  $errors
     */
    private function importTestimonialRow(array $row, int $rowNumber, array &$errors): string
    {
        return $this->rowImporter->importTestimonialRow($row, $rowNumber, $errors);
    }

    /**
     * @param  array<int, mixed>  $row
     * @param  list<string>  $errors
     */
    private function importNavigationItemRow(array $row, int $rowNumber, array &$errors): string
    {
        return $this->rowImporter->importNavigationItemRow($row, $rowNumber, $errors);
    }

    /**
     * @param  array<int, mixed>  $row
     */
    private function isEmptyRow(array $row): bool
    {
        return $this->rowImporter->isEmptyRow($row);
    }
}
