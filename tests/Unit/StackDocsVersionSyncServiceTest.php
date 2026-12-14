<?php

declare(strict_types=1);

use App\Services\StackDocsVersionSyncService;

it('synchronizes pinned Composer package versions across AGENTS.md, README.md, STACK.md, FILES.md, and prepends CHANGELOG.md cleanly', function (): void {
    $repoRoot = dirname(__DIR__, 2);
    $tempRoot = sys_get_temp_dir().'/tiqnia-docs-sync-'.uniqid('', true);
    mkdir($tempRoot.'/docs', 0755, true);

    $filesToCopy = ['AGENTS.md', 'README.md', 'docs/STACK.md', 'docs/FILES.md', 'docs/CHANGELOG.md'];

    try {
        foreach ($filesToCopy as $relative) {
            copy($repoRoot.'/'.$relative, $tempRoot.'/'.$relative);
        }

        $mockLock = [
            'packages' => [
                ['name' => 'laravel/framework', 'version' => 'v13.47.0'],
                ['name' => 'filament/filament', 'version' => 'v5.12.6'],
                ['name' => 'filament/spatie-laravel-media-library-plugin', 'version' => 'v5.12.6'],
                ['name' => 'filament/spatie-laravel-settings-plugin', 'version' => 'v5.12.6'],
                ['name' => 'livewire/livewire', 'version' => 'v4.4.12'],
                ['name' => 'lara-zeus/spatie-translatable', 'version' => '2.2.3'],
                ['name' => 'phpoffice/phpspreadsheet', 'version' => '5.13.0'],
                ['name' => 'spatie/laravel-medialibrary', 'version' => '11.23.17'],
                ['name' => 'spatie/laravel-settings', 'version' => '3.10.3'],
            ],
            'packages-dev' => [
                ['name' => 'larastan/larastan', 'version' => 'v3.16.0'],
                ['name' => 'pestphp/pest', 'version' => 'v5.4.0'],
                ['name' => 'laravel/pint', 'version' => 'v1.32.5'],
            ],
        ];
        file_put_contents($tempRoot.'/composer.lock', json_encode($mockLock, JSON_THROW_ON_ERROR));

        $service = new StackDocsVersionSyncService;
        $installed = $service->installedVersions($tempRoot);

        expect($installed['filament/filament'])->toBe('5.12.6')
            ->and($installed['pestphp/pest'])->toBe('5.4.0');

        $upgraded = [
            ['name' => 'filament/filament', 'from' => '5.12.4', 'to' => '5.12.6'],
            ['name' => 'livewire/livewire', 'from' => '4.4.9', 'to' => '4.4.12'],
        ];

        $result = $service->sync(
            upgradedPackages: $upgraded,
            appendChangelog: true,
            reason: 'Safe Maintenance Update',
            rootPath: $tempRoot,
        );

        expect($result['updatedFiles'])->toBe([
            'docs/STACK.md',
            'AGENTS.md',
            'README.md',
            'docs/FILES.md',
            'docs/CHANGELOG.md',
        ]);

        // Verify updated versions & untouched non-Composer runtimes across every doc.
        $agents = (string) file_get_contents($tempRoot.'/AGENTS.md');
        expect($agents)
            ->toContain('PHP `8.6.0`')
            ->toContain('Laravel `13.47.0`')
            ->toContain('Filament `5.12.6`')
            ->toContain('Livewire `4.4.12`')
            ->toContain('Pint `1.32.5`')
            ->toContain('Larastan `3.16.0`')
            ->toContain('Pest `5.4.0`')
            ->toContain('Node `24.22.3`');

        $stack = (string) file_get_contents($tempRoot.'/docs/STACK.md');
        expect($stack)
            ->toContain('| `laravel/framework` | `13.47.0` |')
            ->toContain('| `filament/filament` | `5.12.6` |')
            ->toContain('| `livewire/livewire` | `4.4.12` |')
            ->toContain('| `lara-zeus/spatie-translatable` | `2.2.3` |')
            ->toContain('| `phpoffice/phpspreadsheet` | `5.13.0` |')
            ->toContain('| `spatie/laravel-medialibrary` | `11.23.17` |')
            ->toContain('| `spatie/laravel-settings` | `3.10.3` |')
            ->toContain('| `larastan/larastan` | `3.16.0` |')
            ->toContain('| `pestphp/pest` | `5.4.0` |')
            ->toContain('Required by Filament `5.12.6`');

        $readme = (string) file_get_contents($tempRoot.'/README.md');
        expect($readme)
            ->toContain('`Laravel 13.47.0`')
            ->toContain('`Filament 5.12.6`')
            ->toContain('`Livewire 4.4.12`')
            ->toContain('`spatie/laravel-medialibrary` (`11.23.17`)')
            ->toContain('`phpoffice/phpspreadsheet` (`5.13.0`)')
            ->toContain('`Pest` (`5.4.0`)')
            ->toContain('`PHP 8.6.0`');

        $files = (string) file_get_contents($tempRoot.'/docs/FILES.md');
        expect($files)
            ->toContain('`laravel/framework 13.47.0`')
            ->toContain('`filament/filament 5.12.6`')
            ->toContain('`livewire/livewire 4.4.12`')
            ->toContain('`lara-zeus/spatie-translatable 2.2.3`')
            ->toContain('`pestphp/pest 5.4.0`')
            ->toContain('`larastan/larastan 3.16.0`');

        $changelog = (string) file_get_contents($tempRoot.'/docs/CHANGELOG.md');
        expect($changelog)
            ->toContain('Automated Composer Package Update (Safe Maintenance Update)')
            ->toContain('`filament/filament` (`5.12.4` → `5.12.6`)')
            ->toContain('`livewire/livewire` (`4.4.9` → `4.4.12`)');

        // Running sync() a second time without appendChangelog must be idempotent (0 modified files).
        $second = $service->sync(rootPath: $tempRoot);
        expect($second['updatedFiles'])->toBe([]);
    } finally {
        foreach (array_merge($filesToCopy, ['composer.lock']) as $relative) {
            @unlink($tempRoot.'/'.$relative);
        }
        @rmdir($tempRoot.'/docs');
        @rmdir($tempRoot);
    }
});

it('computes accurate version diffs filtered by package list', function (): void {
    $service = new StackDocsVersionSyncService;
    $before = [
        'filament/filament' => '5.12.4',
        'livewire/livewire' => '4.4.9',
        'guzzlehttp/guzzle' => '7.9.3',
    ];
    $after = [
        'filament/filament' => '5.12.6',
        'livewire/livewire' => '4.4.9',
        'guzzlehttp/guzzle' => '7.10.0',
    ];

    expect($service->diffVersions($before, $after, ['filament/filament', 'livewire/livewire']))
        ->toBe([
            ['name' => 'filament/filament', 'from' => '5.12.4', 'to' => '5.12.6'],
        ]);
});
