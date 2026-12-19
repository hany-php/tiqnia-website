<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Process;

it('keeps quality gate scripts in check-only Pint mode and never skips Pest or full Larastan when application files change', function (): void {
    $ps1 = file_get_contents(base_path('scripts/check.ps1'));
    $sh = file_get_contents(base_path('scripts/check.sh'));

    expect($ps1)->toBeString()
        ->and($sh)->toBeString();

    // 1. Step 2 defaults to read-only `pint --test` (no silent mutations during gate verification),
    //    and Step 5 verifies JS syntax cleanly before building assets.
    expect($ps1)
        ->toContain("'./vendor/bin/pint', '--test'")
        ->toContain('--diff-filter=ACMRD')
        ->toContain('$needsFullPhpstan = $true')
        ->toContain('$needsFullPest = $true')
        ->toContain("^(app|config|database|routes|lang)/.*\.php$")
        ->toContain('npm run lint:js');

    expect($sh)
        ->toContain('./vendor/bin/pint --test')
        ->toContain('--diff-filter=ACMRD')
        ->toContain('NEEDS_FULL_PHPSTAN=1')
        ->toContain('NEEDS_FULL_PEST=1')
        ->toContain('npm run lint:js')
        ->toContain('app/*.php|config/*.php|database/*.php|routes/*.php|lang/*.php|resources/views/*|composer.json|composer.lock|phpunit.xml');
});

it('proves pint --test fails without mutating an unformatted PHP file', function (): void {
    $tempFile = sys_get_temp_dir().'/tiqnia-pint-readonly-'.bin2hex(random_bytes(6)).'.php';
    $unformatted = "<?php\n\$a=1;\n\$b = array( 1,2 );\n";
    file_put_contents($tempFile, $unformatted);

    try {
        $result = Process::path(base_path())
            ->timeout(30)
            ->run(['./vendor/bin/pint', '--test', $tempFile]);

        expect($result->successful())->toBeFalse()
            ->and(file_get_contents($tempFile))->toBe($unformatted);
    } finally {
        @unlink($tempFile);
    }
});

it('documents full Pint check-only default and Smart Mode guarantees in docs/TESTING.md', function (): void {
    $testingDoc = file_get_contents(base_path('docs/TESTING.md'));

    expect($testingDoc)->toBeString()
        ->toContain('./vendor/bin/pint --test')
        ->toContain('app/');
});
