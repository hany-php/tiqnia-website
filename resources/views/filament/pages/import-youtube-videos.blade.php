<x-filament-panels::page>
    <div class="space-y-6">
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-white/10 dark:bg-gray-900">
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <label for="yt-channel-select" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-200">
                        {{ __('ui.admin_video_import_select_channel') }}
                    </label>
                    <select
                        id="yt-channel-select"
                        wire:model="selectedChannelId"
                        class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 focus:border-primary-500 focus:outline-none dark:border-white/15 dark:bg-gray-800 dark:text-white"
                    >
                        <option value="">—</option>
                        @foreach ($this->channelOptions() as $id => $label)
                            <option value="{{ $id }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="yt-channel-url" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-200">
                        {{ __('ui.admin_video_import_or_url') }}
                    </label>
                    <input
                        id="yt-channel-url"
                        type="text"
                        wire:model="channelUrlInput"
                        placeholder="https://www.youtube.com/@TiqniaTech"
                        class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 focus:border-primary-500 focus:outline-none dark:border-white/15 dark:bg-gray-800 dark:text-white"
                    >
                </div>
            </div>

            <div class="mt-4 flex flex-wrap items-center gap-3">
                <x-filament::button wire:click="loadChannelVideos(false)" icon="heroicon-o-cloud-arrow-down">
                    {{ __('ui.admin_video_import_load_btn') }}
                </x-filament::button>

                @if ($loadedChannelId !== null)
                    <x-filament::button color="gray" wire:click="loadChannelVideos(true)" icon="heroicon-o-arrow-path">
                        {{ __('ui.admin_video_import_refresh_btn') }}
                    </x-filament::button>
                @endif
            </div>
        </div>

        @if ($loadedChannelId !== null)
            @php
                $filtered = $this->filteredVideos();
                $selectedCount = count($selectedVideoIds);
            @endphp

            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-white/10 dark:bg-gray-900 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-semibold text-gray-900 dark:text-white">
                            {{ $loadedChannelTitle }}
                        </h2>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            @if ($fetchSource === 'api')
                                {{ __('ui.admin_video_import_source_api', ['count' => count($videos)]) }}
                            @else
                                {{ __('ui.admin_video_import_source_rss', ['count' => count($videos)]) }}
                            @endif
                            @if ($isTruncated && $fetchSource === 'api')
                                — {{ __('ui.admin_video_import_truncated') }}
                            @endif
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        <label class="inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-200">
                            <input type="checkbox" wire:model="publishImmediately" class="rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                            <span>{{ __('ui.admin_video_import_publish_now') }}</span>
                        </label>

                        <x-filament::button
                            wire:click="importSelected"
                            :disabled="$selectedCount === 0"
                            color="success"
                            icon="heroicon-o-plus-circle"
                        >
                            {{ __('ui.admin_video_import_submit', ['count' => $selectedCount]) }}
                        </x-filament::button>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-gray-200 pt-4 dark:border-white/10">
                    <div class="flex flex-wrap items-center gap-2">
                        @foreach ([
                            'all' => __('ui.admin_video_import_filter_all'),
                            'available' => __('ui.admin_video_import_filter_available'),
                            'regular' => __('ui.admin_video_import_filter_regular'),
                            'shorts' => __('ui.admin_video_import_filter_shorts'),
                        ] as $mode => $label)
                            <button
                                type="button"
                                wire:click="$set('filterMode', '{{ $mode }}')"
                                class="rounded-lg px-3 py-1.5 text-xs font-medium transition {{ $filterMode === $mode ? 'bg-primary-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-300' }}"
                            >
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <input
                            type="search"
                            wire:model.live.debounce.250ms="search"
                            placeholder="{{ __('ui.admin_video_import_search') }}"
                            class="w-56 rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-sm text-gray-900 focus:border-primary-500 focus:outline-none dark:border-white/15 dark:bg-gray-800 dark:text-white"
                        >
                        <x-filament::button size="sm" color="gray" wire:click="selectAllAvailable">
                            {{ __('ui.admin_video_import_select_available') }}
                        </x-filament::button>
                        <x-filament::button size="sm" color="gray" wire:click="clearSelection">
                            {{ __('ui.admin_video_import_clear_selection') }}
                        </x-filament::button>
                    </div>
                </div>

                @if ($filtered === [])
                    <p class="py-8 text-center text-sm text-gray-500 dark:text-gray-400">
                        {{ __('ui.admin_video_import_no_matches') }}
                    </p>
                @else
                    <div class="divide-y divide-gray-200 dark:divide-white/10">
                        @foreach ($filtered as $row)
                            @php
                                $alreadyExists = $row['existingEditUrl'] !== null;
                            @endphp
                            <div
                                wire:key="yt-import-{{ $row['videoId'] }}"
                                class="flex flex-col gap-3 py-3 sm:flex-row sm:items-center sm:justify-between {{ $alreadyExists ? 'opacity-65' : '' }}"
                            >
                                <div class="flex items-start gap-3">
                                    <div class="pt-1">
                                        <input
                                            type="checkbox"
                                            value="{{ $row['videoId'] }}"
                                            wire:model.live="selectedVideoIds"
                                            @disabled($alreadyExists)
                                            class="h-4 w-4 rounded border-gray-300 text-primary-600 focus:ring-primary-500 disabled:cursor-not-allowed"
                                        >
                                    </div>

                                    @if ($row['thumbnailUrl'] !== null)
                                        <img
                                            src="{{ $row['thumbnailUrl'] }}"
                                            alt="{{ $row['title'] }}"
                                            class="h-16 w-28 shrink-0 rounded-lg object-cover bg-gray-100 dark:bg-gray-800"
                                            loading="lazy"
                                        >
                                    @endif

                                    <div class="min-w-0 space-y-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-medium text-sm text-gray-900 dark:text-white">
                                                {{ $row['title'] }}
                                            </span>
                                            @if ($row['isShort'])
                                                <span class="rounded bg-amber-100 px-1.5 py-0.5 text-[11px] font-medium text-amber-800 dark:bg-amber-500/20 dark:text-amber-300">
                                                    Short
                                                </span>
                                            @endif
                                            @if ($row['durationFormatted'] !== null)
                                                <span class="rounded bg-gray-100 px-1.5 py-0.5 text-[11px] text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                                    {{ $row['durationFormatted'] }}
                                                </span>
                                            @endif
                                        </div>

                                        @if ($row['description'] !== '')
                                            <p class="line-clamp-2 text-xs text-gray-500 dark:text-gray-400">
                                                {{ \Illuminate\Support\Str::limit($row['description'], 160) }}
                                            </p>
                                        @endif

                                        @if ($alreadyExists)
                                            <div class="flex flex-wrap items-center gap-2 text-xs text-danger-600 dark:text-danger-400">
                                                <span class="font-medium">
                                                    {{ __('ui.admin_video_import_already_in', ['channel' => $row['existingChannelName']]) }}
                                                </span>
                                                <a
                                                    href="{{ $row['existingEditUrl'] }}"
                                                    class="underline hover:no-underline"
                                                >
                                                    {{ __('ui.admin_video_duplicate_edit_link') }}
                                                </a>
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                <div class="shrink-0 text-xs text-gray-400">
                                    @if ($row['publishedAt'] !== null)
                                        {{ \Carbon\CarbonImmutable::parse($row['publishedAt'])->format('Y-m-d') }}
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @else
            <div class="rounded-xl border border-dashed border-gray-300 bg-white p-8 text-center text-sm text-gray-500 dark:border-white/15 dark:bg-gray-900 dark:text-gray-400">
                {{ __('ui.admin_video_import_empty') }}
            </div>
        @endif
    </div>
</x-filament-panels::page>
