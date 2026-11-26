@props([
    'idPrefix' => 'desktop',
    'locale' => 'ar',
    'shopBaseUrl',
    'filters',
    'filterService',
    'filterBlocks' => [],
    'categories',
    'brands',
    'quickSpecs',
    'priceBounds',
    'pricePresets',
    'totalPublished',
    'totalMatching' => 0,
    'activeFilterCount',
])

@php
    $blocks = $filterBlocks !== [] ? $filterBlocks : \App\Settings\StoreSettings::defaultFilterBlocks();
@endphp

<form method="GET" action="{{ $shopBaseUrl }}" data-shop-filter-form="{{ $idPrefix }}" class="space-y-4">
    @if ($filters['q'] !== '')
        <input type="hidden" name="q" value="{{ $filters['q'] }}">
    @endif
    @if ($filters['sort'] !== 'default')
        <input type="hidden" name="sort" value="{{ $filters['sort'] }}">
    @endif

    @foreach ($blocks as $block)
        @php
            $type = $block['type'] ?? '';
            $isOpen = (bool) ($block['default_open'] ?? true);
            $customTitle = $locale === 'en'
                ? ($block['title_en'] ?? $block['title_ar'] ?? null)
                : ($block['title_ar'] ?? $block['title_en'] ?? null);
        @endphp

        @if ($type === 'model')
            <details @if ($isOpen) open @endif data-filter-block="model" class="tiqnia-accordion-item rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-4">
                <summary class="tiqnia-accordion-summary text-sm font-bold text-[var(--color-text)]">
                    <span>{{ $customTitle ?: __('ui.store_filter_model') }}</span>
                </summary>
                <div class="mt-3 space-y-3">
                    <div>
                        <label for="{{ $idPrefix }}-model" class="sr-only">{{ $customTitle ?: __('ui.store_filter_model') }}</label>
                        <input
                            type="text"
                            id="{{ $idPrefix }}-model"
                            name="model"
                            value="{{ $filters['model'] }}"
                            placeholder="{{ __('ui.store_filter_model_placeholder') }}"
                            data-shop-debounced-submit
                            autocorrect="off"
                            autocapitalize="none"
                            spellcheck="false"
                            class="w-full min-h-[44px] rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 py-2 text-sm text-[var(--color-text)] placeholder:text-[var(--color-text-muted)]"
                        >
                    </div>

                    @if ($quickSpecs !== [])
                        <div>
                            <p class="mb-2 text-xs font-semibold text-[var(--color-text-muted)]">{{ __('ui.store_filter_quick_specs') }}</p>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach ($quickSpecs as $spec)
                                    @php
                                        $specUrl = $filterService->buildUrl($shopBaseUrl, $filters, [
                                            'model' => $spec['active'] ? '' : $spec['query'],
                                        ]);
                                    @endphp
                                    <a
                                        href="{{ $specUrl }}"
                                        data-shop-live-link
                                        class="inline-flex min-h-[32px] items-center gap-1 rounded-lg border px-2.5 py-1 text-xs font-medium transition-colors {{ $spec['active'] ? 'border-transparent bg-[var(--color-primary)] text-white' : 'border-[var(--color-border)] bg-[var(--color-surface)] text-[var(--color-text)] hover:border-[var(--color-primary)]' }}"
                                    >
                                        <span>{{ $spec['label'] }}</span>
                                        <span class="text-[11px] {{ $spec['active'] ? 'text-white/80' : 'text-[var(--color-text-muted)]' }}">({{ $spec['count'] }})</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </details>
        @elseif ($type === 'brand' && $brands !== [])
            <details @if ($isOpen) open @endif data-filter-block="brand" class="tiqnia-accordion-item rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-4">
                <summary class="tiqnia-accordion-summary text-sm font-bold text-[var(--color-text)]">
                    <span>{{ $customTitle ?: __('ui.store_filter_brand') }}</span>
                </summary>
                <div class="mt-3 space-y-2">
                    <label for="{{ $idPrefix }}-brand" class="sr-only">{{ $customTitle ?: __('ui.store_filter_brand') }}</label>
                    <select
                        id="{{ $idPrefix }}-brand"
                        name="brand"
                        data-shop-auto-submit
                        class="w-full min-h-[44px] rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3 py-2 text-sm text-[var(--color-text)]"
                    >
                        <option value="">{{ __('ui.store_filter_brand_all') }}</option>
                        @foreach ($brands as $brand)
                            <option value="{{ $brand['slug'] }}" @selected($filters['brand'] === $brand['slug'])>
                                {{ $brand['label'] }} ({{ $brand['count'] }})
                            </option>
                        @endforeach
                    </select>

                    <div class="flex flex-wrap gap-1.5 pt-1">
                        @foreach (array_slice($brands, 0, 10) as $brand)
                            @php
                                $isActiveBrand = $filters['brand'] === $brand['slug'];
                                $brandUrl = $filterService->buildUrl($shopBaseUrl, $filters, [
                                    'brand' => $isActiveBrand ? null : $brand['slug'],
                                ]);
                            @endphp
                            <a
                                href="{{ $brandUrl }}"
                                data-shop-live-link
                                class="inline-flex min-h-[32px] items-center gap-1 rounded-full border px-2.5 py-1 text-xs font-medium transition-colors {{ $isActiveBrand ? 'border-transparent bg-[var(--color-primary)] text-white' : 'border-[var(--color-border)] bg-[var(--color-surface)] text-[var(--color-text)] hover:border-[var(--color-primary)]' }}"
                            >
                                <span>{{ $brand['badge'] }}</span>
                                <span class="text-[11px] {{ $isActiveBrand ? 'text-white/80' : 'text-[var(--color-text-muted)]' }}">{{ $brand['count'] }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            </details>
        @elseif ($type === 'category')
            <details @if ($isOpen) open @endif data-filter-block="category" class="tiqnia-accordion-item rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-4">
                <summary class="tiqnia-accordion-summary text-sm font-bold text-[var(--color-text)]">
                    <span>{{ $customTitle ?: __('ui.store_filter_category') }}</span>
                </summary>
                <div class="mt-3">
                    <label for="{{ $idPrefix }}-category" class="sr-only">{{ $customTitle ?: __('ui.store_filter_category') }}</label>
                    <select
                        id="{{ $idPrefix }}-category"
                        name="category"
                        data-shop-auto-submit
                        class="w-full min-h-[44px] rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3 py-2 text-sm text-[var(--color-text)]"
                    >
                        <option value="">{{ __('ui.store_all_categories') }} ({{ $totalPublished }})</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category['slug'] }}" @selected($filters['category'] === $category['slug'])>
                                {{ $category['name'] }} ({{ $category['count'] }})
                            </option>
                        @endforeach
                    </select>
                </div>
            </details>
        @elseif ($type === 'price')
            <details @if ($isOpen) open @endif data-filter-block="price" class="tiqnia-accordion-item rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-4">
                <summary class="tiqnia-accordion-summary text-sm font-bold text-[var(--color-text)]">
                    <span>{{ $customTitle ?: __('ui.store_filter_price') }}</span>
                </summary>
                <div class="mt-3 space-y-3">
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label for="{{ $idPrefix }}-min-price" class="mb-1 block text-xs font-medium text-[var(--color-text-muted)]">
                                {{ __('ui.store_filter_price_min') }}
                            </label>
                            <input
                                type="number"
                                id="{{ $idPrefix }}-min-price"
                                name="min_price"
                                value="{{ $filters['min_price'] ?? '' }}"
                                min="0"
                                max="1000000"
                                step="10"
                                inputmode="numeric"
                                data-shop-debounced-submit
                                placeholder="{{ $priceBounds['min'] }}"
                                class="w-full min-h-[44px] rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3 py-2 text-sm text-[var(--color-text)]"
                            >
                        </div>
                        <div>
                            <label for="{{ $idPrefix }}-max-price" class="mb-1 block text-xs font-medium text-[var(--color-text-muted)]">
                                {{ __('ui.store_filter_price_max') }}
                            </label>
                            <input
                                type="number"
                                id="{{ $idPrefix }}-max-price"
                                name="max_price"
                                value="{{ $filters['max_price'] ?? '' }}"
                                min="0"
                                max="1000000"
                                step="10"
                                inputmode="numeric"
                                data-shop-debounced-submit
                                placeholder="{{ $priceBounds['max'] }}"
                                class="w-full min-h-[44px] rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3 py-2 text-sm text-[var(--color-text)]"
                            >
                        </div>
                    </div>

                    @if ($pricePresets !== [])
                        <div class="flex flex-wrap gap-1.5">
                            @foreach ($pricePresets as $preset)
                                <a
                                    href="{{ $preset['url'] }}"
                                    data-shop-live-link
                                    class="inline-flex min-h-[32px] items-center rounded-lg border px-2.5 py-1 text-xs font-medium transition-colors {{ $preset['active'] ? 'border-transparent bg-[var(--color-primary)] text-white' : 'border-[var(--color-border)] bg-[var(--color-surface)] text-[var(--color-text)] hover:border-[var(--color-primary)]' }}"
                                >
                                    {{ $preset['label'] }}
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            </details>
        @elseif ($type === 'availability')
            <details @if ($isOpen) open @endif data-filter-block="availability" class="tiqnia-accordion-item rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-4">
                <summary class="tiqnia-accordion-summary text-sm font-bold text-[var(--color-text)]">
                    <span>{{ $customTitle ?: __('ui.store_filter_availability') }}</span>
                </summary>
                <div class="mt-3 space-y-1">
                    <label for="{{ $idPrefix }}-in-stock" class="flex min-h-[44px] cursor-pointer items-center gap-3 rounded-lg px-2 text-sm text-[var(--color-text)] hover:bg-[var(--color-surface)]">
                        <input
                            type="checkbox"
                            id="{{ $idPrefix }}-in-stock"
                            name="in_stock"
                            value="1"
                            data-shop-auto-submit
                            @checked($filters['in_stock'])
                            class="h-4 w-4 rounded border-[var(--color-border)] accent-[var(--color-primary)]"
                        >
                        <span>{{ __('ui.store_filter_in_stock_only') }}</span>
                    </label>

                    <label for="{{ $idPrefix }}-featured" class="flex min-h-[44px] cursor-pointer items-center gap-3 rounded-lg px-2 text-sm text-[var(--color-text)] hover:bg-[var(--color-surface)]">
                        <input
                            type="checkbox"
                            id="{{ $idPrefix }}-featured"
                            name="featured"
                            value="1"
                            data-shop-auto-submit
                            @checked($filters['featured'])
                            class="h-4 w-4 rounded border-[var(--color-border)] accent-[var(--color-primary)]"
                        >
                        <span>{{ __('ui.store_filter_featured_only') }}</span>
                    </label>
                </div>
            </details>
        @endif
    @endforeach

    <div class="flex flex-col gap-2 pt-1">
        @if ($idPrefix === 'mobile')
            <button
                type="button"
                data-shop-filter-close
                data-shop-live-region="drawer-done-button"
                class="inline-flex min-h-[46px] w-full items-center justify-center gap-2 rounded-[var(--radius-card)] bg-[var(--color-primary)] hover:bg-[var(--color-primary-hover)] px-4 py-2.5 text-sm font-semibold text-white transition-colors"
            >
                <x-ui.material-icon name="check_circle" class="w-4 h-4" />
                <span>{{ __('ui.store_filters_show_results', ['count' => $totalMatching]) }}</span>
            </button>
        @endif

        <noscript>
            <button
                type="submit"
                class="inline-flex min-h-[46px] w-full items-center justify-center gap-2 rounded-[var(--radius-card)] bg-[var(--color-primary)] hover:bg-[var(--color-primary-hover)] px-4 py-2.5 text-sm font-semibold text-white transition-colors"
            >
                <x-ui.material-icon name="tune" class="w-4 h-4" />
                <span>{{ __('ui.store_filters_apply') }}</span>
            </button>
        </noscript>

        @if ($activeFilterCount > 0)
            <a
                href="{{ $shopBaseUrl }}"
                data-shop-live-link
                class="inline-flex min-h-[44px] w-full items-center justify-center gap-1.5 rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] hover:border-[var(--color-primary)] px-4 py-2 text-sm font-medium text-[var(--color-text)] transition-colors"
            >
                <x-ui.material-icon name="restart_alt" class="w-4 h-4" />
                <span>{{ __('ui.store_reset_filters') }}</span>
            </a>
        @endif
    </div>
</form>
