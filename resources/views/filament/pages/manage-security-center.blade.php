<x-filament-panels::page>
    @php
        $report = is_array($report) ? $report : [];
        $advisoryCount = (int) ($report['advisoryCount'] ?? 0);
        $advisories = is_array($report['advisories'] ?? null) ? $report['advisories'] : [];
        $outdated = is_array($report['outdatedDirect'] ?? null) ? $report['outdatedDirect'] : [];
        $recommended = is_array($report['recommendedPackages'] ?? null) ? $report['recommendedPackages'] : [];
        $posture = is_array($report['posture'] ?? null) ? $report['posture'] : [];
        $scannedAt = is_string($report['scannedAt'] ?? null) ? $report['scannedAt'] : null;
        $canLive = (bool) ($report['canApplyLiveUpdate'] ?? false);
        $isSuperAdmin = auth()->user()?->is_super_admin ?? false;
    @endphp

    <div class="space-y-6">
        @if ($advisoryCount > 0)
            <div class="rounded-xl border border-danger-300 bg-danger-50 p-5 text-danger-900 shadow-sm dark:border-danger-500/40 dark:bg-danger-500/10 dark:text-danger-100">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div class="space-y-1">
                        <h2 class="text-base font-bold">
                            {{ __('ui.admin_security_update_prompt_title', ['count' => $advisoryCount]) }}
                        </h2>
                        <p class="text-sm opacity-90">
                            {{ __('ui.admin_security_update_prompt_desc') }}
                        </p>
                        @if ($recommended !== [])
                            <p class="text-xs font-mono pt-1" dir="ltr">
                                {{ implode(' · ', array_map(static fn (array $r): string => $r['name'].': '.$r['current'].' → '.$r['target'], $recommended)) }}
                            </p>
                        @endif
                    </div>

                    @if ($this->canApplyUpdate())
                        <x-filament::button color="danger" wire:click="mountAction('applySecurityUpdate')" icon="heroicon-o-arrow-up-circle">
                            {{ __('ui.admin_security_apply_update_btn') }}
                        </x-filament::button>
                    @elseif (! $isSuperAdmin)
                        <span class="rounded-lg bg-danger-100 px-3 py-1.5 text-xs font-semibold dark:bg-danger-500/20">
                            {{ __('ui.admin_security_super_admin_only') }}
                        </span>
                    @elseif (! $canLive && $recommended !== [])
                        <div class="rounded-lg bg-white/80 p-3 text-xs text-gray-900 dark:bg-gray-900 dark:text-gray-100" dir="ltr">
                            <code>composer require {{ implode(' ', array_map(static fn (array $r): string => $r['name'].':'.$r['target'], $recommended)) }} --with-all-dependencies</code>
                        </div>
                    @endif
                </div>
            </div>
        @else
            <div class="rounded-xl border border-success-300 bg-success-50 p-5 text-success-900 shadow-sm dark:border-success-500/40 dark:bg-success-500/10 dark:text-success-100">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="space-y-1">
                        <h2 class="text-base font-bold">{{ __('ui.admin_security_scan_clean') }}</h2>
                        <p class="text-sm opacity-90">{{ __('ui.admin_security_auto_schedule_note') }}</p>
                    </div>
                    @if ($scannedAt !== null)
                        <span class="text-xs font-medium opacity-80">
                            {{ __('ui.admin_security_last_scanned', ['time' => \Carbon\CarbonImmutable::parse($scannedAt)->format('Y-m-d H:i')]) }}
                        </span>
                    @endif
                </div>
            </div>
        @endif

        @if (! empty($report['error']))
            <div class="rounded-xl border border-warning-300 bg-warning-50 p-4 text-sm text-warning-900 dark:border-warning-500/40 dark:bg-warning-500/10 dark:text-warning-100">
                {{ $report['error'] }}
            </div>
        @endif

        @if ($lastUpdateOutput !== '')
            <div class="rounded-xl border border-gray-200 bg-gray-950 p-4 text-xs text-gray-100 dark:border-white/10" dir="ltr">
                <p class="mb-2 font-semibold text-gray-300">{{ __('ui.admin_security_update_log_title') }}</p>
                <pre class="max-h-60 overflow-auto whitespace-pre-wrap">{{ $lastUpdateOutput }}</pre>
            </div>
        @endif

        @if ($advisories !== [])
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-white/10 dark:bg-gray-900">
                <h3 class="mb-4 text-base font-bold text-gray-900 dark:text-white">
                    {{ __('ui.admin_security_advisories_heading') }} ({{ count($advisories) }})
                </h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-start text-sm">
                        <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-white/10 dark:text-gray-400">
                            <tr>
                                <th class="py-2 pe-4 text-start">{{ __('ui.admin_security_col_package') }}</th>
                                <th class="py-2 pe-4 text-start">{{ __('ui.admin_security_col_title') }}</th>
                                <th class="py-2 pe-4 text-start">{{ __('ui.admin_security_col_affected') }}</th>
                                <th class="py-2 text-start">{{ __('ui.admin_security_col_ref') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-white/10">
                            @foreach ($advisories as $adv)
                                <tr>
                                    <td class="py-2.5 pe-4 font-mono text-xs font-semibold text-danger-600 dark:text-danger-400" dir="ltr">
                                        {{ $adv['package'] }}
                                    </td>
                                    <td class="py-2.5 pe-4 text-gray-900 dark:text-white">
                                        {{ $adv['title'] }}
                                    </td>
                                    <td class="py-2.5 pe-4 font-mono text-xs text-gray-600 dark:text-gray-300" dir="ltr">
                                        {{ $adv['affectedVersions'] }}
                                    </td>
                                    <td class="py-2.5 text-xs">
                                        @if (! empty($adv['url']))
                                            <a href="{{ $adv['url'] }}" target="_blank" rel="noopener noreferrer" class="text-primary-600 underline hover:no-underline">
                                                {{ $adv['cve'] ?: $adv['advisoryId'] }}
                                            </a>
                                        @else
                                            <span>{{ $adv['cve'] ?: $adv['advisoryId'] }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-white/10 dark:bg-gray-900">
                <h3 class="mb-4 text-base font-bold text-gray-900 dark:text-white">
                    {{ __('ui.admin_security_posture_heading') }}
                </h3>
                <ul class="divide-y divide-gray-200 dark:divide-white/10">
                    @foreach ($posture as $check)
                        <li class="flex items-center justify-between gap-3 py-2.5 text-sm">
                            <span class="font-medium text-gray-900 dark:text-white">{{ $check['label'] }}</span>
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $check['ok'] ? 'bg-success-100 text-success-800 dark:bg-success-500/20 dark:text-success-300' : 'bg-danger-100 text-danger-800 dark:bg-danger-500/20 dark:text-danger-300' }}">
                                {{ $check['detail'] }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-white/10 dark:bg-gray-900">
                <h3 class="mb-4 text-base font-bold text-gray-900 dark:text-white">
                    {{ __('ui.admin_security_outdated_heading') }} ({{ count($outdated) }})
                </h3>
                @if ($outdated === [])
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        {{ __('ui.admin_security_outdated_none') }}
                    </p>
                @else
                    <ul class="divide-y divide-gray-200 dark:divide-white/10 text-sm">
                        @foreach ($outdated as $pkg)
                            <li class="flex items-center justify-between gap-3 py-2">
                                <span class="font-mono text-xs font-semibold text-gray-900 dark:text-white" dir="ltr">{{ $pkg['name'] }}</span>
                                <span class="font-mono text-xs text-gray-600 dark:text-gray-300" dir="ltr">
                                    {{ $pkg['version'] }} → {{ $pkg['latest'] }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>
</x-filament-panels::page>
