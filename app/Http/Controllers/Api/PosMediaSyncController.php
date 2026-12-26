<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Pos\PosMediaSyncService;
use App\Services\Pos\PosSyncException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

final class PosMediaSyncController extends Controller
{
    public function check(Request $request, PosMediaSyncService $mediaSync): JsonResponse
    {
        $validated = $request->validate([
            'hashes' => ['required', 'array', 'max:200'],
            'hashes.*' => ['required', 'string', 'regex:/^[a-fA-F0-9]{64}$/'],
        ]);

        /** @var list<string> $hashes */
        $hashes = $validated['hashes'];

        return response()->json($mediaSync->checkHashes($hashes, $this->resolveIpHash($request)));
    }

    public function upload(Request $request, PosMediaSyncService $mediaSync): JsonResponse
    {
        $validated = $request->validate([
            'entity_type' => ['required', 'string', 'in:product,category'],
            'entity_sync_uuid' => ['required', 'uuid'],
            'media_uuid' => ['nullable', 'string', 'max:64'],
            'role' => ['required', 'string', 'in:cover,gallery,category_cover'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:100'],
            'file' => ['required', 'file', 'max:5120'],
        ]);

        $file = $request->file('file');
        if (! $file instanceof UploadedFile || ! $file->isValid()) {
            return response()->json([
                'ok' => false,
                'error' => 'missing_file',
                'message' => 'A valid image file is required.',
            ], 422);
        }

        $realPath = $file->getRealPath();
        $sourceSha256 = $request->attributes->get('pos_content_sha256');
        if (! is_string($sourceSha256) || $sourceSha256 === '') {
            $sourceSha256 = is_string($realPath) && $realPath !== '' ? (string) hash_file('sha256', $realPath) : '';
        }

        try {
            $result = $mediaSync->upload(
                tempFilePath: (string) $realPath,
                sourceSha256: $sourceSha256,
                entityType: (string) $validated['entity_type'],
                entitySyncUuid: (string) $validated['entity_sync_uuid'],
                mediaUuid: isset($validated['media_uuid']) ? (string) $validated['media_uuid'] : null,
                role: (string) $validated['role'],
                sortOrder: (int) $validated['sort_order'],
                ipHash: $this->resolveIpHash($request),
            );
        } catch (PosSyncException $e) {
            return response()->json([
                'ok' => false,
                'error' => $e->errorCode,
                'message' => $e->getMessage(),
            ], $e->statusCode);
        }

        return response()->json($result);
    }

    public function download(Request $request, string $mediaId, PosMediaSyncService $mediaSync): Response|BinaryFileResponse
    {
        $asset = $mediaSync->resolveForDownload($mediaId);
        if ($asset === null) {
            return response()->json([
                'ok' => false,
                'error' => 'media_not_found',
                'message' => 'Media asset not found.',
            ], 404);
        }

        $ifNoneMatch = trim((string) $request->header('If-None-Match', ''));
        if ($ifNoneMatch !== '') {
            $candidates = array_map('trim', explode(',', $ifNoneMatch));
            foreach ($candidates as $candidate) {
                $normalized = strtolower(trim($candidate));
                if (str_starts_with($normalized, 'w/')) {
                    $normalized = substr($normalized, 2);
                }
                $normalized = trim($normalized, "\"' ");

                if (
                    $normalized !== ''
                    && (
                        hash_equals($asset['stored_sha256'], $normalized)
                        || hash_equals($asset['source_sha256'], $normalized)
                    )
                ) {
                    return response('', 304, [
                        'ETag' => '"'.$asset['stored_sha256'].'"',
                        'X-Media-Sha256' => $asset['stored_sha256'],
                        'X-Media-Source-Sha256' => $asset['source_sha256'],
                    ]);
                }
            }
        }

        return response()->file($asset['path'], [
            'Content-Type' => $asset['mime_type'],
            'Content-Length' => (string) $asset['size_bytes'],
            'ETag' => '"'.$asset['stored_sha256'].'"',
            'X-Media-Sha256' => $asset['stored_sha256'],
            'X-Media-Source-Sha256' => $asset['source_sha256'],
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    public function destroy(Request $request, string $mediaId, PosMediaSyncService $mediaSync): JsonResponse
    {
        $deleted = $mediaSync->deleteByMediaId($mediaId, $this->resolveIpHash($request));
        if (! $deleted) {
            return response()->json([
                'ok' => false,
                'error' => 'media_not_found',
                'message' => 'Media asset not found.',
            ], 404);
        }

        return response()->json([
            'ok' => true,
            'deleted_media_id' => $mediaId,
        ]);
    }

    private function resolveIpHash(Request $request): string
    {
        $attr = $request->attributes->get('pos_ip_hash');

        if (is_string($attr) && $attr !== '') {
            return $attr;
        }

        return hash('sha256', ((string) $request->ip()).'|'.((string) config('app.key')));
    }
}
