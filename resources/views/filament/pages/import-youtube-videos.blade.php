<x-filament-panels::page>
    <div class="tiqnia-yt-page">
        @php
            $pendingDiscoveries = $this->pendingDiscoveries();
        @endphp

        {{-- Automated Daily Discovery Inbox --}}
        <section class="tiqnia-yt-card">
            <div class="tiqnia-yt-card-head">
                <div class="tiqnia-yt-head-icon" aria-hidden="true">
                    <span class="material-symbols-outlined">notifications_active</span>
                </div>
                <div class="tiqnia-yt-head-copy">
                    <h2 class="tiqnia-yt-card-title">
                        {{ __('ui.admin_video_discovery_heading') }}
                        @if (count($pendingDiscoveries) > 0)
                            <span class="tiqnia-yt-pill-count">{{ count($pendingDiscoveries) }}</span>
                        @endif
                    </h2>
                    <p class="tiqnia-yt-card-desc">
                        {{ __('ui.admin_video_discovery_hint') }}
                    </p>
                </div>
            </div>

            <div class="tiqnia-yt-source-actions">
                <x-filament::button
                    color="info"
                    wire:click="checkAllChannelsNow"
                    wire:loading.attr="disabled"
                    icon="heroicon-o-magnifying-glass-circle"
                >
                    {{ __('ui.admin_video_discovery_check_now') }}
                </x-filament::button>

                @if (count($pendingDiscoveries) > 0)
                    <x-filament::button
                        color="success"
                        wire:click="importAllDiscoveries(true)"
                        wire:loading.attr="disabled"
                        icon="heroicon-o-check-circle"
                    >
                        {{ __('ui.admin_video_discovery_import_all_publish', ['count' => count($pendingDiscoveries)]) }}
                    </x-filament::button>

                    <x-filament::button
                        color="gray"
                        wire:click="dismissAllDiscoveries"
                        wire:loading.attr="disabled"
                        icon="heroicon-o-x-mark"
                    >
                        {{ __('ui.admin_video_discovery_dismiss_all') }}
                    </x-filament::button>
                @endif
            </div>

            @if (count($pendingDiscoveries) > 0)
                <div class="tiqnia-yt-list" style="margin-top: 1rem;">
                    @foreach ($pendingDiscoveries as $disc)
                        <article wire:key="yt-discovery-{{ $disc['id'] }}" class="tiqnia-yt-row">
                            <div class="tiqnia-yt-thumb-wrap">
                                @if ($disc['thumbnailUrl'] !== null)
                                    <img
                                        src="{{ $disc['thumbnailUrl'] }}"
                                        alt="{{ $disc['title'] }}"
                                        width="320"
                                        height="180"
                                        loading="lazy"
                                        decoding="async"
                                        class="tiqnia-yt-thumb"
                                    >
                                @else
                                    <div class="tiqnia-yt-thumb-placeholder" aria-hidden="true">
                                        <span class="material-symbols-outlined">videocam</span>
                                    </div>
                                @endif
                                @if ($disc['isShort'])
                                    <span class="tiqnia-yt-thumb-short">Short</span>
                                @endif
                                @if ($disc['durationFormatted'] !== null)
                                    <span class="tiqnia-yt-thumb-duration" dir="ltr">{{ $disc['durationFormatted'] }}</span>
                                @endif
                            </div>

                            <div class="tiqnia-yt-meta">
                                <h3 class="tiqnia-yt-video-title">{{ $disc['title'] }}</h3>
                                <div class="tiqnia-yt-row-links">
                                    <span class="tiqnia-yt-stat-chip">{{ $disc['channelTitle'] }}</span>
                                    @if ($disc['publishedAt'] !== null)
                                        <time dir="ltr" class="tiqnia-yt-date">{{ $disc['publishedAt'] }}</time>
                                    @endif
                                    <a
                                        href="https://www.youtube.com/watch?v={{ $disc['videoId'] }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="tiqnia-yt-ext-link"
                                    >
                                        <span>{{ __('ui.admin_video_import_open_youtube') }}</span>
                                        <span aria-hidden="true">↗</span>
                                    </a>
                                </div>
                            </div>

                            <div class="tiqnia-yt-aside">
                                <x-filament::button
                                    size="xs"
                                    color="success"
                                    wire:click="importSingleDiscovery({{ $disc['id'] }}, true)"
                                    wire:loading.attr="disabled"
                                >
                                    {{ __('ui.admin_video_discovery_import_publish') }}
                                </x-filament::button>
                                <x-filament::button
                                    size="xs"
                                    color="warning"
                                    wire:click="importSingleDiscovery({{ $disc['id'] }}, false)"
                                    wire:loading.attr="disabled"
                                >
                                    {{ __('ui.admin_video_discovery_import_draft') }}
                                </x-filament::button>
                                <x-filament::button
                                    size="xs"
                                    color="gray"
                                    wire:click="dismissSingleDiscovery({{ $disc['id'] }})"
                                    wire:loading.attr="disabled"
                                >
                                    {{ __('ui.admin_video_discovery_dismiss') }}
                                </x-filament::button>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- Step 1: Channel Source Picker --}}
        <section class="tiqnia-yt-card">
            <div class="tiqnia-yt-card-head">
                <div class="tiqnia-yt-head-icon" aria-hidden="true">
                    <span class="material-symbols-outlined">smart_display</span>
                </div>
                <div class="tiqnia-yt-head-copy">
                    <h2 class="tiqnia-yt-card-title">
                        {{ __('ui.admin_video_import_source_heading') }}
                    </h2>
                    <p class="tiqnia-yt-card-desc">
                        {{ __('ui.admin_video_import_source_hint') }}
                    </p>
                </div>
            </div>

            <div class="tiqnia-yt-source-grid">
                <div class="tiqnia-yt-field">
                    <label for="yt-channel-select" class="tiqnia-yt-label">
                        {{ __('ui.admin_video_import_select_channel') }}
                    </label>
                    <select
                        id="yt-channel-select"
                        wire:model="selectedChannelId"
                        class="tiqnia-yt-control"
                    >
                        <option value="">{{ __('ui.admin_video_import_select_placeholder') }}</option>
                        @foreach ($this->channelOptions() as $id => $label)
                            <option value="{{ $id }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="tiqnia-yt-field">
                    <label for="yt-channel-url" class="tiqnia-yt-label">
                        {{ __('ui.admin_video_import_or_url') }}
                    </label>
                    <input
                        id="yt-channel-url"
                        type="text"
                        inputmode="url"
                        dir="ltr"
                        wire:model="channelUrlInput"
                        wire:keydown.enter.prevent="loadChannelVideos(false)"
                        placeholder="https://www.youtube.com/@TiqniaTech"
                        class="tiqnia-yt-control tiqnia-yt-url-input"
                    >
                </div>
            </div>

            <div class="tiqnia-yt-source-actions">
                <x-filament::button
                    wire:click="loadChannelVideos(false)"
                    wire:loading.attr="disabled"
                    icon="heroicon-o-cloud-arrow-down"
                >
                    {{ __('ui.admin_video_import_load_btn') }}
                </x-filament::button>

                @if ($loadedChannelId !== null)
                    <x-filament::button
                        color="gray"
                        wire:click="loadChannelVideos(true)"
                        wire:loading.attr="disabled"
                        icon="heroicon-o-arrow-path"
                    >
                        {{ __('ui.admin_video_import_refresh_btn') }}
                    </x-filament::button>
                @endif

                <span
                    wire:loading
                    wire:target="loadChannelVideos"
                    class="tiqnia-yt-loading-hint"
                    role="status"
                >
                    {{ __('ui.admin_video_import_loading') }}
                </span>
            </div>
        </section>

        {{-- Step 2: Loaded Channel Catalog & Selection Workspace --}}
        @if ($loadedChannelId !== null)
            @php
                $filtered = $this->filteredVideos();
                $counts = $this->filterCounts();
                $selectedCount = count($selectedVideoIds);
                $selectedMap = array_fill_keys($selectedVideoIds, true);
            @endphp

            <section class="tiqnia-yt-workspace">
                {{-- Workspace Header --}}
                <div class="tiqnia-yt-header">
                    <div class="tiqnia-yt-header-info">
                        <div class="tiqnia-yt-channel-row">
                            <h2 class="tiqnia-yt-channel-title">
                                {{ $loadedChannelTitle }}
                            </h2>
                            <span class="tiqnia-yt-source-badge {{ $fetchSource === 'api' ? 'is-api' : 'is-rss' }}">
                                {{ $fetchSource === 'api' ? 'YouTube API v3' : 'RSS Fallback' }}
                            </span>
                        </div>

                        <p class="tiqnia-yt-source-meta">
                            @if ($fetchSource === 'api')
                                {{ __('ui.admin_video_import_source_api', ['count' => $counts['all']]) }}
                            @else
                                {{ __('ui.admin_video_import_source_rss', ['count' => $counts['all']]) }}
                            @endif
                        </p>

                        @if ($isTruncated && $fetchSource === 'api')
                            <p class="tiqnia-yt-truncated-note">
                                {{ __('ui.admin_video_import_truncated') }}
                            </p>
                        @endif

                        <div class="tiqnia-yt-stats">
                            <span class="tiqnia-yt-stat-chip">
                                {{ __('ui.admin_video_import_stat_total', ['count' => $counts['all']]) }}
                            </span>
                            <span class="tiqnia-yt-stat-chip is-available">
                                {{ __('ui.admin_video_import_stat_available', ['count' => $counts['available']]) }}
                            </span>
                            <span class="tiqnia-yt-stat-chip is-existing">
                                {{ __('ui.admin_video_import_stat_existing', ['count' => $counts['existing']]) }}
                            </span>
                            <span class="tiqnia-yt-stat-chip is-selected">
                                {{ __('ui.admin_video_import_stat_selected', ['count' => $selectedCount]) }}
                            </span>
                        </div>
                    </div>

                    <div class="tiqnia-yt-header-actions">
                        <label class="tiqnia-yt-publish-toggle">
                            <input
                                type="checkbox"
                                wire:model="publishImmediately"
                                class="tiqnia-yt-checkbox"
                            >
                            <span>{{ __('ui.admin_video_import_publish_now') }}</span>
                        </label>

                        <x-filament::button
                            wire:click="importSelected"
                            wire:loading.attr="disabled"
                            :disabled="$selectedCount === 0"
                            color="success"
                            icon="heroicon-o-plus-circle"
                        >
                            {{ __('ui.admin_video_import_submit', ['count' => $selectedCount]) }}
                        </x-filament::button>
                    </div>
                </div>

                {{-- Filter Pills, Search & Bulk Actions --}}
                <div class="tiqnia-yt-toolbar">
                    <div class="tiqnia-yt-pills" role="group" aria-label="{{ __('ui.admin_video_import_filter_all') }}">
                        @foreach ([
                            'all' => ['label' => __('ui.admin_video_import_filter_all'), 'count' => $counts['all']],
                            'available' => ['label' => __('ui.admin_video_import_filter_available'), 'count' => $counts['available']],
                            'regular' => ['label' => __('ui.admin_video_import_filter_regular'), 'count' => $counts['regular']],
                            'shorts' => ['label' => __('ui.admin_video_import_filter_shorts'), 'count' => $counts['shorts']],
                        ] as $mode => $pill)
                            <button
                                type="button"
                                wire:click="$set('filterMode', '{{ $mode }}')"
                                aria-pressed="{{ $filterMode === $mode ? 'true' : 'false' }}"
                                class="tiqnia-yt-pill {{ $filterMode === $mode ? 'is-active' : '' }}"
                            >
                                <span>{{ $pill['label'] }}</span>
                                <span class="tiqnia-yt-pill-count">{{ $pill['count'] }}</span>
                            </button>
                        @endforeach
                    </div>

                    <div class="tiqnia-yt-tools">
                        <div class="tiqnia-yt-search-wrap">
                            <input
                                type="search"
                                wire:model.live.debounce.250ms="search"
                                placeholder="{{ __('ui.admin_video_import_search') }}"
                                aria-label="{{ __('ui.admin_video_import_search') }}"
                                class="tiqnia-yt-search"
                            >
                        </div>

                        <div class="tiqnia-yt-bulk-actions">
                            <button
                                type="button"
                                wire:click="selectAllAvailable"
                                class="tiqnia-yt-tool-btn is-primary"
                            >
                                {{ __('ui.admin_video_import_select_available') }}
                            </button>
                            <button
                                type="button"
                                wire:click="clearSelection"
                                @disabled($selectedCount === 0)
                                class="tiqnia-yt-tool-btn"
                            >
                                {{ __('ui.admin_video_import_clear_selection') }}
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Video Rows --}}
                @if ($filtered === [])
                    <div class="tiqnia-yt-no-matches">
                        <p>{{ __('ui.admin_video_import_no_matches') }}</p>
                    </div>
                @else
                    <div class="tiqnia-yt-list">
                        @foreach ($filtered as $row)
                            @php
                                $alreadyExists = $row['existingEditUrl'] !== null;
                                $isSelected = ! $alreadyExists && isset($selectedMap[$row['videoId']]);
                                $checkboxId = 'yt-video-check-'.$row['videoId'];
                            @endphp
                            <article
                                wire:key="yt-import-{{ $row['videoId'] }}"
                                class="tiqnia-yt-row {{ $alreadyExists ? 'is-existing' : '' }} {{ $isSelected ? 'is-selected' : '' }}"
                            >
                                <div class="tiqnia-yt-check-cell">
                                    <label for="{{ $checkboxId }}" class="tiqnia-yt-check-hit">
                                        <input
                                            id="{{ $checkboxId }}"
                                            type="checkbox"
                                            value="{{ $row['videoId'] }}"
                                            wire:model.live="selectedVideoIds"
                                            @disabled($alreadyExists)
                                            aria-label="{{ $row['title'] }}"
                                            class="tiqnia-yt-checkbox"
                                        >
                                    </label>
                                </div>

                                <div class="tiqnia-yt-thumb-wrap">
                                    @if ($row['thumbnailUrl'] !== null)
                                        <img
                                            src="{{ $row['thumbnailUrl'] }}"
                                            alt="{{ $row['title'] }}"
                                            width="320"
                                            height="180"
                                            loading="lazy"
                                            decoding="async"
                                            class="tiqnia-yt-thumb"
                                        >
                                    @else
                                        <div class="tiqnia-yt-thumb-placeholder" aria-hidden="true">
                                            <span class="material-symbols-outlined">videocam</span>
                                        </div>
                                    @endif

                                    @if ($row['isShort'])
                                        <span class="tiqnia-yt-thumb-short">Short</span>
                                    @endif

                                    @if ($row['durationFormatted'] !== null)
                                        <span class="tiqnia-yt-thumb-duration" dir="ltr">
                                            {{ $row['durationFormatted'] }}
                                        </span>
                                    @endif
                                </div>

                                <div class="tiqnia-yt-meta">
                                    <div class="tiqnia-yt-title-row">
                                        @if ($alreadyExists)
                                            <h3 class="tiqnia-yt-video-title">{{ $row['title'] }}</h3>
                                        @else
                                            <label for="{{ $checkboxId }}" class="tiqnia-yt-video-title is-clickable">
                                                {{ $row['title'] }}
                                            </label>
                                        @endif
                                    </div>

                                    @if ($row['description'] !== '')
                                        <p class="tiqnia-yt-video-desc">
                                            {{ \Illuminate\Support\Str::limit($row['description'], 180) }}
                                        </p>
                                    @endif

                                    <div class="tiqnia-yt-row-links">
                                        <a
                                            href="https://www.youtube.com/watch?v={{ $row['videoId'] }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="tiqnia-yt-ext-link"
                                        >
                                            <span>{{ __('ui.admin_video_import_open_youtube') }}</span>
                                            <span aria-hidden="true">↗</span>
                                        </a>

                                        @if ($alreadyExists)
                                            <span class="tiqnia-yt-duplicate-note">
                                                {{ __('ui.admin_video_import_already_in', ['channel' => $row['existingChannelName']]) }}
                                            </span>
                                            <a
                                                href="{{ $row['existingEditUrl'] }}"
                                                class="tiqnia-yt-edit-link"
                                            >
                                                {{ __('ui.admin_video_duplicate_edit_link') }}
                                            </a>
                                        @endif
                                    </div>
                                </div>

                                <div class="tiqnia-yt-aside">
                                    @if ($alreadyExists)
                                        <span class="tiqnia-yt-status-badge is-added">
                                            {{ __('ui.admin_video_import_status_added') }}
                                        </span>
                                    @elseif ($isSelected)
                                        <span class="tiqnia-yt-status-badge is-selected">
                                            {{ __('ui.admin_video_import_status_selected') }}
                                        </span>
                                    @else
                                        <span class="tiqnia-yt-status-badge is-ready">
                                            {{ __('ui.admin_video_import_status_ready') }}
                                        </span>
                                    @endif

                                    @if ($row['publishedAt'] !== null)
                                        <time
                                            datetime="{{ $row['publishedAt'] }}"
                                            dir="ltr"
                                            class="tiqnia-yt-date"
                                        >
                                            {{ \Carbon\CarbonImmutable::parse($row['publishedAt'])->format('Y-m-d') }}
                                        </time>
                                    @endif
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif

                {{-- Sticky Footer Action Bar --}}
                <div class="tiqnia-yt-footer">
                    <div class="tiqnia-yt-footer-summary">
                        <span>{{ __('ui.admin_video_import_stat_selected', ['count' => $selectedCount]) }}</span>
                        <span aria-hidden="true">·</span>
                        <span>{{ __('ui.admin_video_import_stat_available', ['count' => $counts['available']]) }}</span>
                    </div>

                    <div class="tiqnia-yt-footer-actions">
                        <x-filament::button
                            size="sm"
                            color="gray"
                            wire:click="clearSelection"
                            :disabled="$selectedCount === 0"
                        >
                            {{ __('ui.admin_video_import_clear_selection') }}
                        </x-filament::button>

                        <x-filament::button
                            wire:click="importSelected"
                            wire:loading.attr="disabled"
                            :disabled="$selectedCount === 0"
                            color="success"
                            icon="heroicon-o-plus-circle"
                        >
                            {{ __('ui.admin_video_import_submit', ['count' => $selectedCount]) }}
                        </x-filament::button>
                    </div>
                </div>
            </section>
        @else
            <section class="tiqnia-yt-empty">
                <div class="tiqnia-yt-empty-icon" aria-hidden="true">
                    <span class="material-symbols-outlined">video_library</span>
                </div>
                <p class="tiqnia-yt-empty-text">
                    {{ __('ui.admin_video_import_empty') }}
                </p>
            </section>
        @endif
    </div>
</x-filament-panels::page>
