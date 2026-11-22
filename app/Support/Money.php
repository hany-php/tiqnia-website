<?php

declare(strict_types=1);

namespace App\Support;

// Target path in repo: app/Support/Money.php
//
// Money convention for the store (new — no money precedent exists in the
// repo). All amounts are stored as INTEGER piasters (EGP x 100) and all
// arithmetic is integer arithmetic. Floats appear only at the display
// boundary (Excel import/export, Filament EGP inputs).
// Example: 520 EGP = 52000 piasters.

final readonly class Money
{
    public static function toPiasters(float $egp): int
    {
        return (int) round($egp * 100);
    }

    public static function toEgp(int $piasters): float
    {
        return $piasters / 100;
    }

    /** e.g. "520.00 ج.م" (ar) or "520.00 EGP" (en). */
    public static function format(int $piasters, string $locale = 'ar'): string
    {
        $formatted = number_format(self::toEgp($piasters), 2);

        return $locale === 'en' ? $formatted.' EGP' : $formatted.' ج.م';
    }
}
