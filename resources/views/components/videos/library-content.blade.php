@props(['data', 'inverted' => false, 'isWidget' => false, 'span' => '12'])
@php
    $displayMode = (string) ($data['display_mode'] ?? 'latest_featured');
    $layoutStyle = (string) ($data['layout_style'] ?? 'grid');
    $cols = (int) ($data['columns'] ?? 3);
    if ($isWidget && (int) $span <= 6 && $cols > 2) {
        $cols = 2;
    }
    $gridColsClass = match ($cols) {
        2 => 'grid-cols-1 md:grid-cols-2',
        4 => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-4',
        default => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3',
    };
    $videos = is_array($data['videos'] ?? null) ? $data['videos'] : [];
    $channels = is_array($data['channels'] ?? null) ? $data['channels'] : [];
    $playlists = is_array($data['playlists'] ?? null) ? $data['playlists'] : [];
    $activeChannel = is_array($data['active_channel'] ?? null) ? $data['active_channel'] : null;
    $activePlaylist = is_array($data['active_playlist'] ?? null) ? $data['active_playlist'] : null;
    $playInline = (bool) ($data['play_inline'] ?? false);
    $showDescription = (bool) ($data['show_description'] ?? true);
    $showDate = (bool) ($data['show_date'] ?? true);
    $showSubscribers = (bool) ($data['show_subscribers'] ?? false);
@endphp

@if ($activeChannel !== null && $displayMode === 'single_channel')
    <div @class([
        'mb-8 flex flex-col gap-4 rounded-[var(--radius-card)] border p-4 sm:flex-row sm:items-center sm:justify-between',
        'border-white/20 bg-white/10 text-white' => $inverted,
        'border-[var(--color-border)] bg-[var(--color-surface-card)] text-[var(--color-text)]' => ! $inverted,
    ])>
        <div class="flex items-center gap-3.5">
            @if (! empty($activeChannel['avatarUrl']))
                <img
                    src="{{ $activeChannel['avatarUrl'] }}"
                    alt="{{ $activeChannel['title'] }}"
                    width="52"
                    height="52"
                    loading="lazy"
                    decoding="async"
                    class="h-13 w-13 shrink-0 rounded-full object-cover border border-[var(--color-border)]"
                >
            @endif
            <div>
                <h3 class="text-base font-bold">{{ $activeChannel['title'] }}</h3>
                @if (! empty($activeChannel['handle']))
                    <p dir="ltr" class="text-xs opacity-75">{{ $activeChannel['handle'] }}</p>
                @endif
            </div>
        </div>
        <a
            href="{{ $activeChannel['youtubeUrl'] }}"
            target="_blank"
            rel="noopener noreferrer"
            @class([
                'inline-flex min-h-[40px] items-center gap-1.5 rounded-xl px-4 py-2 text-xs font-semibold transition-colors',
                'bg-white text-[var(--color-primary)] hover:bg-slate-100' => $inverted,
                'bg-[var(--color-primary)] text-white hover:bg-[var(--color-primary-hover)]' => ! $inverted,
            ])
        >
            <span>{{ __('ui.videos_subscribe_channel') }}</span>
            <x-ui.material-icon name="open_in_new" class="h-3.5 w-3.5" />
        </a>
    </div>
@endif

@if ($activePlaylist !== null && $displayMode === 'single_playlist')
    <div @class([
        'mb-8 flex flex-col gap-4 rounded-[var(--radius-card)] border p-4 sm:flex-row sm:items-center sm:justify-between',
        'border-white/20 bg-white/10 text-white' => $inverted,
        'border-[var(--color-border)] bg-[var(--color-surface-card)] text-[var(--color-text)]' => ! $inverted,
    ])>
        <div class="flex items-center gap-3.5 min-w-0">
            <span @class([
                'inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-xl',
                'bg-white/15 text-white' => $inverted,
                'bg-[var(--color-primary)]/10 text-[var(--color-primary)]' => ! $inverted,
            ])>
                <x-ui.material-icon name="playlist_play" class="h-6 w-6" />
            </span>
            <div class="min-w-0">
                <h3 class="text-base font-bold truncate">{{ $activePlaylist['title'] }}</h3>
                <p class="text-xs opacity-80">
                    {{ __('ui.videos_playlist_count', ['count' => $activePlaylist['videosCount']]) }}
                    @if (! empty($activePlaylist['totalDurationFormatted']))
                        <span aria-hidden="true">·</span>
                        <span dir="ltr">{{ $activePlaylist['totalDurationFormatted'] }}</span>
                    @endif
                </p>
            </div>
        </div>
        <a
            href="{{ $activePlaylist['url'] }}"
            @class([
                'inline-flex min-h-[44px] shrink-0 items-center gap-1.5 rounded-xl px-4 py-2 text-xs font-semibold transition-colors',
                'bg-white text-[var(--color-primary)] hover:bg-slate-100' => $inverted,
                'bg-[var(--color-primary)] text-white hover:bg-[var(--color-primary-hover)]' => ! $inverted,
            ])
        >
            <span>{{ __('ui.videos_open_playlist_btn') }}</span>
            <x-ui.material-icon name="arrow_forward" class="h-4 w-4" />
        </a>
    </div>
@endif

@if ($displayMode === 'selected_playlists')
    @if (count($playlists) > 0)
        <div class="grid {{ $gridColsClass }} gap-6">
            @foreach ($playlists as $playlistItem)
                <x-videos.playlist-card :playlist="$playlistItem" />
            @endforeach
        </div>
    @else
        <div @class([
            'text-center py-10 px-6 rounded-[var(--radius-card)] border',
            'border-white/20 bg-white/5 text-slate-200' => $inverted,
            'border-[var(--color-border)] bg-[var(--color-surface-card)] text-[var(--color-text-muted)]' => ! $inverted,
        ])>
            <p class="text-sm sm:text-base">{{ __('ui.videos_playlists_empty_state') }}</p>
        </div>
    @endif
@elseif ($displayMode === 'selected_channels')
    @if (count($channels) > 0)
        <div class="grid {{ $gridColsClass }} gap-6">
            @foreach ($channels as $channel)
                <x-videos.channel-card :channel="$channel" :show-subscribers="$showSubscribers" />
            @endforeach
        </div>
    @else
        <div @class([
            'text-center py-10 px-6 rounded-[var(--radius-card)] border',
            'border-white/20 bg-white/5 text-slate-200' => $inverted,
            'border-[var(--color-border)] bg-[var(--color-surface-card)] text-[var(--color-text-muted)]' => ! $inverted,
        ])>
            <p class="text-sm sm:text-base">{{ __('ui.videos_empty_state') }}</p>
        </div>
    @endif
@elseif ($displayMode === 'single_video' && count($videos) > 0)
    @php
        $single = $videos[0];
    @endphp
    <div class="max-w-4xl mx-auto space-y-4">
        <x-videos.player :video="$single" />
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h3 @class(['text-xl font-bold', 'text-white' => $inverted, 'text-[var(--color-text)]' => ! $inverted])>
                    <a href="{{ $single['url'] }}" class="hover:underline">{{ $single['title'] }}</a>
                </h3>
                @if ($showDescription && ! empty($single['descriptionExcerpt']))
                    <p @class(['mt-1.5 text-sm leading-relaxed', 'text-slate-200' => $inverted, 'text-[var(--color-text-muted)]' => ! $inverted])>
                        {{ $single['descriptionExcerpt'] }}
                    </p>
                @endif
            </div>
            <a
                href="{{ $single['url'] }}"
                @class([
                    'inline-flex shrink-0 min-h-[40px] items-center gap-1.5 rounded-xl px-4 py-2 text-xs font-semibold transition-colors',
                    'bg-white text-[var(--color-primary)] hover:bg-slate-100' => $inverted,
                    'border border-[var(--color-border)] bg-[var(--color-surface-card)] text-[var(--color-text)] hover:border-[var(--color-primary)]' => ! $inverted,
                ])
            >
                <span>{{ __('ui.learn_more') }}<span class="sr-only">: {{ $single['title'] }}</span></span>
                <x-ui.material-icon name="arrow_forward" class="h-4 w-4" />
            </a>
        </div>
    </div>
@elseif ($layoutStyle === 'featured_list' && count($videos) > 1)
    @php
        $leadVideo = $videos[0];
        $playlistVideos = array_slice($videos, 1);
    @endphp
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div class="lg:col-span-7 space-y-3">
            <x-videos.player :video="$leadVideo" />
            <h3 @class(['text-lg sm:text-xl font-bold', 'text-white' => $inverted, 'text-[var(--color-text)]' => ! $inverted])>
                <a href="{{ $leadVideo['url'] }}" class="hover:underline">{{ $leadVideo['title'] }}</a>
            </h3>
            @if ($showDescription && ! empty($leadVideo['descriptionExcerpt']))
                <p @class(['text-sm leading-relaxed', 'text-slate-200' => $inverted, 'text-[var(--color-text-muted)]' => ! $inverted])>
                    {{ $leadVideo['descriptionExcerpt'] }}
                </p>
            @endif
        </div>

        <div class="lg:col-span-5 space-y-3">
            @foreach ($playlistVideos as $item)
                <a
                    href="{{ $item['url'] }}"
                    @class([
                        'flex items-center gap-3 rounded-xl border p-2.5 transition-colors',
                        'border-white/20 bg-white/10 text-white hover:bg-white/15' => $inverted,
                        'border-[var(--color-border)] bg-[var(--color-surface-card)] text-[var(--color-text)] hover:border-[var(--color-primary)]' => ! $inverted,
                    ])
                >
                    <img
                        src="{{ $item['thumbnailUrl'] }}"
                        alt="{{ $item['title'] }}"
                        width="160"
                        height="90"
                        loading="lazy"
                        decoding="async"
                        class="h-16 w-28 shrink-0 rounded-lg object-cover bg-black"
                    >
                    <div class="min-w-0 space-y-1">
                        <h4 class="line-clamp-2 text-sm font-bold leading-snug">{{ $item['title'] }}</h4>
                        @if ($showDate && ! empty($item['publishedAtHuman']))
                            <span class="block text-xs opacity-75">{{ $item['publishedAtHuman'] }}</span>
                        @endif
                    </div>
                </a>
            @endforeach
        </div>
    </div>
@elseif (count($videos) > 0)
    <div class="grid {{ $gridColsClass }} gap-6">
        @foreach ($videos as $video)
            <x-videos.video-card
                :video="$video"
                :show-description="$showDescription"
                :show-date="$showDate"
                :play-inline="$playInline"
            />
        @endforeach
    </div>
@else
    <div @class([
        'text-center py-10 px-6 rounded-[var(--radius-card)] border',
        'border-white/20 bg-white/5 text-slate-200' => $inverted,
        'border-[var(--color-border)] bg-[var(--color-surface-card)] text-[var(--color-text-muted)]' => ! $inverted,
    ])>
        <p class="text-sm sm:text-base">{{ __('ui.videos_empty_state') }}</p>
    </div>
@endif

@if (! empty($data['show_view_all']) && ! empty($data['videos_url']))
    <div class="mt-8 text-center">
        <a
            href="{{ $data['videos_url'] }}"
            @class([
                'inline-flex items-center justify-center gap-2 min-h-[44px] px-6 py-3 rounded-xl text-sm font-semibold transition-colors',
                'bg-white text-[var(--color-primary)] hover:bg-slate-100' => $inverted,
                'border border-[var(--color-border)] bg-[var(--color-surface-card)] text-[var(--color-text)] hover:border-[var(--color-primary)] hover:text-[var(--color-primary)]' => ! $inverted,
            ])
        >
            <span>{{ $data['view_all_label'] ?? __('ui.videos_view_all_btn') }}</span>
            <x-ui.material-icon name="arrow_forward" class="w-4 h-4 shrink-0" />
        </a>
    </div>
@endif
