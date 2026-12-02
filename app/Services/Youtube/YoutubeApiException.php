<?php

declare(strict_types=1);

namespace App\Services\Youtube;

use RuntimeException;

final class YoutubeApiException extends RuntimeException
{
    public function __construct(
        public readonly string $errorCode,
        string $message,
    ) {
        parent::__construct($message);
    }

    public static function invalidUrl(): self
    {
        return new self('invalid_url', __('ui.youtube_error_invalid_url'));
    }

    public static function missingApiKeyForHandle(): self
    {
        return new self('missing_key_handle', __('ui.youtube_error_missing_key_handle'));
    }

    public static function invalidApiKey(): self
    {
        return new self('invalid_key', __('ui.youtube_error_invalid_key'));
    }

    public static function quotaExceeded(): self
    {
        return new self('quota_exceeded', __('ui.youtube_error_quota_exceeded'));
    }

    public static function notFound(): self
    {
        return new self('not_found', __('ui.youtube_error_not_found'));
    }

    public static function networkError(): self
    {
        return new self('network_error', __('ui.youtube_error_network'));
    }
}
