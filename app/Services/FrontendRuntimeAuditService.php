<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Throwable;

final class FrontendRuntimeAuditService
{
    private const NPM_PACKAGE_PATTERN = '/^(?:@[a-z0-9-]+\/)?[a-z0-9._-]+$/';

    private const SEMVER_PATTERN = '/^\d+\.\d+\.\d+$/';

    /**
     * Scans package.json & package-lock.json against official npm registry APIs
     * for security advisories and direct package updates (requires no local npm binary).
     *
     * @return array{
     *     checked: bool,
     *     advisories: list<array{package: string, advisoryId: string, cve: ?string, severity: ?string, title: string, affectedVersions: string, url: ?string, reportedAt: ?string, source: string}>,
     *     outdatedDirect: list<array{name: string, version: string, latest: string, latestStatus: string, description: string, isDev: bool}>,
     *     error: ?string,
     * }
     */
    public function scanNpm(?string $rootPath = null): array
    {
        $root = $this->resolveRoot($rootPath);
        $sections = $this->npmDirectSections($root);
        $directAll = array_merge($sections['dependencies'], $sections['devDependencies']);

        if ($directAll === []) {
            return [
                'checked' => false,
                'advisories' => [],
                'outdatedDirect' => [],
                'error' => null,
            ];
        }

        $lockVersions = $this->npmLockVersions($root);
        $directList = [];
        foreach ($sections['dependencies'] as $name => $spec) {
            $directList[$name] = [
                'current' => $lockVersions[$name] ?? $this->cleanSemver($spec),
                'isDev' => false,
            ];
        }
        foreach ($sections['devDependencies'] as $name => $spec) {
            if (! isset($directList[$name])) {
                $directList[$name] = [
                    'current' => $lockVersions[$name] ?? $this->cleanSemver($spec),
                    'isDev' => true,
                ];
            }
        }

        $outdatedDirect = [];
        $checkedCount = 0;
        $error = null;

        try {
            $packageNames = array_keys($directList);
            $responses = Http::pool(static function (Pool $pool) use ($packageNames): array {
                $requests = [];
                foreach ($packageNames as $name) {
                    $encoded = str_replace('%2F', '/', rawurlencode($name));
                    $requests[$name] = $pool->as($name)
                        ->acceptJson()
                        ->connectTimeout(4)
                        ->timeout(8)
                        ->get('https://registry.npmjs.org/'.$encoded.'/latest');
                }

                return $requests;
            });

            foreach ($directList as $name => $meta) {
                $resp = $responses[$name] ?? null;
                if (! $resp instanceof Response || ! $resp->successful()) {
                    continue;
                }

                $payload = $resp->json();
                if (! is_array($payload)) {
                    continue;
                }

                $checkedCount++;
                $latest = is_string($payload['version'] ?? null) ? $this->cleanSemver($payload['version']) : '';
                $current = $meta['current'];

                if (
                    $current === ''
                    || $latest === ''
                    || preg_match(self::SEMVER_PATTERN, $current) !== 1
                    || preg_match(self::SEMVER_PATTERN, $latest) !== 1
                    || ! version_compare($latest, $current, '>')
                ) {
                    continue;
                }

                $outdatedDirect[] = [
                    'name' => $name,
                    'version' => $current,
                    'latest' => $latest,
                    'latestStatus' => $this->isSafeSemverUpgrade($current, $latest)
                        ? 'semver-safe-update'
                        : 'update-possible',
                    'description' => is_string($payload['description'] ?? null) ? trim($payload['description']) : '',
                    'isDev' => $meta['isDev'],
                ];
            }
        } catch (Throwable $exception) {
            $error = $exception->getMessage();
        }

        $advisories = $this->fetchNpmAdvisories($lockVersions !== [] ? $lockVersions : array_map(
            static fn (array $m): string => $m['current'],
            $directList,
        ));

        usort($outdatedDirect, static fn (array $a, array $b): int => strcmp($a['name'], $b['name']));

        return [
            'checked' => $checkedCount > 0,
            'advisories' => $advisories,
            'outdatedDirect' => $outdatedDirect,
            'error' => $error,
        ];
    }

    /**
     * Parses pinned runtime image tags from Dockerfile and checks Docker Hub
     * for newer safe patch/minor tags within the exact same major/minor family.
     *
     * @return array{
     *     checked: bool,
     *     items: list<array{component: string, label: string, currentTag: string, latestTag: string, currentVersion: string, latestVersion: string, hasUpdate: bool, isSafe: bool}>,
     *     error: ?string,
     * }
     */
    public function scanDockerRuntime(?string $rootPath = null): array
    {
        $root = $this->resolveRoot($rootPath);
        $pinned = $this->parseDockerfileRuntimes($root);

        if ($pinned === []) {
            return [
                'checked' => false,
                'items' => [],
                'error' => null,
            ];
        }

        $items = [];
        $checkedCount = 0;
        $error = null;

        try {
            $responses = Http::pool(static function (Pool $pool) use ($pinned): array {
                $requests = [];

                if (isset($pinned['frankenphp'])) {
                    $phpMinor = $pinned['frankenphp']['phpMinor'];
                    $requests['frankenphp'] = $pool->as('frankenphp')
                        ->acceptJson()
                        ->connectTimeout(4)
                        ->timeout(8)
                        ->get('https://hub.docker.com/v2/repositories/dunglas/frankenphp/tags/', [
                            'name' => '-php'.$phpMinor.'-alpine',
                            'page_size' => 25,
                        ]);
                }

                if (isset($pinned['node'])) {
                    $nodeMajor = explode('.', $pinned['node']['version'])[0];
                    $requests['node'] = $pool->as('node')
                        ->acceptJson()
                        ->connectTimeout(4)
                        ->timeout(8)
                        ->get('https://hub.docker.com/v2/repositories/library/node/tags/', [
                            'name' => $nodeMajor.'.',
                            'page_size' => 50,
                        ]);
                }

                if (isset($pinned['composer'])) {
                    $composerMajor = explode('.', $pinned['composer']['version'])[0];
                    $requests['composer'] = $pool->as('composer')
                        ->acceptJson()
                        ->connectTimeout(4)
                        ->timeout(8)
                        ->get('https://hub.docker.com/v2/repositories/library/composer/tags/', [
                            'name' => $composerMajor.'.',
                            'page_size' => 50,
                        ]);
                }

                return $requests;
            });

            if (isset($pinned['frankenphp'])) {
                $cur = $pinned['frankenphp'];
                $major = explode('.', $cur['version'])[0];
                $phpMinorEsc = preg_quote($cur['phpMinor'], '/');
                $pattern = '/^('.preg_quote($major, '/').'\.\d+\.\d+)-php'.$phpMinorEsc.'-alpine$/';
                $best = $this->resolveBestDockerTag($responses['frankenphp'] ?? null, $pattern, $cur['version'], $cur['tag']);

                if ($best['checked']) {
                    $checkedCount++;
                }

                $items[] = [
                    'component' => 'frankenphp',
                    'label' => 'FrankenPHP + PHP '.$cur['phpMinor'],
                    'currentTag' => $cur['tag'],
                    'latestTag' => $best['tag'],
                    'currentVersion' => $cur['version'],
                    'latestVersion' => $best['version'],
                    'hasUpdate' => version_compare($best['version'], $cur['version'], '>'),
                    'isSafe' => true,
                ];
            }

            if (isset($pinned['node'])) {
                $cur = $pinned['node'];
                $major = explode('.', $cur['version'])[0];
                $pattern = '/^('.preg_quote($major, '/').'\.\d+\.\d+)-alpine$/';
                $best = $this->resolveBestDockerTag($responses['node'] ?? null, $pattern, $cur['version'], $cur['tag']);

                if ($best['checked']) {
                    $checkedCount++;
                }

                $items[] = [
                    'component' => 'node',
                    'label' => 'Node.js '.$major.' LTS (Alpine)',
                    'currentTag' => $cur['tag'],
                    'latestTag' => $best['tag'],
                    'currentVersion' => $cur['version'],
                    'latestVersion' => $best['version'],
                    'hasUpdate' => version_compare($best['version'], $cur['version'], '>'),
                    'isSafe' => true,
                ];
            }

            if (isset($pinned['composer'])) {
                $cur = $pinned['composer'];
                $major = explode('.', $cur['version'])[0];
                $pattern = '/^('.preg_quote($major, '/').'\.\d+\.\d+)$/';
                $best = $this->resolveBestDockerTag($responses['composer'] ?? null, $pattern, $cur['version'], $cur['tag']);

                if ($best['checked']) {
                    $checkedCount++;
                }

                $items[] = [
                    'component' => 'composer',
                    'label' => 'Composer '.$major,
                    'currentTag' => $cur['tag'],
                    'latestTag' => $best['tag'],
                    'currentVersion' => $cur['version'],
                    'latestVersion' => $best['version'],
                    'hasUpdate' => version_compare($best['version'], $cur['version'], '>'),
                    'isSafe' => true,
                ];
            }
        } catch (Throwable $exception) {
            $error = $exception->getMessage();
        }

        return [
            'checked' => $checkedCount > 0,
            'items' => $items,
            'error' => $error,
        ];
    }

    public function canApplyNpmUpdates(?string $rootPath = null): bool
    {
        if (app()->environment('production')) {
            return false;
        }

        $root = $this->resolveRoot($rootPath);

        if (! is_writable($root.'/package.json') || ! is_writable($root.'/package-lock.json')) {
            return false;
        }

        if (app()->environment('testing')) {
            return true;
        }

        return is_executable('/usr/bin/npm') || is_executable('/usr/local/bin/npm');
    }

    public function canApplyRuntimeUpdates(?string $rootPath = null): bool
    {
        if (app()->environment('production')) {
            return false;
        }

        $root = $this->resolveRoot($rootPath);

        return is_file($root.'/Dockerfile') && is_writable($root.'/Dockerfile');
    }

    /**
     * @param  list<array<string, mixed>>  $npmOutdated
     * @return list<array{name: string, current: string, target: string, isDev: bool}>
     */
    public function safeUpdatableNpmPackages(array $npmOutdated, ?string $rootPath = null): array
    {
        $root = $this->resolveRoot($rootPath);
        $sections = $this->npmDirectSections($root);
        $prodSet = $sections['dependencies'];
        $devSet = $sections['devDependencies'];
        $targets = [];

        foreach ($npmOutdated as $item) {
            if (($item['latestStatus'] ?? '') !== 'semver-safe-update') {
                continue;
            }

            $name = is_string($item['name'] ?? null) ? trim($item['name']) : '';
            $current = is_string($item['version'] ?? null) ? $this->cleanSemver($item['version']) : '';
            $target = is_string($item['latest'] ?? null) ? $this->cleanSemver($item['latest']) : '';

            if (
                $name === ''
                || $target === ''
                || $current === $target
                || preg_match(self::NPM_PACKAGE_PATTERN, $name) !== 1
                || preg_match(self::SEMVER_PATTERN, $target) !== 1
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
     * Local-dev-only safe npm updater: runs `npm install --package-lock-only`
     * so package.json + package-lock.json stay in sync without touching Windows node_modules.
     *
     * @return array{ok: bool, message: string, output: string, rebuildCommand: ?string}
     */
    public function applySafeNpmUpdate(?User $actor, ?string $rootPath = null): array
    {
        if (! $actor instanceof User || ! $actor->is_active || ! $actor->is_super_admin) {
            return [
                'ok' => false,
                'message' => __('ui.admin_security_super_admin_only'),
                'output' => '',
                'rebuildCommand' => null,
            ];
        }

        if (! $this->canApplyNpmUpdates($rootPath)) {
            return [
                'ok' => false,
                'message' => __('ui.admin_security_live_update_blocked_env'),
                'output' => '',
                'rebuildCommand' => null,
            ];
        }

        $root = $this->resolveRoot($rootPath);
        $scan = $this->scanNpm($root);
        $targets = $this->safeUpdatableNpmPackages($scan['outdatedDirect'], $root);

        if ($targets === []) {
            return [
                'ok' => false,
                'message' => __('ui.admin_security_npm_no_packages'),
                'output' => '',
                'rebuildCommand' => null,
            ];
        }

        $prodSpecs = [];
        $devSpecs = [];
        foreach ($targets as $target) {
            $spec = $target['name'].'@'.$target['target'];
            if ($target['isDev']) {
                $devSpecs[] = $spec;
            } else {
                $prodSpecs[] = $spec;
            }
        }

        $commands = [];
        if ($prodSpecs !== []) {
            $commands[] = array_merge(
                ['npm', 'install'],
                $prodSpecs,
                ['--save-exact', '--package-lock-only', '--no-audit', '--no-fund'],
            );
        }
        if ($devSpecs !== []) {
            $commands[] = array_merge(
                ['npm', 'install', '--save-dev'],
                $devSpecs,
                ['--save-exact', '--package-lock-only', '--no-audit', '--no-fund'],
            );
        }

        $outputChunks = [];
        foreach ($commands as $command) {
            try {
                $result = Process::path($root)
                    ->timeout(180)
                    ->run($command);
            } catch (Throwable $exception) {
                $outputChunks[] = $exception->getMessage();

                return [
                    'ok' => false,
                    'message' => __('ui.admin_security_npm_update_failed'),
                    'output' => trim(implode("\n\n", array_filter($outputChunks))),
                    'rebuildCommand' => null,
                ];
            }

            $outputChunks[] = trim($result->output()."\n".$result->errorOutput());
            if (! $result->successful()) {
                return [
                    'ok' => false,
                    'message' => __('ui.admin_security_npm_update_failed'),
                    'output' => trim(implode("\n\n", array_filter($outputChunks))),
                    'rebuildCommand' => null,
                ];
            }
        }

        $upgraded = array_map(
            static fn (array $t): array => ['name' => $t['name'], 'from' => $t['current'], 'to' => $t['target']],
            $targets,
        );

        if (! app()->environment('testing') || $rootPath !== null) {
            $syncResult = app(StackDocsVersionSyncService::class)->sync(
                upgradedPackages: $upgraded,
                appendChangelog: true,
                reason: 'Safe npm Update',
                rootPath: $root,
            );
            if ($syncResult['updatedFiles'] !== []) {
                $outputChunks[] = '[Docs Sync] Updated: '.implode(', ', $syncResult['updatedFiles']);
            }
        }

        return [
            'ok' => true,
            'message' => __('ui.admin_security_npm_update_success', ['count' => count($targets)]),
            'output' => trim(implode("\n\n", array_filter($outputChunks))),
            'rebuildCommand' => 'npm ci && npm run build',
        ];
    }

    /**
     * Local-dev-only safe Dockerfile runtime updater: updates verified Docker Hub tags
     * inside Dockerfile (and .nvmrc) and synchronizes docs + CHANGELOG.
     *
     * @return array{ok: bool, message: string, output: string, rebuildCommand: ?string}
     */
    public function applySafeRuntimeUpdate(?User $actor, ?string $rootPath = null): array
    {
        if (! $actor instanceof User || ! $actor->is_active || ! $actor->is_super_admin) {
            return [
                'ok' => false,
                'message' => __('ui.admin_security_super_admin_only'),
                'output' => '',
                'rebuildCommand' => null,
            ];
        }

        if (! $this->canApplyRuntimeUpdates($rootPath)) {
            return [
                'ok' => false,
                'message' => __('ui.admin_security_live_update_blocked_env'),
                'output' => '',
                'rebuildCommand' => null,
            ];
        }

        $root = $this->resolveRoot($rootPath);
        $scan = $this->scanDockerRuntime($root);
        $updatable = array_values(array_filter(
            $scan['items'],
            static fn (array $item): bool => $item['hasUpdate'] && $item['isSafe'],
        ));

        if ($updatable === []) {
            return [
                'ok' => false,
                'message' => __('ui.admin_security_runtime_no_updates'),
                'output' => '',
                'rebuildCommand' => null,
            ];
        }

        $dockerfilePath = $root.'/Dockerfile';
        $dockerfile = (string) file_get_contents($dockerfilePath);
        $upgraded = [];
        $logLines = [];

        foreach ($updatable as $item) {
            if ($item['component'] === 'frankenphp') {
                $replaced = str_replace(
                    'dunglas/frankenphp:'.$item['currentTag'],
                    'dunglas/frankenphp:'.$item['latestTag'],
                    $dockerfile,
                );
                if ($replaced !== $dockerfile) {
                    $dockerfile = $replaced;
                    $upgraded[] = ['name' => 'dunglas/frankenphp', 'from' => $item['currentTag'], 'to' => $item['latestTag']];
                    $logLines[] = 'Dockerfile: dunglas/frankenphp:'.$item['currentTag'].' -> '.$item['latestTag'];
                }
            } elseif ($item['component'] === 'node') {
                $replaced = str_replace(
                    'node:'.$item['currentTag'],
                    'node:'.$item['latestTag'],
                    $dockerfile,
                );
                if ($replaced !== $dockerfile) {
                    $dockerfile = $replaced;
                    $upgraded[] = ['name' => 'node', 'from' => $item['currentVersion'], 'to' => $item['latestVersion']];
                    $logLines[] = 'Dockerfile: node:'.$item['currentTag'].' -> '.$item['latestTag'];

                    $nvmrcPath = $root.'/.nvmrc';
                    if (is_file($nvmrcPath) && is_writable($nvmrcPath)) {
                        file_put_contents($nvmrcPath, $item['latestVersion']."\n");
                        $logLines[] = '.nvmrc: '.$item['currentVersion'].' -> '.$item['latestVersion'];
                    }
                }
            } elseif ($item['component'] === 'composer') {
                $replaced = str_replace(
                    'composer:'.$item['currentTag'],
                    'composer:'.$item['latestTag'],
                    $dockerfile,
                );
                if ($replaced !== $dockerfile) {
                    $dockerfile = $replaced;
                    $upgraded[] = ['name' => 'composer', 'from' => $item['currentVersion'], 'to' => $item['latestVersion']];
                    $logLines[] = 'Dockerfile: composer:'.$item['currentTag'].' -> '.$item['latestTag'];
                }
            }
        }

        if ($upgraded === []) {
            return [
                'ok' => false,
                'message' => __('ui.admin_security_runtime_no_updates'),
                'output' => '',
                'rebuildCommand' => null,
            ];
        }

        file_put_contents($dockerfilePath, $dockerfile);

        if (! app()->environment('testing') || $rootPath !== null) {
            $syncResult = app(StackDocsVersionSyncService::class)->sync(
                upgradedPackages: $upgraded,
                appendChangelog: true,
                reason: 'Docker Runtime Update',
                rootPath: $root,
            );
            if ($syncResult['updatedFiles'] !== []) {
                $logLines[] = '[Docs Sync] Updated: '.implode(', ', $syncResult['updatedFiles']);
            }
        }

        return [
            'ok' => true,
            'message' => __('ui.admin_security_runtime_update_success', ['count' => count($upgraded)]),
            'output' => implode("\n", $logLines),
            'rebuildCommand' => 'docker compose up -d --build',
        ];
    }

    /**
     * @return array{dependencies: array<string, string>, devDependencies: array<string, string>}
     */
    private function npmDirectSections(string $root): array
    {
        $result = [
            'dependencies' => [],
            'devDependencies' => [],
        ];

        $path = $root.'/package.json';
        if (! is_file($path)) {
            return $result;
        }

        $decoded = json_decode((string) file_get_contents($path), true);
        if (! is_array($decoded)) {
            return $result;
        }

        foreach (['dependencies', 'devDependencies'] as $section) {
            if (! is_array($decoded[$section] ?? null)) {
                continue;
            }

            foreach ($decoded[$section] as $pkg => $ver) {
                if (is_string($pkg) && is_string($ver) && preg_match(self::NPM_PACKAGE_PATTERN, $pkg) === 1) {
                    $result[$section][$pkg] = trim($ver);
                }
            }
        }

        return $result;
    }

    /**
     * @return array<string, string>
     */
    private function npmLockVersions(string $root): array
    {
        $path = $root.'/package-lock.json';
        if (! is_file($path)) {
            return [];
        }

        $decoded = json_decode((string) file_get_contents($path), true);
        if (! is_array($decoded) || ! is_array($decoded['packages'] ?? null)) {
            return [];
        }

        $versions = [];
        foreach ($decoded['packages'] as $pkgPath => $meta) {
            if (! is_string($pkgPath) || ! is_array($meta) || ! str_starts_with($pkgPath, 'node_modules/')) {
                continue;
            }

            $ver = is_string($meta['version'] ?? null) ? $this->cleanSemver($meta['version']) : '';
            if ($ver === '' || preg_match(self::SEMVER_PATTERN, $ver) !== 1) {
                continue;
            }

            $segments = explode('node_modules/', $pkgPath);
            $name = end($segments);
            if ($name !== '' && preg_match(self::NPM_PACKAGE_PATTERN, $name) === 1 && ! isset($versions[$name])) {
                $versions[$name] = $ver;
            }
        }

        return $versions;
    }

    /**
     * @param  array<string, string>  $packageVersions
     * @return list<array{package: string, advisoryId: string, cve: ?string, severity: ?string, title: string, affectedVersions: string, url: ?string, reportedAt: ?string, source: string}>
     */
    private function fetchNpmAdvisories(array $packageVersions): array
    {
        if ($packageVersions === []) {
            return [];
        }

        $payload = [];
        $count = 0;
        foreach ($packageVersions as $name => $version) {
            if ($count >= 400) {
                break;
            }
            if (preg_match(self::SEMVER_PATTERN, $version) === 1) {
                $payload[$name] = [$version];
                $count++;
            }
        }

        if ($payload === []) {
            return [];
        }

        try {
            $response = Http::acceptJson()
                ->connectTimeout(4)
                ->timeout(10)
                ->post('https://registry.npmjs.org/-/npm/v1/security/advisories/bulk', $payload);

            if (! $response->successful()) {
                return [];
            }

            $decoded = $response->json();
            if (! is_array($decoded)) {
                return [];
            }

            $items = [];
            foreach ($decoded as $pkgName => $entries) {
                if (! is_string($pkgName) || ! is_array($entries)) {
                    continue;
                }

                foreach ($entries as $entry) {
                    if (! is_array($entry)) {
                        continue;
                    }

                    $rawSev = is_string($entry['severity'] ?? null) ? strtolower(trim($entry['severity'])) : null;
                    $severity = match ($rawSev) {
                        'critical' => 'critical',
                        'high' => 'high',
                        'moderate', 'medium' => 'medium',
                        'low' => 'low',
                        default => null,
                    };

                    $url = is_string($entry['url'] ?? null) && str_starts_with($entry['url'], 'https://')
                        ? trim($entry['url'])
                        : null;

                    $items[] = [
                        'package' => $pkgName,
                        'advisoryId' => 'NPM-'.(string) ($entry['id'] ?? 'unknown'),
                        'cve' => null,
                        'severity' => $severity,
                        'title' => (string) ($entry['title'] ?? 'npm advisory'),
                        'affectedVersions' => (string) ($entry['vulnerable_versions'] ?? ''),
                        'url' => $url,
                        'reportedAt' => null,
                        'source' => 'npm',
                    ];
                }
            }

            return $items;
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @return array{
     *     frankenphp?: array{tag: string, version: string, phpMinor: string},
     *     node?: array{tag: string, version: string},
     *     composer?: array{tag: string, version: string},
     * }
     */
    private function parseDockerfileRuntimes(string $root): array
    {
        $path = $root.'/Dockerfile';
        if (! is_file($path)) {
            return [];
        }

        $content = (string) file_get_contents($path);
        $pinned = [];

        if (preg_match('/FROM\s+dunglas\/frankenphp:((\d+\.\d+\.\d+)-php(\d+\.\d+)-alpine)\b/', $content, $m) === 1) {
            $pinned['frankenphp'] = [
                'tag' => $m[1],
                'version' => $m[2],
                'phpMinor' => $m[3],
            ];
        }

        if (preg_match('/FROM\s+node:((\d+\.\d+\.\d+)-alpine)\b/', $content, $m) === 1) {
            $pinned['node'] = [
                'tag' => $m[1],
                'version' => $m[2],
            ];
        }

        if (preg_match('/--from=composer:(\d+\.\d+\.\d+)\b/', $content, $m) === 1) {
            $pinned['composer'] = [
                'tag' => $m[1],
                'version' => $m[1],
            ];
        }

        return $pinned;
    }

    /**
     * @return array{checked: bool, tag: string, version: string}
     */
    private function resolveBestDockerTag(mixed $response, string $pattern, string $currentVersion, string $currentTag): array
    {
        if (! $response instanceof Response || ! $response->successful()) {
            return ['checked' => false, 'tag' => $currentTag, 'version' => $currentVersion];
        }

        $payload = $response->json();
        $results = is_array($payload) && is_array($payload['results'] ?? null) ? $payload['results'] : [];

        $bestVersion = $currentVersion;
        $bestTag = $currentTag;

        foreach ($results as $entry) {
            if (! is_array($entry) || ! is_string($entry['name'] ?? null)) {
                continue;
            }

            $tagName = trim($entry['name']);
            if (preg_match($pattern, $tagName, $match) === 1) {
                $ver = $match[1];
                if (version_compare($ver, $bestVersion, '>')) {
                    $bestVersion = $ver;
                    $bestTag = $tagName;
                }
            }
        }

        return ['checked' => true, 'tag' => $bestTag, 'version' => $bestVersion];
    }

    private function isSafeSemverUpgrade(string $current, string $latest): bool
    {
        $c = array_map('intval', explode('.', $current));
        $l = array_map('intval', explode('.', $latest));

        if (count($c) < 3 || count($l) < 3) {
            return false;
        }

        if ($c[0] === 0) {
            return $l[0] === 0 && $l[1] === $c[1];
        }

        return $l[0] === $c[0];
    }

    private function cleanSemver(string $raw): string
    {
        return ltrim(trim($raw), '^~vV ');
    }

    private function resolveRoot(?string $rootPath): string
    {
        return rtrim($rootPath ?? base_path(), '/\\');
    }
}
