<?php

declare(strict_types=1);

use App\Services\MapUrlSanitizer;
use App\Services\SafeUrlValidator;

test('it accepts valid Google Maps embed URLs and rejects all other URLs', function (): void {
    $sanitizer = new MapUrlSanitizer;

    expect($sanitizer->isValid('https://www.google.com/maps/embed?pb=!1m18!1m12!1m3'))->toBeTrue()
        ->and($sanitizer->isValid('https://www.google.com/maps/embed/v1/place?key=abc&q=Tahta'))->toBeTrue()
        ->and($sanitizer->sanitize('  https://www.google.com/maps/embed?pb=123  '))->toBe('https://www.google.com/maps/embed?pb=123');

    expect($sanitizer->isValid(null))->toBeFalse()
        ->and($sanitizer->isValid(''))->toBeFalse()
        ->and($sanitizer->isValid('http://www.google.com/maps/embed?pb=123'))->toBeFalse()
        ->and($sanitizer->isValid('https://google.com/maps/embed?pb=123'))->toBeFalse()
        ->and($sanitizer->isValid('https://evil.example/maps/embed?pb=123'))->toBeFalse()
        ->and($sanitizer->isValid('https://www.google.com/maps/@26.76,31.50,15z'))->toBeFalse()
        ->and($sanitizer->isValid('javascript:alert(1)'))->toBeFalse()
        ->and($sanitizer->isValid('https://www.google.com/maps/embed?pb=1"<script>'))->toBeFalse();
});

test('it validates safe internal, anchor, and external URLs cleanly', function (): void {
    $validator = new SafeUrlValidator;

    expect($validator->isSafeNavigationUrl('/services'))->toBeTrue()
        ->and($validator->isSafeNavigationUrl('/#about'))->toBeTrue()
        ->and($validator->isSafeNavigationUrl('#contact'))->toBeTrue()
        ->and($validator->isSafeNavigationUrl('https://tiqnia.example/demo'))->toBeTrue()
        ->and($validator->isSafeNavigationUrl('//evil.example/phish'))->toBeFalse()
        ->and($validator->isSafeNavigationUrl('javascript:alert(1)'))->toBeFalse()
        ->and($validator->isSafeNavigationUrl('data:text/html,<script>'))->toBeFalse()
        ->and($validator->isSafeExternalUrl('https://wa.me/201055465603'))->toBeTrue()
        ->and($validator->isSafeExternalUrl('/relative-path'))->toBeFalse()
        ->and($validator->isSafeExternalUrl('javascript:alert(1)'))->toBeFalse();
});
