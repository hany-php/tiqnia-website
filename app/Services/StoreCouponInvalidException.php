<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

final class StoreCouponInvalidException extends RuntimeException
{
    public function __construct(
        public readonly string $messageKey = 'ui.store_coupon_invalid',
        /** @var array<string, string|int> */
        public readonly array $replace = [],
    ) {
        parent::__construct((string) __($messageKey, $replace));
    }
}
