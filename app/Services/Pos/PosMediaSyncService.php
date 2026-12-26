<?php

declare(strict_types=1);

namespace App\Services\Pos;

use App\Models\PosMediaAsset;
use App\Models\PosSyncLog;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Services\SiteShellData;
use App\Support\PosSyncContext;
use finfo;
use GdImage;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Throwable;

/**
 * Dual-hash (source_sha256 + stored_sha256) WebP media synchronization service
 * for TechZone-POS. Keeps uploaded files strictly separate from JSON payloads
 * and verifies actual file Magic Bytes before re-encoding to WebP.
 */
final class PosMediaSyncService
{
    public const MAX_MEDIA_BYTES = 5242880;

    public const MAX_GALLERY_PER_PRODUCT = 8;

    private const MAX_IMAGE_DIMENSION = 8000;

    private static bool $handlingSpatieHook = false;

    /**
     * Checks a list of SHA-256 hashes against BOTH `source_sha256` and `stored_sha256`
     * on active `pos_media_assets` whose files still exist on disk.
     *
     * @param  list<string>  $hashes
     * @return array{existing: object, missing: list<string>}
     */
    public function checkHashes(array $hashes, string $ipHash): array
    {
        $startedAt = hrtime(true);
        $cleanHashes = array_values(array_unique(array_map(
            static fn (string $h): string => strtolower(trim($h)),
            $hashes,
        )));

        if ($cleanHashes === []) {
            $this->recordSyncLog('media_check', $ipHash, 'success', 0, 0, 0);

            return [
                'existing' => (object) [],
                'missing' => [],
            ];
        }

        $assets = PosMediaAsset::query()
            ->where(static function ($query) use ($cleanHashes): void {
                $query->whereIn('source_sha256', $cleanHashes)
                    ->orWhereIn('stored_sha256', $cleanHashes);
            })
            ->orderByDesc('id')
            ->get();

        /** @var array<string, array{media_id: string, stored_sha256: string}> $existing */
        $existing = [];
        $diskPathCache = [];

        foreach ($assets as $asset) {
            $resolvedPath = $this->resolveAssetAbsolutePath($asset);
            if ($resolvedPath === null) {
                continue;
            }

            $diskPathCache[$asset->id] = $resolvedPath;
            $sourceHash = strtolower($asset->source_sha256);
            $storedHash = strtolower($asset->stored_sha256);

            foreach ([$sourceHash, $storedHash] as $candidateHash) {
                if (in_array($candidateHash, $cleanHashes, true) && ! isset($existing[$candidateHash])) {
                    $existing[$candidateHash] = [
                        'media_id' => $asset->media_id,
                        'stored_sha256' => $storedHash,
                    ];
                }
            }
        }

        $missing = [];
        foreach ($cleanHashes as $hash) {
            if (! isset($existing[$hash])) {
                $missing[] = $hash;
            }
        }

        $durationMs = (int) round((hrtime(true) - $startedAt) / 1_000_000);
        $this->recordSyncLog('media_check', $ipHash, 'success', count($cleanHashes), count($existing), $durationMs);

        return [
            'existing' => (object) $existing,
            'missing' => $missing,
        ];
    }

    /**
     * Validates Magic Bytes, converts uploaded JPEG/PNG/WebP to WebP, stores both
     * `source_sha256` and `stored_sha256`, and attaches to the target product or category.
     *
     * @return array{
     *     ok: true,
     *     media_id: string,
     *     media_uuid: string,
     *     entity_type: string,
     *     entity_sync_uuid: string,
     *     role: string,
     *     sort_order: int,
     *     source_sha256: string,
     *     stored_sha256: string,
     *     mime_type: string,
     *     size_bytes: int,
     *     deduplicated: bool
     * }
     *
     * @throws PosSyncException
     */
    public function upload(
        string $tempFilePath,
        string $sourceSha256,
        string $entityType,
        string $entitySyncUuid,
        ?string $mediaUuid,
        string $role,
        int $sortOrder,
        string $ipHash,
    ): array {
        $startedAt = hrtime(true);
        $sourceSha256 = strtolower(trim($sourceSha256));
        $entityType = strtolower(trim($entityType));
        $entitySyncUuid = trim($entitySyncUuid);
        $role = strtolower(trim($role));
        $sortOrder = max(0, $sortOrder);
        $mediaUuid = $mediaUuid !== null && trim($mediaUuid) !== ''
            ? trim($mediaUuid)
            : (string) Str::uuid();

        if (! in_array($entityType, ['product', 'category'], true)) {
            throw PosSyncException::unprocessable('invalid_entity_type', 'entity_type must be product or category.');
        }

        if ($entityType === 'category' && $role !== 'category_cover') {
            throw PosSyncException::unprocessable('invalid_role', 'Category media role must be category_cover.');
        }

        if ($entityType === 'product' && ! in_array($role, ['cover', 'gallery'], true)) {
            throw PosSyncException::unprocessable('invalid_role', 'Product media role must be cover or gallery.');
        }

        if (! is_file($tempFilePath) || ! is_readable($tempFilePath)) {
            throw PosSyncException::unprocessable('missing_file', 'Uploaded file is unreadable.');
        }

        $uploadedSize = filesize($tempFilePath);
        if ($uploadedSize === false || $uploadedSize <= 0) {
            throw PosSyncException::unprocessable('invalid_file', 'Uploaded file is empty.');
        }

        if ($uploadedSize > self::MAX_MEDIA_BYTES) {
            throw PosSyncException::payloadTooLarge('payload_too_large', 'Media upload exceeds 5 MB limit.');
        }

        $detectedMime = $this->validateImageMagicBytes($tempFilePath);

        $entity = $entityType === 'category'
            ? ProductCategory::withTrashed()->where('sync_uuid', $entitySyncUuid)->first()
            : Product::withTrashed()->where('sync_uuid', $entitySyncUuid)->first();

        if ($entity === null) {
            throw PosSyncException::notFound('entity_not_found', "No {$entityType} found for sync_uuid {$entitySyncUuid}.");
        }

        // Deduplicate if the same entity & role already holds an active asset matching source/stored hash.
        $existingForRole = PosMediaAsset::query()
            ->where('entity_type', $entityType)
            ->where('entity_id', $entity->id)
            ->where('role', $role)
            ->where(static function ($query) use ($sourceSha256): void {
                $query->where('source_sha256', $sourceSha256)
                    ->orWhere('stored_sha256', $sourceSha256);
            })
            ->first();

        if ($existingForRole instanceof PosMediaAsset && $this->resolveAssetAbsolutePath($existingForRole) !== null) {
            if ($existingForRole->sort_order !== $sortOrder || $existingForRole->media_uuid !== $mediaUuid) {
                $existingForRole->forceFill([
                    'sort_order' => $sortOrder,
                    'media_uuid' => $mediaUuid,
                ])->save();
            }

            $durationMs = (int) round((hrtime(true) - $startedAt) / 1_000_000);
            $this->recordSyncLog('media_upload', $ipHash, 'success', 1, 0, $durationMs);

            return [
                'ok' => true,
                'media_id' => $existingForRole->media_id,
                'media_uuid' => $existingForRole->media_uuid,
                'entity_type' => $existingForRole->entity_type,
                'entity_sync_uuid' => $existingForRole->entity_sync_uuid,
                'role' => $existingForRole->role,
                'sort_order' => $existingForRole->sort_order,
                'source_sha256' => $existingForRole->source_sha256,
                'stored_sha256' => $existingForRole->stored_sha256,
                'mime_type' => $existingForRole->mime_type,
                'size_bytes' => $existingForRole->size_bytes,
                'deduplicated' => true,
            ];
        }

        if ($entityType === 'product' && $role === 'gallery') {
            $galleryCount = PosMediaAsset::query()
                ->where('entity_type', 'product')
                ->where('entity_id', $entity->id)
                ->where('role', 'gallery')
                ->count();

            if ($galleryCount >= self::MAX_GALLERY_PER_PRODUCT) {
                throw PosSyncException::unprocessable(
                    'gallery_limit_exceeded',
                    'Maximum of '.self::MAX_GALLERY_PER_PRODUCT.' gallery images per product exceeded.',
                );
            }
        }

        $tmpWebpPath = $this->convertToWebp($tempFilePath, $detectedMime);

        try {
            $collection = ($role === 'cover' || $role === 'category_cover') ? 'cover' : 'images';
            $fileName = 'pos-'.Str::slug(substr($mediaUuid, 0, 12)).'-'.Str::random(6).'.webp';

            /** @var PosMediaAsset $asset */
            $asset = PosSyncContext::runAsPos(function () use (
                $entity,
                $entityType,
                $entitySyncUuid,
                $mediaUuid,
                $role,
                $sortOrder,
                $sourceSha256,
                $tmpWebpPath,
                $collection,
                $fileName,
            ): PosMediaAsset {
                self::$handlingSpatieHook = true;

                try {
                    if ($role === 'cover' || $role === 'category_cover') {
                        PosMediaAsset::query()
                            ->where('entity_type', $entityType)
                            ->where('entity_id', $entity->id)
                            ->where('role', $role)
                            ->delete();
                    }

                    $media = $entity
                        ->addMedia($tmpWebpPath)
                        ->preservingOriginal()
                        ->usingFileName($fileName)
                        ->withCustomProperties([
                            'pos_media_uuid' => $mediaUuid,
                            'source_sha256' => $sourceSha256,
                        ])
                        ->toMediaCollection($collection, 'public');

                    $media->order_column = $sortOrder + 1;
                    $absolutePath = $media->getPath();
                    $storedSha256 = is_file($absolutePath) ? (string) hash_file('sha256', $absolutePath) : $sourceSha256;
                    $storedSize = is_file($absolutePath) ? (int) filesize($absolutePath) : 0;

                    $customProps = $media->custom_properties;
                    $customProps['stored_sha256'] = $storedSha256;
                    $media->custom_properties = $customProps;
                    $media->saveQuietly();

                    $mediaId = ($entityType === 'category' ? 'med_cat_' : 'med_p_').$media->id;
                    $relativePath = $media->getPathRelativeToRoot();

                    return PosMediaAsset::query()->create([
                        'media_id' => $mediaId,
                        'media_uuid' => $mediaUuid,
                        'entity_type' => $entityType,
                        'entity_id' => $entity->id,
                        'entity_sync_uuid' => $entitySyncUuid,
                        'spatie_media_id' => $media->id,
                        'role' => $role,
                        'sort_order' => $sortOrder,
                        'source_sha256' => $sourceSha256,
                        'stored_sha256' => $storedSha256,
                        'mime_type' => 'image/webp',
                        'size_bytes' => max(0, $storedSize),
                        'disk' => $media->disk,
                        'relative_path' => $relativePath,
                    ]);
                } finally {
                    self::$handlingSpatieHook = false;
                }
            });
        } finally {
            if (is_file($tmpWebpPath)) {
                @unlink($tmpWebpPath);
            }
        }

        SiteShellData::flushCache();

        $durationMs = (int) round((hrtime(true) - $startedAt) / 1_000_000);
        $this->recordSyncLog('media_upload', $ipHash, 'success', 1, 1, $durationMs);

        return [
            'ok' => true,
            'media_id' => $asset->media_id,
            'media_uuid' => $asset->media_uuid,
            'entity_type' => $asset->entity_type,
            'entity_sync_uuid' => $asset->entity_sync_uuid,
            'role' => $asset->role,
            'sort_order' => $asset->sort_order,
            'source_sha256' => $asset->source_sha256,
            'stored_sha256' => $asset->stored_sha256,
            'mime_type' => $asset->mime_type,
            'size_bytes' => $asset->size_bytes,
            'deduplicated' => false,
        ];
    }

    /**
     * Resolves an active POS media asset for binary streaming download.
     *
     * @return array{path: string, mime_type: string, source_sha256: string, stored_sha256: string, size_bytes: int}|null
     */
    public function resolveForDownload(string $mediaId): ?array
    {
        $asset = PosMediaAsset::query()
            ->where('media_id', trim($mediaId))
            ->first();

        if (! $asset instanceof PosMediaAsset) {
            return null;
        }

        $path = $this->resolveAssetAbsolutePath($asset);
        if ($path === null) {
            return null;
        }

        $size = filesize($path);

        return [
            'path' => $path,
            'mime_type' => $asset->mime_type !== '' ? $asset->mime_type : 'image/webp',
            'source_sha256' => strtolower($asset->source_sha256),
            'stored_sha256' => strtolower($asset->stored_sha256),
            'size_bytes' => $size !== false ? $size : $asset->size_bytes,
        ];
    }

    public function deleteByMediaId(string $mediaId, string $ipHash): bool
    {
        $startedAt = hrtime(true);
        $asset = PosMediaAsset::query()
            ->where('media_id', trim($mediaId))
            ->first();

        if (! $asset instanceof PosMediaAsset) {
            return false;
        }

        PosSyncContext::runAsPos(static function () use ($asset): void {
            self::$handlingSpatieHook = true;

            try {
                if ($asset->spatie_media_id !== null) {
                    $spatieMedia = Media::query()->find($asset->spatie_media_id);
                    if ($spatieMedia instanceof Media) {
                        $spatieMedia->delete();
                    }
                }

                $asset->delete();
            } finally {
                self::$handlingSpatieHook = false;
            }
        });

        SiteShellData::flushCache();

        $durationMs = (int) round((hrtime(true) - $startedAt) / 1_000_000);
        $this->recordSyncLog('media_delete', $ipHash, 'success', 1, 1, $durationMs);

        return true;
    }

    /**
     * Tracks Filament/website media uploads in `pos_media_assets` and bumps parent
     * version + `last_origin = 'website'` when outside a POS sync context.
     */
    public function handleSpatieMediaSaved(Media $media): void
    {
        if (self::$handlingSpatieHook || PosSyncContext::isPosOrigin()) {
            return;
        }

        $entityInfo = $this->resolveEntityForMedia($media);
        if ($entityInfo === null) {
            return;
        }

        self::$handlingSpatieHook = true;

        try {
            $entity = $entityInfo['entity'];
            $entityType = $entityInfo['entity_type'];
            $role = $entityInfo['role'];

            $this->upsertAssetFromSpatieMedia($media, $entity, $entityType, $role);
            $this->bumpEntityOriginToWebsite($entity);
        } finally {
            self::$handlingSpatieHook = false;
        }
    }

    /**
     * Soft-deletes tracked `pos_media_assets` when Filament/website deletes media
     * and bumps parent version + `last_origin = 'website'` outside a POS context.
     */
    public function handleSpatieMediaDeleted(Media $media): void
    {
        if (self::$handlingSpatieHook || PosSyncContext::isPosOrigin()) {
            return;
        }

        $entityInfo = $this->resolveEntityForMedia($media);
        if ($entityInfo === null) {
            return;
        }

        self::$handlingSpatieHook = true;

        try {
            PosMediaAsset::query()
                ->where('spatie_media_id', $media->id)
                ->delete();

            $this->bumpEntityOriginToWebsite($entityInfo['entity']);
        } finally {
            self::$handlingSpatieHook = false;
        }
    }

    /**
     * Ensures any existing Spatie Media items on a product or category have corresponding
     * `pos_media_assets` rows (covers seeded/imported/pre-v1.1 images).
     */
    public function ensureAssetsForEntity(Product|ProductCategory $entity): void
    {
        $entityType = $entity instanceof ProductCategory ? 'category' : 'product';
        $collections = $entityType === 'category' ? ['cover'] : ['cover', 'images'];

        foreach ($collections as $collection) {
            $items = $entity->getMedia($collection);
            foreach ($items as $media) {
                $role = $entityType === 'category'
                    ? 'category_cover'
                    : ($collection === 'cover' ? 'cover' : 'gallery');

                $this->upsertAssetFromSpatieMedia($media, $entity, $entityType, $role);
            }
        }
    }

    /**
     * @return array{media_id: string, media_uuid: string, role: string, source_sha256: string, stored_sha256: string, sort_order: int}|null
     */
    public function serializeCategoryCover(ProductCategory $category): ?array
    {
        $this->ensureAssetsForEntity($category);

        $asset = PosMediaAsset::query()
            ->where('entity_type', 'category')
            ->where('entity_id', $category->id)
            ->where('role', 'category_cover')
            ->orderByDesc('id')
            ->first();

        if (! $asset instanceof PosMediaAsset) {
            return null;
        }

        return [
            'media_id' => $asset->media_id,
            'media_uuid' => $asset->media_uuid,
            'role' => $asset->role,
            'source_sha256' => strtolower($asset->source_sha256),
            'stored_sha256' => strtolower($asset->stored_sha256),
            'sort_order' => $asset->sort_order,
        ];
    }

    /**
     * @return array{
     *     media: list<array{media_id: string, media_uuid: string, role: string, sort_order: int, source_sha256: string, stored_sha256: string}>,
     *     deleted_media_hashes: list<string>
     * }
     */
    public function serializeProductMedia(Product $product): array
    {
        $this->ensureAssetsForEntity($product);

        $activeAssets = PosMediaAsset::query()
            ->where('entity_type', 'product')
            ->where('entity_id', $product->id)
            ->orderByRaw("CASE WHEN role = 'cover' THEN 0 ELSE 1 END")
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $mediaList = $activeAssets->map(static fn (PosMediaAsset $asset): array => [
            'media_id' => $asset->media_id,
            'media_uuid' => $asset->media_uuid,
            'role' => $asset->role,
            'sort_order' => $asset->sort_order,
            'source_sha256' => strtolower($asset->source_sha256),
            'stored_sha256' => strtolower($asset->stored_sha256),
        ])->values()->all();

        $activeHashes = [];
        foreach ($activeAssets as $asset) {
            $activeHashes[strtolower($asset->source_sha256)] = true;
            $activeHashes[strtolower($asset->stored_sha256)] = true;
        }

        $deletedAssets = PosMediaAsset::onlyTrashed()
            ->where('entity_type', 'product')
            ->where('entity_id', $product->id)
            ->orderByDesc('deleted_at')
            ->limit(25)
            ->get();

        $deletedHashes = [];
        foreach ($deletedAssets as $deleted) {
            $src = strtolower($deleted->source_sha256);
            $str = strtolower($deleted->stored_sha256);
            if (! isset($activeHashes[$src])) {
                $deletedHashes[] = $src;
            }
            if ($str !== $src && ! isset($activeHashes[$str])) {
                $deletedHashes[] = $str;
            }
        }

        return [
            'media' => $mediaList,
            'deleted_media_hashes' => array_values(array_unique($deletedHashes)),
        ];
    }

    /**
     * Checks a category cover manifest reference against active media hashes on disk.
     *
     * @param  array{media_uuid?: ?string, sha256?: ?string}|null  $coverMedia
     * @return list<string>
     */
    public function findMissingCategoryCoverHashes(ProductCategory $category, ?array $coverMedia): array
    {
        if (! is_array($coverMedia) || ! isset($coverMedia['sha256'])) {
            return [];
        }

        $hash = strtolower(trim((string) $coverMedia['sha256']));
        if (preg_match('/^[a-f0-9]{64}$/', $hash) !== 1) {
            return [];
        }

        $this->ensureAssetsForEntity($category);

        $existing = PosMediaAsset::query()
            ->where('entity_type', 'category')
            ->where('entity_id', $category->id)
            ->where(static function ($query) use ($hash): void {
                $query->where('source_sha256', $hash)
                    ->orWhere('stored_sha256', $hash);
            })
            ->first();

        if ($existing instanceof PosMediaAsset && $this->resolveAssetAbsolutePath($existing) !== null) {
            if (isset($coverMedia['media_uuid']) && trim((string) $coverMedia['media_uuid']) !== '') {
                $existing->forceFill(['media_uuid' => trim((string) $coverMedia['media_uuid'])])->save();
            }

            return [];
        }

        return [$hash];
    }

    /**
     * Processes deleted_media_hashes, updates sort_order/role on matched assets,
     * and returns SHA-256 hashes missing from this product.
     *
     * @param  list<array{media_uuid?: ?string, role?: ?string, sort_order?: ?int, sha256?: ?string}>  $manifest
     * @param  list<string>  $deletedHashes
     * @return list<string>
     */
    public function syncProductMediaManifest(Product $product, array $manifest, array $deletedHashes): array
    {
        $this->ensureAssetsForEntity($product);

        $cleanDeleted = array_values(array_unique(array_filter(
            array_map(static fn (string $h): string => strtolower(trim($h)), $deletedHashes),
            static fn (string $h): bool => preg_match('/^[a-f0-9]{64}$/', $h) === 1,
        )));

        if ($cleanDeleted !== []) {
            $toDelete = PosMediaAsset::query()
                ->where('entity_type', 'product')
                ->where('entity_id', $product->id)
                ->where(static function ($query) use ($cleanDeleted): void {
                    $query->whereIn('source_sha256', $cleanDeleted)
                        ->orWhereIn('stored_sha256', $cleanDeleted);
                })
                ->get();

            self::$handlingSpatieHook = true;
            try {
                foreach ($toDelete as $asset) {
                    if ($asset->spatie_media_id !== null) {
                        $spatieMedia = Media::query()->find($asset->spatie_media_id);
                        if ($spatieMedia instanceof Media) {
                            $spatieMedia->delete();
                        }
                    }
                    $asset->delete();
                }
            } finally {
                self::$handlingSpatieHook = false;
            }
        }

        $activeAssets = PosMediaAsset::query()
            ->where('entity_type', 'product')
            ->where('entity_id', $product->id)
            ->get();

        $missing = [];

        foreach ($manifest as $item) {
            $hash = isset($item['sha256']) ? strtolower(trim((string) $item['sha256'])) : '';
            if (preg_match('/^[a-f0-9]{64}$/', $hash) !== 1) {
                continue;
            }

            $matched = $activeAssets->first(static function (PosMediaAsset $asset) use ($hash): bool {
                return strtolower($asset->source_sha256) === $hash
                    || strtolower($asset->stored_sha256) === $hash;
            });

            if (! $matched instanceof PosMediaAsset || $this->resolveAssetAbsolutePath($matched) === null) {
                $missing[] = $hash;

                continue;
            }

            $updates = [];
            if (isset($item['sort_order']) && $item['sort_order'] >= 0) {
                $updates['sort_order'] = $item['sort_order'];
            }
            if (isset($item['media_uuid']) && trim((string) $item['media_uuid']) !== '') {
                $updates['media_uuid'] = trim((string) $item['media_uuid']);
            }
            if (isset($item['role']) && in_array($item['role'], ['cover', 'gallery'], true)) {
                $updates['role'] = $item['role'];
            }

            if ($updates !== []) {
                $matched->forceFill($updates)->save();
            }
        }

        return array_values(array_unique($missing));
    }

    private function upsertAssetFromSpatieMedia(
        Media $media,
        Product|ProductCategory $entity,
        string $entityType,
        string $role,
    ): void {
        $existing = PosMediaAsset::query()->where('spatie_media_id', $media->id)->first();
        if ($existing instanceof PosMediaAsset) {
            return;
        }

        $absolutePath = $media->getPath();
        if (! is_file($absolutePath) || ! is_readable($absolutePath)) {
            return;
        }

        $storedSha256 = (string) hash_file('sha256', $absolutePath);
        $sourceProp = $media->getCustomProperty('source_sha256');
        $sourceSha256 = is_string($sourceProp) && preg_match('/^[a-f0-9]{64}$/i', $sourceProp) === 1
            ? strtolower($sourceProp)
            : $storedSha256;

        $uuidProp = $media->getCustomProperty('pos_media_uuid');
        $mediaUuid = is_string($uuidProp) && trim($uuidProp) !== ''
            ? trim($uuidProp)
            : (trim((string) $media->uuid) !== '' ? (string) $media->uuid : (string) Str::uuid());

        $size = filesize($absolutePath);
        $mediaId = ($entityType === 'category' ? 'med_cat_' : 'med_p_').$media->id;

        PosMediaAsset::query()->create([
            'media_id' => $mediaId,
            'media_uuid' => $mediaUuid,
            'entity_type' => $entityType,
            'entity_id' => $entity->id,
            'entity_sync_uuid' => (string) $entity->sync_uuid,
            'spatie_media_id' => $media->id,
            'role' => $role,
            'sort_order' => max(0, ((int) $media->order_column) - 1),
            'source_sha256' => $sourceSha256,
            'stored_sha256' => $storedSha256,
            'mime_type' => trim((string) $media->mime_type) !== '' ? (string) $media->mime_type : 'image/webp',
            'size_bytes' => $size !== false ? $size : (int) $media->size,
            'disk' => $media->disk,
            'relative_path' => $media->getPathRelativeToRoot(),
        ]);
    }

    /**
     * @return array{entity: Product|ProductCategory, entity_type: 'product'|'category', role: 'cover'|'gallery'|'category_cover'}|null
     */
    private function resolveEntityForMedia(Media $media): ?array
    {
        if (! in_array($media->collection_name, ['cover', 'images'], true)) {
            return null;
        }

        if ($media->model_type === ProductCategory::class) {
            $category = ProductCategory::withTrashed()->find($media->model_id);
            if (! $category instanceof ProductCategory) {
                return null;
            }

            return [
                'entity' => $category,
                'entity_type' => 'category',
                'role' => 'category_cover',
            ];
        }

        if ($media->model_type === Product::class) {
            $product = Product::withTrashed()->find($media->model_id);
            if (! $product instanceof Product) {
                return null;
            }

            return [
                'entity' => $product,
                'entity_type' => 'product',
                'role' => $media->collection_name === 'cover' ? 'cover' : 'gallery',
            ];
        }

        return null;
    }

    private function bumpEntityOriginToWebsite(Product|ProductCategory $entity): void
    {
        $nextVersion = max(1, (int) $entity->version) + 1;
        $entity->newQueryWithoutScopes()
            ->whereKey($entity->getKey())
            ->update([
                'last_origin' => 'website',
                'version' => $nextVersion,
                'updated_at' => now('UTC'),
            ]);
    }

    private function resolveAssetAbsolutePath(PosMediaAsset $asset): ?string
    {
        if ($asset->spatie_media_id !== null) {
            $spatieMedia = Media::query()->find($asset->spatie_media_id);
            if ($spatieMedia instanceof Media) {
                $path = $spatieMedia->getPath();
                if (is_file($path) && is_readable($path)) {
                    return $path;
                }
            }
        }

        if ($asset->relative_path !== null && $asset->relative_path !== '') {
            $diskPath = Storage::disk($asset->disk !== '' ? $asset->disk : 'public')->path($asset->relative_path);
            if (is_file($diskPath) && is_readable($diskPath)) {
                return $diskPath;
            }
        }

        return null;
    }

    /**
     * Strictly verifies actual Magic Bytes, finfo MIME type, and image dimensions.
     * Allows ONLY `image/jpeg`, `image/png`, `image/webp`. Rejects SVG/HTML/GIF/corrupt files.
     *
     * @throws PosSyncException
     */
    private function validateImageMagicBytes(string $path): string
    {
        $handle = @fopen($path, 'rb');
        if ($handle === false) {
            throw PosSyncException::unprocessable('invalid_file', 'Cannot inspect uploaded file.');
        }
        $header = (string) fread($handle, 16);
        fclose($handle);

        $magicMime = null;
        if (str_starts_with($header, "\xFF\xD8\xFF")) {
            $magicMime = 'image/jpeg';
        } elseif (str_starts_with($header, "\x89PNG\r\n\x1A\n")) {
            $magicMime = 'image/png';
        } elseif (strlen($header) >= 12 && substr($header, 0, 4) === 'RIFF' && substr($header, 8, 4) === 'WEBP') {
            $magicMime = 'image/webp';
        }

        if ($magicMime === null) {
            throw PosSyncException::unprocessable(
                'unsupported_media_type',
                'Only JPEG, PNG, and WebP images are accepted (Magic Bytes check failed).',
            );
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $finfoMime = $finfo->file($path);
        if (! is_string($finfoMime) || $finfoMime !== $magicMime) {
            throw PosSyncException::unprocessable(
                'unsupported_media_type',
                'MIME type mismatch; only JPEG, PNG, and WebP images are accepted.',
            );
        }

        $imageInfo = @getimagesize($path);
        if (! is_array($imageInfo) || $imageInfo[0] <= 0 || $imageInfo[1] <= 0) {
            throw PosSyncException::unprocessable('corrupt_image', 'Uploaded image could not be decoded.');
        }

        if ($imageInfo[0] > self::MAX_IMAGE_DIMENSION || $imageInfo[1] > self::MAX_IMAGE_DIMENSION) {
            throw PosSyncException::unprocessable('image_dimensions_too_large', 'Image dimensions exceed 8000x8000px limit.');
        }

        return $magicMime;
    }

    /**
     * Re-encodes JPEG, PNG, or WebP into a clean WebP temporary file via GD.
     *
     * @throws PosSyncException
     */
    private function convertToWebp(string $sourcePath, string $mime): string
    {
        if (! function_exists('imagewebp')) {
            throw PosSyncException::unprocessable('webp_unavailable', 'Server GD WebP encoder is unavailable.');
        }

        $image = null;
        try {
            $image = match ($mime) {
                'image/jpeg' => @imagecreatefromjpeg($sourcePath),
                'image/png' => @imagecreatefrompng($sourcePath),
                'image/webp' => @imagecreatefromwebp($sourcePath),
                default => false,
            };
        } catch (Throwable) {
            $image = false;
        }

        if (! $image instanceof GdImage) {
            throw PosSyncException::unprocessable('corrupt_image', 'Failed to decode uploaded image stream.');
        }

        imagepalettetotruecolor($image);
        imagealphablending($image, true);
        imagesavealpha($image, true);

        $tmpBase = tempnam(sys_get_temp_dir(), 'tqpos_webp_');
        if ($tmpBase === false) {
            imagedestroy($image);
            throw PosSyncException::unprocessable('storage_error', 'Unable to allocate temporary WebP buffer.');
        }

        $tmpWebp = $tmpBase.'.webp';
        @unlink($tmpBase);

        $encoded = @imagewebp($image, $tmpWebp, 82);
        imagedestroy($image);

        if (! $encoded || ! is_file($tmpWebp)) {
            @unlink($tmpWebp);
            throw PosSyncException::unprocessable('webp_encode_failed', 'Failed to encode image as WebP.');
        }

        return $tmpWebp;
    }

    private function recordSyncLog(
        string $mode,
        string $ipHash,
        string $status,
        int $totalItems,
        int $updatedCount,
        int $durationMs,
    ): void {
        PosSyncLog::query()->create([
            'mode' => $mode,
            'source_ip_hash' => $ipHash,
            'status' => $status,
            'total_items' => $totalItems,
            'updated_count' => $updatedCount,
            'unmatched_count' => 0,
            'unmatched_barcodes_sample' => null,
            'duration_ms' => max(0, $durationMs),
            'created_at' => now(),
        ]);
    }
}
