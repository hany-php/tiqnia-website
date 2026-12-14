<?php

declare(strict_types=1);

namespace App\Services;

final class StackDocsVersionSyncService
{
    /**
     * Reads installed Composer package versions from composer.lock (stripped of leading "v").
     *
     * @return array<string, string>
     */
    public function installedVersions(?string $rootPath = null): array
    {
        $root = $this->resolveRoot($rootPath);
        $lockPath = $root.'/composer.lock';

        if (! is_file($lockPath)) {
            return [];
        }

        $raw = file_get_contents($lockPath);
        if (! is_string($raw)) {
            return [];
        }

        $decoded = json_decode($raw, true);
        if (! is_array($decoded)) {
            return [];
        }

        $versions = [];
        foreach (['packages', 'packages-dev'] as $section) {
            if (! is_array($decoded[$section] ?? null)) {
                continue;
            }

            foreach ($decoded[$section] as $pkg) {
                if (! is_array($pkg)) {
                    continue;
                }

                $name = is_string($pkg['name'] ?? null) ? trim($pkg['name']) : '';
                $version = is_string($pkg['version'] ?? null) ? ltrim(trim($pkg['version']), 'vV') : '';

                if ($name !== '' && $version !== '' && preg_match('/^\d+\.\d+\.\d+/', $version) === 1) {
                    $versions[$name] = $version;
                }
            }
        }

        ksort($versions);

        return $versions;
    }

    /**
     * Computes exact package version diffs between two installedVersions() snapshots.
     *
     * @param  array<string, string>  $before
     * @param  array<string, string>  $after
     * @param  list<string>|null  $onlyPackages
     * @return list<array{name: string, from: string, to: string}>
     */
    public function diffVersions(array $before, array $after, ?array $onlyPackages = null): array
    {
        $filterSet = $onlyPackages !== null ? array_fill_keys($onlyPackages, true) : null;
        $changes = [];

        foreach ($after as $name => $to) {
            if ($filterSet !== null && ! isset($filterSet[$name])) {
                continue;
            }

            $from = $before[$name] ?? null;
            if ($from !== null && $from !== $to) {
                $changes[] = [
                    'name' => $name,
                    'from' => $from,
                    'to' => $to,
                ];
            }
        }

        return $changes;
    }

    /**
     * Synchronizes pinned Composer package versions across AGENTS.md, README.md,
     * docs/STACK.md, and docs/FILES.md, and optionally prepends a docs/CHANGELOG.md entry.
     *
     * @param  list<array{name: string, from: string, to: string}>  $upgradedPackages
     * @return array{updatedFiles: list<string>}
     */
    public function sync(
        array $upgradedPackages = [],
        bool $appendChangelog = false,
        string $reason = 'Security Center',
        ?string $rootPath = null,
    ): array {
        $root = $this->resolveRoot($rootPath);
        $versions = $this->installedVersions($root);

        if ($versions === []) {
            return ['updatedFiles' => []];
        }

        $updatedFiles = [];

        if ($this->syncStackDoc($root.'/docs/STACK.md', $versions)) {
            $updatedFiles[] = 'docs/STACK.md';
        }

        if ($this->syncAgentsDoc($root.'/AGENTS.md', $versions)) {
            $updatedFiles[] = 'AGENTS.md';
        }

        if ($this->syncReadmeDoc($root.'/README.md', $versions)) {
            $updatedFiles[] = 'README.md';
        }

        if ($this->syncFilesDoc($root.'/docs/FILES.md', $versions)) {
            $updatedFiles[] = 'docs/FILES.md';
        }

        if ($appendChangelog && $upgradedPackages !== []) {
            if ($this->prependChangelogEntry($root.'/docs/CHANGELOG.md', $upgradedPackages, $updatedFiles, $reason)) {
                $updatedFiles[] = 'docs/CHANGELOG.md';
            }
        }

        return ['updatedFiles' => $updatedFiles];
    }

    /**
     * @param  array<string, string>  $versions
     */
    private function syncStackDoc(string $path, array $versions): bool
    {
        if (! is_file($path) || ! is_writable($path)) {
            return false;
        }

        $original = (string) file_get_contents($path);
        $updated = $original;

        foreach ($versions as $package => $version) {
            $escapedPkg = preg_quote($package, '/');

            // Markdown table rows: | `vendor/package` | `1.2.3` |
            $updated = preg_replace(
                '/(\|\s*`'.$escapedPkg.'`\s*\|\s*`)\d+\.\d+\.\d+(?:[-+][A-Za-z0-9.]+)?(`\s*\|)/',
                '${1}'.$version.'${2}',
                $updated,
            ) ?? $updated;

            // Inline parenthetical mentions: `vendor/package` (`1.2.3`)
            $updated = preg_replace(
                '/(`'.$escapedPkg.'`\s*\(`)\d+\.\d+\.\d+(?:[-+][A-Za-z0-9.]+)?(`\))/',
                '${1}'.$version.'${2}',
                $updated,
            ) ?? $updated;

            // Inline space-separated mentions: `vendor/package` `1.2.3`
            $updated = preg_replace(
                '/(`'.$escapedPkg.'`\s+`)\d+\.\d+\.\d+(?:[-+][A-Za-z0-9.]+)?(`)/',
                '${1}'.$version.'${2}',
                $updated,
            ) ?? $updated;
        }

        if (isset($versions['filament/filament'])) {
            $updated = preg_replace(
                '/(Required by Filament `)\d+\.\d+\.\d+(?:[-+][A-Za-z0-9.]+)?(`)/',
                '${1}'.$versions['filament/filament'].'${2}',
                $updated,
            ) ?? $updated;
        }

        return $this->writeIfChanged($path, $original, $updated);
    }

    /**
     * @param  array<string, string>  $versions
     */
    private function syncAgentsDoc(string $path, array $versions): bool
    {
        if (! is_file($path) || ! is_writable($path)) {
            return false;
        }

        $original = (string) file_get_contents($path);
        $updated = $original;

        $labelMap = [
            'Laravel' => 'laravel/framework',
            'Filament' => 'filament/filament',
            'Livewire' => 'livewire/livewire',
            'Pint' => 'laravel/pint',
            'Larastan' => 'larastan/larastan',
            'Pest' => 'pestphp/pest',
        ];

        foreach ($labelMap as $label => $package) {
            if (! isset($versions[$package])) {
                continue;
            }

            $escapedLabel = preg_quote($label, '/');
            $updated = preg_replace(
                '/(\b'.$escapedLabel.' `)\d+\.\d+\.\d+(?:[-+][A-Za-z0-9.]+)?(`)/',
                '${1}'.$versions[$package].'${2}',
                $updated,
            ) ?? $updated;
        }

        return $this->writeIfChanged($path, $original, $updated);
    }

    /**
     * @param  array<string, string>  $versions
     */
    private function syncReadmeDoc(string $path, array $versions): bool
    {
        if (! is_file($path) || ! is_writable($path)) {
            return false;
        }

        $original = (string) file_get_contents($path);
        $updated = $original;

        // `Laravel X.Y.Z`, `Filament X.Y.Z`, `Livewire X.Y.Z`
        $backtickPrefixMap = [
            'Laravel' => 'laravel/framework',
            'Filament' => 'filament/filament',
            'Livewire' => 'livewire/livewire',
        ];

        foreach ($backtickPrefixMap as $label => $package) {
            if (! isset($versions[$package])) {
                continue;
            }

            $escapedLabel = preg_quote($label, '/');
            $updated = preg_replace(
                '/(`'.$escapedLabel.' )\d+\.\d+\.\d+(?:[-+][A-Za-z0-9.]+)?(`)/',
                '${1}'.$versions[$package].'${2}',
                $updated,
            ) ?? $updated;
        }

        // `vendor/package` (`X.Y.Z`)
        foreach ($versions as $package => $version) {
            $escapedPkg = preg_quote($package, '/');
            $updated = preg_replace(
                '/(`'.$escapedPkg.'`\s*\(`)\d+\.\d+\.\d+(?:[-+][A-Za-z0-9.]+)?(`\))/',
                '${1}'.$version.'${2}',
                $updated,
            ) ?? $updated;
        }

        // Quality tooling labels: `Laravel Pint` (`X.Y.Z`), `Larastan` مستوى 6 / level 6 (`X.Y.Z`), `Pest` (`X.Y.Z`)
        if (isset($versions['laravel/pint'])) {
            $updated = preg_replace(
                '/(`Laravel Pint`\s*\(`)\d+\.\d+\.\d+(?:[-+][A-Za-z0-9.]+)?(`\))/',
                '${1}'.$versions['laravel/pint'].'${2}',
                $updated,
            ) ?? $updated;
        }

        if (isset($versions['larastan/larastan'])) {
            $updated = preg_replace(
                '/(`Larastan`[^(`]*\(`)\d+\.\d+\.\d+(?:[-+][A-Za-z0-9.]+)?(`\))/u',
                '${1}'.$versions['larastan/larastan'].'${2}',
                $updated,
            ) ?? $updated;
        }

        if (isset($versions['pestphp/pest'])) {
            $updated = preg_replace(
                '/(`Pest`\s*\(`)\d+\.\d+\.\d+(?:[-+][A-Za-z0-9.]+)?(`\))/',
                '${1}'.$versions['pestphp/pest'].'${2}',
                $updated,
            ) ?? $updated;
        }

        return $this->writeIfChanged($path, $original, $updated);
    }

    /**
     * @param  array<string, string>  $versions
     */
    private function syncFilesDoc(string $path, array $versions): bool
    {
        if (! is_file($path) || ! is_writable($path)) {
            return false;
        }

        $original = (string) file_get_contents($path);
        $updated = $original;

        foreach ($versions as $package => $version) {
            $escapedPkg = preg_quote($package, '/');
            // Backtick pair inside composer.json row: `vendor/package 1.2.3`
            $updated = preg_replace(
                '/(`'.$escapedPkg.' )\d+\.\d+\.\d+(?:[-+][A-Za-z0-9.]+)?(`)/',
                '${1}'.$version.'${2}',
                $updated,
            ) ?? $updated;
        }

        return $this->writeIfChanged($path, $original, $updated);
    }

    /**
     * @param  list<array{name: string, from: string, to: string}>  $upgradedPackages
     * @param  list<string>  $syncedDocs
     */
    private function prependChangelogEntry(
        string $path,
        array $upgradedPackages,
        array $syncedDocs,
        string $reason,
    ): bool {
        if (! is_file($path) || ! is_writable($path)) {
            return false;
        }

        $original = (string) file_get_contents($path);
        $marker = "\n---\n";
        $pos = strpos($original, $marker);

        if ($pos === false) {
            return false;
        }

        $date = date('Y-m-d');
        $pkgList = implode(', ', array_map(
            static fn (array $item): string => sprintf('`%s` (`%s` → `%s`)', $item['name'], $item['from'], $item['to']),
            $upgradedPackages,
        ));

        $docsSentence = $syncedDocs !== []
            ? ' Automatically synchronized pinned versions across '.implode(', ', array_map(static fn (string $doc): string => '`'.$doc.'`', $syncedDocs)).'.'
            : '';

        $entry = "\n## [{$date}] — Automated Composer Package Update ({$reason})\n\n"
            ."### Upgraded & Synced\n"
            ."- **Upgraded** via Admin Security Center: {$pkgList}.{$docsSentence}\n\n---";

        $insertAt = $pos + strlen($marker);
        $updated = substr($original, 0, $insertAt).$entry.substr($original, $insertAt);

        return $this->writeIfChanged($path, $original, $updated);
    }

    private function writeIfChanged(string $path, string $original, string $updated): bool
    {
        if ($updated === $original) {
            return false;
        }

        file_put_contents($path, $updated);

        return true;
    }

    private function resolveRoot(?string $rootPath): string
    {
        return rtrim($rootPath ?? base_path(), '/\\');
    }
}
