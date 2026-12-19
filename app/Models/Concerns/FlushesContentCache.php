<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Support\ContentCacheRegistry;

trait FlushesContentCache
{
    protected static function bootFlushesContentCache(): void
    {
        static::saved(static function (): void {
            ContentCacheRegistry::flushAll();
        });

        static::deleted(static function (): void {
            ContentCacheRegistry::flushAll();
        });
    }
}
