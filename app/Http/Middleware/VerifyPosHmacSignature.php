<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\PosSyncLog;
use App\Settings\PosSyncSettings;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\HttpFoundation\Response;

/**
 * Zero-Trust POS API guard enforcing:
 * 1. Global Kill Switch (`pos_sync_enabled`) -> 503 when disabled
 * 2. Max payload cap (256 KB) -> 413
 * 3. Optional IP/CIDR allowlist -> 403
 * 4. Dual authentication: Bearer Token (SHA-256 hash) + HMAC-SHA256 signature
 * 5. Timestamp drift window (+/-300s) and atomic 10-minute Nonce replay cache -> 401
 */
final class VerifyPosHmacSignature
{
    private const MAX_BODY_BYTES = 262144;

    private const MAX_DRIFT_SECONDS = 300;

    public function handle(Request $request, Closure $next): Response
    {
        /** @var PosSyncSettings $settings */
        $settings = app(PosSyncSettings::class);
        $ipHash = hash('sha256', ((string) $request->ip()).'|'.((string) config('app.key')));
        $mode = $this->resolveMode($request);

        if (! $settings->pos_sync_enabled) {
            $this->recordRejected($mode, $ipHash, 'disabled');

            return $this->reject('pos_sync_disabled', 'POS stock sync is disabled.', 503);
        }

        if (! $settings->hasCredentials()) {
            $this->recordRejected($mode, $ipHash, 'rejected');

            return $this->reject('credentials_not_configured', 'POS API credentials are not configured.', 503);
        }

        $rawBody = $request->getContent();
        if (strlen($rawBody) > self::MAX_BODY_BYTES) {
            $this->recordRejected($mode, $ipHash, 'rejected');

            return $this->reject('payload_too_large', 'Payload exceeds 256 KB limit.', 413);
        }

        $allowedIps = array_values(array_filter(array_map('trim', $settings->allowed_ips), static fn (string $v): bool => $v !== ''));
        if ($allowedIps !== []) {
            $clientIp = (string) $request->ip();
            if ($clientIp === '' || ! IpUtils::checkIp($clientIp, $allowedIps)) {
                $this->recordRejected($mode, $ipHash, 'rejected');

                return $this->reject('ip_not_allowed', 'Source IP address is not allowlisted.', 403);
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

        if ($nonce === '' || strlen($nonce) > 64 || preg_match('/^[A-Za-z0-9\-_]+$/', $nonce) !== 1) {
            $this->recordRejected($mode, $ipHash, 'rejected');

            return $this->reject('invalid_nonce', 'Missing or invalid X-Pos-Nonce.', 401);
        }

        $hmacSecret = $settings->decryptedHmacSecret();
        if ($hmacSecret === null) {
            $this->recordRejected($mode, $ipHash, 'rejected');

            return $this->reject('secret_unavailable', 'Unable to read HMAC secret.', 500);
        }

        $expectedSignature = hash_hmac('sha256', $timestampRaw.'.'.$nonce.'.'.$rawBody, $hmacSecret);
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

        $request->attributes->set('pos_ip_hash', $ipHash);

        return $next($request);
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
