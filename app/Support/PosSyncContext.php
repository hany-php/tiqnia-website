<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Tracks whether the current execution context is applying inbound TechZone-POS
 * changes so Eloquent lifecycle hooks can suppress echo loops (`last_origin = 'pos'`)
 * without coupling App\Models to App\Services.
 */
final class PosSyncContext
{
    private static int $posDepth = 0;

    /**
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn
     */
    public static function runAsPos(callable $callback): mixed
    {
        self::$posDepth++;

        try {
            return $callback();
        } finally {
            self::$posDepth = max(0, self::$posDepth - 1);
        }
    }

    public static function isPosOrigin(): bool
    {
        return self::$posDepth > 0;
    }
}
