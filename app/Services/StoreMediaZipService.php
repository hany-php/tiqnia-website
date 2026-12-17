<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Product;
use App\Models\ProductCategory;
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
    private const MAX_ZIP_BYTES = 52_428_800; // 50 MB

    private const MAX_ENTRIES = 300;

    private const MAX_IMAGE_BYTES = 5_242_880; // 5 MB

    private const MAX_TOTAL_UNCOMPRESSED_BYTES = 125_829_120; // 120 MB

    private const MAX_IMAGES_PER_PRODUCT = 8;

    private const REVIEW_CACHE_PREFIX = 'tiqnia.store_zip_review.';

    private const REVIEW_TTL_MINUTES = 30;

    /** @var array<string, string> */
    private const ALLOWED_MIME_TO_EXT = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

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
        $extension = strtolower($zipFile->getClientOriginalExtension());
        if ($extension !== 'zip') {
            throw new InvalidArgumentException('Only .zip archives are accepted.');
        }

        if ($zipFile->getSize() > self::MAX_ZIP_BYTES) {
            throw new InvalidArgumentException('ZIP archive exceeds the 50 MB size limit.');
        }

        $zip = new ZipArchive;
        if ($zip->open($zipFile->getRealPath()) !== true) {
            throw new InvalidArgumentException('Could not open the uploaded ZIP archive.');
        }

        $files = [];
        $skipped = [];
        $totalUncompressed = 0;

        try {
            $numFiles = $zip->numFiles;
            $otherFolder = match ($preferredFolder) {
                'products' => 'categories',
                'categories' => 'products',
                default => null,
            };

            $hasPreferredFolder = false;
            if ($preferredFolder !== null) {
                for ($i = 0; $i < $numFiles; $i++) {
                    $stat = $zip->statIndex($i);
                    if (! is_array($stat)) {
                        continue;
                    }

                    $normPath = ltrim(str_replace('\\', '/', $stat['name']), '/');
                    if (str_starts_with(strtolower($normPath), $preferredFolder.'/')) {
                        $hasPreferredFolder = true;
                        break;
                    }
                }
            }

            for ($i = 0; $i < $numFiles; $i++) {
                $stat = $zip->statIndex($i);
                if (! is_array($stat)) {
                    continue;
                }

                $entryName = $stat['name'];
                if ($entryName === '' || str_ends_with($entryName, '/')) {
                    continue;
                }

                // Skip macOS metadata folders and hidden system files silently.
                if (str_contains($entryName, '__MACOSX/') || str_starts_with(basename($entryName), '.')) {
                    continue;
                }

                // When re-importing a full exported archive containing both products/ and categories/,
                // silently ignore the sibling folder so product & category imports never collide.
                $normalizedEntry = ltrim(str_replace('\\', '/', $entryName), '/');
                if ($hasPreferredFolder && $otherFolder !== null && str_starts_with(strtolower($normalizedEntry), $otherFolder.'/')) {
                    continue;
                }

                if (str_contains($entryName, '..') || str_starts_with($entryName, '/') || str_starts_with($entryName, '\\')) {
                    $skipped[] = ['file' => basename($entryName), 'reason' => 'Unsafe archive path rejected.'];

                    continue;
                }

                if (count($files) >= self::MAX_ENTRIES) {
                    $skipped[] = ['file' => basename($entryName), 'reason' => 'Maximum limit of '.self::MAX_ENTRIES.' images per ZIP reached.'];

                    continue;
                }

                $baseName = basename($entryName);
                $entryExt = strtolower(pathinfo($baseName, PATHINFO_EXTENSION));
                if (! in_array($entryExt, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                    if ($entryExt !== 'txt') {
                        $skipped[] = ['file' => $baseName, 'reason' => 'Unsupported file type (only PNG, JPEG, WebP allowed).'];
                    }

                    continue;
                }

                $uncompressedSize = $stat['size'];
                if ($uncompressedSize <= 0 || $uncompressedSize > self::MAX_IMAGE_BYTES) {
                    $skipped[] = ['file' => $baseName, 'reason' => 'Image size must be between 1 byte and 5 MB.'];

                    continue;
                }

                $totalUncompressed += $uncompressedSize;
                if ($totalUncompressed > self::MAX_TOTAL_UNCOMPRESSED_BYTES) {
                    throw new InvalidArgumentException('Uncompressed archive contents exceed the 120 MB safety limit.');
                }

                $stream = $zip->getStream($entryName);
                if ($stream === false) {
                    $skipped[] = ['file' => $baseName, 'reason' => 'Could not read file from ZIP archive.'];

                    continue;
                }

                $tempPath = tempnam(sys_get_temp_dir(), 'tiqnia-zip-img-');
                if ($tempPath === false) {
                    fclose($stream);

                    continue;
                }

                $contents = stream_get_contents($stream, self::MAX_IMAGE_BYTES + 1);
                fclose($stream);

                if (! is_string($contents) || strlen($contents) > self::MAX_IMAGE_BYTES) {
                    @unlink($tempPath);
                    $skipped[] = ['file' => $baseName, 'reason' => 'Image exceeded 5 MB limit when extracted.'];

                    continue;
                }

                file_put_contents($tempPath, $contents);

                $imageInfo = @getimagesize($tempPath);
                $mime = is_array($imageInfo) ? strtolower($imageInfo['mime']) : '';

                if (! array_key_exists($mime, self::ALLOWED_MIME_TO_EXT)) {
                    @unlink($tempPath);
                    $skipped[] = ['file' => $baseName, 'reason' => 'File is not a valid PNG, JPEG, or WebP image.'];

                    continue;
                }

                $files[] = [
                    'originalName' => $baseName,
                    'stem' => pathinfo($baseName, PATHINFO_FILENAME),
                    'extension' => self::ALLOWED_MIME_TO_EXT[$mime],
                    'tempPath' => $tempPath,
                ];
            }
        } finally {
            $zip->close();
        }

        // Deterministic sort so _1, _2 gallery order is preserved.
        usort($files, static fn (array $a, array $b): int => strnatcasecmp($a['originalName'], $b['originalName']));

        return [
            'files' => $files,
            'skipped' => $skipped,
        ];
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
        $clean = preg_replace('/[^a-z0-9-]+/i', '-', strtolower($base));
        $clean = trim((string) $clean, '-');

        return ($clean !== '' ? $clean : 'store-image').'.'.$extension;
    }

    /**
     * @param  list<array{originalName: string, stem: string, extension: string, tempPath: string}>  $files
     */
    private function cleanupTempFiles(array $files): void
    {
        foreach ($files as $entry) {
            if (is_file($entry['tempPath'])) {
                @unlink($entry['tempPath']);
            }
        }
    }

    private function stagingDirectory(string $token): string
    {
        $safeToken = preg_replace('/[^a-zA-Z0-9-]/', '', $token) ?: 'session';

        return storage_path('app/private/zip-reviews/'.$safeToken);
    }

    private function pruneStaleStagingDirs(): void
    {
        $baseDir = storage_path('app/private/zip-reviews');
        if (! is_dir($baseDir)) {
            return;
        }

        $cutoff = time() - 7200;
        foreach (File::directories($baseDir) as $dir) {
            $mtime = @filemtime($dir);
            if ($mtime !== false && $mtime < $cutoff) {
                File::deleteDirectory($dir);
            }
        }
    }

    private function createPreviewDataUri(string $filePath): ?string
    {
        $raw = @file_get_contents($filePath);
        if (! is_string($raw) || $raw === '' || ! function_exists('imagecreatefromstring')) {
            return null;
        }

        $source = @imagecreatefromstring($raw);
        if ($source === false) {
            return null;
        }

        $srcW = imagesx($source);
        $srcH = imagesy($source);

        $targetW = 120;
        $targetH = 90;
        $scale = min($targetW / $srcW, $targetH / $srcH, 1.0);
        $newW = max(1, (int) round($srcW * $scale));
        $newH = max(1, (int) round($srcH * $scale));

        $thumb = imagecreatetruecolor($newW, $newH);
        $white = imagecolorallocate($thumb, 255, 255, 255);
        if ($white !== false) {
            imagefill($thumb, 0, 0, $white);
        }
        imagecopyresampled($thumb, $source, 0, 0, 0, 0, $newW, $newH, $srcW, $srcH);

        ob_start();
        imagejpeg($thumb, null, 72);
        $bytes = (string) ob_get_clean();

        imagedestroy($thumb);
        imagedestroy($source);

        return $bytes !== '' ? 'data:image/jpeg;base64,'.base64_encode($bytes) : null;
    }

    /**
     * Raises web-request execution timeout for large ZIP media batches without
     * overriding unlimited (`0`) CLI/test execution limits.
     */
    private function extendExecutionTimeLimit(): void
    {
        $current = (int) ini_get('max_execution_time');

        if ($current > 0 && $current < 300 && function_exists('set_time_limit')) {
            @set_time_limit(300);
        }
    }
}
