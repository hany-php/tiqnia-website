<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use App\Settings\NotificationSettings;
use App\Settings\VideoSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Throwable;

final class SecurityAuditService
{
    public const CACHE_KEY = 'tiqnia.security_audit.latest';

    private const REPORT_RELATIVE_PATH = 'app/security-audit-report.json';

    private const PACKAGE_PATTERN = '/^[a-z0-9-]+\/[a-z0-9-]+$/';

    private const VERSION_PATTERN = '/^v?\d+\.\d+\.\d+(?:[-+][A-Za-z0-9.]+)?$/';

    /**
     * @return array{
     *     scannedAt: string,
     *     lockMtime: ?int,
     *     advisoryCount: int,
     *     advisories: list<array{package: string, advisoryId: string, cve: ?string, severity: ?string, title: string, affectedVersions: string, url: ?string, reportedAt: ?string, source?: string}>,
     *     outdatedChecked: bool,
     *     outdatedDirect: list<array{name: string, version: string, latest: string, latestStatus: string, description: string}>,
     *     npmChecked: bool,
     *     npmOutdated: list<array{name: string, version: string, latest: string, latestStatus: string, description: string, isDev: bool}>,
     *     runtimeChecked: bool,
     *     runtimeItems: list<array{component: string, label: string, currentTag: string, latestTag: string, currentVersion: string, latestVersion: string, hasUpdate: bool, isSafe: bool}>,
     *     recommendedPackages: list<array{name: string, current: string, target: string}>,
     *     updatableTransitivePackages: list<string>,
     *     posture: list<array{key: string, label: string, ok: bool, detail: string}>,
     *     composerAvailable: bool,
     *     canApplyLiveUpdate: bool,
     *     canApplyNpmUpdate: bool,
     *     canApplyRuntimeUpdate: bool,
     *     error: ?string,
     * }
     */
    public function runScan(bool $checkOutdated = true, ?bool $checkExternalRegistries = null): array
    {
        $error = null;
        $advisories = [];
        $outdatedDirect = [];
        $outdatedChecked = false;
        $composerAvailable = true;

        try {
            $auditResult = Process::path(base_path())
                ->timeout(120)
                ->env(['COMPOSER_ALLOW_SUPERUSER' => '1', 'COMPOSER_NO_INTERACTION' => '1'])
                ->run(['composer', 'audit', '--no-interaction', '--format=json']);

            $decodedAudit = $this->decodeJsonPayload($auditResult->output());

            if (is_array($decodedAudit)) {
                $advisories = $this->normalizeAdvisories($decodedAudit);
            } elseif (! $auditResult->successful()) {
                $composerAvailable = false;
                $error = trim($auditResult->errorOutput()) ?: __('ui.admin_security_scan_failed');
            }
        } catch (Throwable $exception) {
            $composerAvailable = false;
            $error = $exception->getMessage();
        }

        if ($checkOutdated && $composerAvailable) {
            try {
                $outdatedResult = Process::path(base_path())
                    ->timeout(90)
                    ->env(['COMPOSER_ALLOW_SUPERUSER' => '1', 'COMPOSER_NO_INTERACTION' => '1', 'COMPOSER_MEMORY_LIMIT' => '-1'])
                    ->run(['composer', 'outdated', '--direct', '--no-interaction', '--format=json']);

                $decodedOutdated = $this->decodeJsonPayload($outdatedResult->output());
                if (is_array($decodedOutdated)) {
                    $outdatedDirect = $this->normalizeOutdated($decodedOutdated);
                    $outdatedChecked = true;
                }
            } catch (Throwable) {
                // Outdated check is advisory-enhancement only; do not fail audit scan.
            }
        }

        $shouldCheckExternal = $checkExternalRegistries ?? ($checkOutdated && ! app()->environment('testing'));
        $frontendAudit = app(FrontendRuntimeAuditService::class);
        $npmChecked = false;
        $npmOutdated = [];
        $runtimeChecked = false;
        $runtimeItems = [];

        if ($shouldCheckExternal) {
            $npmResult = $frontendAudit->scanNpm();
            $npmChecked = $npmResult['checked'];
            $npmOutdated = $npmResult['outdatedDirect'];
            $advisories = array_merge($advisories, $npmResult['advisories']);

            $runtimeResult = $frontendAudit->scanDockerRuntime();
            $runtimeChecked = $runtimeResult['checked'];
            $runtimeItems = $runtimeResult['items'];
        }

        $recommendedPackages = $this->resolveRecommendedUpdates($advisories, $outdatedDirect);
        $updatableTransitivePackages = $this->resolveTransitiveUpdates($advisories, $recommendedPackages);

        $report = [
            'scannedAt' => now()->toIso8601String(),
            'lockMtime' => $this->composerLockMtime(),
            'advisoryCount' => count($advisories),
            'advisories' => $advisories,
            'outdatedChecked' => $outdatedChecked,
            'outdatedDirect' => $outdatedDirect,
            'npmChecked' => $npmChecked,
            'npmOutdated' => $npmOutdated,
            'runtimeChecked' => $runtimeChecked,
            'runtimeItems' => $runtimeItems,
            'recommendedPackages' => $recommendedPackages,
            'updatableTransitivePackages' => $updatableTransitivePackages,
            'posture' => $this->collectPostureChecks(),
            'composerAvailable' => $composerAvailable,
            'canApplyLiveUpdate' => $this->canApplyLiveUpdates(),
            'canApplyNpmUpdate' => $frontendAudit->canApplyNpmUpdates(),
            'canApplyRuntimeUpdate' => $frontendAudit->canApplyRuntimeUpdates(),
            'error' => $error,
        ];

        $this->storeReport($report);

        return $report;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function latestReport(): ?array
    {
        $cached = Cache::get(self::CACHE_KEY);
        if (is_array($cached)) {
            return $cached;
        }

        $path = storage_path(self::REPORT_RELATIVE_PATH);
        if (! is_file($path)) {
            return null;
        }

        $raw = File::get($path);
        $decoded = json_decode($raw, true);

        if (! is_array($decoded)) {
            return null;
        }

        Cache::put(self::CACHE_KEY, $decoded, now()->addDays(7));

        return $decoded;
    }

    /**
     * @return array<string, mixed>
     */
    public function ensureFreshAutomaticScan(int $maxAgeHours = 24): array
    {
        $existing = $this->latestReport();
        $currentLockMtime = $this->composerLockMtime();

        if ($existing !== null && is_string($existing['scannedAt'] ?? null)) {
            $cachedLockMtime = is_int($existing['lockMtime'] ?? null) ? $existing['lockMtime'] : null;
            $lockUnchanged = $cachedLockMtime !== null && $cachedLockMtime === $currentLockMtime;
            $outdatedChecked = (bool) ($existing['outdatedChecked'] ?? false);

            try {
                $scannedAt = CarbonImmutable::parse($existing['scannedAt']);
                $hasThreeLayerKeys = array_key_exists('npmOutdated', $existing) && array_key_exists('runtimeItems', $existing);
                if ($lockUnchanged && $outdatedChecked && $hasThreeLayerKeys && $scannedAt->gt(now()->subHours($maxAgeHours))) {
                    $frontendAudit = app(FrontendRuntimeAuditService::class);
                    $existing['posture'] = $this->collectPostureChecks();
                    $existing['canApplyLiveUpdate'] = $this->canApplyLiveUpdates();
                    $existing['canApplyNpmUpdate'] = $frontendAudit->canApplyNpmUpdates();
                    $existing['canApplyRuntimeUpdate'] = $frontendAudit->canApplyRuntimeUpdates();

                    return $existing;
                }
            } catch (Throwable) {
                // Re-scan below if timestamp is invalid.
            }
        }

        return $this->runScan(true);
    }

    public function canApplyLiveUpdates(): bool
    {
        if (app()->environment('production')) {
            return false;
        }

        return is_writable(base_path('composer.json'))
            && is_writable(base_path('composer.lock'))
            && is_dir(base_path('vendor'))
            && is_writable(base_path('vendor'));
    }

    /**
     * Executes a safe Composer update strictly for allowlisted direct packages resolved from advisories.
     *
     * @return array{ok: bool, message: string, output: string, report: array<string, mixed>}
     */
    public function applySecurityUpdate(?User $actor): array
    {
        if (! $actor instanceof User || ! $actor->is_active || ! $actor->is_super_admin) {
            return [
                'ok' => false,
                'message' => __('ui.admin_security_super_admin_only'),
                'output' => '',
                'report' => $this->latestReport() ?? $this->runScan(),
            ];
        }

        if (! $this->canApplyLiveUpdates()) {
            return [
                'ok' => false,
                'message' => __('ui.admin_security_live_update_blocked_env'),
                'output' => '',
                'report' => $this->latestReport() ?? $this->runScan(),
            ];
        }

        $currentReport = $this->runScan(true);
        $targets = $currentReport['recommendedPackages'];
        $transitiveTargets = $currentReport['updatableTransitivePackages'];

        $specs = [];
        foreach ($targets as $target) {
            $name = $target['name'];
            $version = ltrim($target['target'], 'vV');

            if (preg_match(self::PACKAGE_PATTERN, $name) !== 1 || preg_match(self::VERSION_PATTERN, $version) !== 1) {
                continue;
            }

            $specs[] = $name.':'.$version;
        }

        $safeTransitives = [];
        foreach ($transitiveTargets as $pkg) {
            if (preg_match(self::PACKAGE_PATTERN, $pkg) === 1) {
                $safeTransitives[] = $pkg;
            }
        }

        if ($specs === [] && $safeTransitives === []) {
            return [
                'ok' => false,
                'message' => __('ui.admin_security_no_updatable_packages'),
                'output' => '',
                'report' => $currentReport,
            ];
        }

        $command = $specs !== []
            ? array_merge(
                ['composer', 'require'],
                $specs,
                ['--with-all-dependencies', '--no-interaction'],
            )
            : array_merge(
                ['composer', 'update'],
                $safeTransitives,
                ['--with-dependencies', '--no-interaction'],
            );

        $beforeVersions = app(StackDocsVersionSyncService::class)->installedVersions();

        try {
            $updateResult = Process::path(base_path())
                ->timeout(180)
                ->env(['COMPOSER_ALLOW_SUPERUSER' => '1', 'COMPOSER_NO_INTERACTION' => '1', 'COMPOSER_MEMORY_LIMIT' => '-1'])
                ->run($command);
        } catch (Throwable $exception) {
            return [
                'ok' => false,
                'message' => __('ui.admin_security_update_failed'),
                'output' => $exception->getMessage(),
                'report' => $currentReport,
            ];
        }

        $combinedOutput = trim($updateResult->output()."\n".$updateResult->errorOutput());

        if (! $updateResult->successful()) {
            return [
                'ok' => false,
                'message' => __('ui.admin_security_update_failed'),
                'output' => $combinedOutput,
                'report' => $currentReport,
            ];
        }

        $docsSyncLine = $this->syncStackDocsAfterUpdate($beforeVersions, 'Security Update');
        if ($docsSyncLine !== '') {
            $combinedOutput = trim($combinedOutput."\n\n".$docsSyncLine);
        }

        Artisan::call('optimize:clear');
        $afterReport = $this->runScan(true);

        return [
            'ok' => $afterReport['advisoryCount'] === 0,
            'message' => $afterReport['advisoryCount'] === 0
                ? __('ui.admin_security_update_success')
                : __('ui.admin_security_update_partial'),
            'output' => $combinedOutput,
            'report' => $afterReport,
        ];
    }

    /**
     * Resolves all allowlisted direct packages with semver-safe maintenance updates,
     * preserving whether each package belongs to composer.json `require` vs `require-dev`.
     *
     * @param  array<string, mixed>|null  $report
     * @return list<array{name: string, current: string, target: string, isDev: bool}>
     */
    public function safeUpdatableDirectPackages(?array $report): array
    {
        if (! is_array($report) || ! is_array($report['outdatedDirect'] ?? null)) {
            return [];
        }

        $sections = $this->composerDirectSections();
        $prodSet = array_fill_keys($sections['require'], true);
        $devSet = array_fill_keys($sections['require-dev'], true);
        $targets = [];

        foreach ($report['outdatedDirect'] as $item) {
            if (! is_array($item)) {
                continue;
            }

            if (($item['latestStatus'] ?? '') !== 'semver-safe-update') {
                continue;
            }

            $name = is_string($item['name'] ?? null) ? trim($item['name']) : '';
            $current = is_string($item['version'] ?? null) ? ltrim(trim($item['version']), 'vV') : '';
            $target = is_string($item['latest'] ?? null) ? ltrim(trim($item['latest']), 'vV') : '';

            if (
                $name === ''
                || $target === ''
                || $current === $target
                || preg_match(self::PACKAGE_PATTERN, $name) !== 1
                || preg_match(self::VERSION_PATTERN, $target) !== 1
            ) {
                continue;
            }

            $isProd = isset($prodSet[$name]);
            $isDev = isset($devSet[$name]);

            if (! $isProd && ! $isDev) {
                continue;
            }

            $targets[] = [
                'name' => $name,
                'current' => $current,
                'target' => $target,
                'isDev' => ! $isProd,
            ];
        }

        return $targets;
    }

    /**
     * Local-dev-only maintenance updater: applies all semver-safe updates for allowlisted
     * direct packages while strictly keeping `require` and `require-dev` separated.
     *
     * @return array{ok: bool, message: string, output: string, report: array<string, mixed>}
     */
    public function applySafePackagesUpdate(?User $actor): array
    {
        if (! $actor instanceof User || ! $actor->is_active || ! $actor->is_super_admin) {
            return [
                'ok' => false,
                'message' => __('ui.admin_security_super_admin_only'),
                'output' => '',
                'report' => $this->latestReport() ?? $this->runScan(true),
            ];
        }

        if (! $this->canApplyLiveUpdates()) {
            return [
                'ok' => false,
                'message' => __('ui.admin_security_live_update_blocked_env'),
                'output' => '',
                'report' => $this->latestReport() ?? $this->runScan(true),
            ];
        }

        $currentReport = $this->runScan(true);
        $targets = $this->safeUpdatableDirectPackages($currentReport);

        $prodSpecs = [];
        $devSpecs = [];

        foreach ($targets as $target) {
            $spec = $target['name'].':'.$target['target'];
            if ($target['isDev']) {
                $devSpecs[] = $spec;
            } else {
                $prodSpecs[] = $spec;
            }
        }

        if ($prodSpecs === [] && $devSpecs === []) {
            return [
                'ok' => false,
                'message' => __('ui.admin_security_safe_no_packages'),
                'output' => '',
                'report' => $currentReport,
            ];
        }

        $commands = [];
        if ($prodSpecs !== []) {
            $commands[] = array_merge(
                ['composer', 'require'],
                $prodSpecs,
                ['--with-all-dependencies', '--no-interaction'],
            );
        }
        if ($devSpecs !== []) {
            $commands[] = array_merge(
                ['composer', 'require', '--dev'],
                $devSpecs,
                ['--with-all-dependencies', '--no-interaction'],
            );
        }

        $beforeVersions = app(StackDocsVersionSyncService::class)->installedVersions();
        $outputChunks = [];

        foreach ($commands as $command) {
            try {
                $result = Process::path(base_path())
                    ->timeout(240)
                    ->env([
                        'COMPOSER_ALLOW_SUPERUSER' => '1',
                        'COMPOSER_NO_INTERACTION' => '1',
                        'COMPOSER_MEMORY_LIMIT' => '-1',
                    ])
                    ->run($command);
            } catch (Throwable $exception) {
                $outputChunks[] = $exception->getMessage();

                return [
                    'ok' => false,
                    'message' => __('ui.admin_security_safe_update_failed'),
                    'output' => trim(implode("\n\n", array_filter($outputChunks))),
                    'report' => $currentReport,
                ];
            }

            $outputChunks[] = trim($result->output()."\n".$result->errorOutput());

            if (! $result->successful()) {
                return [
                    'ok' => false,
                    'message' => __('ui.admin_security_safe_update_failed'),
                    'output' => trim(implode("\n\n", array_filter($outputChunks))),
                    'report' => $currentReport,
                ];
            }
        }

        $docsSyncLine = $this->syncStackDocsAfterUpdate($beforeVersions, 'Safe Maintenance Update');
        if ($docsSyncLine !== '') {
            $outputChunks[] = $docsSyncLine;
        }

        Artisan::call('optimize:clear');
        try {
            Artisan::call('filament:assets');
        } catch (Throwable) {
            // Non-fatal in minimal test environments.
        }

        $afterReport = $this->runScan(true);

        return [
            'ok' => true,
            'message' => __('ui.admin_security_safe_update_success', ['count' => count($targets)]),
            'output' => trim(implode("\n\n", array_filter($outputChunks))),
            'report' => $afterReport,
        ];
    }

    /**
     * Local-dev-only wrapper updating safe npm packages (package.json + package-lock.json only)
     * and refreshing the unified Security Center report.
     *
     * @return array{ok: bool, message: string, output: string, rebuildCommand: ?string, report: array<string, mixed>}
     */
    public function applySafeNpmUpdate(?User $actor): array
    {
        $result = app(FrontendRuntimeAuditService::class)->applySafeNpmUpdate($actor);
        $report = $result['ok']
            ? $this->runScan(true, ! app()->environment('testing'))
            : ($this->latestReport() ?? $this->runScan(true));

        return [
            'ok' => $result['ok'],
            'message' => $result['message'],
            'output' => $result['output'],
            'rebuildCommand' => $result['rebuildCommand'],
            'report' => $report,
        ];
    }

    /**
     * Local-dev-only wrapper updating verified Dockerfile runtime tags (Dockerfile + .nvmrc)
     * and refreshing the unified Security Center report.
     *
     * @return array{ok: bool, message: string, output: string, rebuildCommand: ?string, report: array<string, mixed>}
     */
    public function applySafeRuntimeUpdate(?User $actor): array
    {
        $result = app(FrontendRuntimeAuditService::class)->applySafeRuntimeUpdate($actor);
        $report = $result['ok']
            ? $this->runScan(true, ! app()->environment('testing'))
            : ($this->latestReport() ?? $this->runScan(true));

        return [
            'ok' => $result['ok'],
            'message' => $result['message'],
            'output' => $result['output'],
            'rebuildCommand' => $result['rebuildCommand'],
            'report' => $report,
        ];
    }

    /**
     * Automatically updates pinned Composer versions in project docs and CHANGELOG
     * after a local update succeeds (skipped during automated test runs).
     *
     * @param  array<string, string>  $beforeVersions
     */
    private function syncStackDocsAfterUpdate(array $beforeVersions, string $reason): string
    {
        if (app()->environment('testing')) {
            return '';
        }

        try {
            $syncService = app(StackDocsVersionSyncService::class);
            $afterVersions = $syncService->installedVersions();
            $directDiff = $syncService->diffVersions($beforeVersions, $afterVersions, $this->directComposerRequires());
            $diff = $directDiff !== [] ? $directDiff : $syncService->diffVersions($beforeVersions, $afterVersions);

            $result = $syncService->sync(
                upgradedPackages: $diff,
                appendChangelog: $diff !== [],
                reason: $reason,
            );

            if ($result['updatedFiles'] === []) {
                return '[Docs Sync] Stack documentation already in sync.';
            }

            return '[Docs Sync] Updated: '.implode(', ', $result['updatedFiles']);
        } catch (Throwable $exception) {
            return '[Docs Sync] Skipped: '.$exception->getMessage();
        }
    }

    /**
     * @param  array<string, mixed>  $decodedAudit
     * @return list<array{package: string, advisoryId: string, cve: ?string, severity: ?string, title: string, affectedVersions: string, url: ?string, reportedAt: ?string}>
     */
    private function normalizeAdvisories(array $decodedAudit): array
    {
        $rawAdvisories = $decodedAudit['advisories'] ?? [];
        if (! is_array($rawAdvisories)) {
            return [];
        }

        $items = [];
        foreach ($rawAdvisories as $packageName => $entries) {
            if (! is_array($entries)) {
                continue;
            }

            foreach ($entries as $entry) {
                if (! is_array($entry)) {
                    continue;
                }

                $url = is_string($entry['link'] ?? null) ? trim($entry['link']) : null;
                if ($url !== null && ! str_starts_with($url, 'https://')) {
                    $url = null;
                }

                $rawSeverity = is_string($entry['severity'] ?? null) ? strtolower(trim($entry['severity'])) : null;
                $severity = in_array($rawSeverity, ['critical', 'high', 'medium', 'low'], true) ? $rawSeverity : null;

                $items[] = [
                    'package' => is_string($entry['packageName'] ?? null) ? $entry['packageName'] : (string) $packageName,
                    'advisoryId' => (string) ($entry['advisoryId'] ?? ''),
                    'cve' => is_string($entry['cve'] ?? null) ? $entry['cve'] : null,
                    'severity' => $severity,
                    'title' => (string) ($entry['title'] ?? ''),
                    'affectedVersions' => (string) ($entry['affectedVersions'] ?? ''),
                    'url' => $url,
                    'reportedAt' => is_string($entry['reportedAt'] ?? null) ? $entry['reportedAt'] : null,
                    'source' => 'composer',
                ];
            }
        }

        return $items;
    }

    /**
     * @param  array<string, mixed>  $decodedOutdated
     * @return list<array{name: string, version: string, latest: string, latestStatus: string, description: string}>
     */
    private function normalizeOutdated(array $decodedOutdated): array
    {
        $installed = $decodedOutdated['installed'] ?? [];
        if (! is_array($installed)) {
            return [];
        }

        $items = [];
        foreach ($installed as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $name = (string) ($entry['name'] ?? '');
            $version = (string) ($entry['version'] ?? '');
            $latest = (string) ($entry['latest'] ?? '');

            if ($name === '' || $latest === '' || $version === $latest) {
                continue;
            }

            $items[] = [
                'name' => $name,
                'version' => $version,
                'latest' => $latest,
                'latestStatus' => (string) ($entry['latest-status'] ?? 'semver-safe-update'),
                'description' => (string) ($entry['description'] ?? ''),
            ];
        }

        return $items;
    }

    /**
     * Maps advisory packages to direct composer.json packages that have newer safe versions.
     *
     * @param  list<array{package: string, advisoryId: string, cve: ?string, severity: ?string, title: string, affectedVersions: string, url: ?string, reportedAt: ?string}>  $advisories
     * @param  list<array{name: string, version: string, latest: string, latestStatus: string, description: string}>  $outdatedDirect
     * @return list<array{name: string, current: string, target: string}>
     */
    private function resolveRecommendedUpdates(array $advisories, array $outdatedDirect): array
    {
        if ($advisories === [] || $outdatedDirect === []) {
            return [];
        }

        $outdatedByName = [];
        foreach ($outdatedDirect as $item) {
            $outdatedByName[$item['name']] = $item;
        }

        $directRequires = $this->directComposerRequires();
        $targets = [];

        foreach ($advisories as $advisory) {
            $pkg = $advisory['package'];

            if (isset($outdatedByName[$pkg])) {
                $targets[$pkg] = [
                    'name' => $pkg,
                    'current' => $outdatedByName[$pkg]['version'],
                    'target' => ltrim($outdatedByName[$pkg]['latest'], 'vV'),
                ];

                continue;
            }

            // Map vendor-group transitive packages (e.g. filament/actions -> filament/filament + plugins).
            $vendorPrefix = explode('/', $pkg)[0].'/';
            foreach ($directRequires as $directPkg) {
                if (str_starts_with($directPkg, $vendorPrefix) && isset($outdatedByName[$directPkg])) {
                    $targets[$directPkg] = [
                        'name' => $directPkg,
                        'current' => $outdatedByName[$directPkg]['version'],
                        'target' => ltrim($outdatedByName[$directPkg]['latest'], 'vV'),
                    ];
                }
            }
        }

        return array_values($targets);
    }

    /**
     * Resolves allowlisted transitive packages with advisories when no direct package bump covers them.
     *
     * @param  list<array{package: string, advisoryId: string, cve: ?string, severity: ?string, title: string, affectedVersions: string, url: ?string, reportedAt: ?string}>  $advisories
     * @param  list<array{name: string, current: string, target: string}>  $recommendedPackages
     * @return list<string>
     */
    private function resolveTransitiveUpdates(array $advisories, array $recommendedPackages): array
    {
        if ($advisories === [] || $recommendedPackages !== []) {
            return [];
        }

        $directSet = array_flip($this->directComposerRequires());
        $packages = [];

        foreach ($advisories as $advisory) {
            $pkg = $advisory['package'];
            if (isset($directSet[$pkg])) {
                continue;
            }

            if (preg_match(self::PACKAGE_PATTERN, $pkg) === 1) {
                $packages[$pkg] = $pkg;
            }
        }

        return array_values($packages);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function decodeJsonPayload(string $raw): ?array
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return null;
        }

        $decoded = json_decode($trimmed, true);
        if (is_array($decoded)) {
            return $decoded;
        }

        $start = strpos($trimmed, '{');
        $end = strrpos($trimmed, '}');
        if ($start !== false && $end !== false && $end > $start) {
            $slice = substr($trimmed, $start, $end - $start + 1);
            $fallback = json_decode($slice, true);

            return is_array($fallback) ? $fallback : null;
        }

        return null;
    }

    private function composerLockMtime(): ?int
    {
        $path = base_path('composer.lock');
        if (! is_file($path)) {
            return null;
        }

        $mtime = @filemtime($path);

        return is_int($mtime) ? $mtime : null;
    }

    /**
     * @return list<string>
     */
    private function directComposerRequires(): array
    {
        $sections = $this->composerDirectSections();

        return array_values(array_unique(array_merge($sections['require'], $sections['require-dev'])));
    }

    /**
     * @return array{require: list<string>, require-dev: list<string>}
     */
    private function composerDirectSections(): array
    {
        $result = [
            'require' => [],
            'require-dev' => [],
        ];

        $composerPath = base_path('composer.json');
        if (! is_file($composerPath)) {
            return $result;
        }

        $decoded = json_decode(File::get($composerPath), true);
        if (! is_array($decoded)) {
            return $result;
        }

        foreach (['require', 'require-dev'] as $section) {
            if (is_array($decoded[$section] ?? null)) {
                foreach (array_keys($decoded[$section]) as $pkg) {
                    if (is_string($pkg) && str_contains($pkg, '/')) {
                        $result[$section][] = $pkg;
                    }
                }
            }
        }

        return $result;
    }

    /**
     * @return list<array{key: string, label: string, ok: bool, detail: string}>
     */
    private function collectPostureChecks(): array
    {
        $isProd = app()->environment('production');
        $debugOk = ! ($isProd && (bool) config('app.debug'));
        $appKeyOk = filled(config('app.key'));
        $sessionHttpOnly = (bool) config('session.http_only', true);
        $lockExists = is_file(base_path('composer.lock'));

        $encryptedOk = true;
        try {
            $hasVideoEncrypted = in_array('youtube_api_key', VideoSettings::encrypted(), true);
            $hasSmtpEncrypted = in_array('smtp_password', NotificationSettings::encrypted(), true);
            $encryptedOk = $hasVideoEncrypted && $hasSmtpEncrypted;
        } catch (Throwable) {
            $encryptedOk = false;
        }

        return [
            [
                'key' => 'app_debug',
                'label' => __('ui.admin_security_posture_debug'),
                'ok' => $debugOk,
                'detail' => $debugOk ? __('ui.admin_security_posture_ok') : __('ui.admin_security_posture_debug_warn'),
            ],
            [
                'key' => 'app_key',
                'label' => __('ui.admin_security_posture_key'),
                'ok' => $appKeyOk,
                'detail' => $appKeyOk ? __('ui.admin_security_posture_ok') : __('ui.admin_security_posture_missing'),
            ],
            [
                'key' => 'session_httponly',
                'label' => __('ui.admin_security_posture_session'),
                'ok' => $sessionHttpOnly,
                'detail' => $sessionHttpOnly ? __('ui.admin_security_posture_ok') : __('ui.admin_security_posture_session_warn'),
            ],
            [
                'key' => 'encrypted_secrets',
                'label' => __('ui.admin_security_posture_secrets'),
                'ok' => $encryptedOk,
                'detail' => $encryptedOk ? __('ui.admin_security_posture_ok') : __('ui.admin_security_posture_missing'),
            ],
            [
                'key' => 'composer_lock',
                'label' => __('ui.admin_security_posture_lock'),
                'ok' => $lockExists,
                'detail' => $lockExists ? __('ui.admin_security_posture_ok') : __('ui.admin_security_posture_missing'),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $report
     */
    private function storeReport(array $report): void
    {
        Cache::put(self::CACHE_KEY, $report, now()->addDays(7));

        try {
            $path = storage_path(self::REPORT_RELATIVE_PATH);
            File::ensureDirectoryExists(dirname($path));
            File::put($path, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        } catch (Throwable) {
            // Non-fatal if storage/app is read-only.
        }
    }
}
