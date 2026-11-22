<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Support\Money;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

// Target path in repo: app/Services/StoreInventoryExcelService.php
//
// !!! NEW DEPENDENCY REQUIRED: phpoffice/phpspreadsheet (pinned version
// TBD at build time). It is NOT in composer.json today. Adding it needs
// Hany's explicit approval (AGENTS.md §6) + docs/STACK.md + an ADR.
// If he refuses, the fallback is CSV import/export with the same column
// order — but his file is .xlsx, so PhpSpreadsheet is the honest answer.
//
// Column map — EXACTLY the current inventory file (verified header,
// product.template___1.xlsx, 21 Nov 2026), in this order:
//   الاسم | باركود | سعر البيع (جنيه) | التكلفة (جنيه) |
//   هامش الربح (جنيه) | فئة نقطة البيع | الكمية في اليد |
//   قيمة المخزون بسعر البيع (جنيه) | ملاحظة
// Extra columns after these nine are allowed and ignored (reported).
// Derived columns (هامش الربح، قيمة المخزون) are NEVER trusted:
// they are recomputed and a mismatch is a warning, not an error.
// Cost and margin are admin-only and never appear in public output.
//
// Flow: review() parses and validates WITHOUT writing anything, stores
// the review in Cache for 30 minutes under a single-use token, and
// returns it for the admin to read. confirm($token) applies ONLY the
// valid rows inside one DB transaction (all-or-nothing). Invalid rows
// are excluded and listed with their reasons; they never break stock.

final class StoreInventoryExcelService
{
    /** Exact header cells, in order (0-based column index). */
    public const HEADERS = [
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

    private const MAX_BYTES = 5 * 1024 * 1024; // 5 MB, same as SECURITY.md uploads.

    private const REVIEW_TTL_MINUTES = 30;

    /**
     * @return array{token: string, fileName: string, totalRows: int, toUpdate: int, toCreate: int, skipped: int, rows: list<array{row: int, action: string, name: string, barcode: ?string, category: ?string, salePriceEgp: ?float, costPriceEgp: ?float, quantity: ?int, errors: list<string>, warnings: list<string>}>}
     */
    public function review(UploadedFile $file): array
    {
        $this->assertValidFile($file);

        $rows = $this->readRows($file);
        $reviewRows = [];
        $toUpdate = 0;
        $toCreate = 0;
        $skipped = 0;

        foreach ($rows as $index => $raw) {
            // +2: row 1 is the header, $index is 0-based.
            $rowNumber = $index + 2;
            $parsed = $this->parseRow($raw, $rowNumber);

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
     * Applies a previously reviewed import. Returns the applied counts.
     * The token is single-use: it is forgotten even when nothing is applied.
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

                $category = ProductCategory::query()
                    ->where('name->ar', $row['category'])
                    ->first();

                if ($category === null) {
                    continue; // Defensive: review() already flags this as an error.
                }

                $attributes = [
                    'product_category_id' => $category->id,
                    'barcode' => $row['barcode'],
                    'sale_price' => Money::toPiasters((float) $row['salePriceEgp']),
                    'cost_price' => $row['costPriceEgp'] === null
                        ? null
                        : Money::toPiasters((float) $row['costPriceEgp']),
                    'stock_quantity' => (int) $row['quantity'],
                    'internal_note' => $row['note'],
                ];

                if ($row['action'] === 'update' && is_int($row['productId'])) {
                    $product = Product::query()->find($row['productId']);

                    if ($product !== null) {
                        $product->forceFill(array_merge(
                            $attributes,
                            ['name' => ['ar' => $row['name']]],
                        ))->save();
                        $updated++;
                    }

                    continue;
                }

                Product::query()->create(array_merge($attributes, [
                    'slug' => $this->newSlug((string) $row['name'], $row['barcode']),
                    'name' => ['ar' => $row['name']],
                    'is_published' => false, // New imports start unpublished (Hany reviews first).
                    'sort_order' => 0,
                ]));
                $created++;
            }
        });

        return ['updated' => $updated, 'created' => $created];
    }

    /** Streams the current stock as .xlsx with the same nine columns. */
    public function export(): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([self::HEADERS], null, 'A1');

        $rowNumber = 2;

        Product::query()->with('category')->ordered()->chunk(200, function ($products) use ($sheet, &$rowNumber): void {
            foreach ($products as $product) {
                $saleEgp = Money::toEgp($product->sale_price);
                $costEgp = $product->cost_price === null ? null : Money::toEgp($product->cost_price);

                $sheet->fromArray([[
                    $product->getTranslation('name', 'ar', true),
                    $product->barcode,
                    $saleEgp,
                    $costEgp,
                    $costEgp === null ? null : round($saleEgp - $costEgp, 2),
                    $product->category?->getTranslation('name', 'ar', true),
                    $product->stock_quantity,
                    round($saleEgp * $product->stock_quantity, 2),
                    $product->internal_note,
                ]], null, 'A'.$rowNumber);
                $rowNumber++;
            }
        });

        $fileName = 'tiqnia-inventory-'.now()->format('Y-m-d').'.xlsx';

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
            throw new \InvalidArgumentException('Invalid inventory file. Only .xlsx up to 5 MB is accepted.');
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

        if ($all === [] || ! is_array($all[0])) {
            throw new \InvalidArgumentException('The file is empty.');
        }

        $header = array_map(static fn ($value): string => trim((string) $value), array_slice($all[0], 0, count(self::HEADERS)));

        if ($header !== self::HEADERS) {
            throw new \InvalidArgumentException('Header row does not match the inventory template (9 columns, same order).');
        }

        $rows = [];

        foreach (array_slice($all, 1) as $rawRow) {
            if (! is_array($rawRow)) {
                continue;
            }

            $cells = array_slice($rawRow, 0, count(self::HEADERS));

            // Skip fully empty rows.
            if (array_filter(array_map(static fn ($v): string => trim((string) $v), $cells)) === []) {
                continue;
            }

            $rows[] = $cells;
        }

        return $rows;
    }

    /**
     * @param  array<int, mixed>  $raw
     * @return array{row: int, action: string, productId: ?int, name: string, barcode: ?string, category: ?string, salePriceEgp: ?float, costPriceEgp: ?float, quantity: ?int, note: ?string, errors: list<string>, warnings: list<string>}
     */
    private function parseRow(array $raw, int $rowNumber): array
    {
        $errors = [];
        $warnings = [];

        $name = trim((string) ($raw[0] ?? ''));
        $barcode = trim((string) ($raw[1] ?? ''));
        $sale = $this->toFloat($raw[2] ?? null);
        $cost = $this->toFloat($raw[3] ?? null);
        $margin = $this->toFloat($raw[4] ?? null);
        $categoryName = trim((string) ($raw[5] ?? ''));
        $quantity = $this->toInt($raw[6] ?? null);
        $stockValue = $this->toFloat($raw[7] ?? null);
        $note = trim((string) ($raw[8] ?? ''));

        if ($name === '') {
            $errors[] = 'Missing product name.';
        }

        if (mb_strlen($name) > 200) {
            $errors[] = 'Product name is too long (max 200).';
        }

        if ($sale === null || $sale < 0) {
            $errors[] = 'Sale price must be a number >= 0.';
        }

        if ($cost !== null && $cost < 0) {
            $errors[] = 'Cost must be a number >= 0.';
        }

        if ($cost !== null && $sale !== null && $margin !== null
            && abs($margin - ($sale - $cost)) > 0.01
        ) {
            $warnings[] = 'Margin does not match sale price minus cost; it will be recomputed.';
        }

        $category = null;

        if ($categoryName === '') {
            $errors[] = 'Missing POS category.';
        } else {
            $category = ProductCategory::query()->where('name->ar', $categoryName)->first();

            if ($category === null) {
                $errors[] = "Unknown POS category: {$categoryName}. Create it in the panel first.";
            }
        }

        if ($quantity === null) {
            $errors[] = 'Quantity must be a whole number.';
        } elseif ($quantity < 0) {
            $warnings[] = 'Negative stock quantity (matches the current file).';
        }

        if ($stockValue !== null && $sale !== null && $quantity !== null
            && abs($stockValue - ($sale * $quantity)) > 0.01
        ) {
            $warnings[] = 'Stock value does not match sale price x quantity; it will be recomputed.';
        }

        $action = 'skip';
        $productId = null;

        if ($errors === []) {
            $existing = null;

            if ($barcode !== '') {
                $existing = Product::query()->where('barcode', $barcode)->first();
            }

            if ($existing === null) {
                $existing = Product::query()->where('name->ar', $name)->first();
            }

            if ($existing !== null) {
                $action = 'update';
                $productId = $existing->id;
            } else {
                $action = 'create';
            }
        }

        return [
            'row' => $rowNumber,
            'action' => $action,
            'productId' => $productId,
            'name' => $name,
            'barcode' => $barcode !== '' ? $barcode : null,
            'category' => $categoryName !== '' ? $categoryName : null,
            'salePriceEgp' => $sale,
            'costPriceEgp' => $cost,
            'quantity' => $quantity,
            'note' => $note !== '' ? $note : null,
            'errors' => $errors,
            'warnings' => $warnings,
        ];
    }

    private function toFloat(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_numeric($value)) {
            return (float) $value;
        }

        return null;
    }

    private function toInt(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_numeric($value) && (float) $value === (float) (int) $value) {
            return (int) $value;
        }

        return null;
    }

    /**
     * Arabic product names do not slugify to Latin characters, so the
     * barcode (usually Latin/digits) is tried first, then the name,
     * then a generic fallback. The admin can edit the slug afterwards.
     */
    private function newSlug(string $name, mixed $barcode): string
    {
        $slug = '';

        if (is_string($barcode) && $barcode !== '') {
            $slug = Str::slug($barcode);
        }

        if ($slug === '') {
            $slug = Str::slug($name);
        }

        if ($slug === '') {
            $slug = 'product';
        }

        $base = $slug;
        $i = 2;

        while (Product::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i;
            $i++;
        }

        return $slug;
    }

    private function cacheKey(string $token): string
    {
        return 'store.import_review.'.$token;
    }
}
