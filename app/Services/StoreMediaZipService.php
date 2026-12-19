<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Services\StoreImport\ZipMediaExtractor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

/**
 * Handles secure bulk ZIP import & export of product and category images.
 *
 * Matching rules:
 * - Products: filename stem (ignoring _1/_2/-1/-2 gallery suffixes) matched against
 *   SKU/barcode (exact or normalized) or product slug.
 * - Categories: filename stem matched against category slug or Arabic/English name.
 *
 * Security guardrails:
 * - Enforces max archive size (50 MB), max entry count (300), max per-image size (5 MB),
 *   and max total uncompressed bytes (120 MB) to prevent zip bombs.
 * - Blocks path traversal and validates real image MIME via finfo + getimagesize().
 */
final class StoreMediaZipService
{
    private const MAX_IMAGES_PER_PRODUCT = 8;

    private const REVIEW_CACHE_PREFIX = 'tiqnia.store_zip_review.';

    private const REVIEW_TTL_MINUTES = 30;

    private readonly ZipMediaExtractor $extractor;

    public function __construct(?ZipMediaExtractor $extractor = null)
    {
        $this->extractor = $extractor ?? new ZipMediaExtractor;
    }

    /**
     * Imports product images from a ZIP archive matched by SKU/barcode or product slug.
     *
     * @return array{
     *     target: string,
     *     matchedRecords: int,
     *     importedImages: int,
     *     skipped: list<array{file: string, reason: string}>
     * }
     */
    public function importProductImages(UploadedFile $zipFile, bool $replaceExisting = false): array
    {
        $this->extendExecutionTimeLimit();

        $entries = $this->extractSafeImages($zipFile, 'products');

        /** @var array<string, Product> $byExactSku */
        $byExactSku = [];
        /** @var array<string, Product> $byNormalizedSku */
        $byNormalizedSku = [];
        /** @var array<string, Product> $bySlug */
        $bySlug = [];

        foreach (Product::query()->with('media')->get() as $product) {
            $bySlug[strtolower($product->slug)] = $product;

            $sku = trim((string) $product->barcode);
            if ($sku !== '') {
                $byExactSku[mb_strtolower($sku)] ??= $product;
                $norm = $this->normalizeIdentifier($sku);
                if ($norm !== '') {
                    $byNormalizedSku[$norm] ??= $product;
                }
            }
        }

        $matchedProductIds = [];
        $clearedProductIds = [];
        $importedImages = 0;
        $skipped = $entries['skipped'];

        try {
            foreach ($entries['files'] as $entry) {
                $stem = $this->stripGallerySuffix($entry['stem']);
                $product = $this->matchProduct($stem, $byExactSku, $byNormalizedSku, $bySlug);

                if ($product === null) {
                    $skipped[] = [
                        'file' => $entry['originalName'],
                        'reason' => 'No matching product SKU or slug found.',
                    ];

                    continue;
                }

                if ($replaceExisting && ! isset($clearedProductIds[$product->id])) {
                    $product->clearMediaCollection('cover');
                    $product->clearMediaCollection('images');
                    $clearedProductIds[$product->id] = true;
                }

                $hasCover = $product->getFirstMedia('cover') !== null;

                if (! $hasCover) {
                    $safeName = $this->safeFilename($product->slug.'-cover', $entry['extension']);

                    $product->addMedia($entry['tempPath'])
                        ->usingFileName($safeName)
                        ->toMediaCollection('cover', 'public');
                } else {
                    $currentCount = $product->getMedia('images')->count();
                    if ($currentCount >= self::MAX_IMAGES_PER_PRODUCT) {
                        $skipped[] = [
                            'file' => $entry['originalName'],
                            'reason' => 'Product already reached the maximum of '.self::MAX_IMAGES_PER_PRODUCT.' gallery images.',
                        ];

                        continue;
                    }

                    $safeName = $this->safeFilename($product->slug.'-'.($currentCount + 1), $entry['extension']);

                    $product->addMedia($entry['tempPath'])
                        ->usingFileName($safeName)
                        ->toMediaCollection('images', 'public');
                }

                $product->unsetRelation('media');
                $matchedProductIds[$product->id] = true;
                $importedImages++;
            }
        } finally {
            $this->cleanupTempFiles($entries['files']);
        }

        if ($importedImages > 0) {
            SiteShellData::flushCache();
        }

        return [
            'target' => 'products',
            'matchedRecords' => count($matchedProductIds),
            'importedImages' => $importedImages,
            'skipped' => $skipped,
        ];
    }

    /**
     * Imports default category cover images from a ZIP archive matched by slug or name.
     *
     * @return array{
     *     target: string,
     *     matchedRecords: int,
     *     importedImages: int,
     *     skipped: list<array{file: string, reason: string}>
     * }
     */
    public function importCategoryImages(UploadedFile $zipFile): array
    {
        $this->extendExecutionTimeLimit();

        $entries = $this->extractSafeImages($zipFile, 'categories');

        /** @var array<string, ProductCategory> $bySlug */
        $bySlug = [];
        /** @var array<string, ProductCategory> $byName */
        $byName = [];

        foreach (ProductCategory::query()->get() as $category) {
            $bySlug[strtolower($category->slug)] = $category;

            $arName = mb_strtolower(trim((string) $category->getTranslation('name', 'ar', false)));
            if ($arName !== '') {
                $byName[$arName] = $category;
            }

            $enName = mb_strtolower(trim((string) $category->getTranslation('name', 'en', false)));
            if ($enName !== '') {
                $byName[$enName] = $category;
            }
        }

        $matchedCategoryIds = [];
        $importedImages = 0;
        $skipped = $entries['skipped'];

        try {
            foreach ($entries['files'] as $entry) {
                $rawLower = mb_strtolower(trim($entry['stem']));
                $norm = $this->normalizeIdentifier($entry['stem']);

                $category = $bySlug[$rawLower]
                    ?? ($norm !== '' ? ($bySlug[$norm] ?? null) : null)
                    ?? $byName[$rawLower]
                    ?? null;

                if ($category === null) {
                    $skipped[] = [
                        'file' => $entry['originalName'],
                        'reason' => 'No matching category slug or name found.',
                    ];

                    continue;
                }

                $safeName = $this->safeFilename($category->slug, $entry['extension']);

                $category->addMedia($entry['tempPath'])
                    ->usingFileName($safeName)
                    ->toMediaCollection('cover', 'public');

                $matchedCategoryIds[$category->id] = true;
                $importedImages++;
            }
        } finally {
            $this->cleanupTempFiles($entries['files']);
        }

        if ($importedImages > 0) {
            SiteShellData::flushCache();
        }

        return [
            'target' => 'categories',
            'matchedRecords' => count($matchedCategoryIds),
            'importedImages' => $importedImages,
            'skipped' => $skipped,
        ];
    }

    /**
     * Stages a product images ZIP archive for interactive side-by-side preview & selective confirmation.
     *
     * @return array<string, mixed>
     */
    public function reviewProductImages(UploadedFile $zipFile): array
    {
        $this->extendExecutionTimeLimit();

        $this->pruneStaleStagingDirs();
        $entries = $this->extractSafeImages($zipFile, 'products');

        /** @var array<string, Product> $byExactSku */
        $byExactSku = [];
        /** @var array<string, Product> $byNormalizedSku */
        $byNormalizedSku = [];
        /** @var array<string, Product> $bySlug */
        $bySlug = [];

        foreach (Product::query()->with('media')->get() as $product) {
            $bySlug[strtolower($product->slug)] = $product;

            $sku = trim((string) $product->barcode);
            if ($sku !== '') {
                $byExactSku[mb_strtolower($sku)] ??= $product;
                $norm = $this->normalizeIdentifier($sku);
                if ($norm !== '') {
                    $byNormalizedSku[$norm] ??= $product;
                }
            }
        }

        $token = (string) Str::uuid();
        $stageDir = $this->stagingDirectory($token);
        File::ensureDirectoryExists($stageDir);

        $locale = app()->getLocale();
        $rows = [];
        /** @var array<int, array{recordId: int, stagedPath: string, originalName: string, extension: string}> $stagedItems */
        $stagedItems = [];
        $rowNumber = 0;

        try {
            foreach ($entries['files'] as $entry) {
                $rowNumber++;
                $stem = $this->stripGallerySuffix($entry['stem']);
                $product = $this->matchProduct($stem, $byExactSku, $byNormalizedSku, $bySlug);
                $previewUri = $this->createPreviewDataUri($entry['tempPath']);

                if ($product === null) {
                    @unlink($entry['tempPath']);
                    $rows[] = [
                        'row' => $rowNumber,
                        'status' => 'error',
                        'fileName' => $entry['originalName'],
                        'identifier' => $stem,
                        'targetName' => '—',
                        'currentThumb' => null,
                        'currentCount' => 0,
                        'newPreview' => $previewUri,
                        'errors' => [__('ui.admin_import_zip_no_matching_product')],
                    ];

                    continue;
                }

                $stagedPath = $stageDir.DIRECTORY_SEPARATOR.'img-'.$rowNumber.'.'.$entry['extension'];
                if (! @rename($entry['tempPath'], $stagedPath)) {
                    @copy($entry['tempPath'], $stagedPath);
                    @unlink($entry['tempPath']);
                }

                $coverMedia = $product->getFirstMedia('cover');
                $galleryCount = $product->getMedia('images')->count();
                $existingCount = ($coverMedia !== null ? 1 : 0) + $galleryCount;
                $status = $existingCount > 0 ? 'modified' : 'new';

                $stagedItems[$rowNumber] = [
                    'recordId' => $product->id,
                    'stagedPath' => $stagedPath,
                    'originalName' => $entry['originalName'],
                    'extension' => $entry['extension'],
                ];

                $rows[] = [
                    'row' => $rowNumber,
                    'status' => $status,
                    'fileName' => $entry['originalName'],
                    'identifier' => $product->barcode !== null && trim($product->barcode) !== '' ? trim($product->barcode) : $product->slug,
                    'targetName' => (string) $product->getTranslation('name', $locale, true),
                    'currentThumb' => $product->coverUrl('thumb'),
                    'currentCount' => $existingCount,
                    'newPreview' => $previewUri,
                    'errors' => [],
                ];
            }

            foreach ($entries['skipped'] as $skippedItem) {
                $rowNumber++;
                $rows[] = [
                    'row' => $rowNumber,
                    'status' => 'error',
                    'fileName' => $skippedItem['file'],
                    'identifier' => '—',
                    'targetName' => '—',
                    'currentThumb' => null,
                    'currentCount' => 0,
                    'newPreview' => null,
                    'errors' => [$skippedItem['reason']],
                ];
            }
        } catch (\Throwable $exception) {
            $this->cleanupTempFiles($entries['files']);
            File::deleteDirectory($stageDir);

            throw $exception;
        }

        Cache::put(
            self::REVIEW_CACHE_PREFIX.$token,
            [
                'target' => 'products',
                'stageDir' => $stageDir,
                'items' => $stagedItems,
            ],
            now()->addMinutes(self::REVIEW_TTL_MINUTES),
        );

        return [
            'type' => 'product_images',
            'token' => $token,
            'fileName' => $zipFile->getClientOriginalName(),
            'rows' => $rows,
        ];
    }

    /**
     * Stages a category images ZIP archive for interactive side-by-side preview & selective confirmation.
     *
     * @return array<string, mixed>
     */
    public function reviewCategoryImages(UploadedFile $zipFile): array
    {
        $this->extendExecutionTimeLimit();

        $this->pruneStaleStagingDirs();
        $entries = $this->extractSafeImages($zipFile, 'categories');

        /** @var array<string, ProductCategory> $bySlug */
        $bySlug = [];
        /** @var array<string, ProductCategory> $byName */
        $byName = [];

        foreach (ProductCategory::query()->with('media')->get() as $category) {
            $bySlug[strtolower($category->slug)] = $category;

            $arName = mb_strtolower(trim((string) $category->getTranslation('name', 'ar', false)));
            if ($arName !== '') {
                $byName[$arName] = $category;
            }

            $enName = mb_strtolower(trim((string) $category->getTranslation('name', 'en', false)));
            if ($enName !== '') {
                $byName[$enName] = $category;
            }
        }

        $token = (string) Str::uuid();
        $stageDir = $this->stagingDirectory($token);
        File::ensureDirectoryExists($stageDir);

        $locale = app()->getLocale();
        $rows = [];
        /** @var array<int, array{recordId: int, stagedPath: string, originalName: string, extension: string}> $stagedItems */
        $stagedItems = [];
        $rowNumber = 0;

        try {
            foreach ($entries['files'] as $entry) {
                $rowNumber++;
                $rawLower = mb_strtolower(trim($entry['stem']));
                $norm = $this->normalizeIdentifier($entry['stem']);

                $category = $bySlug[$rawLower]
                    ?? ($norm !== '' ? ($bySlug[$norm] ?? null) : null)
                    ?? $byName[$rawLower]
                    ?? null;

                $previewUri = $this->createPreviewDataUri($entry['tempPath']);

                if ($category === null) {
                    @unlink($entry['tempPath']);
                    $rows[] = [
                        'row' => $rowNumber,
                        'status' => 'error',
                        'fileName' => $entry['originalName'],
                        'identifier' => $entry['stem'],
                        'targetName' => '—',
                        'currentThumb' => null,
                        'currentCount' => 0,
                        'newPreview' => $previewUri,
                        'errors' => [__('ui.admin_import_zip_no_matching_category')],
                    ];

                    continue;
                }

                $stagedPath = $stageDir.DIRECTORY_SEPARATOR.'img-'.$rowNumber.'.'.$entry['extension'];
                if (! @rename($entry['tempPath'], $stagedPath)) {
                    @copy($entry['tempPath'], $stagedPath);
                    @unlink($entry['tempPath']);
                }

                $hasExisting = $category->getFirstMedia('cover') !== null;

                $stagedItems[$rowNumber] = [
                    'recordId' => $category->id,
                    'stagedPath' => $stagedPath,
                    'originalName' => $entry['originalName'],
                    'extension' => $entry['extension'],
                ];

                $rows[] = [
                    'row' => $rowNumber,
                    'status' => $hasExisting ? 'modified' : 'new',
                    'fileName' => $entry['originalName'],
                    'identifier' => $category->slug,
                    'targetName' => (string) $category->getTranslation('name', $locale, true),
                    'currentThumb' => $category->coverUrl('thumb'),
                    'currentCount' => $hasExisting ? 1 : 0,
                    'newPreview' => $previewUri,
                    'errors' => [],
                ];
            }

            foreach ($entries['skipped'] as $skippedItem) {
                $rowNumber++;
                $rows[] = [
                    'row' => $rowNumber,
                    'status' => 'error',
                    'fileName' => $skippedItem['file'],
                    'identifier' => '—',
                    'targetName' => '—',
                    'currentThumb' => null,
                    'currentCount' => 0,
                    'newPreview' => null,
                    'errors' => [$skippedItem['reason']],
                ];
            }
        } catch (\Throwable $exception) {
            $this->cleanupTempFiles($entries['files']);
            File::deleteDirectory($stageDir);

            throw $exception;
        }

        Cache::put(
            self::REVIEW_CACHE_PREFIX.$token,
            [
                'target' => 'categories',
                'stageDir' => $stageDir,
                'items' => $stagedItems,
            ],
            now()->addMinutes(self::REVIEW_TTL_MINUTES),
        );

        return [
            'type' => 'category_images',
            'token' => $token,
            'fileName' => $zipFile->getClientOriginalName(),
            'rows' => $rows,
        ];
    }

    /**
     * Commits only the user-selected staged images from a previously reviewed ZIP archive.
     *
     * @param  list<int>  $selectedRows
     * @return array{
     *     target: string,
     *     matchedRecords: int,
     *     importedImages: int,
     *     skipped: list<array{file: string, reason: string}>
     * }
     */
    public function confirmReviewedImport(string $token, array $selectedRows, bool $replaceExisting = false): array
    {
        $this->extendExecutionTimeLimit();

        /** @var array{target: string, stageDir: string, items: array<int, array{recordId: int, stagedPath: string, originalName: string, extension: string}>}|null $payload */
        $payload = Cache::pull(self::REVIEW_CACHE_PREFIX.$token);

        if (! is_array($payload)) {
            throw new InvalidArgumentException('The image import review session expired. Please upload the ZIP archive again.');
        }

        $target = $payload['target'];
        $stageDir = $payload['stageDir'];
        $items = $payload['items'];
        $selectedSet = array_fill_keys($selectedRows, true);

        $matchedRecordIds = [];
        $clearedProductIds = [];
        $importedImages = 0;
        $skipped = [];

        try {
            if ($target === 'products') {
                $productsById = Product::query()
                    ->with('media')
                    ->whereIn('id', array_values(array_unique(array_map(static fn (array $item): int => $item['recordId'], $items))))
                    ->get()
                    ->keyBy('id');

                foreach ($items as $rowNum => $item) {
                    if (! isset($selectedSet[$rowNum]) || ! is_file($item['stagedPath'])) {
                        continue;
                    }

                    $product = $productsById->get($item['recordId']);
                    if (! $product instanceof Product) {
                        continue;
                    }

                    if ($replaceExisting && ! isset($clearedProductIds[$product->id])) {
                        $product->clearMediaCollection('cover');
                        $product->clearMediaCollection('images');
                        $clearedProductIds[$product->id] = true;
                    }

                    $hasCover = $product->getFirstMedia('cover') !== null;

                    if (! $hasCover) {
                        $safeName = $this->safeFilename($product->slug.'-cover', $item['extension']);
                        $product->addMedia($item['stagedPath'])
                            ->usingFileName($safeName)
                            ->toMediaCollection('cover', 'public');
                    } else {
                        $currentCount = $product->getMedia('images')->count();
                        if ($currentCount >= self::MAX_IMAGES_PER_PRODUCT) {
                            $skipped[] = [
                                'file' => $item['originalName'],
                                'reason' => 'Product already reached the maximum of '.self::MAX_IMAGES_PER_PRODUCT.' gallery images.',
                            ];

                            continue;
                        }

                        $safeName = $this->safeFilename($product->slug.'-'.($currentCount + 1), $item['extension']);
                        $product->addMedia($item['stagedPath'])
                            ->usingFileName($safeName)
                            ->toMediaCollection('images', 'public');
                    }

                    $product->unsetRelation('media');
                    $matchedRecordIds[$product->id] = true;
                    $importedImages++;
                }
            } else {
                $categoriesById = ProductCategory::query()
                    ->with('media')
                    ->whereIn('id', array_values(array_unique(array_map(static fn (array $item): int => $item['recordId'], $items))))
                    ->get()
                    ->keyBy('id');

                foreach ($items as $rowNum => $item) {
                    if (! isset($selectedSet[$rowNum]) || ! is_file($item['stagedPath'])) {
                        continue;
                    }

                    $category = $categoriesById->get($item['recordId']);
                    if (! $category instanceof ProductCategory) {
                        continue;
                    }

                    $safeName = $this->safeFilename($category->slug, $item['extension']);
                    $category->addMedia($item['stagedPath'])
                        ->usingFileName($safeName)
                        ->toMediaCollection('cover', 'public');

                    $matchedRecordIds[$category->id] = true;
                    $importedImages++;
                }
            }
        } finally {
            if (is_dir($stageDir)) {
                File::deleteDirectory($stageDir);
            }
        }

        if ($importedImages > 0) {
            SiteShellData::flushCache();
        }

        return [
            'target' => $target,
            'matchedRecords' => count($matchedRecordIds),
            'importedImages' => $importedImages,
            'skipped' => $skipped,
        ];
    }

    public function cancelReviewedImport(string $token): void
    {
        /** @var array{stageDir?: string}|null $payload */
        $payload = Cache::pull(self::REVIEW_CACHE_PREFIX.$token);
        $stageDir = is_array($payload) && is_string($payload['stageDir'] ?? null)
            ? $payload['stageDir']
            : $this->stagingDirectory($token);

        if (is_dir($stageDir)) {
            File::deleteDirectory($stageDir);
        }
    }

    /**
     * Streams a ZIP archive containing all uploaded product and category images named by SKU/slug.
     */
    public function exportAllImages(): StreamedResponse
    {
        $tempZipPath = tempnam(sys_get_temp_dir(), 'tiqnia-store-images-');

        if ($tempZipPath === false) {
            throw new InvalidArgumentException('Could not create temporary ZIP archive.');
        }

        $zip = new ZipArchive;
        if ($zip->open($tempZipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($tempZipPath);
            throw new InvalidArgumentException('Could not initialize ZIP archive.');
        }

        $readme = implode("\n", [
            'Tiqnia Store Images Backup & Re-Import Guide',
            '===========================================',
            '- products/{SKU_or_slug}.jpg|png|webp (use _1, _2 for multiple images per product)',
            '- categories/{category_slug}.jpg|png|webp',
            'Upload the products/ or categories/ ZIP archive in Admin -> Import & Export Store.',
        ]);
        $zip->addFromString('README.txt', $readme);

        Product::query()->with('media')->ordered()->chunk(100, static function ($products) use ($zip): void {
            foreach ($products as $product) {
                $coverMedia = $product->getFirstMedia('cover');
                $galleryItems = $product->getMedia('images');
                $allMedia = $coverMedia !== null
                    ? collect([$coverMedia])->concat($galleryItems)->values()
                    : $galleryItems->values();

                if ($allMedia->isEmpty()) {
                    continue;
                }

                $rawBase = trim((string) ($product->barcode ?? ''));
                $baseName = $rawBase !== ''
                    ? preg_replace('/[^a-zA-Z0-9._-]+/', '-', $rawBase)
                    : $product->slug;
                $baseName = trim((string) $baseName, '.-_') ?: $product->slug;

                foreach ($allMedia as $index => $media) {
                    $path = $media->getPath();
                    if (! is_file($path)) {
                        continue;
                    }

                    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION)) ?: 'webp';
                    $suffix = $index === 0 ? '' : '_'.($index + 1);
                    $zip->addFile($path, 'products/'.$baseName.$suffix.'.'.$ext);
                }
            }
        });

        ProductCategory::query()->with('media')->ordered()->chunk(100, static function ($categories) use ($zip): void {
            foreach ($categories as $category) {
                $media = $category->getFirstMedia('cover');
                if ($media === null) {
                    continue;
                }

                $path = $media->getPath();
                if (! is_file($path)) {
                    continue;
                }

                $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION)) ?: 'webp';
                $zip->addFile($path, 'categories/'.$category->slug.'.'.$ext);
            }
        });

        $zip->close();

        $fileName = 'tiqnia-store-images-'.now()->format('Y-m-d').'.zip';

        return response()->streamDownload(static function () use ($tempZipPath): void {
            $stream = fopen($tempZipPath, 'rb');
            if ($stream !== false) {
                fpassthru($stream);
                fclose($stream);
            }
            @unlink($tempZipPath);
        }, $fileName, [
            'Content-Type' => 'application/zip',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    /**
     * @return array{
     *     files: list<array{originalName: string, stem: string, extension: string, tempPath: string}>,
     *     skipped: list<array{file: string, reason: string}>
     * }
     */
    private function extractSafeImages(UploadedFile $zipFile, ?string $preferredFolder = null): array
    {
        return $this->extractor->extractSafeImages($zipFile, $preferredFolder);
    }

    /**
     * @param  array<string, Product>  $byExactSku
     * @param  array<string, Product>  $byNormalizedSku
     * @param  array<string, Product>  $bySlug
     */
    private function matchProduct(
        string $stem,
        array $byExactSku,
        array $byNormalizedSku,
        array $bySlug,
    ): ?Product {
        $lower = mb_strtolower(trim($stem));

        if ($lower === '') {
            return null;
        }

        if (isset($byExactSku[$lower])) {
            return $byExactSku[$lower];
        }

        if (isset($bySlug[$lower])) {
            return $bySlug[$lower];
        }

        $normalized = $this->normalizeIdentifier($stem);
        if ($normalized !== '') {
            if (isset($byNormalizedSku[$normalized])) {
                return $byNormalizedSku[$normalized];
            }

            if (isset($bySlug[$normalized])) {
                return $bySlug[$normalized];
            }
        }

        return null;
    }

    private function stripGallerySuffix(string $stem): string
    {
        $cleaned = preg_replace('/(?:[\s_-]+(\d{1,2})|\s*\(\d{1,2}\))$/', '', trim($stem));

        return is_string($cleaned) && $cleaned !== '' ? $cleaned : trim($stem);
    }

    private function normalizeIdentifier(string $value): string
    {
        $normalized = preg_replace('/[^a-z0-9]+/i', '-', strtolower(trim($value)));

        return is_string($normalized) ? trim($normalized, '-') : '';
    }

    private function safeFilename(string $base, string $extension): string
    {
        return $this->extractor->safeFilename($base, $extension);
    }

    /**
     * @param  list<array{originalName: string, stem: string, extension: string, tempPath: string}>  $files
     */
    private function cleanupTempFiles(array $files): void
    {
        $this->extractor->cleanupTempFiles($files);
    }

    private function stagingDirectory(string $token): string
    {
        return $this->extractor->stagingDirectory($token);
    }

    private function pruneStaleStagingDirs(): void
    {
        $this->extractor->pruneStaleStagingDirs();
    }

    private function createPreviewDataUri(string $filePath): ?string
    {
        return $this->extractor->createPreviewDataUri($filePath);
    }

    private function extendExecutionTimeLimit(): void
    {
        $this->extractor->extendExecutionTimeLimit();
    }
}
