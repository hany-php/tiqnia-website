<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\PosIdempotencyKey;
use App\Models\PosSyncLog;
use App\Settings\PosSyncSettings;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\HttpFoundation\Response;

/**
 * Zero-Trust POS API guard (v1.1) enforcing:
 * 1. Global Kill Switch (`pos_sync_enabled`) & credentials check -> 503
 * 2. Optional IP/CIDR allowlist -> 403
 * 3. Payload caps (256 KB JSON / 5 MB multipart media file) -> 413
 * 4. Dual authentication: Bearer Token (SHA-256 hash) + HMAC-SHA256 signature (3 canonical forms)
 * 5. Timestamp drift window (+/-300s) and atomic 10-minute Nonce replay cache -> 401
 * 6. Idempotency replay for POST requests via `X-Pos-Idempotency-Key`
 */
final class VerifyPosHmacSignature
{
    public const MAX_BODY_BYTES = 262144;

    public const MAX_MEDIA_BYTES = 5242880;

    private const MAX_MULTIPART_OVERHEAD_BYTES = 65536;

    private const MAX_DRIFT_SECONDS = 300;

    public function handle(Request $request, Closure $next): Response
    {
        /** @var PosSyncSettings $settings */
        $settings = app(PosSyncSettings::class);
        $ipHash = hash('sha256', ((string) $request->ip()).'|'.((string) config('app.key')));
        $mode = $this->resolveMode($request);
        $isMediaUpload = $mode === 'media_upload';

        if (! $settings->pos_sync_enabled) {
            $this->recordRejected($mode, $ipHash, 'disabled');

            return $this->reject('pos_sync_disabled', 'POS sync is disabled.', 503);
        }

        if (! $settings->hasCredentials()) {
            $this->recordRejected($mode, $ipHash, 'rejected');

            return $this->reject('credentials_not_configured', 'POS API credentials are not configured.', 503);
        }

        $allowedIps = array_values(array_filter(array_map('trim', $settings->allowed_ips), static fn (string $v): bool => $v !== ''));
        if ($allowedIps !== []) {
            $clientIp = (string) $request->ip();
            if ($clientIp === '' || ! IpUtils::checkIp($clientIp, $allowedIps)) {
                $this->recordRejected($mode, $ipHash, 'rejected');

                return $this->reject('ip_not_allowed', 'Source IP address is not allowlisted.', 403);
            }
        }

        $rawBody = '';
        if ($isMediaUpload) {
            $contentLengthHeader = $request->headers->get('Content-Length');
            if ($contentLengthHeader !== null && ctype_digit(trim($contentLengthHeader))) {
                $contentLength = (int) trim($contentLengthHeader);
                if ($contentLength > self::MAX_MEDIA_BYTES + self::MAX_MULTIPART_OVERHEAD_BYTES) {
                    $this->recordRejected($mode, $ipHash, 'rejected');

                    return $this->reject('payload_too_large', 'Media upload exceeds 5 MB limit.', 413);
                }
            }

            $fileError = $_FILES['file']['error'] ?? null;
            if (is_int($fileError) && in_array($fileError, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
                $this->recordRejected($mode, $ipHash, 'rejected');

                return $this->reject('payload_too_large', 'Media upload exceeds 5 MB limit.', 413);
            }

            $uploadedFile = $request->file('file');
            if ($uploadedFile instanceof UploadedFile && $uploadedFile->getSize() !== false && $uploadedFile->getSize() > self::MAX_MEDIA_BYTES) {
                $this->recordRejected($mode, $ipHash, 'rejected');

                return $this->reject('payload_too_large', 'Media upload exceeds 5 MB limit.', 413);
            }
        } else {
            $rawBody = $request->getContent();
            if (strlen($rawBody) > self::MAX_BODY_BYTES) {
                $this->recordRejected($mode, $ipHash, 'rejected');

                return $this->reject('payload_too_large', 'Payload exceeds 256 KB limit.', 413);
            }
        }

        $bearer = trim((string) $request->bearerToken());
        if ($bearer === '' || ! hash_equals($settings->api_token_hash, hash('sha256', $bearer))) {
            $this->recordRejected($mode, $ipHash, 'rejected');

            return $this->reject('invalid_token', 'Invalid or missing Bearer token.', 401);
        }

        $timestampRaw = trim((string) $request->header('X-Pos-Timestamp', ''));
        $nonce = trim((string) $request->header('X-Pos-Nonce', ''));
        $signature = strtolower(trim((string) $request->header('X-Pos-Signature', '')));

        if ($timestampRaw === '' || ! ctype_digit($timestampRaw)) {
            $this->recordRejected($mode, $ipHash, 'rejected');

            return $this->reject('invalid_timestamp', 'Missing or malformed X-Pos-Timestamp.', 401);
        }

        $timestamp = (int) $timestampRaw;
        if (abs(now()->timestamp - $timestamp) > self::MAX_DRIFT_SECONDS) {
            $this->recordRejected($mode, $ipHash, 'rejected');

            return $this->reject('timestamp_expired', 'Request timestamp is outside the allowed 300-second window.', 401);
        }

        if ($nonce === '' || strlen($nonce) > 64 || preg_match('/^[A-Za-z0-9_-]{1,64}$/', $nonce) !== 1) {
            $this->recordRejected($mode, $ipHash, 'rejected');

            return $this->reject('invalid_nonce', 'Missing or invalid X-Pos-Nonce.', 401);
        }

        $hmacSecret = $settings->decryptedHmacSecret();
        if ($hmacSecret === null) {
            $this->recordRejected($mode, $ipHash, 'rejected');

            return $this->reject('secret_unavailable', 'Unable to read HMAC secret.', 500);
        }

        $method = strtoupper($request->method());
        $requestHash = '';

        if ($method === 'GET' || $method === 'DELETE') {
            $canonical = $timestampRaw.'.'.$nonce.'.';
            $requestHash = hash('sha256', $request->fullUrl());
        } elseif ($isMediaUpload) {
            $headerContentSha256 = trim((string) $request->header('X-Pos-Content-Sha256', ''));
            if (preg_match('/^[a-f0-9]{64}$/', $headerContentSha256) !== 1) {
                $this->recordRejected($mode, $ipHash, 'rejected');

                return $this->reject('invalid_content_sha256', 'Missing or malformed X-Pos-Content-Sha256.', 401);
            }

            $file = $request->file('file');
            if (! $file instanceof UploadedFile || ! $file->isValid()) {
                $this->recordRejected($mode, $ipHash, 'rejected');

                return $this->reject('missing_file', 'A valid image file is required.', 422);
            }

            $fileSize = $file->getSize();
            if ($fileSize !== false && $fileSize > self::MAX_MEDIA_BYTES) {
                $this->recordRejected($mode, $ipHash, 'rejected');

                return $this->reject('payload_too_large', 'Media upload exceeds 5 MB limit.', 413);
            }

            $realPath = $file->getRealPath();
            $actualSha256 = is_string($realPath) && $realPath !== '' ? hash_file('sha256', $realPath) : false;
            if (! is_string($actualSha256) || ! hash_equals($actualSha256, $headerContentSha256)) {
                $this->recordRejected($mode, $ipHash, 'rejected');

                return $this->reject('content_hash_mismatch', 'Uploaded file SHA-256 does not match X-Pos-Content-Sha256.', 401);
            }

            $entityType = (string) $request->input('entity_type', '');
            $entitySyncUuid = (string) $request->input('entity_sync_uuid', '');
            $role = (string) $request->input('role', '');
            $sortOrder = (string) $request->input('sort_order', '');

            $canonical = implode('.', [
                $timestampRaw,
                $nonce,
                $headerContentSha256,
                $entityType,
                $entitySyncUuid,
                $role,
                $sortOrder,
            ]);
            $requestHash = hash('sha256', implode('.', [$actualSha256, $entityType, $entitySyncUuid, $role, $sortOrder]));
            $request->attributes->set('pos_content_sha256', $actualSha256);
        } else {
            $canonical = $timestampRaw.'.'.$nonce.'.'.$rawBody;
            $requestHash = hash('sha256', $rawBody);
        }

        $expectedSignature = hash_hmac('sha256', $canonical, $hmacSecret);
        if ($signature === '' || ! hash_equals($expectedSignature, $signature)) {
            $this->recordRejected($mode, $ipHash, 'rejected');

            return $this->reject('invalid_signature', 'Invalid X-Pos-Signature.', 401);
        }

        // Atomic replay protection: claim nonce ONLY AFTER signature proves authenticity
        // so unauthenticated attackers cannot poison nonces.
        $nonceCacheKey = 'tiqnia.pos_nonce.'.hash('sha256', $nonce);
        if (! Cache::add($nonceCacheKey, 1, now()->addMinutes(10))) {
            $this->recordRejected($mode, $ipHash, 'rejected');

            return $this->reject('replay_detected', 'Nonce has already been used.', 401);
        }

        $clientId = mb_substr(trim((string) $request->header('X-Pos-Client-Id', '')), 0, 64);
        $idempotencyKey = mb_substr(trim((string) $request->header('X-Pos-Idempotency-Key', '')), 0, 128);

        $request->attributes->set('pos_ip_hash', $ipHash);
        $request->attributes->set('pos_client_id', $clientId);
        $request->attributes->set('pos_idempotency_key', $idempotencyKey);

        if ($method === 'POST' && $idempotencyKey !== '') {
            $cached = PosIdempotencyKey::query()
                ->where('client_id', $clientId)
                ->where('endpoint', $mode)
                ->where('idempotency_key', $idempotencyKey)
                ->where('expires_at', '>', now())
                ->first();

            if ($cached instanceof PosIdempotencyKey) {
                return response($cached->response_body, $cached->response_status, [
                    'Content-Type' => 'application/json',
                    'X-Idempotency-Replayed' => 'true',
                ]);
            }
        }

        $response = $next($request);

        if ($method === 'POST' && $idempotencyKey !== '' && $response->getStatusCode() >= 200 && $response->getStatusCode() < 300) {
            $responseBody = (string) $response->getContent();
            try {
                PosIdempotencyKey::query()->updateOrCreate(
                    [
                        'client_id' => $clientId,
                        'endpoint' => $mode,
                        'idempotency_key' => $idempotencyKey,
                    ],
                    [
                        'request_hash' => $requestHash,
                        'response_status' => $response->getStatusCode(),
                        'response_body' => $responseBody,
                        'created_at' => now(),
                        'expires_at' => now()->addHours(24),
                    ],
                );
            } catch (UniqueConstraintViolationException) {
                // Concurrent retry already recorded this key.
            }
        }

        return $response;
    }

    private function reject(string $code, string $message, int $status): JsonResponse
    {
        return response()->json([
            'ok' => false,
            'error' => $code,
            'message' => $message,
        ], $status);
    }

    private function resolveMode(Request $request): string
    {
        if ($request->is('*/health')) {
            return 'health';
        }

        if ($request->is('*/categories-upsert')) {
            return 'categories_upsert';
        }

        if ($request->is('*/categories-changes')) {
            return 'categories_changes';
        }

        if ($request->is('*/products-upsert')) {
            return 'products_upsert';
        }

        if ($request->is('*/products-changes')) {
            return 'products_changes';
        }

        if ($request->is('*/media/check')) {
            return 'media_check';
        }

        if ($request->is('*/media/upload')) {
            return 'media_upload';
        }

        if ($request->is('*/media/*')) {
            return strtoupper($request->method()) === 'DELETE' ? 'media_delete' : 'media_download';
        }

        if ($request->is('*/catalog-ack')) {
            return 'catalog_ack';
        }

        if ($request->is('*/stock-deltas')) {
            return 'deltas';
        }

        if ($request->is('*/stock-snapshot')) {
            return 'snapshot';
        }

        if ($request->is('*/pending-web-deductions')) {
            return 'pending_pull';
        }

        if ($request->is('*/ack-web-deductions')) {
            return 'ack';
        }

        return 'unknown';
    }

    private function recordRejected(string $mode, string $ipHash, string $status): void
    {
        PosSyncLog::query()->create([
            'mode' => $mode,
            'source_ip_hash' => $ipHash,
            'status' => $status,
            'total_items' => 0,
            'updated_count' => 0,
            'unmatched_count' => 0,
            'unmatched_barcodes_sample' => null,
            'duration_ms' => 0,
            'created_at' => now(),
        ]);
    }
}
