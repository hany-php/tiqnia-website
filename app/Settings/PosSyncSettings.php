<?php

declare(strict_types=1);

namespace App\Settings;

use Illuminate\Support\Facades\Crypt;
use Spatie\LaravelSettings\Settings;
use Throwable;

class PosSyncSettings extends Settings
{
    /** Kill switch — disabled by default until credentials are provisioned. */
    public bool $pos_sync_enabled = false;

    /** SHA-256 hash of the active Bearer token (plaintext token is never stored). */
    public string $api_token_hash = '';

    /** Non-sensitive prefix shown in Filament for operator confirmation (e.g. tqpos_...ab12). */
    public string $api_token_prefix = '';

    /** Crypt::encryptString() payload containing the HMAC-SHA256 signing secret. */
    public string $hmac_secret_encrypted = '';

    /**
     * Optional IPv4/IPv6 CIDR or exact IP allowlist (empty = allow any IP with valid HMAC).
     *
     * @var array<int, string>
     */
    public array $allowed_ips = [];

    public string $last_sync_at = '';

    public string $last_sync_status = '';

    public static function group(): string
    {
        return 'pos_sync';
    }

    public function hasCredentials(): bool
    {
        return $this->api_token_hash !== '' && $this->hmac_secret_encrypted !== '';
    }

    public function decryptedHmacSecret(): ?string
    {
        if ($this->hmac_secret_encrypted === '') {
            return null;
        }

        try {
            $secret = Crypt::decryptString($this->hmac_secret_encrypted);

            return $secret !== '' ? $secret : null;
        } catch (Throwable) {
            return null;
        }
    }
}
