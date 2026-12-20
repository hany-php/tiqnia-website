<?php

declare(strict_types=1);

it('keeps Arabic and English ui and pagination translation files in full key parity with no empty values', function (): void {
    $base = dirname(__DIR__, 2);

    foreach (['ui.php', 'pagination.php'] as $file) {
        /** @var array<string, mixed> $ar */
        $ar = require $base.'/lang/ar/'.$file;
        /** @var array<string, mixed> $en */
        $en = require $base.'/lang/en/'.$file;

        $missingInEn = array_values(array_diff(array_keys($ar), array_keys($en)));
        $missingInAr = array_values(array_diff(array_keys($en), array_keys($ar)));

        expect($missingInEn)->toBe([], "Keys in lang/ar/{$file} missing from lang/en/{$file}: ".implode(', ', $missingInEn))
            ->and($missingInAr)->toBe([], "Keys in lang/en/{$file} missing from lang/ar/{$file}: ".implode(', ', $missingInAr));

        foreach ($ar as $key => $val) {
            expect(is_string($val) && trim($val) !== '')->toBeTrue("Empty Arabic translation for {$file}:{$key}");
        }
        foreach ($en as $key => $val) {
            expect(is_string($val) && trim($val) !== '')->toBeTrue("Empty English translation for {$file}:{$key}");
        }
    }
});

it('ensures every static ui.* translation key referenced in app, views, and routes exists in both ar and en', function (): void {
    $base = dirname(__DIR__, 2);
    /** @var array<string, string> $ar */
    $ar = require $base.'/lang/ar/ui.php';
    /** @var array<string, string> $en */
    $en = require $base.'/lang/en/ui.php';

    $missing = [];
    $dirs = [$base.'/app', $base.'/resources/views', $base.'/routes'];

    foreach ($dirs as $dir) {
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
        /** @var SplFileInfo $file */
        foreach ($iterator as $file) {
            if (! $file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            $content = file_get_contents($file->getPathname()) ?: '';
            if (preg_match_all("/(?:__|trans|@lang)\(\s*['\"]ui\.([a-zA-Z0-9_]+)['\"]/", $content, $matches)) {
                $relPath = ltrim(str_replace($base, '', $file->getPathname()), '/\\');
                foreach ($matches[1] as $key) {
                    if (! array_key_exists($key, $ar) || ! array_key_exists($key, $en)) {
                        $missing[$key][] = $relPath;
                    }
                }
            }
        }
    }

    $summary = [];
    foreach ($missing as $key => $files) {
        $summary[] = "ui.{$key} (in ".implode(', ', array_values(array_unique($files))).')';
    }

    expect($summary)->toBe([], 'Missing translation keys found: '.implode('; ', $summary));
});
