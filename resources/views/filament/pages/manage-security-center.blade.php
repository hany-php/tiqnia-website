<x-filament-panels::page>
    @php
        $report = is_array($report) ? $report : [];
        $advisoryCount = (int) ($report['advisoryCount'] ?? 0);
        $advisories = is_array($report['advisories'] ?? null) ? $report['advisories'] : [];
        $outdated = is_array($report['outdatedDirect'] ?? null) ? $report['outdatedDirect'] : [];
        $npmOutdated = is_array($report['npmOutdated'] ?? null) ? $report['npmOutdated'] : [];
        $runtimeItems = is_array($report['runtimeItems'] ?? null) ? $report['runtimeItems'] : [];
        $runtimeUpdatableCount = count(array_filter($runtimeItems, static fn (mixed $item): bool => is_array($item) && (bool) ($item['hasUpdate'] ?? false)));
        $totalUpdatableCount = count($outdated) + count($npmOutdated) + $runtimeUpdatableCount;
        $recommended = is_array($report['recommendedPackages'] ?? null) ? $report['recommendedPackages'] : [];
        $transitives = is_array($report['updatableTransitivePackages'] ?? null) ? $report['updatableTransitivePackages'] : [];
        $posture = is_array($report['posture'] ?? null) ? $report['posture'] : [];
        $scannedAt = is_string($report['scannedAt'] ?? null) ? $report['scannedAt'] : null;
        $canLive = (bool) ($report['canApplyLiveUpdate'] ?? false);
        $isSuperAdmin = auth()->user()?->is_super_admin ?? false;
        $manualCommand = $this->manualUpdateCommand();

        $postureTotal = count($posture);
        $posturePassed = count(array_filter($posture, static fn (array $item): bool => (bool) ($item['ok'] ?? false)));
        $scannedAtFormatted = $scannedAt !== null
            ? \Carbon\CarbonImmutable::parse($scannedAt)->format('Y-m-d H:i')
            : null;
    @endphp

    <div class="tiqnia-sec-page">
        {{-- Hero Status Banner --}}
        @if ($advisoryCount > 0)
            <section class="tiqnia-sec-hero is-danger" role="alert">
                <div class="tiqnia-sec-hero-body">
                    <div class="tiqnia-sec-hero-icon is-danger" aria-hidden="true">
                        <span class="material-symbols-outlined">gpp_maybe</span>
                    </div>
                    <div class="tiqnia-sec-hero-copy">
                        <div class="tiqnia-sec-hero-head">
                            <h2 class="tiqnia-sec-hero-title">
                                {{ __('ui.admin_security_update_prompt_title', ['count' => $advisoryCount]) }}
                            </h2>
                            @if ($scannedAtFormatted !== null)
                                <span class="tiqnia-sec-time-pill" dir="ltr">
                                    {{ __('ui.admin_security_last_scanned', ['time' => $scannedAtFormatted]) }}
                                </span>
                            @endif
                        </div>

                        <p class="tiqnia-sec-hero-desc">
                            {{ __('ui.admin_security_update_prompt_desc') }}
                        </p>

                        @if ($recommended !== [] || $transitives !== [])
                            <div class="tiqnia-sec-targets" dir="ltr">
                                @foreach ($recommended as $rec)
                                    <span class="tiqnia-sec-target-pill">
                                        {{ $rec['name'] }}: {{ $rec['current'] }} → {{ $rec['target'] }}
                                    </span>
                                @endforeach
                                @foreach ($transitives as $pkg)
                                    <span class="tiqnia-sec-target-pill">
                                        {{ $pkg }}
                                    </span>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                <div class="tiqnia-sec-hero-actions">
                    @if ($this->canApplyUpdate())
                        <x-filament::button
                            color="danger"
                            wire:click="mountAction('applySecurityUpdate')"
                            wire:loading.attr="disabled"
                            icon="heroicon-o-arrow-up-circle"
                        >
                            {{ __('ui.admin_security_apply_update_btn') }}
                        </x-filament::button>
                    @elseif (! $isSuperAdmin)
                        <span class="tiqnia-sec-lock-note">
                            {{ __('ui.admin_security_super_admin_only') }}
                        </span>
                    @elseif (! $canLive && $manualCommand !== null)
                        <div class="tiqnia-sec-cmd-box">
                            <span class="tiqnia-sec-cmd-label">{{ __('ui.admin_security_manual_cmd_label') }}</span>
                            <code class="tiqnia-sec-cmd-code" dir="ltr">{{ $manualCommand }}</code>
                        </div>
                    @endif
                </div>
            </section>
        @else
            <section class="tiqnia-sec-hero is-clean">
                <div class="tiqnia-sec-hero-body">
                    <div class="tiqnia-sec-hero-icon is-clean" aria-hidden="true">
                        <span class="material-symbols-outlined">verified_user</span>
                    </div>
                    <div class="tiqnia-sec-hero-copy">
                        <div class="tiqnia-sec-hero-head">
                            <h2 class="tiqnia-sec-hero-title">
                                {{ __('ui.admin_security_scan_clean') }}
                            </h2>
                            @if ($scannedAtFormatted !== null)
                                <span class="tiqnia-sec-time-pill" dir="ltr">
                                    {{ __('ui.admin_security_last_scanned', ['time' => $scannedAtFormatted]) }}
                                </span>
                            @endif
                        </div>

                        <p class="tiqnia-sec-hero-desc">
                            {{ __('ui.admin_security_auto_schedule_note') }}
                        </p>
                    </div>
                </div>
            </section>
        @endif

        {{-- Post-Update Rebuild Reminder Banner --}}
        @if (! empty($lastRebuildCommand))
            <section class="tiqnia-sec-rebuild" role="status">
                <div class="tiqnia-sec-rebuild-icon" aria-hidden="true">
                    <span class="material-symbols-outlined">build_circle</span>
                </div>
                <div class="tiqnia-sec-rebuild-body">
                    <h3 class="tiqnia-sec-rebuild-title">{{ __('ui.admin_security_rebuild_required_title') }}</h3>
                    <p class="tiqnia-sec-rebuild-desc">{{ __('ui.admin_security_rebuild_required_desc') }}</p>
                    <code class="tiqnia-sec-rebuild-cmd" dir="ltr">{{ $lastRebuildCommand }}</code>
                </div>
            </section>
        @endif

        {{-- KPI Summary Strip --}}
        <section class="tiqnia-sec-kpis">
            <div class="tiqnia-sec-kpi {{ $advisoryCount > 0 ? 'is-danger' : 'is-success' }}">
                <span class="tiqnia-sec-kpi-label">{{ __('ui.admin_security_kpi_advisories') }}</span>
                <strong class="tiqnia-sec-kpi-value">{{ $advisoryCount }}</strong>
            </div>

            <div class="tiqnia-sec-kpi {{ $posturePassed === $postureTotal ? 'is-success' : 'is-warning' }}">
                <span class="tiqnia-sec-kpi-label">{{ __('ui.admin_security_kpi_posture') }}</span>
                <strong class="tiqnia-sec-kpi-value" dir="ltr">{{ $posturePassed }} / {{ $postureTotal }}</strong>
            </div>

            <div class="tiqnia-sec-kpi is-neutral">
                <span class="tiqnia-sec-kpi-label">{{ __('ui.admin_security_kpi_outdated') }}</span>
                <strong class="tiqnia-sec-kpi-value">{{ $totalUpdatableCount }}</strong>
            </div>

            <div class="tiqnia-sec-kpi is-info">
                <span class="tiqnia-sec-kpi-label">{{ __('ui.admin_security_kpi_update_mode') }}</span>
                <strong class="tiqnia-sec-kpi-mode">
                    {{ $canLive ? __('ui.admin_security_mode_live') : __('ui.admin_security_mode_readonly') }}
                </strong>
            </div>
        </section>

        {{-- Error Alert (if Composer scan had a warning/error) --}}
        @if (! empty($report['error']))
            <section class="tiqnia-sec-warning" role="alert">
                <span class="material-symbols-outlined" aria-hidden="true">warning</span>
                <p class="tiqnia-sec-warning-text">{{ $report['error'] }}</p>
            </section>
        @endif

        {{-- Composer Live Update Output Log --}}
        @if ($lastUpdateOutput !== '')
            <section class="tiqnia-sec-terminal" dir="ltr">
                <div class="tiqnia-sec-terminal-head">
                    <span class="material-symbols-outlined" aria-hidden="true">terminal</span>
                    <span>{{ __('ui.admin_security_update_log_title') }}</span>
                </div>
                <pre class="tiqnia-sec-terminal-pre">{{ $lastUpdateOutput }}</pre>
            </section>
        @endif

        {{-- Detected Advisories Table --}}
        @if ($advisories !== [])
            <section class="tiqnia-sec-card">
                <div class="tiqnia-sec-card-head">
                    <div class="tiqnia-sec-card-title-group">
                        <span class="tiqnia-sec-card-icon is-danger" aria-hidden="true">
                            <span class="material-symbols-outlined">bug_report</span>
                        </span>
                        <h3 class="tiqnia-sec-card-title">
                            {{ __('ui.admin_security_advisories_heading') }}
                        </h3>
                    </div>
                    <span class="tiqnia-sec-count-badge is-danger">{{ count($advisories) }}</span>
                </div>

                <div class="tiqnia-sec-table-wrap">
                    <table class="tiqnia-sec-table">
                        <thead>
                            <tr>
                                <th>{{ __('ui.admin_security_col_package') }}</th>
                                <th>{{ __('ui.admin_security_col_severity') }}</th>
                                <th>{{ __('ui.admin_security_col_title') }}</th>
                                <th>{{ __('ui.admin_security_col_affected') }}</th>
                                <th>{{ __('ui.admin_security_col_ref') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($advisories as $adv)
                                @php
                                    $sev = is_string($adv['severity'] ?? null) ? strtolower($adv['severity']) : null;
                                    $sevLabel = match ($sev) {
                                        'critical' => __('ui.admin_security_severity_critical'),
                                        'high' => __('ui.admin_security_severity_high'),
                                        'medium' => __('ui.admin_security_severity_medium'),
                                        'low' => __('ui.admin_security_severity_low'),
                                        default => '—',
                                    };
                                @endphp
                                <tr>
                                    <td class="tiqnia-sec-pkg" dir="ltr">
                                        {{ $adv['package'] }}
                                        @if (($adv['source'] ?? 'composer') === 'npm')
                                            <span class="tiqnia-sec-source-pill">npm</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="tiqnia-sec-sev-badge {{ $sev !== null ? 'is-'.$sev : 'is-unknown' }}">
                                            {{ $sevLabel }}
                                        </span>
                                    </td>
                                    <td class="tiqnia-sec-adv-title">
                                        {{ $adv['title'] }}
                                    </td>
                                    <td>
                                        <code class="tiqnia-sec-ver-pill" dir="ltr">{{ $adv['affectedVersions'] }}</code>
                                    </td>
                                    <td>
                                        @if (! empty($adv['url']))
                                            <a
                                                href="{{ $adv['url'] }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="tiqnia-sec-ref-link"
                                                dir="ltr"
                                            >
                                                {{ $adv['cve'] ?: $adv['advisoryId'] }}
                                            </a>
                                        @else
                                            <span class="tiqnia-sec-ref-text" dir="ltr">{{ $adv['cve'] ?: $adv['advisoryId'] }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif

        {{-- Two-Column Posture & Direct Updates Grid --}}
        <div class="tiqnia-sec-grid">
            <section class="tiqnia-sec-card">
                <div class="tiqnia-sec-card-head">
                    <div class="tiqnia-sec-card-title-group">
                        <span class="tiqnia-sec-card-icon is-primary" aria-hidden="true">
                            <span class="material-symbols-outlined">shield</span>
                        </span>
                        <h3 class="tiqnia-sec-card-title">
                            {{ __('ui.admin_security_posture_heading') }}
                        </h3>
                    </div>
                    <span class="tiqnia-sec-count-badge {{ $posturePassed === $postureTotal ? 'is-success' : 'is-warning' }}" dir="ltr">
                        {{ $posturePassed }}/{{ $postureTotal }}
                    </span>
                </div>

                <ul class="tiqnia-sec-list">
                    @foreach ($posture as $check)
                        @php
                            $isOk = (bool) ($check['ok'] ?? false);
                        @endphp
                        <li class="tiqnia-sec-list-item">
                            <div class="tiqnia-sec-check-main">
                                <span class="tiqnia-sec-check-icon {{ $isOk ? 'is-ok' : 'is-fail' }}" aria-hidden="true">
                                    <span class="material-symbols-outlined">{{ $isOk ? 'check_circle' : 'error' }}</span>
                                </span>
                                <span class="tiqnia-sec-check-label">{{ $check['label'] }}</span>
                            </div>
                            <span class="tiqnia-sec-status-pill {{ $isOk ? 'is-ok' : 'is-fail' }}">
                                {{ $check['detail'] }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            </section>

            <section class="tiqnia-sec-card">
                <div class="tiqnia-sec-card-head">
                    <div class="tiqnia-sec-card-title-group">
                        <span class="tiqnia-sec-card-icon is-info" aria-hidden="true">
                            <span class="material-symbols-outlined">inventory_2</span>
                        </span>
                        <h3 class="tiqnia-sec-card-title">
                            {{ __('ui.admin_security_outdated_heading') }}
                        </h3>
                    </div>
                    <span class="tiqnia-sec-count-badge is-neutral">{{ count($outdated) }}</span>
                </div>

                @if ($outdated === [])
                    <div class="tiqnia-sec-empty-card">
                        <span class="material-symbols-outlined" aria-hidden="true">task_alt</span>
                        <p>{{ __('ui.admin_security_outdated_none') }}</p>
                    </div>
                @else
                    <ul class="tiqnia-sec-list is-scrollable">
                        @foreach ($outdated as $pkg)
                            @php
                                $isSafe = ($pkg['latestStatus'] ?? 'semver-safe-update') === 'semver-safe-update';
                            @endphp
                            <li class="tiqnia-sec-outdated-item">
                                <div class="tiqnia-sec-outdated-meta">
                                    <span class="tiqnia-sec-outdated-name" dir="ltr">{{ $pkg['name'] }}</span>
                                    @if (! empty($pkg['description']))
                                        <span class="tiqnia-sec-outdated-desc" dir="ltr">{{ $pkg['description'] }}</span>
                                    @endif
                                </div>
                                <div class="tiqnia-sec-outdated-right">
                                    <code class="tiqnia-sec-ver-pill" dir="ltr">{{ $pkg['version'] }} → {{ $pkg['latest'] }}</code>
                                    <span class="tiqnia-sec-semver-badge {{ $isSafe ? 'is-safe' : 'is-major' }}">
                                        {{ $isSafe ? __('ui.admin_security_outdated_safe') : __('ui.admin_security_outdated_major') }}
                                    </span>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>

        {{-- Two-Column Frontend (npm) & Docker Runtime Images Grid --}}
        <div class="tiqnia-sec-grid">
            <section class="tiqnia-sec-card">
                <div class="tiqnia-sec-card-head">
                    <div class="tiqnia-sec-card-title-group">
                        <span class="tiqnia-sec-card-icon is-info" aria-hidden="true">
                            <span class="material-symbols-outlined">deployed_code</span>
                        </span>
                        <h3 class="tiqnia-sec-card-title">
                            {{ __('ui.admin_security_npm_heading') }}
                        </h3>
                    </div>
                    <span class="tiqnia-sec-count-badge {{ count($npmOutdated) > 0 ? 'is-warning' : 'is-success' }}">
                        {{ count($npmOutdated) }}
                    </span>
                </div>

                @if ($npmOutdated === [])
                    <div class="tiqnia-sec-empty-card">
                        <span class="material-symbols-outlined" aria-hidden="true">task_alt</span>
                        <p>{{ __('ui.admin_security_npm_none') }}</p>
                    </div>
                @else
                    <ul class="tiqnia-sec-list is-scrollable">
                        @foreach ($npmOutdated as $pkg)
                            @php
                                $isSafe = ($pkg['latestStatus'] ?? 'semver-safe-update') === 'semver-safe-update';
                            @endphp
                            <li class="tiqnia-sec-outdated-item">
                                <div class="tiqnia-sec-outdated-meta">
                                    <span class="tiqnia-sec-outdated-name" dir="ltr">{{ $pkg['name'] }}</span>
                                    @if (! empty($pkg['description']))
                                        <span class="tiqnia-sec-outdated-desc" dir="ltr">{{ $pkg['description'] }}</span>
                                    @endif
                                </div>
                                <div class="tiqnia-sec-outdated-right">
                                    <code class="tiqnia-sec-ver-pill" dir="ltr">{{ $pkg['version'] }} → {{ $pkg['latest'] }}</code>
                                    <span class="tiqnia-sec-semver-badge {{ $isSafe ? 'is-safe' : 'is-major' }}">
                                        {{ $isSafe ? __('ui.admin_security_outdated_safe') : __('ui.admin_security_outdated_major') }}
                                    </span>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <section class="tiqnia-sec-card">
                <div class="tiqnia-sec-card-head">
                    <div class="tiqnia-sec-card-title-group">
                        <span class="tiqnia-sec-card-icon is-primary" aria-hidden="true">
                            <span class="material-symbols-outlined">dns</span>
                        </span>
                        <h3 class="tiqnia-sec-card-title">
                            {{ __('ui.admin_security_runtime_heading') }}
                        </h3>
                    </div>
                    <span class="tiqnia-sec-count-badge {{ $runtimeUpdatableCount > 0 ? 'is-warning' : 'is-success' }}">
                        {{ $runtimeUpdatableCount }}
                    </span>
                </div>

                @if ($runtimeItems === [])
                    <div class="tiqnia-sec-empty-card">
                        <span class="material-symbols-outlined" aria-hidden="true">task_alt</span>
                        <p>{{ __('ui.admin_security_runtime_unavailable') }}</p>
                    </div>
                @else
                    <ul class="tiqnia-sec-list">
                        @foreach ($runtimeItems as $rt)
                            @php
                                $hasUpd = (bool) ($rt['hasUpdate'] ?? false);
                            @endphp
                            <li class="tiqnia-sec-outdated-item">
                                <div class="tiqnia-sec-outdated-meta">
                                    <span class="tiqnia-sec-outdated-name" dir="ltr">{{ $rt['label'] }}</span>
                                    <span class="tiqnia-sec-outdated-desc" dir="ltr">
                                        @if ($hasUpd)
                                            {{ $rt['currentTag'] }} → {{ $rt['latestTag'] }}
                                        @else
                                            {{ $rt['currentTag'] }}
                                        @endif
                                    </span>
                                </div>
                                <div class="tiqnia-sec-outdated-right">
                                    <span class="tiqnia-sec-status-pill {{ $hasUpd ? 'is-fail' : 'is-ok' }}">
                                        {{ $hasUpd ? __('ui.admin_security_runtime_update_available') : __('ui.admin_security_runtime_up_to_date') }}
                                    </span>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>
</x-filament-panels::page>
