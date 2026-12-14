<?php

declare(strict_types=1);

use App\Enums\AdminPermission;
use App\Filament\Pages\ManageSecurityCenter;
use App\Models\User;
use App\Services\SecurityAuditService;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Livewire\Livewire;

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

it('enforces security.audit.manage permission and restricts package updates to super-admins', function (): void {
    $this->seed(DatabaseSeeder::class);
    Filament::setCurrentPanel('admin');

    $this->get('/admin/manage-security-center')->assertRedirect('/admin/login');

    $noPerm = User::factory()->withoutPermissions()->create();
    $this->actingAs($noPerm);
    expect(ManageSecurityCenter::canAccess())->toBeFalse();
    $this->get('/admin/manage-security-center')->assertForbidden();

    Process::fake([
        '*' => Process::result(output: json_encode(['advisories' => [], 'installed' => []], JSON_THROW_ON_ERROR)),
    ]);

    $auditor = User::factory()->withPermissions([AdminPermission::SecurityAuditManage])->create();
    $this->actingAs($auditor);
    expect(ManageSecurityCenter::canAccess())->toBeTrue();

    Livewire::test(ManageSecurityCenter::class)
        ->assertOk()
        ->assertSee(__('ui.admin_security_scan_clean'));

    $updateResult = app(SecurityAuditService::class)->applySecurityUpdate($auditor);
    expect($updateResult['ok'])->toBeFalse()
        ->and($updateResult['message'])->toBe(__('ui.admin_security_super_admin_only'));
});

it('runs automatic security:audit scan, prompts the super-admin in the panel, and applies allowlisted updates cleanly', function (): void {
    $this->seed(DatabaseSeeder::class);
    Filament::setCurrentPanel('admin');

    $advisoryPayload = json_encode([
        'advisories' => [
            'filament/actions' => [[
                'advisoryId' => 'PKSA-test-0001',
                'packageName' => 'filament/actions',
                'affectedVersions' => '>=5.0.0,<5.12.1',
                'title' => 'Mounted action authorization can be bypassed',
                'severity' => 'high',
                'cve' => null,
                'link' => 'https://github.com/filamentphp/filament/security/advisories/GHSA-qvqf-qc49-v7f8',
                'reportedAt' => '2026-11-28T00:00:00+00:00',
            ]],
        ],
    ], JSON_THROW_ON_ERROR);

    $outdatedPayload = json_encode([
        'installed' => [
            [
                'name' => 'filament/filament',
                'version' => '5.11.4',
                'latest' => '5.12.4',
                'latest-status' => 'semver-safe-update',
                'description' => 'Admin panel',
            ],
        ],
    ], JSON_THROW_ON_ERROR);

    $cleanAudit = json_encode(['advisories' => []], JSON_THROW_ON_ERROR);
    $cleanOutdated = json_encode(['installed' => []], JSON_THROW_ON_ERROR);

    $updated = false;
    Process::fake(static function (PendingProcess $process) use ($advisoryPayload, $outdatedPayload, $cleanAudit, $cleanOutdated, &$updated) {
        $cmd = is_array($process->command) ? implode(' ', $process->command) : (string) $process->command;

        if (str_contains($cmd, 'composer require')) {
            $updated = true;

            return Process::result(output: 'Upgraded filament/filament to 5.12.4');
        }

        if (str_contains($cmd, 'composer audit')) {
            return Process::result(
                output: $updated ? $cleanAudit : $advisoryPayload,
                exitCode: $updated ? 0 : 1,
            );
        }

        if (str_contains($cmd, 'composer outdated')) {
            return Process::result(output: $updated ? $cleanOutdated : $outdatedPayload);
        }

        return Process::result(output: '');
    });

    $this->artisan('security:audit')->assertFailed();

    $superAdmin = User::query()->where('is_super_admin', true)->firstOrFail();
    $this->actingAs($superAdmin);

    $bannerHtml = view('filament.security-alert-banner')->render();
    expect($bannerHtml)->toContain(__('ui.admin_security_banner_cta'))
        ->and($bannerHtml)->toContain('tiqnia-sec-banner');

    Livewire::test(ManageSecurityCenter::class)
        ->assertOk()
        ->assertSee('tiqnia-sec-page', false)
        ->assertSee('filament/actions')
        ->assertSee('Mounted action authorization can be bypassed')
        ->assertSee(__('ui.admin_security_severity_high'))
        ->assertSee(__('ui.admin_security_apply_update_btn'))
        ->callAction('applySecurityUpdate')
        ->assertNotified(__('ui.admin_security_update_success'))
        ->assertSee(__('ui.admin_security_scan_clean'));

    Process::assertRan(static function (PendingProcess $process): bool {
        $cmd = is_array($process->command) ? implode(' ', $process->command) : (string) $process->command;

        return str_contains($cmd, 'composer require filament/filament:5.12.4');
    });
});

it('updates transitive-only vulnerable packages safely and invalidates cache when composer.lock changes', function (): void {
    $this->seed(DatabaseSeeder::class);
    Filament::setCurrentPanel('admin');

    $transitiveAdvisory = "Notice: checking advisories\n".json_encode([
        'advisories' => [
            'guzzlehttp/guzzle' => [[
                'advisoryId' => 'PKSA-guzzle-0001',
                'packageName' => 'guzzlehttp/guzzle',
                'affectedVersions' => '<7.10.0',
                'title' => 'Header injection edge case',
                'severity' => 'medium',
                'cve' => null,
                'link' => 'https://github.com/guzzle/guzzle/security/advisories/GHSA-2g6w-c7gx-fxj8',
                'reportedAt' => '2026-12-10T00:00:00+00:00',
            ]],
        ],
    ], JSON_THROW_ON_ERROR);

    $cleanAudit = json_encode(['advisories' => []], JSON_THROW_ON_ERROR);
    $cleanOutdated = json_encode(['installed' => []], JSON_THROW_ON_ERROR);
    $updated = false;

    Process::fake(static function (PendingProcess $process) use ($transitiveAdvisory, $cleanAudit, $cleanOutdated, &$updated) {
        $cmd = is_array($process->command) ? implode(' ', $process->command) : (string) $process->command;

        if (str_contains($cmd, 'composer update guzzlehttp/guzzle')) {
            $updated = true;

            return Process::result(output: 'Upgraded guzzlehttp/guzzle');
        }

        if (str_contains($cmd, 'composer audit')) {
            return Process::result(
                output: $updated ? $cleanAudit : $transitiveAdvisory,
                exitCode: $updated ? 0 : 1,
            );
        }

        if (str_contains($cmd, 'composer outdated')) {
            return Process::result(output: $cleanOutdated);
        }

        return Process::result(output: '');
    });

    $service = app(SecurityAuditService::class);
    $report = $service->runScan(true);

    expect($report['advisoryCount'])->toBe(1)
        ->and($report['advisories'][0]['severity'])->toBe('medium')
        ->and($report['recommendedPackages'])->toBe([])
        ->and($report['updatableTransitivePackages'])->toBe(['guzzlehttp/guzzle']);

    $superAdmin = User::query()->where('is_super_admin', true)->firstOrFail();
    $this->actingAs($superAdmin);

    $updateResult = $service->applySecurityUpdate($superAdmin);
    expect($updateResult['ok'])->toBeTrue()
        ->and($updateResult['report']['advisoryCount'])->toBe(0);

    Process::assertRan(static function (PendingProcess $process): bool {
        $cmd = is_array($process->command) ? implode(' ', $process->command) : (string) $process->command;

        return str_contains($cmd, 'composer update guzzlehttp/guzzle --with-dependencies');
    });

    // Stale lockMtime forces an automatic fresh scan on ensureFreshAutomaticScan().
    $stale = $updateResult['report'];
    $stale['lockMtime'] = 1;
    Cache::put(SecurityAuditService::CACHE_KEY, $stale, now()->addDays(7));

    $refreshed = $service->ensureFreshAutomaticScan(24);
    expect($refreshed['lockMtime'])->not->toBe(1);

    // Cached report saved without composer outdated (outdatedChecked=false) also triggers a fresh scan.
    $withoutOutdated = $refreshed;
    $withoutOutdated['outdatedChecked'] = false;
    $withoutOutdated['outdatedDirect'] = [];
    Cache::put(SecurityAuditService::CACHE_KEY, $withoutOutdated, now()->addDays(7));

    $refreshedWithOutdated = $service->ensureFreshAutomaticScan(24);
    expect($refreshedWithOutdated['outdatedChecked'])->toBeTrue();
});

it('updates semver-safe direct packages locally while separating require vs require-dev and blocking non-super-admins or production', function (): void {
    $this->seed(DatabaseSeeder::class);
    Filament::setCurrentPanel('admin');

    $outdatedPayload = json_encode([
        'installed' => [
            [
                'name' => 'filament/filament',
                'version' => 'v5.12.4',
                'latest' => 'v5.12.6',
                'latest-status' => 'semver-safe-update',
                'description' => 'Admin panel',
            ],
            [
                'name' => 'pestphp/pest',
                'version' => 'v5.3.7',
                'latest' => 'v5.4.0',
                'latest-status' => 'semver-safe-update',
                'description' => 'Testing framework',
            ],
            [
                'name' => 'laravel/framework',
                'version' => 'v13.46.0',
                'latest' => 'v14.0.0',
                'latest-status' => 'update-possible',
                'description' => 'Major breaking release — must be skipped',
            ],
        ],
    ], JSON_THROW_ON_ERROR);

    $cleanAudit = json_encode(['advisories' => []], JSON_THROW_ON_ERROR);
    $cleanOutdated = json_encode(['installed' => []], JSON_THROW_ON_ERROR);
    $updatedProd = false;
    $updatedDev = false;

    Process::fake(static function (PendingProcess $process) use ($outdatedPayload, $cleanAudit, $cleanOutdated, &$updatedProd, &$updatedDev) {
        $cmd = is_array($process->command) ? implode(' ', $process->command) : (string) $process->command;

        if (str_contains($cmd, 'composer require --dev')) {
            $updatedDev = true;

            return Process::result(output: 'Updated dev packages');
        }

        if (str_contains($cmd, 'composer require')) {
            $updatedProd = true;

            return Process::result(output: 'Updated prod packages');
        }

        if (str_contains($cmd, 'composer audit')) {
            return Process::result(output: $cleanAudit);
        }

        if (str_contains($cmd, 'composer outdated')) {
            return Process::result(output: ($updatedProd && $updatedDev) ? $cleanOutdated : $outdatedPayload);
        }

        return Process::result(output: '');
    });

    // Non-super-admin with SecurityAuditManage cannot run safe package updates.
    $auditor = User::factory()->withPermissions([AdminPermission::SecurityAuditManage])->create();
    $this->actingAs($auditor);
    $blockedResult = app(SecurityAuditService::class)->applySafePackagesUpdate($auditor);
    expect($blockedResult['ok'])->toBeFalse()
        ->and($blockedResult['message'])->toBe(__('ui.admin_security_super_admin_only'));

    // Active super-admin in local/testing env sees the button and updates both prod & dev cleanly.
    $superAdmin = User::query()->where('is_super_admin', true)->firstOrFail();
    $this->actingAs($superAdmin);

    Livewire::test(ManageSecurityCenter::class)
        ->assertOk()
        ->assertActionVisible('applySafePackagesUpdate')
        ->callAction('applySafePackagesUpdate')
        ->assertNotified(__('ui.admin_security_safe_update_success', ['count' => 2]))
        ->assertActionHidden('applySafePackagesUpdate');

    Process::assertRan(static function (PendingProcess $process): bool {
        $cmd = is_array($process->command) ? implode(' ', $process->command) : (string) $process->command;

        return str_contains($cmd, 'composer require filament/filament:5.12.6')
            && ! str_contains($cmd, '--dev')
            && ! str_contains($cmd, 'pestphp/pest')
            && ! str_contains($cmd, 'laravel/framework');
    });

    Process::assertRan(static function (PendingProcess $process): bool {
        $cmd = is_array($process->command) ? implode(' ', $process->command) : (string) $process->command;

        return str_contains($cmd, 'composer require --dev pestphp/pest:5.4.0')
            && ! str_contains($cmd, 'filament/filament');
    });

    // Production environment must strictly refuse live safe package updates.
    $originalEnv = app()->environment();
    app()->detectEnvironment(static fn (): string => 'production');
    try {
        $prodResult = app(SecurityAuditService::class)->applySafePackagesUpdate($superAdmin);
        expect($prodResult['ok'])->toBeFalse()
            ->and($prodResult['message'])->toBe(__('ui.admin_security_live_update_blocked_env'));
    } finally {
        app()->detectEnvironment(static fn (): string => $originalEnv);
    }
});

it('reports zero composer advisories on the current production lockfile', function (): void {
    gc_collect_cycles();
    $report = app(SecurityAuditService::class)->runScan(false);

    expect($report['composerAvailable'])->toBeTrue((string) ($report['error'] ?? 'composer audit unavailable'))
        ->and($report['advisoryCount'])->toBe(0)
        ->and(File::exists(storage_path('app/security-audit-report.json')))->toBeTrue();
});
