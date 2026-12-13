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
    <div class="tiqnia-sec-banner" role="alert">
        <div class="tiqnia-sec-banner-main">
            <span class="tiqnia-sec-banner-icon" aria-hidden="true">
                <span class="material-symbols-outlined">gpp_maybe</span>
            </span>
            <span class="tiqnia-sec-banner-text">
                {{ __('ui.admin_security_banner_alert', ['count' => $advisoryCount]) }}
            </span>
        </div>
        <a href="{{ ManageSecurityCenter::getUrl() }}" class="tiqnia-sec-banner-cta">
            {{ __('ui.admin_security_banner_cta') }}
        </a>
    </div>
@endif
