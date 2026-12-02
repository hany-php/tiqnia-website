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
     *     advisoryCount: int,
     *     advisories: list<array{package: string, advisoryId: string, cve: ?string, title: string, affectedVersions: string, url: ?string, reportedAt: ?string}>,
     *     outdatedDirect: list<array{name: string, version: string, latest: string, latestStatus: string, description: string}>,
     *     recommendedPackages: list<array{name: string, current: string, target: string}>,
     *     posture: list<array{key: string, label: string, ok: bool, detail: string}>,
     *     composerAvailable: bool,
     *     canApplyLiveUpdate: bool,
     *     error: ?string,
     * }
     */
    public function runScan(bool $checkOutdated = true): array
    {
        $error = null;
        $advisories = [];
        $outdatedDirect = [];
        $composerAvailable = true;

        try {
            $auditResult = Process::path(base_path())
                ->timeout(60)
                ->env(['COMPOSER_ALLOW_SUPERUSER' => '1'])
                ->run(['composer', 'audit', '--no-interaction', '--format=json']);

            $rawAudit = trim($auditResult->output());
            $decodedAudit = $rawAudit !== '' ? json_decode($rawAudit, true) : null;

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
                    ->timeout(60)
                    ->env(['COMPOSER_ALLOW_SUPERUSER' => '1'])
                    ->run(['composer', 'outdated', '--direct', '--no-interaction', '--format=json']);

                $rawOutdated = trim($outdatedResult->output());
                $decodedOutdated = $rawOutdated !== '' ? json_decode($rawOutdated, true) : null;
                if (is_array($decodedOutdated)) {
                    $outdatedDirect = $this->normalizeOutdated($decodedOutdated);
                }
            } catch (Throwable) {
                // Outdated check is advisory-enhancement only; do not fail audit scan.
            }
        }

        $report = [
            'scannedAt' => now()->toIso8601String(),
            'advisoryCount' => count($advisories),
            'advisories' => $advisories,
            'outdatedDirect' => $outdatedDirect,
            'recommendedPackages' => $this->resolveRecommendedUpdates($advisories, $outdatedDirect),
            'posture' => $this->collectPostureChecks(),
            'composerAvailable' => $composerAvailable,
            'canApplyLiveUpdate' => $this->canApplyLiveUpdates(),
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

        if ($existing !== null && is_string($existing['scannedAt'] ?? null)) {
            try {
                $scannedAt = CarbonImmutable::parse($existing['scannedAt']);
                if ($scannedAt->gt(now()->subHours($maxAgeHours))) {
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

        if ($targets === []) {
            return [
                'ok' => false,
                'message' => __('ui.admin_security_no_updatable_packages'),
                'output' => '',
                'report' => $currentReport,
            ];
        }

        $specs = [];
        foreach ($targets as $target) {
            $name = $target['name'];
            $version = ltrim($target['target'], 'vV');

            if (preg_match(self::PACKAGE_PATTERN, $name) !== 1 || preg_match(self::VERSION_PATTERN, $version) !== 1) {
                continue;
            }

            $specs[] = $name.':'.$version;
        }

        if ($specs === []) {
            return [
                'ok' => false,
                'message' => __('ui.admin_security_no_updatable_packages'),
                'output' => '',
                'report' => $currentReport,
            ];
        }

        $command = array_merge(
            ['composer', 'require'],
            $specs,
            ['--with-all-dependencies', '--no-interaction'],
        );

        try {
            $updateResult = Process::path(base_path())
                ->timeout(180)
                ->env(['COMPOSER_ALLOW_SUPERUSER' => '1'])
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
     * @param  array<string, mixed>  $decodedAudit
     * @return list<array{package: string, advisoryId: string, cve: ?string, title: string, affectedVersions: string, url: ?string, reportedAt: ?string}>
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

                $items[] = [
                    'package' => is_string($entry['packageName'] ?? null) ? $entry['packageName'] : (string) $packageName,
                    'advisoryId' => (string) ($entry['advisoryId'] ?? ''),
                    'cve' => is_string($entry['cve'] ?? null) ? $entry['cve'] : null,
                    'title' => (string) ($entry['title'] ?? ''),
                    'affectedVersions' => (string) ($entry['affectedVersions'] ?? ''),
                    'url' => $url,
                    'reportedAt' => is_string($entry['reportedAt'] ?? null) ? $entry['reportedAt'] : null,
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
     * @param  list<array{package: string, advisoryId: string, cve: ?string, title: string, affectedVersions: string, url: ?string, reportedAt: ?string}>  $advisories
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
     * @return list<string>
     */
    private function directComposerRequires(): array
    {
        $composerPath = base_path('composer.json');
        if (! is_file($composerPath)) {
            return [];
        }

        $decoded = json_decode(File::get($composerPath), true);
        if (! is_array($decoded)) {
            return [];
        }

        $packages = [];
        foreach (['require', 'require-dev'] as $section) {
            if (is_array($decoded[$section] ?? null)) {
                foreach (array_keys($decoded[$section]) as $pkg) {
                    if (is_string($pkg) && str_contains($pkg, '/')) {
                        $packages[] = $pkg;
                    }
                }
            }
        }

        return $packages;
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
