@php
    use App\Enums\AdminPermission;
    use App\Filament\Pages\ImportYoutubeVideos;
    use App\Models\User;
    use App\Services\Youtube\YoutubeDiscoveryService;

    $user = auth()->user();
    $canImport = $user instanceof User && $user->hasPermission(AdminPermission::VideosImport);
    $pendingCount = $canImport ? app(YoutubeDiscoveryService::class)->pendingCount() : 0;
@endphp

@if ($canImport && $pendingCount > 0 && ! request()->routeIs('filament.admin.pages.import-youtube-videos'))
    <div class="tiqnia-sec-banner tiqnia-yt-discovery-banner" role="status">
        <div class="tiqnia-sec-banner-main">
            <span class="tiqnia-sec-banner-icon" aria-hidden="true">
                <span class="material-symbols-outlined">notifications_active</span>
            </span>
            <span class="tiqnia-sec-banner-text">
                {{ __('ui.admin_video_discovery_banner_alert', ['count' => $pendingCount]) }}
            </span>
        </div>
        <a href="{{ ImportYoutubeVideos::getUrl() }}" class="tiqnia-sec-banner-cta">
            {{ __('ui.admin_video_discovery_banner_cta') }}
        </a>
    </div>
@endif
