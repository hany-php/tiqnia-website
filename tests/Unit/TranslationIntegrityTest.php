<?php

declare(strict_types=1);

it('defines every referenced ui.* translation key in both Arabic and English with complete key parity', function (): void {
    $root = dirname(__DIR__, 2);

    /** @var array<string, mixed> $ar */
    $ar = require $root.'/lang/ar/ui.php';
    /** @var array<string, mixed> $en */
    $en = require $root.'/lang/en/ui.php';

    // 1. Complete key parity between lang/ar/ui.php and lang/en/ui.php
    $missingInEn = array_values(array_diff(array_keys($ar), array_keys($en)));
    $missingInAr = array_values(array_diff(array_keys($en), array_keys($ar)));

    expect($missingInEn)->toBe([], 'Keys present in lang/ar/ui.php but missing in lang/en/ui.php: '.implode(', ', $missingInEn))
        ->and($missingInAr)->toBe([], 'Keys present in lang/en/ui.php but missing in lang/ar/ui.php: '.implode(', ', $missingInAr));

    // 2. Every key must have a non-empty string value in both locales
    $emptyAr = [];
    $emptyEn = [];
    foreach ($ar as $key => $val) {
        if (! is_string($val) || trim($val) === '') {
            $emptyAr[] = $key;
        }
    }
    foreach ($en as $key => $val) {
        if (! is_string($val) || trim($val) === '') {
            $emptyEn[] = $key;
        }
    }
    expect($emptyAr)->toBe([], 'Empty Arabic translation keys: '.implode(', ', $emptyAr))
        ->and($emptyEn)->toBe([], 'Empty English translation keys: '.implode(', ', $emptyEn));

    // 3. Scan every PHP & Blade file in app/ and resources/views/ for static ui.* references
    $scanDirs = [
        $root.'/app',
        $root.'/resources/views',
    ];

    $missingRefsAr = [];
    $missingRefsEn = [];

    foreach ($scanDirs as $dir) {
        if (! is_dir($dir)) {
            continue;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
        );

        /** @var SplFileInfo $file */
        foreach ($iterator as $file) {
            if (! $file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            $contents = file_get_contents($file->getPathname());
            if (! is_string($contents)) {
                continue;
            }

            if (preg_match_all("/['\"]ui\\.([a-zA-Z0-9_]+)['\"]/", $contents, $matches) === 0) {
                continue;
            }

            $relPath = ltrim(str_replace([$root, '\\'], ['', '/'], $file->getPathname()), '/');
            foreach (array_unique($matches[1]) as $key) {
                if (! array_key_exists($key, $ar)) {
                    $missingRefsAr[] = "ui.{$key} ({$relPath})";
                }
                if (! array_key_exists($key, $en)) {
                    $missingRefsEn[] = "ui.{$key} ({$relPath})";
                }
            }
        }
    }

    expect($missingRefsAr)->toBe([], "Missing Arabic translation keys:\n- ".implode("\n- ", $missingRefsAr))
        ->and($missingRefsEn)->toBe([], "Missing English translation keys:\n- ".implode("\n- ", $missingRefsEn));
});
