<?php

declare(strict_types=1);

namespace App\Services\Pos;

use RuntimeException;

final class PosSyncException extends RuntimeException
{
    public function __construct(
        public readonly string $errorCode,
        string $message,
        public readonly int $statusCode,
    ) {
        parent::__construct($message, $statusCode);
    }

    public static function unprocessable(string $errorCode, string $message): self
    {
        return new self($errorCode, $message, 422);
    }

    public static function notFound(string $errorCode, string $message): self
    {
        return new self($errorCode, $message, 404);
    }

    public static function payloadTooLarge(string $errorCode, string $message): self
    {
        return new self($errorCode, $message, 413);
    }
}
