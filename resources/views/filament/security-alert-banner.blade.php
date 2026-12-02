@php
    use App\Enums\AdminPermission;
    use App\Filament\Pages\ManageSecurityCenter;
    use App\Models\User;
    use App\Services\SecurityAuditService;

    $user = auth()->user();
    $canInspect = $user instanceof User && $user->hasPermission(AdminPermission::SecurityAuditManage);
    $report = $canInspect ? app(SecurityAuditService::class)->latestReport() : null;
    $advisoryCount = is_array($report) ? (int) ($report['advisoryCount'] ?? 0) : 0;
@endphp

@if ($canInspect && $advisoryCount > 0 && ! request()->routeIs('filament.admin.pages.manage-security-center'))
    <div class="mb-4 rounded-xl border border-danger-300 bg-danger-50 px-4 py-3 text-sm text-danger-900 shadow-xs dark:border-danger-500/40 dark:bg-danger-500/10 dark:text-danger-100">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <span class="font-semibold">
                {{ __('ui.admin_security_banner_alert', ['count' => $advisoryCount]) }}
            </span>
            <a
                href="{{ ManageSecurityCenter::getUrl() }}"
                class="inline-flex items-center rounded-lg bg-danger-600 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-danger-500"
            >
                {{ __('ui.admin_security_banner_cta') }}
            </a>
        </div>
    </div>
@endif
