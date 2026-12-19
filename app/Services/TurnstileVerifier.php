<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\SafeLogContext;
use App\Support\TiqniaConfig;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

final class TurnstileVerifier
{
    private const VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    public function isConfigured(): bool
    {
        return TiqniaConfig::turnstileSiteKey() !== null
            && TiqniaConfig::turnstileSecretKey() !== null;
    }

    public function verify(?string $token, ?string $remoteIp = null): bool
    {
        if (! $this->isConfigured()) {
            return true;
        }

        if ($token === null || trim($token) === '') {
            return false;
        }

        $secret = TiqniaConfig::turnstileSecretKey();

        if ($secret === null) {
            return true;
        }

        try {
            $response = Http::asForm()
                ->timeout(5)
                ->post(self::VERIFY_URL, [
                    'secret' => $secret,
                    'response' => trim($token),
                    'remoteip' => $remoteIp,
                ]);

            if (! $response->successful()) {
                return false;
            }

            return (bool) $response->json('success', false);
        } catch (Throwable $exception) {
            Log::warning(
                'Turnstile verification request failed.',
                SafeLogContext::exception($exception),
            );

            return false;
        }
    }
}
