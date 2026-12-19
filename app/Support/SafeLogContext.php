<?php

declare(strict_types=1);

namespace App\Support;

use Throwable;

final class SafeLogContext
{
    /**
     * Build structured log context without raw exception messages that may contain SMTP hosts, DSNs, or PII.
     *
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    public static function exception(Throwable $exception, array $context = []): array
    {
        return array_merge($context, [
            'exception_class' => $exception::class,
            'exception_code' => $exception->getCode(),
        ]);
    }
}
