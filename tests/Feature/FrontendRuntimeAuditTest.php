<?php

declare(strict_types=1);

use App\Enums\AdminPermission;
use App\Models\User;
use App\Services\FrontendRuntimeAuditService;
use App\Services\SecurityAuditService;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;

beforeEach(function (): void {
    Cache::forget(SecurityAuditService::CACHE_KEY);
    $path = storage_path('app/security-audit-report.json');
    if (is_file($path)) {
        @unlink($path);
    }
});

afterEach(function (): void {
    Cache::forget(SecurityAuditService::CACHE_KEY);
    $path = storage_path('app/security-audit-report.json');
    if (is_file($path)) {
        @unlink($path);
    }
});

it('scans npm advisories/updates and Docker Hub tags, applies local --package-lock-only npm updates and Dockerfile tag updates, and syncs docs cleanly', function (): void {
    $tempRoot = sys_get_temp_dir().'/tiqnia-3layer-'.uniqid('', true);
    File::ensureDirectoryExists($tempRoot.'/docs');

    try {
        foreach (['AGENTS.md', 'README.md', 'Dockerfile', '.nvmrc', 'docs/STACK.md', 'docs/FILES.md', 'docs/CHANGELOG.md'] as $rel) {
            File::copy(base_path($rel), $tempRoot.'/'.$rel);
        }

        File::put($tempRoot.'/package.json', json_encode([
            'dependencies' => [
                'alpinejs' => '3.17.5',
            ],
            'devDependencies' => [
                'vite' => '8.3.8',
                'tailwindcss' => '4.3.5',
            ],
        ], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));

        File::put($tempRoot.'/package-lock.json', json_encode([
            'lockfileVersion' => 3,
            'packages' => [
                'node_modules/alpinejs' => ['version' => '3.17.5'],
                'node_modules/vite' => ['version' => '8.3.8'],
                'node_modules/tailwindcss' => ['version' => '4.3.5'],
            ],
        ], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));

        Http::fake([
            'https://registry.npmjs.org/alpinejs/latest' => Http::response(['version' => '3.17.8', 'description' => 'Alpine framework']),
            'https://registry.npmjs.org/vite/latest' => Http::response(['version' => '8.4.0', 'description' => 'Frontend build tool']),
            'https://registry.npmjs.org/tailwindcss/latest' => Http::response(['version' => '5.0.0', 'description' => 'Major breaking release']),
            'https://registry.npmjs.org/-/npm/v1/security/advisories/bulk' => Http::response([
                'vite' => [[
                    'id' => 999123,
                    'title' => 'Sample Vite advisory',
                    'severity' => 'high',
                    'vulnerable_versions' => '<8.4.0',
                    'url' => 'https://github.com/advisories/GHSA-sample-1234',
                ]],
            ]),
            'https://hub.docker.com/v2/repositories/dunglas/frankenphp/tags/*' => Http::response([
                'results' => [
                    ['name' => '1.14.1-php8.6-alpine'],
                    ['name' => '1.99.0-php8.6-alpine'],
                    ['name' => '2.0.0-php8.6-alpine'], // Different major -> must be ignored
                ],
            ]),
            'https://hub.docker.com/v2/repositories/library/node/tags/*' => Http::response([
                'results' => [
                    ['name' => '24.24.0-alpine'],
                    ['name' => '24.99.0-alpine'],
                    ['name' => '25.1.0-alpine'], // Different major -> must be ignored
                ],
            ]),
            'https://hub.docker.com/v2/repositories/library/composer/tags/*' => Http::response([
                'results' => [
                    ['name' => '2.11.3'],
                    ['name' => '2.99.0'],
                ],
            ]),
        ]);

        $service = app(FrontendRuntimeAuditService::class);
        $npmScan = $service->scanNpm($tempRoot);

        expect($npmScan['checked'])->toBeTrue()
            ->and($npmScan['advisories'])->toHaveCount(1)
            ->and($npmScan['advisories'][0]['source'])->toBe('npm')
            ->and($npmScan['advisories'][0]['severity'])->toBe('high')
            ->and($npmScan['outdatedDirect'])->toHaveCount(3);

        $safeNpm = $service->safeUpdatableNpmPackages($npmScan['outdatedDirect'], $tempRoot);
        expect(array_column($safeNpm, 'name'))->toBe(['alpinejs', 'vite']); // tailwindcss 5.0.0 major skipped!

        $runtimeScan = $service->scanDockerRuntime($tempRoot);
        expect($runtimeScan['checked'])->toBeTrue()
            ->and($runtimeScan['items'])->toHaveCount(3);

        $byComp = [];
        foreach ($runtimeScan['items'] as $item) {
            $byComp[$item['component']] = $item;
        }
        expect($byComp['frankenphp']['latestTag'])->toBe('1.99.0-php8.6-alpine')
            ->and($byComp['node']['latestTag'])->toBe('24.99.0-alpine')
            ->and($byComp['composer']['latestTag'])->toBe('2.99.0');

        // Non-super-admin must be blocked from both npm and runtime updates.
        $nonSuper = User::factory()->withPermissions([AdminPermission::SecurityAuditManage])->create();
        expect($service->applySafeNpmUpdate($nonSuper, $tempRoot)['ok'])->toBeFalse()
            ->and($service->applySafeRuntimeUpdate($nonSuper, $tempRoot)['ok'])->toBeFalse();

        // Active super-admin executes local --package-lock-only npm update cleanly.
        $superAdmin = User::factory()->create(['is_active' => true, 'is_super_admin' => true]);

        Process::fake(static function (PendingProcess $process) use ($tempRoot) {
            // Simulate npm updating package-lock.json versions cleanly.
            File::put($tempRoot.'/package-lock.json', json_encode([
                'lockfileVersion' => 3,
                'packages' => [
                    'node_modules/alpinejs' => ['version' => '3.17.8'],
                    'node_modules/vite' => ['version' => '8.4.0'],
                    'node_modules/tailwindcss' => ['version' => '4.3.5'],
                ],
            ], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));

            return Process::result(output: 'updated lockfile');
        });

        $npmResult = $service->applySafeNpmUpdate($superAdmin, $tempRoot);
        expect($npmResult['ok'])->toBeTrue()
            ->and($npmResult['rebuildCommand'])->toBe('npm ci && npm run build');

        Process::assertRan(static function (PendingProcess $process): bool {
            $cmd = is_array($process->command) ? implode(' ', $process->command) : (string) $process->command;

            return str_contains($cmd, 'npm install alpinejs@3.17.8')
                && str_contains($cmd, '--package-lock-only')
                && ! str_contains($cmd, '--save-dev');
        });

        Process::assertRan(static function (PendingProcess $process): bool {
            $cmd = is_array($process->command) ? implode(' ', $process->command) : (string) $process->command;

            return str_contains($cmd, 'npm install --save-dev vite@8.4.0')
                && str_contains($cmd, '--package-lock-only')
                && ! str_contains($cmd, 'tailwindcss');
        });

        // Active super-admin updates Dockerfile + .nvmrc + syncs docs and gets rebuild command.
        $rtResult = $service->applySafeRuntimeUpdate($superAdmin, $tempRoot);
        expect($rtResult['ok'])->toBeTrue()
            ->and($rtResult['rebuildCommand'])->toBe('docker compose up -d --build');

        expect(File::get($tempRoot.'/Dockerfile'))
            ->toContain('dunglas/frankenphp:1.99.0-php8.6-alpine')
            ->toContain('node:24.99.0-alpine')
            ->toContain('composer:2.99.0');
        expect(trim(File::get($tempRoot.'/.nvmrc')))->toBe('24.99.0');
        expect(File::get($tempRoot.'/AGENTS.md'))
            ->toContain('dunglas/frankenphp:1.99.0-php8.6-alpine')
            ->toContain('Node `24.99.0`')
            ->toContain('Vite `8.4.0`')
            ->toContain('Alpine.js `3.17.8`');
        expect(File::get($tempRoot.'/docs/CHANGELOG.md'))
            ->toContain('Safe npm Update')
            ->toContain('Docker Runtime Update');

        // Production environment strictly blocks both npm & runtime live updates.
        $originalEnv = app()->environment();
        app()->detectEnvironment(static fn (): string => 'production');
        try {
            expect($service->canApplyNpmUpdates($tempRoot))->toBeFalse()
                ->and($service->canApplyRuntimeUpdates($tempRoot))->toBeFalse()
                ->and($service->applySafeNpmUpdate($superAdmin, $tempRoot)['ok'])->toBeFalse()
                ->and($service->applySafeRuntimeUpdate($superAdmin, $tempRoot)['ok'])->toBeFalse();
        } finally {
            app()->detectEnvironment(static fn (): string => $originalEnv);
        }
    } finally {
        File::deleteDirectory($tempRoot);
    }
});

it('merges npm advisories and runtime checks into unified SecurityAuditService::runScan when external registries are enabled', function (): void {
    Process::fake([
        '*' => Process::result(output: json_encode(['advisories' => [], 'installed' => []], JSON_THROW_ON_ERROR)),
    ]);

    Http::fake([
        'https://registry.npmjs.org/*/latest' => Http::response(['version' => '1.0.0', 'description' => 'pkg']),
        'https://registry.npmjs.org/-/npm/v1/security/advisories/bulk' => Http::response([
            'vite' => [[
                'id' => 111,
                'title' => 'Merged npm advisory',
                'severity' => 'critical',
                'vulnerable_versions' => '<9.0.0',
                'url' => 'https://github.com/advisories/GHSA-merged-111',
            ]],
        ]),
        'https://hub.docker.com/v2/repositories/*' => Http::response(['results' => []]),
    ]);

    $report = app(SecurityAuditService::class)->runScan(true, true);

    expect($report['advisoryCount'])->toBe(1)
        ->and($report['advisories'][0]['package'])->toBe('vite')
        ->and($report['advisories'][0]['source'])->toBe('npm')
        ->and($report['runtimeItems'])->toHaveCount(3);
});
